<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/Core/bootstrap.php';

use App\Controllers\Admin\AuthController;
use App\Controllers\Admin\BillingController;
use App\Controllers\Admin\ClientsController;
use App\Controllers\Admin\DashboardController;
use App\Controllers\Admin\OrdersController;
use App\Controllers\Admin\SearchController;
use App\Controllers\Admin\ServicesController;
use App\Controllers\Admin\SetupController;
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

// Phase 2: Clients, Services, Orders, Billing, Setup, Search
$router->get('/admin/clients', [ClientsController::class, 'index']);
$router->get('/admin/clients/add', [ClientsController::class, 'showAdd']);
$router->post('/admin/clients/add', [ClientsController::class, 'store']);
$router->get('/admin/clients/{id}', [ClientsController::class, 'show']);
$router->post('/admin/clients/{id}/profile', [ClientsController::class, 'updateProfile']);
$router->post('/admin/clients/{id}/notes', [ClientsController::class, 'updateNotes']);
$router->post('/admin/clients/{id}/contacts', [ClientsController::class, 'addContact']);

$router->get('/admin/services', [ServicesController::class, 'index']);
$router->get('/admin/services/{id}', [ServicesController::class, 'show']);
$router->post('/admin/services/{id}/module', [ServicesController::class, 'moduleCommand']);

$router->get('/admin/orders', [OrdersController::class, 'index']);
$router->get('/admin/orders/add', [OrdersController::class, 'showAdd']);
$router->post('/admin/orders/add', [OrdersController::class, 'store']);
$router->get('/admin/orders/{id}', [OrdersController::class, 'show']);
$router->post('/admin/orders/{id}/status', [OrdersController::class, 'updateStatus']);

$router->get('/admin/billing/invoices', [BillingController::class, 'invoices']);
$router->get('/admin/billing/invoices/new', [BillingController::class, 'showNewInvoice']);
$router->post('/admin/billing/invoices/new', [BillingController::class, 'storeInvoice']);
$router->get('/admin/billing/invoices/{id}', [BillingController::class, 'showInvoice']);
$router->post('/admin/billing/invoices/{id}/payment', [BillingController::class, 'addPayment']);
$router->get('/admin/billing/transactions', [BillingController::class, 'transactions']);

$router->get('/admin/setup', [SetupController::class, 'index']);
$router->get('/admin/setup/general', [SetupController::class, 'general']);
$router->post('/admin/setup/general', [SetupController::class, 'saveGeneral']);
$router->get('/admin/setup/products', [SetupController::class, 'products']);
$router->post('/admin/setup/products/group', [SetupController::class, 'storeProductGroup']);
$router->post('/admin/setup/products/create', [SetupController::class, 'storeProduct']);
$router->get('/admin/setup/servers', [SetupController::class, 'servers']);
$router->post('/admin/setup/servers', [SetupController::class, 'storeServer']);
$router->get('/admin/setup/gateways', [SetupController::class, 'gateways']);
$router->post('/admin/setup/gateways/toggle', [SetupController::class, 'toggleGateway']);

$router->get('/admin/search', [SearchController::class, 'index']);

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
