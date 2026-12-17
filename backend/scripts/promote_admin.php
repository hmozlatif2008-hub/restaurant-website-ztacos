<?php
declare(strict_types=1);
require_once __DIR__.'/../src/Support.php'; require_once __DIR__.'/../src/Database.php';
use ZTacos\Database; use ZTacos\Support;
Support::loadEnv(dirname(__DIR__,2).'/.env');
$email=strtolower(trim($argv[1]??''));if(!filter_var($email,FILTER_VALIDATE_EMAIL)){fwrite(STDERR,"Usage: php backend/scripts/promote_admin.php email@domain.ma\n");exit(2);}
$db=Database::connection();$q=$db->prepare("UPDATE users SET role='admin' WHERE email=?");$q->execute([$email]);if(!$q->rowCount()){fwrite(STDERR,"Compte introuvable. Inscrivez-vous d’abord depuis le site.\n");exit(1);}fwrite(STDOUT,"Droits administrateur accordés à $email. Déconnectez-vous puis reconnectez-vous.\n");
