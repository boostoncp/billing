<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/Core/bootstrap.php';

use App\Controllers\Admin\AuthController;
use App\Controllers\Admin\BillingController;
use App\Controllers\Admin\ClientsController;
use App\Controllers\Admin\DashboardController;
use App\Controllers\Admin\ExtrasController;
use App\Controllers\Admin\OrdersController;
use App\Controllers\Admin\ReportsController;
use App\Controllers\Admin\SearchController;
use App\Controllers\Admin\ServicesController;
use App\Controllers\Admin\SetupController;
use App\Controllers\Admin\SupportController;
use App\Controllers\Admin\UtilitiesController;
use App\Core\Router;

$router = new Router();

// Public Client Area placeholder (Phase 4)
$router->get('/', static function (): void {
    echo '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>Booston Billing</title>'
        . '<link rel="icon" type="image/svg+xml" href="' . e(app_url('public/assets/img/brand/icon.svg')) . '">'
        . '</head><body style="font-family:system-ui,sans-serif;padding:48px;text-align:center;background:#f4f6fa;">'
        . '<img src="' . e(app_url('public/assets/img/brand/logo-stacked.svg')) . '" alt="BoostonBilling" height="96" style="margin-bottom:16px;">'
        . '<p style="color:#475569;">Client Portal is coming in Phase 4.</p>'
        . '<p><a href="' . e(admin_url()) . '" style="display:inline-block;padding:10px 20px;background:#1858a8;color:#fff;text-decoration:none;border-radius:6px;font-weight:500;">Go to Admin Area</a></p>'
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
$router->post('/admin/clients/{id}/action', [ClientsController::class, 'quickAction']);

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
$router->post('/admin/billing/invoices/{id}/update', [BillingController::class, 'updateInvoice']);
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

// Phase 3: Support, Reports, Utilities, Logs, Admins, Account
$router->get('/admin/support', [SupportController::class, 'overview']);
$router->get('/admin/support/tickets', [SupportController::class, 'tickets']);
$router->get('/admin/support/tickets/open', [SupportController::class, 'showOpen']);
$router->post('/admin/support/tickets/open', [SupportController::class, 'storeTicket']);
$router->get('/admin/support/tickets/{id}', [SupportController::class, 'showTicket']);
$router->post('/admin/support/tickets/{id}/reply', [SupportController::class, 'replyTicket']);
$router->post('/admin/support/tickets/{id}/note', [SupportController::class, 'addNote']);
$router->post('/admin/support/tickets/{id}/options', [SupportController::class, 'updateOptions']);
$router->get('/admin/support/predefined-replies', [SupportController::class, 'predefinedReplies']);
$router->post('/admin/support/predefined-replies', [SupportController::class, 'storePredefinedReply']);
$router->get('/admin/support/announcements', [SupportController::class, 'announcements']);
$router->post('/admin/support/announcements', [SupportController::class, 'storeAnnouncement']);
$router->get('/admin/support/network-issues', [SupportController::class, 'networkIssues']);
$router->post('/admin/support/network-issues', [SupportController::class, 'storeNetworkIssue']);
$router->get('/admin/support/kb', [SupportController::class, 'kb']);
$router->post('/admin/support/kb/category', [SupportController::class, 'storeKbCategory']);
$router->post('/admin/support/kb/article', [SupportController::class, 'storeKbArticle']);
$router->get('/admin/support/downloads', [SupportController::class, 'downloads']);
$router->post('/admin/support/downloads', [SupportController::class, 'storeDownload']);

$router->get('/admin/reports', [ReportsController::class, 'index']);

$router->get('/admin/utilities/automation', [UtilitiesController::class, 'automation']);
$router->post('/admin/utilities/automation/run', [UtilitiesController::class, 'runCronNow']);
$router->post('/admin/utilities/automation/settings', [UtilitiesController::class, 'saveAutomationSettings']);
$router->get('/admin/utilities/activity-log', [UtilitiesController::class, 'activityLog']);
$router->get('/admin/utilities/email-log', [UtilitiesController::class, 'emailLog']);
$router->get('/admin/utilities/todolist', [UtilitiesController::class, 'todolist']);
$router->post('/admin/utilities/todolist', [UtilitiesController::class, 'storeTodo']);
$router->post('/admin/utilities/todolist/{id}/complete', [UtilitiesController::class, 'completeTodo']);
$router->get('/admin/utilities/whois', [UtilitiesController::class, 'whois']);
$router->get('/admin/utilities/database', [UtilitiesController::class, 'databaseStatus']);

$router->get('/admin/setup/admins', [UtilitiesController::class, 'admins']);
$router->post('/admin/setup/admins', [UtilitiesController::class, 'storeAdmin']);
$router->get('/admin/my-account', [UtilitiesController::class, 'myAccount']);
$router->post('/admin/my-account', [UtilitiesController::class, 'updateMyAccount']);

// Complete Zero-404 WHMCS-Parity Routes (Clients, Billing, Utilities, Setup)
$router->get('/admin/users', [ExtrasController::class, 'users']);
$router->get('/admin/addons/services', [ExtrasController::class, 'serviceAddons']);
$router->get('/admin/domains', [ExtrasController::class, 'domains']);
$router->get('/admin/cancellations', [ExtrasController::class, 'cancellations']);
$router->get('/admin/affiliates', [ExtrasController::class, 'affiliates']);
$router->get('/admin/billing/billable-items', [ExtrasController::class, 'billableItems']);
$router->get('/admin/billing/quotes', [ExtrasController::class, 'quotes']);
$router->get('/admin/billing/quotes/new', [ExtrasController::class, 'showNewQuote']);
$router->post('/admin/billing/quotes/new', [ExtrasController::class, 'storeQuote']);
$router->get('/admin/billing/disputes', [ExtrasController::class, 'disputes']);
$router->get('/admin/billing/gateway-log', [ExtrasController::class, 'gatewayLog']);

$router->get('/admin/utilities/module-queue', [ExtrasController::class, 'moduleQueue']);
$router->get('/admin/utilities/tld-sync', [ExtrasController::class, 'tldSync']);
$router->get('/admin/utilities/email-campaigns', [ExtrasController::class, 'emailCampaigns']);
$router->post('/admin/utilities/email-campaigns', [ExtrasController::class, 'emailCampaigns']);
$router->get('/admin/utilities/calendar', [ExtrasController::class, 'calendar']);
$router->get('/admin/utilities/cleanup', [ExtrasController::class, 'cleanup']);
$router->post('/admin/utilities/cleanup', [ExtrasController::class, 'cleanup']);
$router->get('/admin/utilities/phpinfo', [ExtrasController::class, 'phpInfo']);

$router->get('/admin/addons', [ExtrasController::class, 'addons']);
$router->get('/admin/setup/addons', [ExtrasController::class, 'addons']);
$router->get('/admin/setup/apps', [ExtrasController::class, 'apps']);
$router->get('/admin/setup/health', [ExtrasController::class, 'health']);
$router->get('/admin/setup/promotions', [ExtrasController::class, 'promotions']);
$router->post('/admin/setup/promotions', [ExtrasController::class, 'promotions']);
$router->get('/admin/setup/currencies', [ExtrasController::class, 'currencies']);
$router->post('/admin/setup/currencies', [ExtrasController::class, 'currencies']);
$router->get('/admin/setup/tax', [ExtrasController::class, 'tax']);
$router->post('/admin/setup/tax', [ExtrasController::class, 'tax']);
$router->get('/admin/setup/email-templates', [ExtrasController::class, 'emailTemplates']);
$router->post('/admin/setup/email-templates', [ExtrasController::class, 'emailTemplates']);
$router->get('/admin/setup/departments', [ExtrasController::class, 'departments']);
$router->post('/admin/setup/departments', [ExtrasController::class, 'departments']);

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
