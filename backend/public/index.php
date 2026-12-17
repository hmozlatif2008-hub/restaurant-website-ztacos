<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/Support.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/Auth.php';
require_once __DIR__ . '/../src/Api.php';

use ZTacos\Api;
use ZTacos\Support;

Support::loadEnv(dirname(__DIR__, 2) . '/.env');
Support::securityHeaders();
if (PHP_SAPI !== 'cli') session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'use_strict_mode' => true, 'cookie_secure' => Support::env('SESSION_SECURE', 'false') === 'true']);
try {
    (new Api())->dispatch();
} catch (Throwable $error) {
    $id = bin2hex(random_bytes(5));
    error_log("[$id] " . $error->__toString());
    $response=['error' => 'Une erreur est survenue.', 'reference' => $id];
    if (Support::env('APP_ENV','production') === 'local') $response['detail']=$error->getMessage();
    Support::json($response, 500);
}
