<?php
declare(strict_types=1);

/**
 * Application bootstrapper for Booston Billing.
 */

require_once __DIR__ . '/Helpers.php';

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $file = base_path('app/' . str_replace('\\', '/', $relative) . '.php');
    if (is_file($file)) {
        require_once $file;
    }
});

if (!function_exists('add_hook')) {
    function add_hook(string $hookName, int $priority, callable $callback): void
    {
        \App\Core\HookEngine::register($hookName, $priority, $callback);
    }
}

$configFile = base_path('config/config.php');
$lockFile   = base_path('storage/install.lock');

if (!is_file($configFile) || !is_file($lockFile)) {
    if (!defined('BOOSTON_INSTALLING')) {
        $installUrl = app_url('install/');
        header('Location: ' . $installUrl);
        exit;
    }
    return;
}

$config = require $configFile;

if (!defined('APP_KEY')) {
    define('APP_KEY', (string) ($config['app']['key'] ?? ''));
}
if (!defined('APP_URL')) {
    define('APP_URL', (string) ($config['app']['url'] ?? ''));
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('BOOSTONSESSID');
    session_start();
}

\App\Core\Cache::init($config['redis'] ?? [], base_path('storage/cache'));
\App\Core\Database::connect($config['db'] ?? []);
\App\Core\SchemaSync::ensure();

$charset = \App\Core\Settings::get('charset', 'UTF-8');
if ($charset !== '') {
    @ini_set('default_charset', $charset);
}
if (\App\Core\Settings::get('display_errors', '0') === '1') {
    @ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    @ini_set('display_errors', '0');
}

if (isset($_GET['aff']) && ctype_digit((string) $_GET['aff']) && (int) $_GET['aff'] > 0 && \App\Core\Settings::get('affiliate_enabled', '1') === '1' && !headers_sent()) {
    $cookieDays = max(1, (int) \App\Core\Settings::get('affiliate_cookie_days', '90'));
    setcookie('bb_aff', (string) ((int) $_GET['aff']), [
        'expires'  => time() + ($cookieDays * 86400),
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

if (\App\Core\Settings::get('whmcs_bridge_enabled', '1') !== '0') {
    \App\Core\WhmcsBridge::boot();
}
\App\Core\HookEngine::loadAll();
