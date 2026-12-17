<?php
declare(strict_types=1);
namespace ZTacos;

final class Auth
{
    public static function user(): ?array { return isset($_SESSION['user']) ? $_SESSION['user'] : null; }
    public static function requireUser(): array { $user=self::user(); if (!$user) Support::json(['error'=>'Connexion requise.'],401); return $user; }
    public static function requireAdmin(): array { $user=self::requireUser(); if ($user['role']!=='admin') Support::json(['error'=>'Accès administrateur refusé.'],403); return $user; }
    public static function csrf(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf']=bin2hex(random_bytes(24)); return $_SESSION['csrf']; }
    public static function checkCsrf(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET')==='GET') return;
        $expected=$_SESSION['csrf'] ?? ''; $provided=$_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!$expected || !$provided || !hash_equals($expected,$provided)) Support::json(['error'=>'Jeton de sécurité invalide. Actualisez la page.'],419);
    }
}
