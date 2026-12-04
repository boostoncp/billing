<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/Core/bootstrap.php';

use App\Controllers\Admin\AuthController;
use App\Controllers\Admin\DashboardController;
use App\Core\Router;

$router = new Router();

// Public Client Area placeholder (Phase 4)
$router->get('/', static function (): void {
    echo '<!doctype html><html><body style="font-family:system-ui,sans-serif;padding:48px;text-align:center;">'
        . '<h1>Booston Billing</h1>'
        . '<p>Client Portal is coming in Phase 4.</p>'
        . '<p><a href="' . e(admin_url()) . '">Go to Admin Area</a></p>'
        . '</body></html>';
});

// Admin Auth & Dashboard (Phase 1)
$router->get('/admin/login', [AuthController::class, 'showLogin']);
$router->post('/admin/login', [AuthController::class, 'login']);
$router->post('/admin/logout', [AuthController::class, 'logout']);
$router->get('/admin', [DashboardController::class, 'index']);

$uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
if ($scriptDir !== '' && $scriptDir !== '/' && str_starts_with($uriPath, $scriptDir)) {
    $uriPath = substr($uriPath, strlen($scriptDir)) ?: '/';
}
// Normalize when accessed via root rewrite
$baseSubdir = preg_replace('#/public$#', '', $scriptDir) ?? '';
if ($baseSubdir !== '' && $baseSubdir !== '/' && str_starts_with($uriPath, $baseSubdir)) {
    $uriPath = substr($uriPath, strlen($baseSubdir)) ?: '/';
}

$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $uriPath);
