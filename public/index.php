<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/Core/bootstrap.php';

use App\Controllers\Admin\AuthController;
use App\Controllers\Admin\BillingController;
use App\Controllers\Admin\ClientsController;
use App\Controllers\Admin\DashboardController;
use App\Controllers\Admin\ExtrasController;
use App\Controllers\Admin\MigratorController;
use App\Controllers\Admin\OrdersController;
use App\Controllers\Admin\ReportsController;
use App\Controllers\Admin\SearchController;
use App\Controllers\Admin\SecurityCatalogController;
use App\Controllers\Admin\ServicesController;
use App\Controllers\Admin\SetupController;
use App\Controllers\Admin\SupportController;
use App\Controllers\Admin\UtilitiesController;
use App\Controllers\Api\ApiController;
use App\Controllers\Client\ClientAuthController;
use App\Controllers\Client\ClientPortalController;
use App\Controllers\Client\GatewayController;
use App\Controllers\Client\OrderCartController;
use App\Core\Router;

$router = new Router();

// Phase 4: Public Storefront, Client Portal, Order Cart & Gateways
$router->get('/', [ClientPortalController::class, 'home']);
$router->get('/login', [ClientAuthController::class, 'showLogin']);
$router->post('/login', [ClientAuthController::class, 'login']);
$router->get('/2fa', [ClientAuthController::class, 'show2fa']);
$router->post('/2fa', [ClientAuthController::class, 'verify2fa']);
$router->get('/password/reset', [ClientAuthController::class, 'showForgot']);
$router->post('/password/reset', [ClientAuthController::class, 'sendResetLink']);
$router->get('/password/reset/{token}', [ClientAuthController::class, 'showResetForm']);
$router->post('/password/reset/{token}', [ClientAuthController::class, 'resetPassword']);
$router->get('/register', [ClientAuthController::class, 'showRegister']);
$router->post('/register', [ClientAuthController::class, 'register']);
$router->get('/verify-email/{token}', [ClientAuthController::class, 'verifyEmail']);
$router->post('/verify-email/resend', [ClientAuthController::class, 'resendVerification']);
$router->post('/logout', [ClientAuthController::class, 'logout']);

$router->get('/client', [ClientPortalController::class, 'dashboard']);
$router->get('/client/services', [ClientPortalController::class, 'services']);
$router->get('/client/services/{id}', [ClientPortalController::class, 'showService']);
$router->post('/client/services/{id}/action', [ClientPortalController::class, 'serviceModuleAction']);
$router->post('/client/services/{id}/upgrade', [ClientPortalController::class, 'upgradeService']);
$router->post('/client/services/{id}/upgrade-options', [ClientPortalController::class, 'upgradeConfigOptions']);
$router->post('/client/services/{id}/order-addon', [ClientPortalController::class, 'orderServiceAddon']);
$router->post('/client/services/{id}/cancel', [ClientPortalController::class, 'requestCancellation']);
$router->get('/client/domains', [ClientPortalController::class, 'domains']);
$router->post('/client/domains/bulk', [ClientPortalController::class, 'bulkDomains']);
$router->get('/client/domains/{id}', [ClientPortalController::class, 'showDomain']);
$router->post('/client/domains/{id}', [ClientPortalController::class, 'updateDomain']);
$router->get('/client/invoices', [ClientPortalController::class, 'invoices']);
$router->get('/client/invoices/{id}', [ClientPortalController::class, 'showInvoice']);
$router->post('/client/invoices/{id}/apply-credit', [ClientPortalController::class, 'applyCredit']);
$router->get('/client/invoices/{id}/print', [ClientPortalController::class, 'printInvoice']);
$router->get('/client/add-funds', [ClientPortalController::class, 'addFunds']);
$router->post('/client/add-funds', [ClientPortalController::class, 'addFunds']);
$router->get('/client/quotes', [ClientPortalController::class, 'quotes']);
$router->get('/client/quotes/{id}/print', [ClientPortalController::class, 'printQuote']);
$router->post('/client/quotes/{id}/accept', [ClientPortalController::class, 'acceptQuote']);
$router->get('/client/transactions', [ClientPortalController::class, 'transactions']);
$router->get('/client/affiliates', [ClientPortalController::class, 'affiliates']);
$router->post('/client/affiliates', [ClientPortalController::class, 'affiliates']);
$router->get('/client/tickets', [ClientPortalController::class, 'tickets']);
$router->get('/client/tickets/open', [ClientPortalController::class, 'showOpenTicket']);
$router->post('/client/tickets/open', [ClientPortalController::class, 'storeTicket']);
$router->get('/client/tickets/{id}', [ClientPortalController::class, 'showTicket']);
$router->post('/client/tickets/{id}/reply', [ClientPortalController::class, 'replyTicket']);
$router->get('/client/profile', [ClientPortalController::class, 'profile']);
$router->post('/client/profile', [ClientPortalController::class, 'updateProfile']);
$router->get('/client/contacts', [ClientPortalController::class, 'contacts']);
$router->post('/client/contacts', [ClientPortalController::class, 'contacts']);
$router->get('/client/security', [ClientPortalController::class, 'security']);
$router->post('/client/security', [ClientPortalController::class, 'security']);
$router->get('/client/emails', [ClientPortalController::class, 'emails']);

