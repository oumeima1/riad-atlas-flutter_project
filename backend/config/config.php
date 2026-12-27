<?php
declare(strict_types=1);

$envFile = dirname(__DIR__) . '/.env';
if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) continue;
        [$key, $value] = explode('=', $line, 2);
        if (getenv(trim($key)) === false) putenv(trim($key) . '=' . trim(trim($value), "\"'"));
    }
}
$env = static fn(string $key, ?string $fallback = null): ?string => getenv($key) !== false ? getenv($key) : $fallback;
return [
    'app_env' => $env('APP_ENV', 'local'),
    'app_debug' => filter_var($env('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOL),
    'cors_allowed_origins' => array_values(array_filter(array_map('trim', explode(',', $env('CORS_ALLOWED_ORIGINS', '') ?? '')))),
    'db_host' => $env('DB_HOST'), 'db_port' => $env('DB_PORT', '3306'),
    'db_database' => $env('DB_DATABASE'), 'db_username' => $env('DB_USERNAME'), 'db_password' => $env('DB_PASSWORD'),
    'token_ttl_hours' => (int)$env('TOKEN_TTL_HOURS', '720'),
    'rate_limit_window_seconds' => (int)$env('RATE_LIMIT_WINDOW_SECONDS', '60'),
    'rate_limit_max_attempts' => (int)$env('RATE_LIMIT_MAX_ATTEMPTS', '10'),
];
