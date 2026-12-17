<?php
declare(strict_types=1);
namespace ZTacos;
use PDO;
use PDOException;

final class Database
{
    private static ?PDO $connection = null;
    public static function syncCatalog(): int { return self::seed(self::connection()); }
    public static function connection(): PDO
    {
        if (self::$connection) return self::$connection;
        $driver = Support::env('DB_DRIVER', 'mysql');
        if ($driver === 'sqlite') {
            $path = Support::env('DB_SQLITE_PATH', dirname(__DIR__) . '/storage/ztacos.sqlite');
            $absolute = str_starts_with((string)$path, '/') || preg_match('/^[A-Za-z]:\\\\/', (string)$path) ? $path : dirname(__DIR__, 2) . '/' . $path;
            if (!is_dir(dirname($absolute))) mkdir(dirname($absolute), 0775, true);
            $pdo = new PDO('sqlite:' . $absolute);
            $pdo->exec('PRAGMA foreign_keys = ON');
            self::configure($pdo); self::bootstrapSqlite($pdo);
            return self::$connection = $pdo;
        }
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', Support::env('DB_HOST', '127.0.0.1'), Support::env('DB_PORT', '3306'), Support::env('DB_NAME', 'ztacos'));
        $pdo = new PDO($dsn, Support::env('DB_USER', 'root'), Support::env('DB_PASSWORD', ''), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]);
        return self::$connection = $pdo;
    }
    private static function configure(PDO $pdo): void { $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION); $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC); }
    private static function bootstrapSqlite(PDO $pdo): void
    {
        $pdo->exec("CREATE TABLE IF NOT EXISTS users (id INTEGER PRIMARY KEY AUTOINCREMENT,name TEXT NOT NULL,email TEXT NOT NULL UNIQUE,phone TEXT,password_hash TEXT NOT NULL,role TEXT NOT NULL DEFAULT 'customer',created_at TEXT DEFAULT CURRENT_TIMESTAMP);
        CREATE TABLE IF NOT EXISTS categories (id INTEGER PRIMARY KEY AUTOINCREMENT,name TEXT NOT NULL UNIQUE,slug TEXT NOT NULL UNIQUE,description TEXT,image_url TEXT,sort_order INTEGER DEFAULT 0,is_active INTEGER DEFAULT 1);
        CREATE TABLE IF NOT EXISTS products (id INTEGER PRIMARY KEY AUTOINCREMENT,category_id INTEGER NOT NULL REFERENCES categories(id),name TEXT NOT NULL,slug TEXT NOT NULL UNIQUE,description TEXT,price NUMERIC NOT NULL,compare_at_price NUMERIC,image_url TEXT,is_available INTEGER DEFAULT 1,is_featured INTEGER DEFAULT 0,options_json TEXT DEFAULT '{}',created_at TEXT DEFAULT CURRENT_TIMESTAMP,updated_at TEXT DEFAULT CURRENT_TIMESTAMP);
        CREATE TABLE IF NOT EXISTS promo_codes (id INTEGER PRIMARY KEY AUTOINCREMENT,code TEXT NOT NULL UNIQUE,discount_type TEXT NOT NULL,discount_value NUMERIC NOT NULL,min_order NUMERIC DEFAULT 0,is_active INTEGER DEFAULT 1,usage_limit INTEGER,used_count INTEGER DEFAULT 0,expires_at TEXT);
        CREATE TABLE IF NOT EXISTS product_images (id INTEGER PRIMARY KEY AUTOINCREMENT,product_id INTEGER NOT NULL REFERENCES products(id) ON DELETE CASCADE,image_url TEXT NOT NULL,alt_text TEXT,sort_order INTEGER DEFAULT 0);
        CREATE TABLE IF NOT EXISTS product_options (id INTEGER PRIMARY KEY AUTOINCREMENT,product_id INTEGER NOT NULL REFERENCES products(id) ON DELETE CASCADE,name TEXT NOT NULL,is_required INTEGER DEFAULT 0,sort_order INTEGER DEFAULT 0);
        CREATE TABLE IF NOT EXISTS product_option_values (id INTEGER PRIMARY KEY AUTOINCREMENT,option_id INTEGER NOT NULL REFERENCES product_options(id) ON DELETE CASCADE,name TEXT NOT NULL,price_delta NUMERIC NOT NULL DEFAULT 0,is_available INTEGER DEFAULT 1,sort_order INTEGER DEFAULT 0);
        CREATE TABLE IF NOT EXISTS orders (id INTEGER PRIMARY KEY AUTOINCREMENT,reference TEXT NOT NULL UNIQUE,user_id INTEGER REFERENCES users(id),customer_name TEXT NOT NULL,phone TEXT NOT NULL,address TEXT,delivery_zone TEXT,fulfillment TEXT NOT NULL,payment_method TEXT NOT NULL,note TEXT,status TEXT NOT NULL DEFAULT 'pending',subtotal NUMERIC NOT NULL,discount NUMERIC NOT NULL,delivery_fee NUMERIC NOT NULL,total NUMERIC NOT NULL,promo_code TEXT,created_at TEXT DEFAULT CURRENT_TIMESTAMP,updated_at TEXT DEFAULT CURRENT_TIMESTAMP);
        CREATE TABLE IF NOT EXISTS order_items (id INTEGER PRIMARY KEY AUTOINCREMENT,order_id INTEGER NOT NULL REFERENCES orders(id) ON DELETE CASCADE,product_id INTEGER REFERENCES products(id),product_name TEXT NOT NULL,unit_price NUMERIC NOT NULL,quantity INTEGER NOT NULL,customizations_json TEXT NOT NULL DEFAULT '[]');
        CREATE TABLE IF NOT EXISTS order_item_customizations (id INTEGER PRIMARY KEY AUTOINCREMENT,order_item_id INTEGER NOT NULL REFERENCES order_items(id) ON DELETE CASCADE,option_name TEXT NOT NULL,value_name TEXT NOT NULL,price_delta NUMERIC NOT NULL DEFAULT 0);
        CREATE TABLE IF NOT EXISTS promo_usage (id INTEGER PRIMARY KEY AUTOINCREMENT,promo_id INTEGER NOT NULL REFERENCES promo_codes(id),order_id INTEGER NOT NULL UNIQUE REFERENCES orders(id) ON DELETE CASCADE,user_id INTEGER REFERENCES users(id),used_at TEXT DEFAULT CURRENT_TIMESTAMP);
        CREATE TABLE IF NOT EXISTS restaurant_settings (setting_key TEXT PRIMARY KEY,setting_value TEXT NOT NULL);
        CREATE TABLE IF NOT EXISTS delivery_zones (id INTEGER PRIMARY KEY AUTOINCREMENT,name TEXT NOT NULL,fee NUMERIC NOT NULL,minimum_order NUMERIC DEFAULT 0,is_active INTEGER DEFAULT 1);");
        $catalog = require dirname(__DIR__, 2) . '/database/seed_data.php';
        $slugs = [];
        foreach ($catalog as $category) foreach ($category['products'] as $product) $slugs[] = $product['slug'];
        $check = $pdo->prepare('SELECT COUNT(*) FROM products WHERE slug IN (' . implode(',', array_fill(0, count($slugs), '?')) . ')');
        $check->execute($slugs);
        if ((int)$check->fetchColumn() < count($slugs)) self::seed($pdo, $catalog);
    }
    private static function seed(PDO $pdo, ?array $cats = null): int
    {
        $cats ??= require dirname(__DIR__, 2) . '/database/seed_data.php';
        $findCategory = $pdo->prepare('SELECT id FROM categories WHERE slug=?');
        $insertCategory = $pdo->prepare('INSERT INTO categories (name,slug,description,sort_order,is_active) VALUES (?,?,?,?,1)');
        $findProduct = $pdo->prepare('SELECT id FROM products WHERE slug=?');
        $product = $pdo->prepare('INSERT INTO products (category_id,name,slug,description,price,compare_at_price,image_url,is_available,is_featured,options_json) VALUES (?,?,?,?,?,?,?,?,?,?)');
        $added = 0;
        foreach ($cats as $position => $row) {
            $findCategory->execute([$row['slug']]); $categoryId = $findCategory->fetchColumn();
            if ($categoryId === false) { $insertCategory->execute([$row['name'], $row['slug'], $row['description'], $position]); $categoryId = $pdo->lastInsertId(); }
            $cid = (int)$categoryId;
            foreach ($row['products'] as $p) {
                $findProduct->execute([$p['slug']]);
                if ($findProduct->fetchColumn() !== false) continue;
                $product->execute([$cid,$p['name'],$p['slug'],$p['description'],$p['price'],$p['compare_at_price'] ?? null,$p['image_url'],$p['is_available'] ?? 1,$p['is_featured'] ?? 0,json_encode($p['options'] ?? new \stdClass(),JSON_UNESCAPED_UNICODE)]);
                $pid=(int)$pdo->lastInsertId();
                foreach (($p['options']['groups'] ?? []) as $index=>$group) {
                    $option=$pdo->prepare('INSERT INTO product_options (product_id,name,is_required,sort_order) VALUES (?,?,?,?)'); $option->execute([$pid,$group['name'],!empty($group['required'])?1:0,$index]); $oid=(int)$pdo->lastInsertId();
                    foreach($group['choices'] as $choiceIndex=>$choice){$value=$pdo->prepare('INSERT INTO product_option_values (option_id,name,price_delta,sort_order) VALUES (?,?,?,?)');$value->execute([$oid,$choice['name'],$choice['price']??0,$choiceIndex]);}
                }
                $added++;
            }
        }
        return $added;
        $pdo->exec("INSERT OR IGNORE INTO promo_codes (code,discount_type,discount_value,min_order,is_active,usage_limit) VALUES ('BIENVENUE10','percent',10,100,1,500),('ZLIVRAISON','delivery',0,150,1,250)");
        $pdo->exec("INSERT OR IGNORE INTO delivery_zones (name,fee,minimum_order) VALUES ('Centre-ville',15,80),('Agdal · Hay Riad',20,100),('Autres zones',25,120)");
        $pdo->exec("INSERT OR IGNORE INTO restaurant_settings (setting_key,setting_value) VALUES ('restaurant_name','Z-TACOS'),('currency','MAD'),('pickup_enabled','true'),('opening_hours','12:00–23:30')");
    }
}
