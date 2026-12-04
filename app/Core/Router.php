<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Lightweight regex-capable HTTP router.
 */
final class Router
{
    /** @var array<int, array{method: string, pattern: string, handler: callable|array}> */
    private array $routes = [];

    public function get(string $path, callable|array $handler): void
    {
        $this->add('GET', $path, $handler);
    }

    public function post(string $path, callable|array $handler): void
    {
        $this->add('POST', $path, $handler);
    }

    public function add(string $method, string $path, callable|array $handler): void
    {
        $normalized = '/' . trim($path, '/');
        $regex = preg_replace('#\{([a-zA-Z0-9_]+)\}#', '(?P<$1>[^/]+)', $normalized);
        $this->routes[] = [
            'method'  => strtoupper($method),
            'pattern' => '#^' . $regex . '$#',
            'handler' => $handler,
        ];
    }

    public function dispatch(string $method, string $uriPath): void
    {
        $method = strtoupper($method);
        $path = '/' . trim($uriPath, '/');

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }
            if (preg_match($route['pattern'], $path, $matches)) {
                $params = [];
                foreach ($matches as $k => $v) {
                    if (is_string($k)) {
                        $params[$k] = $v;
                    }
                }
                if ($method === 'POST' && !str_starts_with($path, '/api/') && !str_starts_with($path, '/gateway/callback/') && !str_starts_with($path, '/modules/gateways/callback/')) {
                    Csrf::verifyRequest();
                }
                $handler = $route['handler'];
                if (is_array($handler)) {
                    [$class, $action] = $handler;
                    $instance = new $class();
                    $instance->$action($params);
                    return;
                }
                $handler($params);
                return;
            }
        }

        http_response_code(404);
        echo '404 — Page Not Found';
    }
}