$router->get('/announcements', [ClientPortalController::class, 'announcements']);
$router->get('/kb', [ClientPortalController::class, 'knowledgebase']);
$router->get('/knowledgebase', [ClientPortalController::class, 'knowledgebase']);
$router->get('/network-issues', [ClientPortalController::class, 'networkIssues']);
$router->get('/downloads', [ClientPortalController::class, 'downloads']);
$router->get('/downloads/{id}', [ClientPortalController::class, 'downloadFile']);

$router->get('/currency/{code}', [OrderCartController::class, 'switchCurrency']);
$router->get('/cart', [OrderCartController::class, 'index']);
$router->get('/cart/domains', [OrderCartController::class, 'domains']);
$router->post('/cart/domains/checkout', [OrderCartController::class, 'checkoutDomain']);
$router->get('/cart/domain-check', [OrderCartController::class, 'checkDomain']);
$router->get('/cart/promo-check', [OrderCartController::class, 'checkPromo']);
$router->get('/cart/configure/{id}', [OrderCartController::class, 'configure']);
$router->post('/cart/checkout', [OrderCartController::class, 'checkout']);
$router->get('/cart/view', [OrderCartController::class, 'viewCart']);
$router->post('/cart/add', [OrderCartController::class, 'addToCart']);
$router->post('/cart/update-years', [OrderCartController::class, 'updateCartYears']);
$router->post('/cart/remove/{idx}', [OrderCartController::class, 'removeFromCart']);
$router->post('/cart/empty', [OrderCartController::class, 'emptyCart']);
$router->post('/cart/view/checkout', [OrderCartController::class, 'checkoutCart']);

$router->post('/gateway/pay/{id}', [GatewayController::class, 'pay']);
$router->post('/gateway/callback/{gateway}', [GatewayController::class, 'callback']);
$router->get('/gateway/callback/{gateway}', [GatewayController::class, 'callback']);
$router->post('/modules/gateways/callback/{file}', [GatewayController::class, 'whmcsCallback']);
$router->get('/modules/gateways/callback/{file}', [GatewayController::class, 'whmcsCallback']);
$router->get('/viewinvoice.php', static function (): void {
    $id = (int) ($_GET['id'] ?? 0);
    redirect(app_url($id > 0 ? "client/invoices/{$id}" : 'client/invoices'));
});

// Admin Auth & Dashboard (Phase 1)
$router->get('/admin/login', [AuthController::class, 'showLogin']);
$router->post('/admin/login', [AuthController::class, 'login']);
$router->get('/admin/2fa', [AuthController::class, 'show2fa']);
$router->post('/admin/2fa', [AuthController::class, 'verify2fa']);
$router->post('/admin/logout', [AuthController::class, 'logout']);
$router->get('/admin', [DashboardController::class, 'index']);

// Phase 2: Clients, Services, Orders, Billing, Setup, Search
$router->get('/admin/clients', [ClientsController::class, 'index']);
$router->post('/admin/clients/bulk', [ClientsController::class, 'bulkAction']);
$router->post('/admin/clients/bulk-message', [ClientsController::class, 'bulkMessage']);
$router->get('/admin/clients/add', [ClientsController::class, 'showAdd']);
$router->post('/admin/clients/add', [ClientsController::class, 'store']);
$router->get('/admin/clients/{id}', [ClientsController::class, 'show']);
$router->post('/admin/clients/{id}/profile', [ClientsController::class, 'updateProfile']);
$router->post('/admin/clients/{id}/notes', [ClientsController::class, 'updateNotes']);
$router->post('/admin/clients/{id}/contacts', [ClientsController::class, 'addContact']);
$router->post('/admin/clients/{id}/action', [ClientsController::class, 'quickAction']);

$router->get('/admin/services', [ServicesController::class, 'index']);
$router->post('/admin/services/bulk', [ServicesController::class, 'bulkAction']);
$router->get('/admin/services/{id}', [ServicesController::class, 'show']);
$router->post('/admin/services/{id}/update', [ServicesController::class, 'update']);
$router->post('/admin/services/{id}/module', [ServicesController::class, 'moduleCommand']);

