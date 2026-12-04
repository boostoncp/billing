<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Cache;
use App\Core\Crypto;
use App\Core\Database;
use App\Core\Settings;
use App\Core\Theme;
use App\Services\GatewayConfig;
use App\Services\MailerService;
use App\Services\ModuleLoader;

final class SetupController
{
    public function index(): void
    {
        $admin = Auth::requireAdmin();

        $settingsItems = [
            ['title' => 'General Settings', 'cat' => 'System', 'url' => admin_url('setup/general'), 'desc' => 'Company name, system URL, email, and default theme.'],
            ['title' => 'Mail & SMTP Settings', 'cat' => 'System', 'url' => admin_url('setup/mail'), 'desc' => 'Configure PHP mail or SMTP TLS/SSL credentials and test delivery.'],
            ['title' => 'Products/Services', 'cat' => 'Products & Services', 'url' => admin_url('setup/products'), 'desc' => 'Create and manage product groups, plans, and pricing.'],
            ['title' => 'Configurable Options', 'cat' => 'Products & Services', 'url' => admin_url('setup/configurable-options'), 'desc' => 'Extra RAM, disk, IP, and custom product add-on choices.'],
            ['title' => 'Product Addons', 'cat' => 'Products & Services', 'url' => admin_url('setup/product-addons'), 'desc' => 'Standalone recurring or one-time service addons.'],
            ['title' => 'Domain Pricing', 'cat' => 'Products & Services', 'url' => admin_url('setup/domain-pricing'), 'desc' => 'Configure TLD registration, transfer, and renewal prices.'],
            ['title' => 'Promotions & Coupons', 'cat' => 'Products & Services', 'url' => admin_url('setup/promotions'), 'desc' => 'Create discount coupon codes and setup waivers.'],
            ['title' => 'Servers', 'cat' => 'Products & Services', 'url' => admin_url('setup/servers'), 'desc' => 'Configure BoostonCP, cPanel, DirectAdmin, and Virtualizor nodes.'],
            ['title' => 'Payment Gateways', 'cat' => 'System', 'url' => admin_url('setup/gateways'), 'desc' => 'Activate Bank Transfer, bKash, Nagad, SSLCommerz, Stripe.'],
            ['title' => 'Automation Settings', 'cat' => 'System', 'url' => admin_url('utilities/automation'), 'desc' => 'Configure daily cron billing, suspensions, and reminders.'],
            ['title' => 'Currencies', 'cat' => 'System', 'url' => admin_url('setup/currencies'), 'desc' => 'Manage supported currencies and exchange rates.'],
            ['title' => 'Tax Configuration', 'cat' => 'System', 'url' => admin_url('setup/tax'), 'desc' => 'Configure VAT/GST and regional tax rules.'],
            ['title' => 'Email Templates', 'cat' => 'System', 'url' => admin_url('setup/email-templates'), 'desc' => 'Customize automated client emails.'],
            ['title' => 'Support Departments', 'cat' => 'Support', 'url' => admin_url('setup/departments'), 'desc' => 'Manage ticket routing departments.'],
            ['title' => 'Administrator Users', 'cat' => 'User Management', 'url' => admin_url('setup/admins'), 'desc' => 'Manage staff accounts and access levels.'],
            ['title' => 'API Credentials', 'cat' => 'API & Security', 'url' => admin_url('setup/api-credentials'), 'desc' => 'Generate and revoke External REST API v1 keys.'],
            ['title' => 'Security & Banned IPs', 'cat' => 'API & Security', 'url' => admin_url('setup/security'), 'desc' => 'Manage banned IPs, email domains, and staff roles.'],
            ['title' => 'Two-Factor Authentication', 'cat' => 'API & Security', 'url' => admin_url('my-account'), 'desc' => 'Enable TOTP 2FA on your administrator account.'],
            ['title' => 'Addon Modules', 'cat' => 'Apps & Integrations', 'url' => admin_url('addons'), 'desc' => 'Activate and configure addon modules.'],
            ['title' => 'Apps & Integrations', 'cat' => 'Apps & Integrations', 'url' => admin_url('setup/apps'), 'desc' => 'View native BoostonCP, Redis, and gateway integrations.'],
            ['title' => '1-Click WHMCS Migrator', 'cat' => 'System', 'url' => admin_url('utilities/whmcs-migrator'), 'desc' => 'Import clients, products, services, and invoices from WHMCS.'],
            ['title' => 'System Health', 'cat' => 'API & Security', 'url' => admin_url('setup/health'), 'desc' => 'Check PHP, database, Redis cache, and cron status.'],
        ];

        view('admin/setup/index', [
            'pageTitle'     => 'System Settings',
            'admin'         => $admin,
            'companyName'   => Settings::get('company_name', 'Booston Billing'),
            'version'       => Settings::get('version', '1.0.0'),
            'cacheDriver'   => Cache::driver(),
            'settingsItems' => $settingsItems,
        ]);
    }

