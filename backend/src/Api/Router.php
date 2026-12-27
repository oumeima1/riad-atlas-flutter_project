<?php
declare(strict_types=1);
namespace Riad\Api;
final class Router {
    private array $routes = [];
    public function add(string $method, string $path, callable $handler): void { $this->routes[] = [$method, $path, $handler]; }
    public function dispatch(): never {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        foreach ($this->routes as [$verb, $template, $handler]) {
            $pattern = preg_replace_callback('/\{([a-zA-Z][a-zA-Z0-9_]*)\}/', static fn($m) => '(?P<' . $m[1] . '>[^/]+)', $template);
            if ($verb !== $method || !preg_match('#^' . $pattern . '$#', $path, $matches)) continue;
            $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
            $result = $handler($params);
            if (is_array($result)) Response::json($result);
            Response::json(['data' => $result]);
        }
        throw new HttpException(404, 'not_found', 'Route not found.');
    }
}