$router->get('/admin/orders', [OrdersController::class, 'index']);
$router->post('/admin/orders/bulk', [OrdersController::class, 'bulkAction']);
$router->get('/admin/orders/add', [OrdersController::class, 'showAdd']);
$router->post('/admin/orders/add', [OrdersController::class, 'store']);
$router->get('/admin/orders/{id}', [OrdersController::class, 'show']);
$router->post('/admin/orders/{id}/status', [OrdersController::class, 'updateStatus']);

$router->get('/admin/billing/invoices', [BillingController::class, 'invoices']);
$router->post('/admin/billing/invoices/bulk', [BillingController::class, 'bulkInvoices']);
$router->get('/admin/billing/invoices/new', [BillingController::class, 'showNewInvoice']);
$router->post('/admin/billing/invoices/new', [BillingController::class, 'storeInvoice']);
$router->get('/admin/billing/invoices/{id}', [BillingController::class, 'showInvoice']);
$router->get('/admin/billing/invoices/{id}/print', [BillingController::class, 'printInvoice']);
$router->post('/admin/billing/invoices/{id}/payment', [BillingController::class, 'addPayment']);
$router->post('/admin/billing/invoices/{id}/update', [BillingController::class, 'updateInvoice']);
$router->get('/admin/billing/transactions', [BillingController::class, 'transactions']);
$router->post('/admin/billing/transactions', [BillingController::class, 'transactions']);

$router->get('/admin/setup', [SetupController::class, 'index']);
$router->get('/admin/setup/general', [SetupController::class, 'general']);
$router->post('/admin/setup/general', [SetupController::class, 'saveGeneral']);
$router->get('/admin/setup/menus', [SetupController::class, 'menus']);
$router->post('/admin/setup/menus', [SetupController::class, 'saveMenus']);
$router->get('/admin/setup/mail', [SetupController::class, 'mail']);
$router->post('/admin/setup/mail', [SetupController::class, 'saveMail']);
$router->post('/admin/setup/mail/test', [SetupController::class, 'sendTestMail']);
$router->get('/admin/setup/products', [SetupController::class, 'products']);
$router->post('/admin/setup/products/group', [SetupController::class, 'storeProductGroup']);
$router->post('/admin/setup/products/group/{id}', [SetupController::class, 'updateProductGroup']);
$router->post('/admin/setup/products/group/{id}/delete', [SetupController::class, 'deleteProductGroup']);
$router->post('/admin/setup/products/create', [SetupController::class, 'storeProduct']);
$router->post('/admin/setup/products/duplicate', [SetupController::class, 'duplicateProduct']);
$router->get('/admin/setup/products/remote-packages', [SetupController::class, 'remotePackages']);
$router->get('/admin/setup/products/{id}', [SetupController::class, 'editProduct']);
$router->post('/admin/setup/products/{id}', [SetupController::class, 'updateProduct']);
$router->post('/admin/setup/products/{id}/delete', [SetupController::class, 'deleteProduct']);
$router->get('/admin/setup/servers', [SetupController::class, 'servers']);
$router->post('/admin/setup/servers', [SetupController::class, 'storeServer']);
$router->post('/admin/setup/servers/groups', [SetupController::class, 'saveServerGroup']);
$router->post('/admin/setup/servers/groups/{id}/delete', [SetupController::class, 'deleteServerGroup']);
$router->post('/admin/setup/servers/test-draft', [SetupController::class, 'testDraftServer']);
$router->post('/admin/setup/servers/{id}/update', [SetupController::class, 'updateServer']);
$router->post('/admin/setup/servers/{id}/test', [SetupController::class, 'testServer']);
$router->post('/admin/setup/servers/{id}/refresh-stats', [SetupController::class, 'refreshServerStats']);
$router->get('/admin/setup/servers/{id}/sync', [SetupController::class, 'syncServer']);
$router->post('/admin/setup/servers/{id}/sync', [SetupController::class, 'runSyncServer']);
$router->get('/admin/setup/servers/{id}/sso', [SetupController::class, 'ssoServer']);
$router->post('/admin/setup/servers/{id}/delete', [SetupController::class, 'deleteServer']);
$router->get('/admin/setup/gateways', [SetupController::class, 'gateways']);
$router->post('/admin/setup/gateways/toggle', [SetupController::class, 'toggleGateway']);
$router->post('/admin/setup/gateways/config', [SetupController::class, 'saveGatewayConfig']);
$router->get('/admin/setup/registrars', [SetupController::class, 'registrars']);
$router->post('/admin/setup/registrars/config', [SetupController::class, 'saveRegistrarConfig']);
$router->post('/admin/setup/registrars/test', [SetupController::class, 'testRegistrarConfig']);