    public function general(): void
    {
        $admin = Auth::requireAdmin();
        view('admin/setup/general', [
            'pageTitle'      => 'General Settings',
            'admin'          => $admin,
            'companyName'    => Settings::get('company_name', 'Booston Billing'),
            'version'        => Settings::get('version', '1.0.0'),
            'cacheDriver'    => Cache::driver(),
            'settings'       => Settings::all(),
            'frontendThemes' => Theme::listAvailable('frontend') ?: ['default'],
            'clientThemes'   => Theme::listAvailable('client') ?: ['booston-default'],
            'orderForms'     => Theme::listAvailable('orderform') ?: ['standard_cart'],
            'success'        => flash('success'),
        ]);
    }

    public function saveGeneral(): void
    {
        Auth::requireAdmin();
        $keys = ['company_name', 'system_url', 'system_email', 'default_theme', 'frontend_theme', 'client_theme', 'orderform_template'];
        foreach ($keys as $k) {
            if (isset($_POST[$k])) {
                Settings::set($k, trim((string) $_POST[$k]));
            }
        }
        flash('success', 'General settings & modular themes saved.');
        redirect(admin_url('setup/general'));
    }

    public function mail(): void
    {
        $admin = Auth::requireAdmin();
        view('admin/setup/mail', [
            'pageTitle'   => 'Mail & SMTP Settings',
            'admin'       => $admin,
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'version'     => Settings::get('version', '1.0.0'),
            'cacheDriver' => Cache::driver(),
            'settings'    => Settings::all(),
            'success'     => flash('success'),
            'error'       => flash('error'),
        ]);
    }

    public function saveMail(): void
    {
        Auth::requireAdmin();
        $keys = ['mail_driver', 'smtp_host', 'smtp_port', 'smtp_encryption', 'smtp_username', 'smtp_from_name', 'smtp_from_email'];
        foreach ($keys as $k) {
            if (isset($_POST[$k])) {
                Settings::set($k, trim((string) $_POST[$k]));
            }
        }
        $smtpPass = (string) ($_POST['smtp_password'] ?? '');
        if ($smtpPass !== '') {
            $enc = (defined('APP_KEY') && APP_KEY !== '') ? Crypto::encrypt($smtpPass, APP_KEY) : $smtpPass;
            Settings::set('smtp_password_enc', $enc);
        }
        flash('success', 'Mail & SMTP settings saved.');
        redirect(admin_url('setup/mail'));
    }

