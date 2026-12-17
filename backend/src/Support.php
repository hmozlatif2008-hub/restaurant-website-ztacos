<?php
declare(strict_types=1);
namespace ZTacos;

final class Support
{
    public static function loadEnv(string $path): void
    {
        if (!is_file($path)) return;
        foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) continue;
            [$key, $value] = explode('=', $line, 2);
            $key = trim($key); $value = trim(trim($value), "\"'");
            if (!array_key_exists($key, $_ENV)) $_ENV[$key] = $value;
        }
    }
    public static function env(string $key, ?string $fallback = null): ?string { return $_ENV[$key] ?? getenv($key) ?: $fallback; }
    public static function json(array $data, int $status = 200): never
    {
        http_response_code($status); header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR); exit;
    }
    public static function body(): array
    {
        $input = file_get_contents('php://input');
        if (!$input) return [];
        $decoded = json_decode($input, true);
        if (!is_array($decoded)) self::json(['error' => 'Format JSON invalide.'], 400);
        return $decoded;
    }
    public static function securityHeaders(): void
    {
        header('X-Content-Type-Options: nosniff'); header('X-Frame-Options: DENY'); header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    }
}
