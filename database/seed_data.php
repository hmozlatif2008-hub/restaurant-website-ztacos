<?php
declare(strict_types=1);
$photo = static fn(string $id): string => "https://images.unsplash.com/{$id}?auto=format&fit=crop&w=1200&q=90";
$photos = [
    'taco' => 'photo-1552332386-f8dd00dc2f85', 'burger' => 'photo-1568901346375-23c9450c58cd',
    'pizza' => 'photo-1579751626657-72bc17010498', 'sandwich' => 'photo-1528735602780-2552fd46c7af',
    'chicken' => 'photo-1626082927389-6cd097cdc6ec', 'wrap' => 'photo-1626700051175-6818013e1d4f',
    'pasta' => 'photo-1473093295043-cdd812d0e601', 'salad' => 'photo-1512621776951-a57141f2eefd',
    'fries' => 'photo-1573080496219-bb080dd4f877', 'snack' => 'photo-1601050690597-df0568f70950',
    'dessert' => 'photo-1563805042-7684c019e1cb', 'drink' => 'photo-1544145945-f90425340c7e',
    'coffee' => 'photo-1509042239860-f550ce710b93', 'family' => 'photo-1555939594-58d7cb561ad1',
    'wings' => 'photo-1608039829572-78524f79c4c7', 'bowl' => 'photo-1547592180-85f173990554',
    'table' => 'photo-1504674900247-0877df9cc836', 'burger-alt' => 'photo-1571091718767-18b5b1457add',
    'salad-alt' => 'photo-1540189549336-e6e99c3679fe', 'pizza-alt' => 'photo-1565299624946-b28f40a0ae38',
    'pancake' => 'photo-1528207776546-365bb710ee93', 'bakery' => 'photo-1555507036-ab1f4038808a',
    'cake' => 'photo-1578985545062-69928b1d9587', 'cookies' => 'photo-1499636136210-6f4ee915583e',
];
$make = static function(string $slug,string $name,string $description,int $price,string $image,bool $featured=false,?int $compare=null,array $options=[]) use($photo,$photos): array {
    return ['slug'=>$slug,'name'=>$name,'description'=>$description,'price'=>$price,'compare_at_price'=>$compare,'image_url'=>$photo($photos[$image] ?? $photos['taco']),'is_available'=>1,'is_featured'=>$featured?1:0,'options'=>$options];
};
$size = static fn(array $values): array => ['groups'=>[['name'=>'Taille','required'=>true,'choices'=>array_map(static fn($label,$price)=>['name'=>$label,'price'=>$price],array_keys($values),array_values($values))]]];
$sauce = [['name'=>'Sauce','required'=>false,'choices'=>[['name'=>'Algérienne','price'=>0],['name'=>'Andalouse','price'=>0],['name'=>'Samouraï','price'=>0],['name'=>'Sans sauce','price'=>0]]]];
$categories = [
 ['name'=>'Tacos & French tacos','slug'=>'tacos','description'=>'Le vrai plaisir bien garni.','products'=>[$make('tacos-montagnard','Le Montagnard','Poulet grillé, viande hachée, pommes de terre, sauce fromagère maison.',69,'taco',true,79,$size(['M · 1 viande'=>0,'L · 2 viandes'=>18,'XL · 3 viandes'=>32])), $make('tacos-original','Le Signature','Poulet mariné, sauce fromagère crémeuse, cheddar affiné.',54,'taco',true,null,$size(['M · 1 viande'=>0,'L · 2 viandes'=>18,'XL · 3 viandes'=>32]))]],
 ['name'=>'Burgers','slug'=>'burgers','description'=>'Smash, grillé, toujours généreux.','products'=>[$make('burger-z','Le Z Burger','Steak façon smash, cheddar, oignons confits, sauce Z maison.',62,'burger',true,72),$make('burger-chicken','Crispy Chicken','Poulet croustillant, iceberg, pickles, sauce légèrement fumée.',57,'chicken')]],
 ['name'=>'Cheeseburgers & burgers spéciaux','slug'=>'special-burgers','description'=>'Du cheddar coulant et des recettes signatures.','products'=>[$make('double-cheese','Double Cheese','Deux steaks smash, double cheddar, oignons frais.',68,'burger',true),$make('royal-z','Royal Z','Steak 180g, raclette fondante, oignons caramélisés.',82,'burger')]],
 ['name'=>'Pizza','slug'=>'pizza','description'=>'Pâte étirée, cuite bien dorée.','products'=>[$make('pizza-4-fromages','La 4 Fromages','Mozzarella, chèvre, gorgonzola et emmental.',74,'pizza',true,null,$size(['Junior'=>0,'Moyenne'=>22,'Grande'=>38])),$make('pizza-spicy','La Spicy Beef','Bœuf épicé, poivrons, mozzarella, olives.',79,'pizza')]],
 ['name'=>'Sandwiches','slug'=>'sandwiches','description'=>'Pain toasté, belles garnitures.','products'=>[$make('sandwich-mixte','Le Mixte','Poulet grillé, bœuf fumé, fromage et sauce maison.',49,'sandwich'),$make('sandwich-poulet','Poulet Avocat','Poulet tendre, avocat, laitue croquante.',52,'sandwich')]],
 ['name'=>'Paninis','slug'=>'paninis','description'=>'Pain chaud, cœur fondant.','products'=>[$make('panini-3-fromages','Trois Fromages','Mozzarella, cheddar, emmental, pesto doux.',42,'sandwich'),$make('panini-poulet','Panini Poulet','Poulet mariné, mozzarella, tomates fraîches.',46,'sandwich')]],
 ['name'=>'Wraps','slug'=>'wraps','description'=>'Frais, roulés, remplis de saveurs.','products'=>[$make('wrap-croustillant','Crispy Wrap','Poulet croustillant, salade, cheddar et sauce ranch.',45,'wrap'),$make('wrap-veggie','Green Wrap','Houmous, avocat, légumes grillés, graines.',43,'salad')]],
 ['name'=>'Shawarma & kebab','slug'=>'shawarma-kebab','description'=>'Marinades maison et cuisson minute.','products'=>[$make('shawarma-poulet','Shawarma Poulet','Poulet mariné, crudités, sauce blanche.',52,'wrap',true),$make('kebab-boeuf','Kebab Bœuf','Bœuf grillé, oignons, herbes fraîches.',55,'family')]],
 ['name'=>'Poulet frit','slug'=>'fried-chicken','description'=>'Panure dorée, poulet tendre.','products'=>[$make('bucket-6','Bucket 6 pièces','Six morceaux de poulet croustillant, deux sauces.',89,'chicken',true),$make('tenders-3','Tenders ×3','Filets de poulet tendres et panés minute.',48,'chicken')]],
 ['name'=>'Wings & tenders','slug'=>'wings-tenders','description'=>'À picorer, à partager, à refaire.','products'=>[$make('wings-buffalo','Wings Buffalo','Huit wings sauce buffalo, céleri et dip frais.',59,'wings',true),$make('wings-miel','Wings Miel BBQ','Huit wings glacées au miel et barbecue.',59,'wings')]],
 ['name'=>'Nuggets & poulet croustillant','slug'=>'nuggets-crispy','description'=>'Le croustillant qu’on aime à tout âge.','products'=>[$make('nuggets-8','Nuggets ×8','Poulet 100 %, croustillant à l’extérieur.',36,'chicken'),$make('popcorn-chicken','Popcorn Chicken','Bouchées de poulet croustillantes à partager.',39,'wings')]],
 ['name'=>'Pâtes','slug'=>'pasta','description'=>'Sauces généreuses et cuisson al dente.','products'=>[$make('pasta-alfredo','Penne Alfredo','Poulet grillé, parmesan, crème fraîche.',59,'pasta',true),$make('pasta-arrabbiata','Penne Arrabbiata','Sauce tomate relevée, basilic frais.',49,'pasta')]],
 ['name'=>'Salades & bowls healthy','slug'=>'salads-bowls','description'=>'Des bols colorés, frais et équilibrés.','products'=>[$make('bowl-poulet','Bowl Poulet Avocat','Quinoa, poulet grillé, avocat, crudités.',62,'bowl',true),$make('salade-grecque','Salade Grecque','Feta, tomates, concombre, olives noires.',52,'salad')]],
 ['name'=>'Frites & loaded fries','slug'=>'fries-loaded','description'=>'Les frites méritent aussi leur moment.','products'=>[$make('loaded-fries','Loaded Fries','Frites dorées, cheddar fondu, viande hachée.',48,'fries',true),$make('frites-maison','Frites maison','Pommes de terre fraîches, épices maison.',22,'fries')]],
 ['name'=>'Snacks Tex-Mex','slug'=>'tex-mex','description'=>'Les petits creux en version épicée.','products'=>[$make('nachos-z','Nachos Z','Tortilla chips, cheddar, jalapeños, salsa.',42,'snack'),$make('quesadilla','Quesadilla Poulet','Tortilla grillée, poulet, cheddar, poivrons.',49,'taco',true)]],
 ['name'=>'Entrées & accompagnements','slug'=>'sides','description'=>'Pour commencer ou compléter le festin.','products'=>[$make('onion-rings','Onion Rings ×8','Oignons doux enrobés d’une pâte légère.',28,'fries'),$make('mozzarella-sticks','Mozzarella Sticks ×5','Mozzarella fondante, panure dorée.',34,'snack')]],
 ['name'=>'Menus famille','slug'=>'family-meals','description'=>'La grande tablée à partager.','products'=>[$make('family-feast','Z Family Feast','4 burgers, 4 frites, 4 boissons, 4 sauces.',229,'family',true,259),$make('family-chicken','Chicken Family','12 tenders, 2 grandes frites, 4 boissons.',219,'chicken')]],
 ['name'=>'Menus enfants','slug'=>'kids','description'=>'Petits menus, grand sourire.','products'=>[$make('kids-burger','Mini Z','Mini burger, frites, jus et surprise.',42,'burger'),$make('kids-nuggets','Kids Nuggets','Nuggets ×4, frites, jus et surprise.',39,'chicken')]],
 ['name'=>'Menus & combos','slug'=>'combos','description'=>'Les bonnes associations, au bon prix.','products'=>[$make('combo-z','Combo Z','Le Z Burger, frites maison et boisson.',82,'burger',true,94),$make('combo-taco','Combo Tacos','Tacos M, frites et boisson au choix.',79,'taco',false,89)]],
 ['name'=>'Desserts','slug'=>'desserts','description'=>'La dernière bouchée, la plus douce.','products'=>[$make('brownie','Brownie cœur fondant','Chocolat noir, noix, cœur encore tiède.',32,'dessert'),$make('cheesecake','Cheesecake fruits rouges','Crème légère, biscuit croustillant.',35,'dessert',true)]],
 ['name'=>'Glaces','slug'=>'ice-cream','description'=>'Fraîches, onctueuses, à la boule.','products'=>[$make('glace-2-boules','Deux boules au choix','Vanille, chocolat, fraise ou pistache.',28,'dessert'),$make('sundae','Sundae caramel','Glace vanille, caramel beurre salé, éclats croustillants.',32,'dessert')]],
 ['name'=>'Milkshakes','slug'=>'milkshakes','description'=>'Épais, frais, préparés à la commande.','products'=>[$make('shake-oreo','Milkshake Oreo','Glace vanille mixée avec biscuits Oreo.',39,'drink',true),$make('shake-choco','Milkshake Choco','Chocolat généreux et lait frais.',36,'drink')]],
 ['name'=>'Smoothies','slug'=>'smoothies','description'=>'Fruits frais, mixés à la minute.','products'=>[$make('smoothie-mango','Mango Sunrise','Mangue, orange et pointe de citron vert.',34,'drink'),$make('smoothie-berry','Berry Boost','Fruits rouges, banane et yaourt léger.',36,'drink')]],
 ['name'=>'Boissons fraîches','slug'=>'soft-drinks','description'=>'Les classiques bien frais.','products'=>[$make('cola','Cola 33 cl','Boisson gazeuse servie bien fraîche.',15,'drink'),$make('citronnade','Citronnade maison','Citron pressé, menthe fraîche.',22,'drink',true)]],
 ['name'=>'Jus','slug'=>'juices','description'=>'Des jus pressés, tout simplement.','products'=>[$make('jus-orange','Jus d’orange frais','Oranges pressées à la commande.',24,'drink'),$make('jus-avocat','Jus avocat amande','Avocat, lait, amandes, petite touche de miel.',29,'drink')]],
 ['name'=>'Boissons chaudes','slug'=>'hot-drinks','description'=>'Une pause chaude pour finir.','products'=>[$make('espresso','Espresso','Café fraîchement moulu.',15,'coffee'),$make('the-menthe','Thé à la menthe','Thé vert et menthe fraîche.',18,'coffee',true)]],
 ['name'=>'Spécialités de saison','slug'=>'seasonal','description'=>'Recettes éphémères, pensées maintenant.','products'=>[$make('seasonal-wrap','Wrap Harvest','Poulet, courge rôtie, fromage frais.',56,'wrap',true),$make('soupe-saison','Velouté du moment','Légumes de saison, huile d’olive.',36,'bowl')]],
 ['name'=>'Offres promotionnelles','slug'=>'offers','description'=>'Les bons plans du moment chez Z.','products'=>[$make('deal-duo','Duo Généreux','Deux burgers Z, deux frites, deux boissons.',139,'burger',true,164),$make('deal-tacos','Tacos Tuesday','Tacos L, frites et boisson.',69,'taco',false,84)]]
];