    public function sendTestMail(): void
    {
        Auth::requireAdmin();
        $to = trim((string) ($_POST['test_email'] ?? ''));
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            flash('error', 'Please enter a valid recipient email address.');
            redirect(admin_url('setup/mail'));
        }
        $driver = Settings::get('mail_driver', 'mail');
        $ok = MailerService::send(
            null,
            $to,
            'Booston Billing Test Email (' . strtoupper($driver) . ')',
            '<p>This is a test email from <strong>' . e(Settings::get('company_name', 'Booston Billing')) . '</strong>.</p><p>Mail driver: <code>' . e($driver) . '</code><br>Sent at: ' . date('Y-m-d H:i:s') . '</p>'
        );
        if ($ok) {
            flash('success', "Test email sent successfully to {$to}.");
        } else {
            flash('error', 'Test email failed: ' . (MailerService::lastError() ?: 'Unknown delivery error.'));
        }
        redirect(admin_url('setup/mail'));
    }

    public function products(): void
    {
        $admin = Auth::requireAdmin();
        $groups = Database::fetchAll('SELECT * FROM product_groups ORDER BY sort_order ASC, id ASC');
        $products = Database::fetchAll(
            'SELECT p.*, pg.name AS group_name, pp.monthly, pp.annually
             FROM products p
             LEFT JOIN product_groups pg ON pg.id = p.group_id
             LEFT JOIN product_pricing pp ON pp.product_id = p.id AND pp.currency_id = 1
             ORDER BY p.group_id ASC, p.sort_order ASC, p.id DESC'
        );

        view('admin/setup/products', [
            'pageTitle'     => 'Products / Services',
            'admin'         => $admin,
            'companyName'   => Settings::get('company_name', 'Booston Billing'),
            'version'       => Settings::get('version', '1.0.0'),
            'cacheDriver'   => Cache::driver(),
            'groups'        => $groups,
            'products'      => $products,
            'serverModules' => ModuleLoader::listServerModules(),
            'success'       => flash('success'),
            'error'         => flash('error'),
        ]);
    }

    public function storeProductGroup(): void
    {
        Auth::requireAdmin();
        $name = trim((string) ($_POST['name'] ?? ''));
        $slug = strtolower(trim((string) preg_replace('/[^a-z0-9]+/i', '-', $name), '-'));
        if ($name === '') {
            flash('error', 'Group name is required.');
            redirect(admin_url('setup/products'));
        }
        Database::execute(
            'INSERT INTO product_groups (name, slug, headline) VALUES (:n, :s, :h)',
            ['n' => $name, 's' => $slug ?: ('group-' . time()), 'h' => trim((string) ($_POST['headline'] ?? ''))]
        );
        flash('success', 'Product group created.');
        redirect(admin_url('setup/products'));
    }

    public function storeProduct(): void
    {
        Auth::requireAdmin();
        $groupId = (int) ($_POST['group_id'] ?? 0);
        $name    = trim((string) ($_POST['name'] ?? ''));
        $type    = in_array($_POST['type'] ?? 'hostingaccount', ['hostingaccount', 'reselleraccount', 'server', 'other'], true)
            ? (string) $_POST['type'] : 'hostingaccount';
        $module  = trim((string) ($_POST['server_module'] ?? 'boostoncp'));
        $package = trim((string) ($_POST['package_name'] ?? 'default'));
        $monthly = (float) ($_POST['monthly'] ?? 0);
        $annual  = (float) ($_POST['annually'] ?? -1);

        if ($groupId <= 0 || $name === '') {
            flash('error', 'Product group and product name are required.');
            redirect(admin_url('setup/products'));
        }

        Database::transaction(static function () use ($groupId, $name, $type, $module, $package, $monthly, $annual): void {
            Database::execute(
                'INSERT INTO products (group_id, type, name, description, server_module, module_config, auto_setup)
                 VALUES (:gid, :type, :name, :desc, :mod, :cfg, :setup)',
                [
                    'gid'   => $groupId,
                    'type'  => $type,
                    'name'  => $name,
                    'desc'  => trim((string) ($_POST['description'] ?? '')),
                    'mod'   => $module,
                    'cfg'   => json_encode(['package' => $package]),
                    'setup' => 'on_payment',
                ]
            );
            $prodId = (int) Database::lastInsertId();
            Database::execute(
                'INSERT INTO product_pricing (product_id, currency_id, monthly, annually) VALUES (:pid, 1, :m, :a)',
                ['pid' => $prodId, 'm' => $monthly, 'a' => $annual]
            );
        });

        flash('success', 'Product created.');
        redirect(admin_url('setup/products'));
    }

    public function servers(): void
    {
        $admin = Auth::requireAdmin();
        $servers = Database::fetchAll('SELECT * FROM servers ORDER BY id DESC');
        $editId = (int) ($_GET['edit'] ?? 0);
        $editServer = $editId > 0 ? Database::fetchOne('SELECT * FROM servers WHERE id = :id LIMIT 1', ['id' => $editId]) : null;

        view('admin/setup/servers', [
            'pageTitle'     => 'Servers',
            'admin'         => $admin,
            'companyName'   => Settings::get('company_name', 'Booston Billing'),
            'version'       => Settings::get('version', '1.0.0'),
            'cacheDriver'   => Cache::driver(),
            'servers'       => $servers,
            'editServer'    => $editServer,
            'serverModules' => ModuleLoader::listServerModules(),
            'success'       => flash('success'),
            'error'         => flash('error'),
        ]);
    }

    public function storeServer(): void
    {
        Auth::requireAdmin();
        $name     = trim((string) ($_POST['name'] ?? ''));
        $hostname = trim((string) ($_POST['hostname'] ?? ''));
        $ip       = trim((string) ($_POST['ip_address'] ?? ''));
        $module   = trim((string) ($_POST['module'] ?? 'boostoncp'));
        $port     = (int) ($_POST['port'] ?? 2087);
        $useSsl   = isset($_POST['use_ssl']) ? 1 : 0;
        $token    = (string) ($_POST['api_token'] ?? '');

        if ($name === '' || $hostname === '') {
            flash('error', 'Server name and hostname are required.');
            redirect(admin_url('setup/servers'));
        }

        $tokenEnc = ($token !== '' && defined('APP_KEY') && APP_KEY !== '') ? Crypto::encrypt($token, APP_KEY) : '';

        Database::execute(
            'INSERT INTO servers (name, hostname, ip_address, module, port, use_ssl, username, api_token_enc, nameserver1, nameserver2)
             VALUES (:n, :h, :ip, :m, :p, :ssl, :u, :tok, :ns1, :ns2)',
            [
                'n'   => $name,
                'h'   => $hostname,
                'ip'  => $ip,
                'm'   => $module,
                'p'   => $port,
                'ssl' => $useSsl,
                'u'   => trim((string) ($_POST['username'] ?? 'root')),
                'tok' => $tokenEnc,
                'ns1' => trim((string) ($_POST['ns1'] ?? '')),
                'ns2' => trim((string) ($_POST['ns2'] ?? '')),
            ]
        );

        flash('success', 'Server added.');
        redirect(admin_url('setup/servers'));
    }

    public function updateServer(array $params): void
    {
        Auth::requireAdmin();
        $id       = (int) ($params['id'] ?? 0);
        $existing = Database::fetchOne('SELECT id, api_token_enc FROM servers WHERE id = :id LIMIT 1', ['id' => $id]);
        if (!$existing) {
            flash('error', 'Server not found.');
            redirect(admin_url('setup/servers'));
        }
        $name     = trim((string) ($_POST['name'] ?? ''));
        $hostname = trim((string) ($_POST['hostname'] ?? ''));
        if ($name === '' || $hostname === '') {
            flash('error', 'Server name and hostname are required.');
            redirect(admin_url("setup/servers?edit={$id}"));
        }
        $token = (string) ($_POST['api_token'] ?? '');
        $tokenEnc = ($token !== '')
            ? ((defined('APP_KEY') && APP_KEY !== '') ? Crypto::encrypt($token, APP_KEY) : $token)
            : (string) ($existing['api_token_enc'] ?? '');

        Database::execute(
            'UPDATE servers SET name=:n, hostname=:h, ip_address=:ip, module=:m, port=:p, use_ssl=:ssl, username=:u, api_token_enc=:tok, nameserver1=:ns1, nameserver2=:ns2 WHERE id=:id',
            [
                'n'   => $name,
                'h'   => $hostname,
                'ip'  => trim((string) ($_POST['ip_address'] ?? '')),
                'm'   => trim((string) ($_POST['module'] ?? 'boostoncp')),
                'p'   => (int) ($_POST['port'] ?? 2087),
                'ssl' => isset($_POST['use_ssl']) ? 1 : 0,
                'u'   => trim((string) ($_POST['username'] ?? 'root')),
                'tok' => $tokenEnc,
                'ns1' => trim((string) ($_POST['ns1'] ?? '')),
                'ns2' => trim((string) ($_POST['ns2'] ?? '')),
                'id'  => $id,
            ]
        );
        flash('success', 'Server updated.');
        redirect(admin_url('setup/servers'));
    }

    public function testDraftServer(): void
    {
        Auth::requireAdmin();
        $module   = preg_replace('/[^a-z0-9_]/i', '', (string) ($_POST['module'] ?? 'boostoncp'));
        $hostname = trim((string) ($_POST['hostname'] ?? ''));
        $ip       = trim((string) ($_POST['ip_address'] ?? ''));
        $port     = (int) ($_POST['port'] ?? 2087);
        $useSsl   = !empty($_POST['use_ssl']) && $_POST['use_ssl'] !== '0';
        $user     = trim((string) ($_POST['username'] ?? 'root'));
        $tok      = (string) ($_POST['api_token'] ?? '');
        $serverId = (int) ($_POST['server_id'] ?? 0);

        if ($tok === '' && $serverId > 0) {
            $srv = Database::fetchOne('SELECT api_token_enc FROM servers WHERE id = :id LIMIT 1', ['id' => $serverId]);
            if ($srv && !empty($srv['api_token_enc']) && defined('APP_KEY') && APP_KEY !== '') {
                try {
                    $tok = Crypto::decrypt((string) $srv['api_token_enc'], APP_KEY);
                } catch (\Throwable) {
                }
            }
        }

        $file = base_path("modules/servers/{$module}/{$module}.php");
        if (!is_file($file)) {
            json_response(['ok' => false, 'message' => "Module '{$module}' not found."]);
        }
        require_once $file;
        $fn = $module . '_TestConnection';
        if (!function_exists($fn)) {
            json_response(['ok' => false, 'message' => "TestConnection not supported by {$module}."]);
        }

        $res = $fn([
            'server_hostname' => $hostname,
            'server_ip'       => $ip,
            'server_port'     => $port,
            'server_ssl'      => $useSsl,
            'server_user'     => $user,
            'server_token'    => $tok,
        ]);
        $ok = !empty($res['success']);
        json_response([
            'ok'      => $ok,
            'message' => (string) ($res['message'] ?? $res['error'] ?? ($ok ? 'Connected successfully.' : 'Connection failed.')),
        ]);
    }

    public function testServer(array $params): void
    {
        Auth::requireAdmin();
        $id = (int) ($params['id'] ?? 0);
        $srv = Database::fetchOne('SELECT * FROM servers WHERE id = :id LIMIT 1', ['id' => $id]);
        if (!$srv) {
            redirect(admin_url('setup/servers'));
        }
        $module = preg_replace('/[^a-z0-9_]/i', '', (string) $srv['module']);
        $file = base_path("modules/servers/{$module}/{$module}.php");
        if (!is_file($file)) {
            flash('error', "Module '{$module}' not found.");
            redirect(admin_url('setup/servers'));
        }
        require_once $file;
        $fn = $module . '_TestConnection';
        if (!function_exists($fn)) {
            flash('error', "TestConnection not supported by {$module}.");
            redirect(admin_url('setup/servers'));
        }
        $tok = '';
        if (!empty($srv['api_token_enc']) && defined('APP_KEY') && APP_KEY !== '') {
            try {
                $tok = Crypto::decrypt((string) $srv['api_token_enc'], APP_KEY);
            } catch (\Throwable) {
            }
        }
        $res = $fn([
            'server_hostname' => $srv['hostname'],
            'server_ip'       => (string) ($srv['ip_address'] ?? ''),
            'server_port'     => (int) $srv['port'],
            'server_ssl'      => (bool) $srv['use_ssl'],
            'server_user'     => $srv['username'],
            'server_token'    => $tok,
        ]);
        flash(!empty($res['success']) ? 'success' : 'error', $res['message'] ?? $res['error'] ?? 'Unknown result');
        redirect(admin_url('setup/servers'));
    }

    public function ssoServer(array $params): void
    {
        Auth::requireAdmin();
        $id = (int) ($params['id'] ?? 0);
        $srv = Database::fetchOne('SELECT * FROM servers WHERE id = :id LIMIT 1', ['id' => $id]);
        if (!$srv) {
            redirect(admin_url('setup/servers'));
        }
        $module = preg_replace('/[^a-z0-9_]/i', '', (string) $srv['module']);
        $file = base_path("modules/servers/{$module}/{$module}.php");
        if (!is_file($file)) {
            flash('error', "Module '{$module}' not found.");
            redirect(admin_url('setup/servers'));
        }
        require_once $file;
        $fn = $module . '_AdminSingleSignOn';
        if (!function_exists($fn)) {
            flash('error', "Admin Single Sign-On not supported by {$module}.");
            redirect(admin_url('setup/servers'));
        }
        $tok = '';
        if (!empty($srv['api_token_enc']) && defined('APP_KEY') && APP_KEY !== '') {
            try {
                $tok = Crypto::decrypt((string) $srv['api_token_enc'], APP_KEY);
            } catch (\Throwable) {
            }
        }
        $res = $fn([
            'server_hostname' => $srv['hostname'],
            'server_ip'       => (string) ($srv['ip_address'] ?? ''),
            'server_port'     => (int) $srv['port'],
            'server_ssl'      => (bool) $srv['use_ssl'],
            'server_user'     => $srv['username'],
            'server_token'    => $tok,
        ]);
        if (!empty($res['success']) && !empty($res['url'])) {
            redirect((string) $res['url']);
        }
        flash('error', (string) ($res['error'] ?? 'Admin SSO failed.'));
        redirect(admin_url('setup/servers'));
    }

    public function deleteServer(array $params): void
    {
        Auth::requireAdmin();
        $id = (int) ($params['id'] ?? 0);
        Database::execute('DELETE FROM servers WHERE id = :id', ['id' => $id]);
        flash('success', 'Server deleted.');
        redirect(admin_url('setup/servers'));
    }

    public function gateways(): void
    {
        $admin = Auth::requireAdmin();
        $gateways = [
            ['id' => 'banktransfer', 'name' => 'Bank Transfer / Manual', 'desc' => 'Accept bank deposits or manual payments.'],
            ['id' => 'bkash', 'name' => 'bKash Merchant', 'desc' => 'Bangladesh mobile wallet checkout & callback.'],
            ['id' => 'nagad', 'name' => 'Nagad Payment', 'desc' => 'Nagad merchant payment gateway.'],
            ['id' => 'sslcommerz', 'name' => 'SSLCommerz', 'desc' => 'Cards, bKash, Nagad, Rocket via SSLCommerz.'],
            ['id' => 'stripe', 'name' => 'Stripe', 'desc' => 'International credit/debit cards.'],
        ];

        $configs = Database::fetchAll("SELECT module_name, setting_key, setting_value FROM module_configs WHERE module_type = 'gateway'");
        $activeMap = [];
        foreach ($configs as $c) {
            $activeMap[$c['module_name']][$c['setting_key']] = $c['setting_value'];
        }

        $schemaFields = [];
        $decValues    = [];
        foreach ($gateways as $gw) {
            $id = $gw['id'];
            $file = base_path("modules/gateways/{$id}.php");
            if (is_file($file)) {
                require_once $file;
                $fn = $id . '_config_fields';
                $schemaFields[$id] = function_exists($fn) ? $fn() : [];
            }
            $decValues[$id] = GatewayConfig::getAll($id);
        }

        view('admin/setup/gateways', [
            'pageTitle'    => 'Payment Gateways',
            'admin'        => $admin,
            'companyName'  => Settings::get('company_name', 'Booston Billing'),
            'version'      => Settings::get('version', '1.0.0'),
            'cacheDriver'  => Cache::driver(),
            'gateways'     => $gateways,
            'activeMap'    => $activeMap,
            'schemaFields' => $schemaFields,
            'decValues'    => $decValues,
            'success'      => flash('success'),
        ]);
    }

    public function saveGatewayConfig(): void
    {
        Auth::requireAdmin();
        $module = preg_replace('/[^a-z0-9_]/i', '', (string) ($_POST['module'] ?? ''));
        $fields = $_POST['cfg'] ?? [];
        if ($module !== '' && is_array($fields)) {
            GatewayConfig::saveAll($module, $fields);
            flash('success', ucfirst($module) . ' credentials saved (AES-256 encrypted).');
        }
        redirect(admin_url('setup/gateways'));
    }

    public function toggleGateway(): void
    {
        Auth::requireAdmin();
        $module = preg_replace('/[^a-z0-9_]/i', '', (string) ($_POST['module'] ?? ''));
        $active = (string) ($_POST['active'] ?? '0') === '1' ? '1' : '0';
        if ($module !== '') {
            Database::execute(
                "INSERT INTO module_configs (module_type, module_name, setting_key, setting_value)
                 VALUES ('gateway', :m, 'active', :v)
                 ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)",
                ['m' => $module, 'v' => $active]
            );
            flash('success', ucfirst($module) . ' gateway updated.');
        }
        redirect(admin_url('setup/gateways'));
    }
}
