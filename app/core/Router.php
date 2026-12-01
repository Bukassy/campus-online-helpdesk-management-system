<?php
declare(strict_types=1);

/**
 * A small front controller. Every request reaches public/index.php and is
 * matched here, which is why the document root is public/ and nothing else
 * in the project is reachable by URL.
 *
 * Patterns use {id} for a numeric segment and {code} for a tracking code.
 */
final class Router
{
    private array $routes = ['GET' => [], 'POST' => []];

    public function get(string $pattern, array $handler): void
    {
        $this->routes['GET'][$pattern] = $handler;
    }

    public function post(string $pattern, array $handler): void
    {
        $this->routes['POST'][$pattern] = $handler;
    }

    public function dispatch(): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $method = $method === 'HEAD' ? 'GET' : $method;

        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        if (BASE_PATH !== '' && str_starts_with($path, BASE_PATH)) {
            $path = substr($path, strlen(BASE_PATH));
        }
        $path = '/' . trim((string) $path, '/');

        foreach ($this->routes[$method] ?? [] as $pattern => $handler) {
            $regex = '#^' . preg_replace(
                ['/\{id\}/', '/\{code\}/'],
                ['(\d+)', '([A-Za-z0-9\-]+)'],
                $pattern
            ) . '$#';

            if (preg_match($regex, $path, $m)) {
                [$class, $action] = $handler;
                (new $class())->{$action}(...array_slice($m, 1));
                return;
            }
        }

        http_response_code(404);
        (new Controller())->render('errors/404', [], 'Page not found');
    }
}
