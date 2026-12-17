<?php
declare(strict_types=1);
namespace ZTacos;

use PDO;

final class Api
{
    private PDO $db;
    public function __construct() { $this->db=Database::connection(); }
    public function dispatch(): void
    {
        Auth::checkCsrf();
        $method=$_SERVER['REQUEST_METHOD'] ?? 'GET'; $path=parse_url($_SERVER['REQUEST_URI'] ?? '/',PHP_URL_PATH) ?: '/';
        $path=preg_replace('#^/api#','',$path) ?: '/'; $body=Support::body();
        if ($method==='OPTIONS') Support::json(['ok'=>true]);
        if ($path==='/health' && $method==='GET') Support::json(['ok'=>true,'service'=>'Z-TACOS API','database'=>Support::env('DB_DRIVER','mysql')]);
        if ($path==='/csrf' && $method==='GET') Support::json(['token'=>Auth::csrf(),'user'=>Auth::user()]);
        if ($path==='/menu' && $method==='GET') $this->menu();
        if ($path==='/config' && $method==='GET') $this->config();
        if ($path==='/auth/register' && $method==='POST') $this->register($body);
        if ($path==='/auth/login' && $method==='POST') $this->login($body);
        if ($path==='/auth/logout' && $method==='POST') { $_SESSION=[]; session_regenerate_id(true); Support::json(['ok'=>true]); }
        if ($path==='/auth/me' && $method==='GET') Support::json(['user'=>Auth::user(),'csrf'=>Auth::csrf()]);
        if ($path==='/orders' && $method==='POST') $this->createOrder($body);
        if ($path==='/orders' && $method==='GET') $this->orders();
        if ($path==='/orders/lookup' && $method==='POST') $this->lookupOrder($body);
        if (preg_match('#^/orders/([A-Z0-9-]+)/cancel$#',$path,$m) && $method==='POST') $this->cancelOrder($m[1]);
        if (str_starts_with($path,'/admin/')) { Auth::requireAdmin(); $this->admin($method,$path,$body); }
        Support::json(['error'=>'Route introuvable.'],404);
    }
    private function menu(): never
    {
        $categories=$this->db->query('SELECT id,name,slug,description,sort_order FROM categories WHERE is_active=1 ORDER BY sort_order,name')->fetchAll();
        $stmt=$this->db->query('SELECT p.*,c.name AS category_name,c.slug AS category_slug FROM products p JOIN categories c ON c.id=p.category_id WHERE p.is_available=1 AND c.is_active=1 ORDER BY p.is_featured DESC,p.id DESC');
        $products=array_map(fn($p)=>$this->formatProduct($p),$stmt->fetchAll());
        Support::json(['categories'=>$categories,'products'=>$products]);
    }
    private function config(): never
    {
        $zones=$this->db->query('SELECT id,name,fee,minimum_order FROM delivery_zones WHERE is_active=1 ORDER BY id')->fetchAll();
        $settings=$this->db->query('SELECT setting_key,setting_value FROM restaurant_settings')->fetchAll();
        Support::json(['zones'=>$zones,'settings'=>array_column($settings,'setting_value','setting_key'),'payment_methods'=>['cash_on_delivery','pay_at_pickup']]);
    }
    private function formatProduct(array $p): array { $p['price']=(float)$p['price']; $p['compare_at_price']=$p['compare_at_price']===null?null:(float)$p['compare_at_price']; $p['is_featured']=(bool)$p['is_featured']; $p['options']=json_decode($p['options_json'] ?: '{}',true) ?: []; unset($p['options_json']); return $p; }
    private function register(array $b): never
    {
        $name=trim((string)($b['name']??'')); $email=strtolower(trim((string)($b['email']??''))); $phone=trim((string)($b['phone']??'')); $password=(string)($b['password']??'');
        if (mb_strlen($name)<2 || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($password)<10) Support::json(['error'=>'Saisissez un nom, un e-mail valide et un mot de passe de 10 caractères minimum.'],422);
        try { $q=$this->db->prepare('INSERT INTO users (name,email,phone,password_hash,role) VALUES (?,?,?,?,?)'); $q->execute([$name,$email,$phone,password_hash($password,PASSWORD_DEFAULT),'customer']); }
        catch(\PDOException $e) { if (str_contains(strtolower($e->getMessage()),'unique')) Support::json(['error'=>'Cette adresse e-mail possède déjà un compte.'],409); throw $e; }
        session_regenerate_id(true); $_SESSION['user']=['id'=>(int)$this->db->lastInsertId(),'name'=>$name,'email'=>$email,'role'=>'customer']; Auth::csrf(); Support::json(['user'=>$_SESSION['user']],201);
    }
    private function login(array $b): never
    {
        $q=$this->db->prepare('SELECT id,name,email,role,password_hash FROM users WHERE email=?'); $q->execute([strtolower(trim((string)($b['email']??'')))]); $u=$q->fetch();
        if (!$u || !password_verify((string)($b['password']??''),$u['password_hash'])) Support::json(['error'=>'E-mail ou mot de passe incorrect.'],401);
        session_regenerate_id(true); $_SESSION['user']=['id'=>(int)$u['id'],'name'=>$u['name'],'email'=>$u['email'],'role'=>$u['role']]; Auth::csrf(); Support::json(['user'=>$_SESSION['user']]);
    }
    private function createOrder(array $b): never
    {
        $name=trim((string)($b['customer_name']??'')); $phone=trim((string)($b['phone']??'')); $fulfillment=$b['fulfillment']??'delivery'; $payment=$b['payment_method']??''; $cart=$b['items']??[];
        if (mb_strlen($name)<2 || !preg_match('/^[+0-9 ()-]{8,20}$/',$phone)) Support::json(['error'=>'Vérifiez votre nom et votre numéro de téléphone.'],422);
        if (!in_array($fulfillment,['delivery','pickup'],true) || !in_array($payment,['cash_on_delivery','pay_at_pickup'],true) || ($fulfillment==='delivery' && $payment!=='cash_on_delivery') || ($fulfillment==='pickup' && $payment!=='pay_at_pickup')) Support::json(['error'=>'Mode de retrait ou de paiement invalide.'],422);
        if (!is_array($cart) || count($cart)<1 || count($cart)>30) Support::json(['error'=>'Votre panier est vide ou contient trop de lignes.'],422);
        $address=trim((string)($b['address']??'')); if ($fulfillment==='delivery' && mb_strlen($address)<5) Support::json(['error'=>'Ajoutez une adresse de livraison complète.'],422);
        $zone=null; $deliveryFee=0.0; $zoneName=null;
        if ($fulfillment==='delivery') { $z=$this->db->prepare('SELECT * FROM delivery_zones WHERE id=? AND is_active=1'); $z->execute([(int)($b['delivery_zone_id']??0)]); $zone=$z->fetch(); if(!$zone) Support::json(['error'=>'Choisissez une zone de livraison valide.'],422); $deliveryFee=(float)$zone['fee']; $zoneName=$zone['name']; }
        $subtotal=0.0; $snapshots=[];
        foreach($cart as $line) {
            $pid=(int)($line['product_id']??0); $qty=(int)($line['quantity']??0); if($pid<1 || $qty<1 || $qty>20) Support::json(['error'=>'Un article du panier est invalide.'],422);
            $q=$this->db->prepare('SELECT p.*,c.is_active AS category_active FROM products p JOIN categories c ON c.id=p.category_id WHERE p.id=? AND p.is_available=1'); $q->execute([$pid]); $p=$q->fetch(); if(!$p || !$p['category_active']) Support::json(['error'=>'Un produit de votre panier n’est plus disponible. Actualisez le menu.'],409);
            $price=(float)$p['price']; $spec=json_decode($p['options_json']?:'{}',true)?:[]; $choices=$line['customizations']??[]; if(!is_array($choices)) $choices=[]; $custom=[];
            foreach(($spec['groups']??[]) as $group) {
                $value=(string)($choices[$group['name']]??''); $match=null;
                foreach($group['choices'] as $choice) if($choice['name']===$value) {$match=$choice;break;}
                if(($group['required']??false) && !$match) Support::json(['error'=>'Choisissez « '.$group['name'].' » pour '.$p['name'].'.'],422);
                if($match) { $add=(float)($match['price']??0); $price+=$add; $custom[]=['group'=>$group['name'],'value'=>$match['name'],'price'=>$add]; }
            }
            $subtotal+=$price*$qty; $snapshots[]=['product'=>$p,'quantity'=>$qty,'unit_price'=>$price,'customizations'=>$custom];
        }
        if($zone && $subtotal<(float)$zone['minimum_order']) Support::json(['error'=>'Le minimum de commande pour cette zone est de '.number_format((float)$zone['minimum_order'],0,',',' ').' MAD.'],422);
        $discount=0.0; $promo=null; $code=strtoupper(trim((string)($b['promo_code']??'')));
        if($code!=='') { $q=$this->db->prepare('SELECT * FROM promo_codes WHERE code=? AND is_active=1'); $q->execute([$code]); $promo=$q->fetch(); if(!$promo || ($promo['expires_at'] && strtotime($promo['expires_at'])<time()) || ($promo['usage_limit']!==null && (int)$promo['used_count']>=(int)$promo['usage_limit']) || $subtotal<(float)$promo['min_order']) Support::json(['error'=>'Ce code promo est invalide ou ses conditions ne sont pas remplies.'],422); if($promo['discount_type']==='percent') $discount=$subtotal*(float)$promo['discount_value']/100; elseif($promo['discount_type']==='fixed') $discount=(float)$promo['discount_value']; elseif($promo['discount_type']==='delivery') $deliveryFee=0; $discount=min($subtotal,round($discount,2)); }
        $total=round($subtotal-$discount+$deliveryFee,2); $reference='ZT-'.date('ymd').'-'.strtoupper(bin2hex(random_bytes(3)));
        $this->db->beginTransaction();
        try {
            $user=Auth::user(); $q=$this->db->prepare('INSERT INTO orders (reference,user_id,customer_name,phone,address,delivery_zone,fulfillment,payment_method,note,status,subtotal,discount,delivery_fee,total,promo_code) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
            $q->execute([$reference,$user['id']??null,$name,$phone,$fulfillment==='delivery'?$address:null,$zoneName,$fulfillment,$payment,mb_substr(trim((string)($b['note']??'')),0,500),'pending',$subtotal,$discount,$deliveryFee,$total,$promo?$code:null]); $orderId=(int)$this->db->lastInsertId();
            $item=$this->db->prepare('INSERT INTO order_items (order_id,product_id,product_name,unit_price,quantity,customizations_json) VALUES (?,?,?,?,?,?)');
            foreach($snapshots as $s) {$item->execute([$orderId,$s['product']['id'],$s['product']['name'],$s['unit_price'],$s['quantity'],json_encode($s['customizations'],JSON_UNESCAPED_UNICODE)]);$itemId=(int)$this->db->lastInsertId();foreach($s['customizations'] as $custom){$customRow=$this->db->prepare('INSERT INTO order_item_customizations (order_item_id,option_name,value_name,price_delta) VALUES (?,?,?,?)');$customRow->execute([$itemId,$custom['group'],$custom['value'],$custom['price']]);}}
            if($promo) {$q=$this->db->prepare('UPDATE promo_codes SET used_count=used_count+1 WHERE id=?');$q->execute([$promo['id']]);$usage=$this->db->prepare('INSERT INTO promo_usage (promo_id,order_id,user_id) VALUES (?,?,?)');$usage->execute([$promo['id'],$orderId,$user['id']??null]);}
            $this->db->commit();
        } catch(\Throwable $e) { $this->db->rollBack(); throw $e; }
        Support::json(['order'=>['reference'=>$reference,'status'=>'pending','items'=>array_map(fn($s)=>['name'=>$s['product']['name'],'quantity'=>$s['quantity'],'unit_price'=>$s['unit_price'],'customizations'=>$s['customizations']],$snapshots),'subtotal'=>round($subtotal,2),'discount'=>$discount,'delivery_fee'=>$deliveryFee,'total'=>$total,'fulfillment'=>$fulfillment,'payment_method'=>$payment,'created_at'=>date(DATE_ATOM)]],201);
    }
    private function orders(): never
    {
        $user=Auth::requireUser(); $q=$this->db->prepare('SELECT * FROM orders WHERE user_id=? ORDER BY id DESC LIMIT 50'); $q->execute([$user['id']]); $orders=$q->fetchAll();
        $items=$this->db->prepare('SELECT product_name,unit_price,quantity,customizations_json FROM order_items WHERE order_id=?');
        foreach($orders as &$o) {$items->execute([$o['id']]);$o['items']=array_map(fn($i)=>['name'=>$i['product_name'],'unit_price'=>(float)$i['unit_price'],'quantity'=>(int)$i['quantity'],'customizations'=>json_decode($i['customizations_json'],true)?:[]],$items->fetchAll());$o['total']=(float)$o['total'];} unset($o); Support::json(['orders'=>$orders]);
    }
    private function lookupOrder(array $b): never
    {
        $ref=strtoupper(trim((string)($b['reference']??'')));$phone=trim((string)($b['phone']??''));$q=$this->db->prepare('SELECT * FROM orders WHERE reference=? AND phone=?');$q->execute([$ref,$phone]);$o=$q->fetch();if(!$o)Support::json(['error'=>'Aucune commande trouvée avec ces informations.'],404);$it=$this->db->prepare('SELECT product_name,unit_price,quantity,customizations_json FROM order_items WHERE order_id=?');$it->execute([$o['id']]);$o['items']=array_map(fn($i)=>['name'=>$i['product_name'],'unit_price'=>(float)$i['unit_price'],'quantity'=>(int)$i['quantity'],'customizations'=>json_decode($i['customizations_json'],true)?:[]],$it->fetchAll());Support::json(['order'=>$o]);
    }
    private function cancelOrder(string $ref): never
    {
        $u=Auth::requireUser();$q=$this->db->prepare("UPDATE orders SET status='cancelled',updated_at=CURRENT_TIMESTAMP WHERE reference=? AND user_id=? AND status='pending'");$q->execute([$ref,$u['id']]);if(!$q->rowCount())Support::json(['error'=>'Cette commande ne peut plus être annulée.'],409);Support::json(['ok'=>true]);
    }
    private function admin(string $method,string $path,array $b): never
    {
        if($path==='/admin/stats' && $method==='GET') {
            $start=date('Y-m-d 00:00:00');$end=date('Y-m-d 00:00:00',strtotime('+1 day'));$q=$this->db->prepare("SELECT COUNT(*) orders_today,COALESCE(SUM(total),0) revenue_today FROM orders WHERE created_at>=? AND created_at<? AND status!='cancelled'");$q->execute([$start,$end]);$today=$q->fetch();
            $total=(int)$this->db->query("SELECT COUNT(*) FROM orders WHERE status!='cancelled'")->fetchColumn();$customers=(int)$this->db->query("SELECT COUNT(*) FROM users WHERE role='customer'")->fetchColumn();
            $popular=$this->db->query('SELECT product_name,SUM(quantity) units FROM order_items GROUP BY product_name ORDER BY units DESC LIMIT 5')->fetchAll();Support::json(['today'=>$today,'total_orders'=>$total,'customers'=>$customers,'popular'=>$popular]);
        }
        if($path==='/admin/orders' && $method==='GET') {$q=$this->db->query('SELECT * FROM orders ORDER BY id DESC LIMIT 150');Support::json(['orders'=>$q->fetchAll()]);}
        if(preg_match('#^/admin/orders/(\d+)$#',$path,$m) && $method==='PATCH') {$status=$b['status']??'';$allowed=['pending','confirmed','preparing','ready','out_for_delivery','delivered','cancelled'];if(!in_array($status,$allowed,true))Support::json(['error'=>'Statut invalide.'],422);$q=$this->db->prepare('UPDATE orders SET status=?,updated_at=CURRENT_TIMESTAMP WHERE id=?');$q->execute([$status,(int)$m[1]]);Support::json(['ok'=>true]);}
        if($path==='/admin/customers' && $method==='GET') Support::json(['customers'=>$this->db->query("SELECT id,name,email,phone,created_at FROM users WHERE role='customer' ORDER BY id DESC LIMIT 250")->fetchAll()]);
        if($path==='/admin/categories' && $method==='GET') Support::json(['categories'=>$this->db->query('SELECT * FROM categories ORDER BY sort_order,id')->fetchAll()]);
        if($path==='/admin/categories' && $method==='POST') { $name=trim((string)($b['name']??''));if($name==='')Support::json(['error'=>'Le nom de catégorie est obligatoire.'],422);$slug=$this->slug((string)($b['slug']??$name));$q=$this->db->prepare('INSERT INTO categories (name,slug,description,sort_order,is_active) VALUES (?,?,?,?,1)');$q->execute([$name,$slug,trim((string)($b['description']??'')),(int)($b['sort_order']??0)]);Support::json(['id'=>(int)$this->db->lastInsertId()],201);}
        if(preg_match('#^/admin/categories/(\d+)$#',$path,$m) && in_array($method,['PATCH','DELETE'],true)) {if($method==='DELETE'){$q=$this->db->prepare('UPDATE categories SET is_active=0 WHERE id=?');$q->execute([(int)$m[1]]);}else{$fields=[];$vals=[];foreach(['name','description','sort_order','is_active'] as $key)if(array_key_exists($key,$b)){$fields[]="$key=?";$vals[]=$b[$key];}if(isset($b['name'])){$fields[]='slug=?';$vals[]=$this->slug((string)$b['name']);}if($fields){$vals[]=(int)$m[1];$q=$this->db->prepare('UPDATE categories SET '.implode(',',$fields).' WHERE id=?');$q->execute($vals);}}Support::json(['ok'=>true]);}
        if($path==='/admin/products' && $method==='GET') {$q=$this->db->query('SELECT p.*,c.name category_name FROM products p JOIN categories c ON c.id=p.category_id ORDER BY p.id DESC');Support::json(['products'=>array_map(fn($p)=>$this->formatProduct($p),$q->fetchAll())]);}
        if($path==='/admin/products' && $method==='POST') $this->saveProduct($b,null);
        if(preg_match('#^/admin/products/(\d+)$#',$path,$m) && $method==='PUT') $this->saveProduct($b,(int)$m[1]);
        if(preg_match('#^/admin/products/(\d+)$#',$path,$m) && $method==='DELETE') {$q=$this->db->prepare('UPDATE products SET is_available=0 WHERE id=?');$q->execute([(int)$m[1]]);Support::json(['ok'=>true]);}
        if($path==='/admin/promos' && $method==='GET') Support::json(['promos'=>$this->db->query('SELECT * FROM promo_codes ORDER BY id DESC')->fetchAll()]);
        if($path==='/admin/promos' && $method==='POST') {$code=strtoupper(trim((string)($b['code']??'')));$type=$b['discount_type']??'percent';$value=(float)($b['discount_value']??0);if(!preg_match('/^[A-Z0-9_-]{3,24}$/',$code)||!in_array($type,['percent','fixed','delivery'],true)||$value<0||$value>10000)Support::json(['error'=>'Code promo ou remise invalide.'],422);$q=$this->db->prepare('INSERT INTO promo_codes (code,discount_type,discount_value,min_order,is_active,usage_limit) VALUES (?,?,?,?,1,?)');$q->execute([$code,$type,$value,(float)($b['min_order']??0),isset($b['usage_limit'])?(int)$b['usage_limit']:null]);Support::json(['id'=>(int)$this->db->lastInsertId()],201);}
        if($path==='/admin/zones' && $method==='GET') Support::json(['zones'=>$this->db->query('SELECT * FROM delivery_zones ORDER BY id')->fetchAll()]);
        if($path==='/admin/zones' && $method==='POST') {$name=trim((string)($b['name']??''));$fee=(float)($b['fee']??0);if(!$name||$fee<0)Support::json(['error'=>'Zone invalide.'],422);$q=$this->db->prepare('INSERT INTO delivery_zones (name,fee,minimum_order,is_active) VALUES (?,?,?,1)');$q->execute([$name,$fee,(float)($b['minimum_order']??0)]);Support::json(['id'=>(int)$this->db->lastInsertId()],201);}
        if($path==='/admin/settings' && $method==='GET') {$q=$this->db->query('SELECT setting_key,setting_value FROM restaurant_settings');Support::json(['settings'=>array_column($q->fetchAll(),'setting_value','setting_key')]);}
        if($path==='/admin/settings' && $method==='PUT') {foreach(($b['settings']??[]) as $key=>$value){if(!preg_match('/^[a-z_]{2,40}$/',(string)$key))continue;$q=$this->db->prepare('UPDATE restaurant_settings SET setting_value=? WHERE setting_key=?');$q->execute([(string)$value,$key]);if(!$q->rowCount()){$q=$this->db->prepare('INSERT INTO restaurant_settings(setting_key,setting_value) VALUES(?,?)');$q->execute([$key,(string)$value]);}}Support::json(['ok'=>true]);}
        if($path==='/admin/upload' && $method==='POST') $this->upload();
        Support::json(['error'=>'Route introuvable.'],404);
    }
    private function saveProduct(array $b,?int $id): never
    {
        $name=trim((string)($b['name']??''));$category=(int)($b['category_id']??0);$price=(float)($b['price']??-1);if(!$name||$category<1||$price<0||$price>100000)Support::json(['error'=>'Vérifiez le nom, la catégorie et le prix.'],422);
        $options=$b['options']??[];if(!is_array($options))Support::json(['error'=>'Options produit invalides.'],422);$values=[$category,$name,$this->slug((string)($b['slug']??$name)).($id?'-'.$id:''),trim((string)($b['description']??'')),$price,isset($b['compare_at_price'])?(float)$b['compare_at_price']:null,trim((string)($b['image_url']??'')),isset($b['is_available'])?(int)(bool)$b['is_available']:1,isset($b['is_featured'])?(int)(bool)$b['is_featured']:0,json_encode($options,JSON_UNESCAPED_UNICODE)];
        if($id){$values[]=$id;$q=$this->db->prepare('UPDATE products SET category_id=?,name=?,slug=?,description=?,price=?,compare_at_price=?,image_url=?,is_available=?,is_featured=?,options_json=?,updated_at=CURRENT_TIMESTAMP WHERE id=?');$q->execute($values);$this->syncProductOptions($id,$options);Support::json(['id'=>$id]);}
        $q=$this->db->prepare('INSERT INTO products (category_id,name,slug,description,price,compare_at_price,image_url,is_available,is_featured,options_json) VALUES (?,?,?,?,?,?,?,?,?,?)');$q->execute($values);$productId=(int)$this->db->lastInsertId();$this->syncProductOptions($productId,$options);Support::json(['id'=>$productId],201);
    }
    private function syncProductOptions(int $productId,array $options): void
    {
        $q=$this->db->prepare('DELETE FROM product_options WHERE product_id=?');$q->execute([$productId]);
        foreach(($options['groups']??[]) as $index=>$group){$name=trim((string)($group['name']??''));if(!$name||!is_array($group['choices']??null))continue;$q=$this->db->prepare('INSERT INTO product_options(product_id,name,is_required,sort_order) VALUES(?,?,?,?)');$q->execute([$productId,$name,!empty($group['required'])?1:0,$index]);$optionId=(int)$this->db->lastInsertId();foreach($group['choices'] as $position=>$choice){$value=trim((string)($choice['name']??''));if(!$value)continue;$q=$this->db->prepare('INSERT INTO product_option_values(option_id,name,price_delta,sort_order) VALUES(?,?,?,?)');$q->execute([$optionId,$value,(float)($choice['price']??0),$position]);}}
    }
    private function upload(): never
    {
        if(empty($_FILES['image']) || $_FILES['image']['error']!==UPLOAD_ERR_OK)Support::json(['error'=>'Choisissez une image valide.'],422);$f=$_FILES['image'];$max=(int)Support::env('UPLOAD_MAX_BYTES','5242880');if($f['size']>$max)Support::json(['error'=>'Image limitée à 5 Mo.'],413);$mime=(new \finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);$extensions=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];if(!isset($extensions[$mime]))Support::json(['error'=>'Formats acceptés : JPEG, PNG ou WebP.'],415);$dir=__DIR__.'/../public/uploads';if(!is_dir($dir))mkdir($dir,0775,true);$filename=bin2hex(random_bytes(16)).'.'.$extensions[$mime];if(!move_uploaded_file($f['tmp_name'],$dir.'/'.$filename))Support::json(['error'=>'Impossible d’enregistrer l’image.'],500);$path=parse_url($_SERVER['REQUEST_URI']??'/api',PHP_URL_PATH)?:'/api';$apiPosition=strpos($path,'/api');$prefix=$apiPosition===false?'':substr($path,0,$apiPosition);Support::json(['url'=>$prefix.'/uploads/'.$filename],201);
    }
    private function slug(string $text): string { $ascii=iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$text)?:$text;$ascii=strtolower($ascii);$slug=trim((string)preg_replace('/[^a-z0-9]+/','-',$ascii),'-');return $slug ?: 'produit-'.bin2hex(random_bytes(3)); }
}
