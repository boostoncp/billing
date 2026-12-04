<?php
declare(strict_types=1);

/**
 * Global helper functions for Booston Billing.
 */

if (!function_exists('e')) {
    function e(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('base_path')) {
    function base_path(string $path = ''): string
    {
        $root = dirname(__DIR__, 2);
        return $path === '' ? $root : $root . DIRECTORY_SEPARATOR . ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path), DIRECTORY_SEPARATOR);
    }
}

if (!function_exists('app_url')) {
    function app_url(string $path = ''): string
    {
        $base = defined('APP_URL') ? rtrim((string) APP_URL, '/') : '';
        if ($base === '' && isset($_SERVER['HTTP_HOST'])) {
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
            $scriptDir = preg_replace('#/(public|install|admin)$#', '', $scriptDir) ?? '';
            $base = $scheme . '://' . $_SERVER['HTTP_HOST'] . $scriptDir;
        }
        $cleanPath = ltrim($path, '/');
        return $cleanPath === '' ? $base : $base . '/' . $cleanPath;
    }
}

if (!function_exists('admin_url')) {
    function admin_url(string $path = ''): string
    {
        $clean = ltrim($path, '/');
        return app_url($clean === '' ? 'admin' : 'admin/' . $clean);
    }
}

if (!function_exists('redirect')) {
    function redirect(string $url, int $status = 302): never
    {
        header('Location: ' . $url, true, $status);
        exit;
    }
}

if (!function_exists('json_response')) {
    function json_response(array $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}

if (!function_exists('flash')) {
    function flash(string $key, ?string $message = null): ?string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return null;
        }
        if ($message !== null) {
            $_SESSION['_flash'][$key] = $message;
            return null;
        }
        if (!isset($_SESSION['_flash'][$key])) {
            return null;
        }
        $val = (string) $_SESSION['_flash'][$key];
        unset($_SESSION['_flash'][$key]);
        return $val;
    }
}

if (!function_exists('format_currency')) {
    function format_currency(float|int|string $amount, string $prefix = '$', string $suffix = ' USD'): string
    {
        $num = (float) $amount;
        $neg = $num < 0 ? '-' : '';
        return $neg . $prefix . number_format(abs($num), 2, '.', ',') . $suffix;
    }
}

if (!function_exists('client_ip')) {
    function client_ip(): string
    {
        return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    }
}

if (!function_exists('view')) {
    function view(string $template, array $data = []): void
    {
        $file = base_path('templates/' . ltrim($template, '/') . '.php');
        if (!is_file($file)) {
            throw new RuntimeException('Template not found: ' . $template);
        }
        extract($data, EXTR_SKIP);
        require $file;
    }
}