$router->get('/admin/search', [SearchController::class, 'index']);

// Phase 3: Support, Reports, Utilities, Logs, Admins, Account
$router->get('/admin/support', [SupportController::class, 'overview']);
$router->get('/admin/support/tickets', [SupportController::class, 'tickets']);
$router->post('/admin/support/tickets/bulk', [SupportController::class, 'bulkTickets']);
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
$router->get('/cron', [UtilitiesController::class, 'webCron']);
$router->get('/admin/utilities/activity-log', [UtilitiesController::class, 'activityLog']);
$router->post('/admin/utilities/activity-log', [UtilitiesController::class, 'activityLog']);
$router->get('/admin/utilities/email-log', [UtilitiesController::class, 'emailLog']);
$router->post('/admin/utilities/email-log', [UtilitiesController::class, 'emailLog']);
$router->get('/admin/utilities/todolist', [UtilitiesController::class, 'todolist']);
$router->post('/admin/utilities/todolist', [UtilitiesController::class, 'storeTodo']);
$router->post('/admin/utilities/todolist/{id}/complete', [UtilitiesController::class, 'completeTodo']);
$router->get('/admin/utilities/whois', [UtilitiesController::class, 'whois']);
$router->get('/admin/utilities/database', [UtilitiesController::class, 'databaseStatus']);
$router->post('/admin/utilities/database/backup', [UtilitiesController::class, 'downloadDatabaseBackup']);
$router->post('/admin/utilities/database/backup-settings', [UtilitiesController::class, 'saveDatabaseBackupSettings']);
$router->post('/admin/utilities/database/snapshot', [UtilitiesController::class, 'createDatabaseSnapshot']);
$router->get('/admin/utilities/database/download', [UtilitiesController::class, 'downloadSavedBackup']);
$router->post('/admin/utilities/database/delete', [UtilitiesController::class, 'deleteSavedBackup']);
$router->get('/admin/utilities/update', [UtilitiesController::class, 'updater']);
$router->post('/admin/utilities/update', [UtilitiesController::class, 'updater']);

$router->get('/admin/setup/admins', [UtilitiesController::class, 'admins']);
$router->post('/admin/setup/admins', [UtilitiesController::class, 'storeAdmin']);
$router->get('/admin/my-account', [UtilitiesController::class, 'myAccount']);
$router->post('/admin/my-account', [UtilitiesController::class, 'updateMyAccount']);

// Complete Zero-404 WHMCS-Parity Routes (Clients, Billing, Utilities, Setup)
$router->get('/admin/users', [ExtrasController::class, 'users']);
$router->post('/admin/users', [ExtrasController::class, 'users']);
$router->get('/admin/addons/services', [ExtrasController::class, 'serviceAddons']);
$router->post('/admin/addons/services', [ExtrasController::class, 'serviceAddons']);
$router->get('/admin/domains', [ExtrasController::class, 'domains']);
$router->post('/admin/domains', [ExtrasController::class, 'domains']);
$router->get('/admin/cancellations', [ExtrasController::class, 'cancellations']);
$router->post('/admin/cancellations', [ExtrasController::class, 'cancellations']);
$router->get('/admin/affiliates', [ExtrasController::class, 'affiliates']);
$router->post('/admin/affiliates', [ExtrasController::class, 'affiliates']);
$router->get('/admin/billing/billable-items', [ExtrasController::class, 'billableItems']);
$router->post('/admin/billing/billable-items', [ExtrasController::class, 'billableItems']);
$router->get('/admin/billing/quotes', [ExtrasController::class, 'quotes']);
$router->post('/admin/billing/quotes', [ExtrasController::class, 'quotes']);
$router->get('/admin/billing/quotes/new', [ExtrasController::class, 'showNewQuote']);
$router->post('/admin/billing/quotes/new', [ExtrasController::class, 'storeQuote']);
$router->get('/admin/billing/quotes/{id}', [ExtrasController::class, 'editQuote']);
$router->post('/admin/billing/quotes/{id}', [ExtrasController::class, 'updateQuote']);
$router->get('/admin/billing/disputes', [ExtrasController::class, 'disputes']);
$router->post('/admin/billing/disputes', [ExtrasController::class, 'disputes']);
$router->get('/admin/billing/gateway-log', [ExtrasController::class, 'gatewayLog']);
$router->post('/admin/billing/gateway-log', [ExtrasController::class, 'gatewayLog']);