$additions = [
 'tacos'=>[
  ['tacos-beldi','Le Beldi','Kefta grillée, oignons confits, poivrons et sauce cumin-citron.',72,'taco'],
  ['tacos-curry-citron','Poulet Curry-Citron','Poulet doré, curry doux, citron confit et herbes fraîches.',66,'chicken'],
  ['tacos-chevre-miel','Chèvre & Miel','Poulet grillé, chèvre fondant, noix et pointe de miel.',69,'taco'],
  ['tacos-vegetarien','Le Jardinier','Halloumi grillé, légumes du soleil et sauce yaourt aux herbes.',59,'salad'],
 ],
 'burgers'=>[
  ['burger-pepper','Smash Pepper','Double smash, cheddar, poivre concassé et sauce crémeuse.',69,'burger'],
  ['burger-miel-bbq','Crispy Honey BBQ','Poulet croustillant, cheddar, miel fumé et salade croquante.',64,'chicken'],
  ['burger-montagnard','Le Montagnard','Bœuf grillé, raclette, champignons et oignons fondants.',76,'family'],
  ['burger-veggie','Garden Smash','Galette de légumes, avocat, tomate et sauce verte maison.',61,'salad'],
 ],
 'special-burgers'=>[
  ['burger-triple-cheese','Triple Cheese','Trois steaks smash, cheddar affiné et oignons grillés.',79,'burger'],
  ['burger-jalapeno','Jalapeño Heat','Bœuf, cheddar, jalapeños et sauce légèrement fumée.',75,'burger'],
  ['burger-truffe','Le Truffé','Steak grillé, champignons, parmesan et sauce truffée.',88,'burger'],
  ['burger-bacon-fume','Smoky Bacon','Bœuf, bacon croustillant, cheddar et sauce barbecue.',81,'family'],
 ],
 'pizza'=>[
  ['pizza-margherita','Margherita Z','Tomate cuisinée, mozzarella fondante, basilic et huile d’olive.',58,'pizza'],
  ['pizza-poulet-creme','Poulet Alfredo','Poulet grillé, crème légère, mozzarella et parmesan.',79,'pasta'],
  ['pizza-mediterranee','Méditerranée','Olives, poivrons, feta, tomates fraîches et origan.',72,'salad'],
  ['pizza-pepperoni','Pepperoni Lovers','Pepperoni doré, mozzarella et sauce tomate maison.',74,'pizza'],
 ],
 'sandwiches'=>[
  ['sandwich-thon-croquant','Thon Croquant','Thon citronné, concombre, tomate, laitue et olives.',45,'sandwich'],
  ['club-poulet','Club Poulet','Poulet grillé, œuf, tomate, laitue et sauce légère.',58,'sandwich'],
  ['sandwich-feta','Feta & Légumes','Feta, aubergine grillée, poivron et roquette.',48,'salad'],
  ['philly-steak','Philly Steak Z','Bœuf sauté, poivrons, oignons et cheddar fondant.',64,'family'],
 ],
 'paninis'=>[
  ['panini-pesto-tomate','Pesto & Tomate','Mozzarella, tomates confites, pesto basilic et roquette.',42,'sandwich'],
  ['panini-beef-cheddar','Bœuf Cheddar','Bœuf grillé, cheddar, oignons doux et sauce poivrée.',49,'burger'],
  ['panini-dinde-epinards','Dinde & Épinards','Dinde fumée, jeunes pousses, mozzarella et crème légère.',56,'sandwich'],
  ['panini-vegetarien','Végé Mozza','Courgette grillée, mozzarella, pesto et légumes croquants.',41,'salad'],
 ],
 'wraps'=>[
  ['wrap-caesar','Wrap Caesar','Poulet grillé, parmesan, salade croquante et sauce Caesar.',54,'salad'],
  ['wrap-boeuf-herbes','Bœuf Chimichurri','Bœuf grillé, légumes frais et sauce verte aux herbes.',61,'family'],
  ['wrap-thon','Wrap Thon','Thon au citron, maïs doux, salade et sauce yaourt.',48,'sandwich'],
  ['wrap-falafel','Falafel Épicé','Falafels dorés, houmous, chou rouge et sauce tahini.',45,'salad'],
 ],
 'shawarma-kebab'=>[
  ['shawarma-mixte','Shawarma Mixte','Poulet et bœuf marinés, crudités, pickles et sauce blanche.',62,'family'],
  ['shawarma-ail','Shawarma Ail','Poulet tendre, pommes de terre, ail doux et persil.',55,'wrap'],
  ['shawarma-piquant','Shawarma Piquant','Bœuf épicé, salade fraîche, tomate et sauce harissa douce.',58,'wrap'],
  ['pita-falafel','Pita Falafel','Falafels maison, concombre, menthe et tahini citronné.',42,'salad'],
 ],
 'fried-chicken'=>[
  ['bucket-10','Bucket 10 pièces','Dix morceaux croustillants, trois sauces et frites à partager.',139,'chicken'],
  ['pilons-4','Pilons Dorés ×4','Quatre pilons marinés, panure maison et dip au choix.',62,'chicken'],
  ['sandwich-crispy','Crispy Chicken Sandwich','Filet pané, salade, pickles et sauce poivrée.',58,'sandwich'],
  ['burger-spicy-crispy','Spicy Crispy Z','Poulet croustillant, cheddar, salade et mayo pimentée.',61,'chicken'],
 ],
 'wings-tenders'=>[
  ['wings-citron-poivre','Wings Citron-Poivre','Huit ailes grillées, citron frais et poivre concassé.',59,'wings'],
  ['wings-coreennes','Wings Sticky Seoul','Ailes laquées, sésame grillé et pointe de gingembre.',63,'wings'],
  ['tenders-5','Tenders ×5','Cinq filets croustillants et deux sauces maison.',59,'chicken'],
  ['share-crispy','Crispy à partager','Tenders, wings et frites dorées pour deux.',89,'wings'],
 ],
 'nuggets-crispy'=>[
  ['chicken-strips','Chicken Strips ×4','Aiguillettes panées minute, tendres à cœur.',45,'chicken'],
  ['bites-pimentees','Bouchées Hot & Crispy','Morceaux de poulet croustillants, épices douces et dip frais.',46,'wings'],
  ['bucket-croustillant','Bucket à partager','Nuggets, popcorn chicken et trois sauces généreuses.',94,'chicken'],
  ['tenders-cornflakes','Tenders Cornflakes','Filets enrobés de céréales croustillantes et sauce ranch.',52,'chicken'],
 ],
 'pasta'=>[
  ['penne-pesto','Penne Pesto','Pesto basilic, tomates cerises et copeaux de parmesan.',56,'pasta'],
  ['pasta-truffe','Crème & Truffe','Pâtes fraîches, champignons, parmesan et crème parfumée.',69,'pasta'],
  ['mac-cheese','Mac & Cheese Z','Pâtes fondantes, cheddar, mozzarella et chapelure dorée.',54,'pasta'],
  ['lasagne-boeuf','Lasagnes Bolognaise','Bœuf mijoté, tomate, béchamel légère et fromage gratiné.',66,'pasta'],
 ],
 'salads-bowls'=>[
  ['bowl-thon','Bowl Thon & Avocat','Riz, thon citronné, avocat, edamame et crudités.',58,'bowl'],
  ['bowl-falafel','Bowl Falafel','Quinoa, falafels, houmous, chou rouge et herbes fraîches.',54,'bowl'],
  ['salade-caesar','Salade Caesar Z','Poulet grillé, parmesan, croûtons et sauce Caesar.',59,'salad'],
  ['bowl-quinoa-feta','Quinoa Méditerranée','Quinoa, feta, concombre, tomate, olives et menthe.',57,'salad'],
 ],
 'fries-loaded'=>[
  ['fries-truffe','Frites Parmesan-Truffe','Frites dorées, parmesan râpé et touche de truffe.',39,'fries'],
  ['sweet-potato','Patate Douce Crispy','Bâtonnets de patate douce, épices et sauce yaourt.',32,'fries'],
  ['loaded-chicken','Loaded Chicken Fries','Frites, poulet croustillant, cheddar et sauce ranch.',54,'fries'],
  ['fries-spicy-cheese','Cheese Fries Épicées','Frites, cheddar fondant, jalapeños et ciboulette.',48,'fries'],
 ],
 'tex-mex'=>[
  ['nachos-boeuf','Nachos Beef','Tortilla chips, bœuf épicé, cheddar et pico de gallo.',56,'snack'],
  ['quesadilla-boeuf','Quesadilla Bœuf','Tortilla dorée, bœuf grillé, poivrons et cheddar.',55,'taco'],
  ['jalapeno-poppers','Jalapeño Poppers ×6','Piments doux farcis au fromage, panés et dorés.',39,'snack'],
  ['mini-tacos','Mini Tacos ×3','Trois bouchées croustillantes, poulet, salsa et cheddar.',44,'taco'],
 ],
 'sides'=>[
  ['cheddar-bites','Cheddar Bites ×6','Bouchées au cheddar fondant et panure légère.',34,'snack'],
  ['mais-grille','Maïs Grillé','Épi de maïs, beurre doux, paprika et citron vert.',24,'fries'],
  ['side-salad','Petite Salade Fraîche','Laitue croquante, tomate, concombre et vinaigrette maison.',22,'salad'],
  ['guacamole-chips','Guacamole & Chips','Guacamole frais, citron vert et tortilla chips.',29,'snack'],
 ],
 'family-meals'=>[
  ['family-tacos','Taco Family Box','Quatre tacos personnalisés, frites et quatre boissons.',249,'taco'],
  ['family-burgers','Burger Party ×4','Quatre burgers Z, frites généreuses et sauces à partager.',249,'family'],
  ['family-wings','Wings Family','Vingt wings, grande portion de frites et quatre dips.',179,'wings'],
  ['weekend-feast','Grand Festin Z','Burgers, tacos, frites et douceurs pour toute la tablée.',299,'family'],
 ],
 'kids'=>[
  ['kids-crispy','Mini Crispy','Petit filet croustillant, frites et boisson.',39,'chicken'],
  ['kids-pizza','Mini Pizza Fromage','Mini pizza tomate-mozzarella, frites et boisson.',42,'pizza'],
  ['kids-pasta','Mini Penne','Penne sauce tomate douce et fromage râpé.',39,'pasta'],
  ['kids-wrap','Mini Wrap Poulet','Poulet grillé, fromage doux, salade et jus.',39,'wrap'],
 ],
 'combos'=>[
  ['combo-smash','Menu Smash','Smash burger, frites croustillantes et boisson fraîche.',86,'burger'],
  ['combo-taco-duo','Duo Tacos','Deux tacos M, deux frites et deux boissons.',139,'taco'],
  ['combo-chicken','Menu Crispy Chicken','Burger poulet, frites épicées et boisson au choix.',79,'chicken'],
  ['combo-veggie','Menu Green','Wrap végétarien, petite salade et citronnade maison.',74,'salad'],
 ],
 'desserts'=>[
  ['tiramisu-cafe','Tiramisu Café','Crème mascarpone légère, café et cacao généreux.',36,'dessert'],
  ['fondant-chocolat','Fondant Chocolat','Cœur coulant au chocolat noir, servi encore tiède.',34,'dessert'],
  ['crepe-banane','Crêpe Choco-Banane','Crêpe fine, chocolat fondant et banane fraîche.',32,'dessert'],
  ['briouate-amande','Briouates Amande-Miel','Feuilletés dorés, amandes, fleur d’oranger et miel.',29,'snack'],
  ['pastilla-lait','Pastilla au Lait','Feuilles croustillantes, crème parfumée et amandes.',34,'dessert'],
  ['chebakia-miel','Chebakia au Miel','Pâtisserie marocaine au sésame et miel parfumé.',24,'dessert'],
  ['sellou-z','Sellou façon Z','Amandes grillées, sésame et cannelle en douceur.',26,'dessert'],
  ['corne-gazelle','Cornes de Gazelle ×3','Pâte fine, amande, fleur d’oranger et sucre glace.',28,'dessert'],
  ['msemen-amlou','Msemen Miel & Amlou','Msemen feuilleté, amlou aux amandes et miel.',29,'snack'],
  ['tiramisu-speculoos','Tiramisu Spéculoos','Crème mascarpone, café doux et éclats de spéculoos.',38,'dessert'],
  ['cookies-double-choco','Cookies Double Choco ×2','Cookies moelleux, chocolat noir et chocolat au lait.',25,'dessert'],
  ['cinnamon-roll','Roulé Cannelle','Brioche moelleuse, cannelle et glaçage léger.',29,'dessert'],
  ['flan-caramel','Flan Caramel','Flan vanillé soyeux et caramel fait maison.',26,'dessert'],
  ['salade-fruits','Salade de Fruits Frais','Fruits de saison, menthe et jus d’orange frais.',27,'salad'],
  ['churros-choco','Churros & Chocolat','Bâtonnets dorés, sucre cannelle et sauce chocolat.',31,'dessert'],
  ['gateau-pistache','Roulé Pistache','Génoise légère, crème pistache et éclats croquants.',37,'dessert'],
 ],
 'ice-cream'=>[
  ['sundae-pistache','Sundae Pistache','Glace pistache, éclats de pistache et coulis chocolat.',36,'dessert'],
  ['gaufre-glace','Gaufre & Glace','Gaufre chaude, glace vanille et fruits rouges.',39,'dessert'],
  ['cone-vanille','Cornet Vanille','Deux boules vanille, cornet croustillant et chocolat.',27,'dessert'],
  ['affogato','Affogato Z','Espresso chaud versé sur une glace vanille onctueuse.',29,'coffee'],
  ['sundae-fraise','Sundae Fraise','Glace vanille, fraises, coulis et éclats croustillants.',34,'dessert'],
  ['glace-familiale','Coupe à partager','Quatre boules, trois parfums et toppings au choix.',59,'dessert'],
  ['cookie-dough-glace','Cookie Dough','Glace vanille, pâte à cookie et pépites de chocolat.',36,'dessert'],
 ],
 'milkshakes'=>[
  ['shake-fraise','Milkshake Fraise','Fraises, glace vanille et lait frais bien frappé.',36,'drink'],
  ['shake-pistache','Milkshake Pistache','Pistache onctueuse, glace et éclats croquants.',42,'drink'],
  ['shake-speculoos','Milkshake Spéculoos','Biscuit spéculoos, caramel et crème glacée.',42,'dessert'],
  ['shake-banoffee','Milkshake Banoffee','Banane, caramel doux, lait frais et vanille.',39,'drink'],
  ['shake-cookie','Milkshake Cookie','Cookie chocolat, glace vanille et chantilly légère.',42,'dessert'],
  ['shake-fraise-cheesecake','Milkshake Cheesecake','Fraise, biscuit et crème cheesecake bien fraîche.',44,'dessert'],
  ['shake-dattes','Milkshake Dattes-Amande','Dattes moelleuses, lait frais et amandes grillées.',39,'drink'],
 ],
 'smoothies'=>[
  ['smoothie-green','Green Glow','Kiwi, épinards doux, ananas et pomme verte.',36,'drink'],
  ['smoothie-fraise-banane','Fraise Banane','Fraises, banane et yaourt doux mixés à la minute.',34,'drink'],
  ['smoothie-tropical-coco','Tropical Coco','Mangue, ananas, coco et citron vert.',38,'drink'],
  ['smoothie-orange-gingembre','Orange Gingembre','Orange pressée, carotte et pointe de gingembre.',33,'drink'],
 ],
 'soft-drinks'=>[
  ['the-glace-peche','Thé Glacé Pêche','Thé noir infusé, pêche et glaçons.',20,'drink'],
  ['eau-petillante','Eau Pétillante 50 cl','Eau pétillante bien fraîche.',12,'drink'],
  ['limonade-passion','Limonade Passion','Citron, fruit de la passion et eau pétillante.',25,'drink'],
  ['cola-zero','Cola Zéro 33 cl','Cola sans sucres, servi bien frais.',15,'drink'],
 ],
 'juices'=>[
  ['jus-carotte-orange','Carotte Orange','Orange fraîche, carotte et citron pressés ensemble.',27,'drink'],
  ['jus-green','Jus Green','Pomme, concombre, citron et menthe fraîche.',29,'salad'],
  ['jus-mangue-orange','Mangue Orange','Mangue mûre, orange pressée et citron vert.',32,'drink'],
  ['jus-citron-menthe','Citron Menthe','Citron pressé, menthe fraîche et eau glacée.',24,'drink'],
 ],
 'hot-drinks'=>[
  ['cafe-latte','Café Latte','Espresso doux, lait chaud et mousse fine.',22,'coffee'],
  ['cappuccino','Cappuccino','Espresso, lait velouté et cacao léger.',22,'coffee'],
  ['chocolat-chaud','Chocolat Chaud','Chocolat onctueux, lait frais et copeaux noirs.',26,'coffee'],
  ['infusion-menthe','Infusion Menthe','Menthe fraîche, thé vert et miel en option.',18,'coffee'],
  ['mocha-z','Mocha Z','Espresso, chocolat noir et lait mousseux.',26,'coffee'],
  ['chai-epice','Chai Épicé','Thé noir, cannelle, cardamome et lait chaud.',24,'coffee'],
 ],
 'seasonal'=>[
  ['tacos-saison','Tacos du Marché','Poulet rôti, légumes de saison et sauce aux herbes.',69,'taco'],
  ['pizza-recolte','Pizza Récolte','Courge rôtie, feta, roquette et graines toastées.',73,'pizza'],
  ['smoothie-hiver','Smoothie Soleil','Agrumes, pomme, miel et gingembre frais.',35,'drink'],
  ['brownie-saison','Brownie du Moment','Brownie chocolat, fruits de saison et crème légère.',36,'dessert'],
 ],
 'offers'=>[
  ['deal-kids','Petit Menu Z','Mini burger, frites, jus et une douceur du jour.',49,'burger'],
  ['deal-triple','Trio Smash','Trois smash burgers, grande frite et trois boissons.',189,'burger'],
  ['deal-crispy','Duo Crispy','Deux burgers croustillants, frites et boissons.',149,'chicken'],
  ['deal-family','Soirée en Famille','Deux burgers, deux tacos, frites et quatre boissons.',239,'family'],
 ],
];

