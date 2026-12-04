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

        if (
            Settings::get('maintenance_mode', '0') === '1'
            && !str_starts_with($path, '/admin')
            && !str_starts_with($path, '/api/')
            && !str_starts_with($path, '/gateway/callback/')
            && !str_starts_with($path, '/modules/gateways/callback/')
            && !Auth::checkAdmin()
        ) {
            $redir = trim(Settings::get('maintenance_redirect_url', ''));
            if ($redir !== '' && filter_var($redir, FILTER_VALIDATE_URL)) {
                redirect($redir, 302);
            }
            http_response_code(503);
            header('Retry-After: 1800');
            $co = e(Settings::get('company_name', 'Booston Billing'));
            $msg = nl2br(e(Settings::get('maintenance_message', 'We are currently performing scheduled maintenance. Please check back shortly.')));
            echo "<!doctype html><html lang=\"en\"><head><meta charset=\"utf-8\"><meta name=\"viewport\" content=\"width=device-width,initial-scale=1\"><title>Maintenance — {$co}</title>"
                . "<style>body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#0f172a;color:#f8fafc;font-family:Inter,system-ui,sans-serif;padding:24px}"
                . ".box{max-width:520px;background:#1e293b;border:1px solid #334155;border-radius:10px;padding:32px;text-align:center}h1{margin:0 0 12px;font-size:20px}p{margin:0;color:#cbd5e1;font-size:14px;line-height:1.6}</style>"
                . "</head><body><div class=\"box\"><h1>{$co} — Scheduled Maintenance</h1><p>{$msg}</p></div></body></html>";
            exit;
        }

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