$router->get('/admin/utilities/module-queue', [ExtrasController::class, 'moduleQueue']);
$router->post('/admin/utilities/module-queue', [ExtrasController::class, 'moduleQueue']);
$router->get('/admin/utilities/tld-sync', [ExtrasController::class, 'tldSync']);
$router->post('/admin/utilities/tld-sync', [ExtrasController::class, 'tldSync']);
$router->get('/admin/utilities/email-campaigns', [ExtrasController::class, 'emailCampaigns']);
$router->post('/admin/utilities/email-campaigns', [ExtrasController::class, 'emailCampaigns']);
$router->get('/admin/utilities/calendar', [ExtrasController::class, 'calendar']);
$router->post('/admin/utilities/calendar', [ExtrasController::class, 'calendar']);
$router->get('/admin/utilities/cleanup', [ExtrasController::class, 'cleanup']);
$router->post('/admin/utilities/cleanup', [ExtrasController::class, 'cleanup']);
$router->get('/admin/utilities/phpinfo', [ExtrasController::class, 'phpInfo']);
$router->get('/admin/utilities/whmcs-migrator', [MigratorController::class, 'index']);
$router->post('/admin/utilities/whmcs-migrator', [MigratorController::class, 'run']);
$router->post('/admin/utilities/whmcs-migrator/test', [MigratorController::class, 'testAndScan']);
$router->post('/admin/utilities/whmcs-migrator/clients-preview', [MigratorController::class, 'previewClients']);
$router->post('/admin/utilities/whmcs-migrator/batch', [MigratorController::class, 'runBatch']);

$router->get('/admin/addons', [ExtrasController::class, 'addons']);
$router->post('/admin/addons/toggle', [ExtrasController::class, 'toggleAddon']);
$router->post('/admin/addons/config', [ExtrasController::class, 'saveAddonConfig']);
$router->get('/admin/addons/{slug}', [ExtrasController::class, 'addonPage']);
$router->post('/admin/addons/{slug}', [ExtrasController::class, 'addonPage']);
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
$router->get('/admin/setup/email-signatures', [ExtrasController::class, 'emailSignatures']);
$router->post('/admin/setup/email-signatures', [ExtrasController::class, 'emailSignatures']);
$router->get('/admin/setup/departments', [ExtrasController::class, 'departments']);
$router->post('/admin/setup/departments', [ExtrasController::class, 'departments']);
$router->get('/admin/setup/spam-control', [ExtrasController::class, 'spamControl']);
$router->post('/admin/setup/spam-control', [ExtrasController::class, 'spamControl']);
$router->get('/admin/setup/client-groups', [ExtrasController::class, 'clientGroups']);
$router->post('/admin/setup/client-groups', [ExtrasController::class, 'clientGroups']);
$router->get('/admin/setup/custom-fields', [ExtrasController::class, 'customClientFields']);
$router->post('/admin/setup/custom-fields', [ExtrasController::class, 'customClientFields']);
$router->get('/admin/setup/escalation-rules', [ExtrasController::class, 'escalationRules']);
$router->post('/admin/setup/escalation-rules', [ExtrasController::class, 'escalationRules']);

// Phase 6: External REST API v1, 2FA, Security, Domain Pricing, Config Options & Addons
$router->post('/api/v1', [ApiController::class, 'handle']);
$router->post('/admin/my-account/2fa', [SecurityCatalogController::class, 'toggle2fa']);
$router->get('/admin/setup/api-credentials', [SecurityCatalogController::class, 'apiCredentials']);
$router->post('/admin/setup/api-credentials', [SecurityCatalogController::class, 'createApiCredential']);
$router->post('/admin/setup/api-credentials/{id}/revoke', [SecurityCatalogController::class, 'revokeApiCredential']);
$router->get('/admin/setup/security', [SecurityCatalogController::class, 'security']);
$router->post('/admin/setup/security/ban-ip', [SecurityCatalogController::class, 'addBannedIp']);
$router->post('/admin/setup/security/ban-email', [SecurityCatalogController::class, 'addBannedEmail']);
$router->get('/admin/setup/domain-pricing', [SecurityCatalogController::class, 'domainPricing']);
$router->post('/admin/setup/domain-pricing', [SecurityCatalogController::class, 'domainPricing']);
$router->get('/admin/setup/configurable-options', [SecurityCatalogController::class, 'configurableOptions']);
$router->post('/admin/setup/configurable-options', [SecurityCatalogController::class, 'configurableOptions']);
$router->get('/admin/setup/product-addons', [SecurityCatalogController::class, 'productAddons']);
$router->post('/admin/setup/product-addons', [SecurityCatalogController::class, 'productAddons']);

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
