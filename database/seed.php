<?php
declare(strict_types=1);
require_once __DIR__.'/../backend/src/Support.php'; require_once __DIR__.'/../backend/src/Database.php';
use ZTacos\Database; use ZTacos\Support;
Support::loadEnv(dirname(__DIR__).'/.env');
$added=Database::syncCatalog();
fwrite(STDOUT,"Catalogue synchronisé : {$added} nouveaux produits ajoutés.\n");
