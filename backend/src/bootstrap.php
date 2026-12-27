<?php
declare(strict_types=1);

use Riad\Api\HttpException;
use Riad\Api\Response;

if (PHP_VERSION_ID < 80100) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo '{"error":{"code":"runtime_unsupported","message":"PHP 8.1 or newer is required."}}';
    exit;
}

spl_autoload_register(static function (string $class): void {
    $prefix = 'Riad\\';
    if (!str_starts_with($class, $prefix)) return;
    $file = __DIR__ . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) require $file;
});

$config = require dirname(__DIR__) . '/config/config.php';
date_default_timezone_set('UTC');
set_exception_handler(static function (Throwable $error) use ($config): void {
    if ($error instanceof HttpException) {
        Response::json(['error' => ['code' => $error->errorCode, 'message' => $error->getMessage()]], $error->status);
    }
    error_log((string)$error);
    $message = $config['app_debug'] ? $error->getMessage() : 'An unexpected server error occurred.';
    Response::json(['error' => ['code' => 'server_error', 'message' => $message]], 500);
});

header('Content-Type: application/json; charset=utf-8');
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
$allowed = $config['cors_allowed_origins'];
if ($origin !== '' && in_array($origin, $allowed, true)) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Vary: Origin');
    header('Access-Control-Allow-Headers: Authorization, Content-Type');
    header('Access-Control-Allow-Methods: GET, POST, PATCH, DELETE, OPTIONS');
}
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') { http_response_code(204); exit; }

$db = Riad\Config\Database::connect($config);