foreach ($categories as &$category) {
    foreach ($additions[$category['slug']] ?? [] as $product) {
        $category['products'][] = $make(...$product);
    }
}
unset($category);

foreach ([
 ['name'=>'Pâtisseries marocaines','slug'=>'moroccan-pastries','description'=>'Petites douceurs marocaines, amandes, miel et fleur d’oranger.','products'=>[
  ['kaab-ghazal','Kaab el Ghazal ×3','Cornes de gazelle aux amandes, fleur d’oranger et sucre glace.',28,'dessert'],
  ['jawhara-amande','Jawhara Amande','Feuilletage croustillant, crème au lait et amandes grillées.',34,'dessert'],
  ['briouates-amandes','Briouates aux Amandes ×4','Bouchées dorées aux amandes, miel et sésame.',32,'snack'],
  ['ghriba-amande','Ghriba Amande ×3','Petits biscuits fondants aux amandes et zeste de citron.',24,'dessert'],
 ]],
 ['name'=>'Crêpes & gaufres','slug'=>'crepes-waffles','description'=>'Crêpes fines et gaufres dorées, garnies minute.','products'=>[
  ['crepe-sucre-citron','Crêpe Sucre-Citron','Crêpe fine, sucre glace et citron frais.',24,'dessert'],
  ['crepe-caramel-banane','Crêpe Caramel-Banane','Banane fraîche, caramel au beurre salé et amandes.',34,'dessert'],
  ['gaufre-fruits-rouges','Gaufre Fruits Rouges','Gaufre croustillante, fruits rouges et crème vanille.',37,'dessert'],
  ['gaufre-choco','Gaufre Choco-Noisette','Gaufre chaude, chocolat noisette et noisettes grillées.',35,'dessert'],
 ]],
 ['name'=>'Petit-déjeuner & brunch','slug'=>'breakfast-brunch','description'=>'Un brunch gourmand, du salé au sucré, à toute heure.','products'=>[
  ['brunch-msemen-amlou','Brunch Msemen & Amlou','Msemen chaud, amlou, olives, fromage frais et thé.',54,'family'],
  ['brunch-oeufs','Brunch Œufs & Toast','Œufs brouillés, avocat, pain grillé et petite salade.',59,'sandwich'],
  ['brunch-granola','Granola Fruits Frais','Yaourt doux, granola croustillant, miel et fruits.',42,'salad'],
  ['brunch-sandwich','Breakfast Sandwich','Œuf, fromage, tomate et dinde dans un pain toasté.',49,'sandwich'],
 ]],
] as $newCategory) {
    $newCategory['products'] = array_map(static fn(array $product): array => $make(...$product), $newCategory['products']);
    $categories[] = $newCategory;
}

return $categories;
