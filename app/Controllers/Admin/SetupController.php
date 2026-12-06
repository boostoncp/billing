<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Cache;
use App\Core\Crypto;
use App\Core\Database;
use App\Core\Settings;
use App\Core\Theme;
use App\Core\WhmcsBridge;
use App\Services\GatewayConfig;
use App\Services\MailerService;
use App\Services\ModuleLoader;
use App\Services\ProvisioningService;

final class SetupController
{
    public function index(): void
    {
        $admin = Auth::requireAdmin();

        $settingsItems = [
            ['title' => 'General Settings', 'cat' => 'System', 'url' => admin_url('setup/general'), 'desc' => 'Company name, system URL, email, and default theme.'],
            ['title' => 'Header & Menu Manager', 'cat' => 'Look & Feel', 'url' => admin_url('setup/menus'), 'desc' => 'Customize navigation links, dropdowns, logo, and announcement bar.'],
            ['title' => 'Mail & SMTP Settings', 'cat' => 'System', 'url' => admin_url('setup/mail'), 'desc' => 'Configure PHP mail or SMTP TLS/SSL credentials and test delivery.'],
            ['title' => 'Products/Services', 'cat' => 'Products & Services', 'url' => admin_url('setup/products'), 'desc' => 'Create and manage product groups, plans, and pricing.'],
            ['title' => 'Configurable Options', 'cat' => 'Products & Services', 'url' => admin_url('setup/configurable-options'), 'desc' => 'Extra RAM, disk, IP, and custom product add-on choices.'],
            ['title' => 'Product Addons', 'cat' => 'Products & Services', 'url' => admin_url('setup/product-addons'), 'desc' => 'Standalone recurring or one-time service addons.'],
            ['title' => 'Domain Pricing', 'cat' => 'Products & Services', 'url' => admin_url('setup/domain-pricing'), 'desc' => 'Configure TLD registration, transfer, and renewal prices.'],
            ['title' => 'Domain Registrars', 'cat' => 'Products & Services', 'url' => admin_url('setup/registrars'), 'desc' => 'Configure Namecheap, ResellerClub, NameSilo, Porkbun, GoDaddy, and eNom.'],
            ['title' => 'Promotions & Coupons', 'cat' => 'Products & Services', 'url' => admin_url('setup/promotions'), 'desc' => 'Create discount coupon codes and setup waivers.'],
            ['title' => 'Servers', 'cat' => 'Products & Services', 'url' => admin_url('setup/servers'), 'desc' => 'Configure BoostonCP, cPanel, DirectAdmin, and Virtualizor nodes.'],
            ['title' => 'Payment Gateways', 'cat' => 'System', 'url' => admin_url('setup/gateways'), 'desc' => 'Activate Bank Transfer, bKash, Nagad, SSLCommerz, Stripe.'],
            ['title' => 'Automation Settings', 'cat' => 'System', 'url' => admin_url('utilities/automation'), 'desc' => 'Configure daily cron billing, suspensions, and reminders.'],
            ['title' => 'Currencies', 'cat' => 'System', 'url' => admin_url('setup/currencies'), 'desc' => 'Manage supported currencies and exchange rates.'],
            ['title' => 'Tax Configuration', 'cat' => 'System', 'url' => admin_url('setup/tax'), 'desc' => 'Configure VAT/GST and regional tax rules.'],
            ['title' => 'Email Templates', 'cat' => 'System', 'url' => admin_url('setup/email-templates'), 'desc' => 'Customize automated client emails.'],
            ['title' => 'Email Signatures', 'cat' => 'System', 'url' => admin_url('setup/email-signatures'), 'desc' => 'Design branded HTML email signatures (10 corporate templates).'],
            ['title' => 'Support Departments', 'cat' => 'Support', 'url' => admin_url('setup/departments'), 'desc' => 'Manage ticket routing departments, mail importing, and custom fields.'],
            ['title' => 'Spam Control', 'cat' => 'Support', 'url' => admin_url('setup/spam-control'), 'desc' => 'Block spam senders, subjects, and phrases from opening tickets.'],
            ['title' => 'Escalation Rules', 'cat' => 'Support', 'url' => admin_url('setup/escalation-rules'), 'desc' => 'Auto-escalate unanswered tickets by priority or department.'],
            ['title' => 'Support Ticket Statuses', 'cat' => 'Support', 'url' => admin_url('support/tickets'), 'desc' => 'Review open, answered, and closed support queues.'],
            ['title' => 'Client Groups', 'cat' => 'User Management', 'url' => admin_url('setup/client-groups'), 'desc' => 'Organize clients into color-coded groups with custom discounts.'],
            ['title' => 'Custom Client Fields', 'cat' => 'User Management', 'url' => admin_url('setup/custom-fields'), 'desc' => 'Add custom profile fields shown on registration & client profiles.'],
            ['title' => 'Administrator Users', 'cat' => 'User Management', 'url' => admin_url('setup/admins'), 'desc' => 'Manage staff accounts and access levels.'],
            ['title' => 'API Credentials', 'cat' => 'API & Security', 'url' => admin_url('setup/api-credentials'), 'desc' => 'Generate and revoke External REST API v1 keys.'],
            ['title' => 'Security & Banned IPs', 'cat' => 'API & Security', 'url' => admin_url('setup/security'), 'desc' => 'Manage banned IPs, email domains, and staff roles.'],
            ['title' => 'Two-Factor Authentication', 'cat' => 'API & Security', 'url' => admin_url('my-account'), 'desc' => 'Enable TOTP 2FA on your administrator account.'],
            ['title' => 'Addon Modules', 'cat' => 'Apps & Integrations', 'url' => admin_url('addons'), 'desc' => 'Activate and configure addon modules.'],
            ['title' => 'Apps & Integrations', 'cat' => 'Apps & Integrations', 'url' => admin_url('setup/apps'), 'desc' => 'View native BoostonCP, Redis, and gateway integrations.'],
            ['title' => '1-Click WHMCS Migrator', 'cat' => 'System', 'url' => admin_url('utilities/whmcs-migrator'), 'desc' => 'Import clients, products, services, and invoices from WHMCS.'],
            ['title' => 'System Updater', 'cat' => 'System', 'url' => admin_url('utilities/update'), 'desc' => 'Check latest release, inspect commits, and update Booston Billing.'],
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
        $tabs = [
            'general'      => 'General',
            'localisation' => 'Localisation',
            'ordering'     => 'Ordering',
            'domains'      => 'Domains',
            'mail'         => 'Mail',
            'support'      => 'Support',
            'invoices'     => 'Invoices',
            'credit'       => 'Credit',
            'affiliates'   => 'Affiliates',
            'security'     => 'Security',
            'social'       => 'Social',
            'other'        => 'Other',
        ];
        $activeTab = (string) ($_GET['tab'] ?? 'general');
        if (!array_key_exists($activeTab, $tabs)) {
            $activeTab = 'general';
        }
        view('admin/setup/general', [
            'pageTitle'      => 'General Settings',
            'admin'          => $admin,
            'companyName'    => Settings::get('company_name', 'Booston Billing'),
            'version'        => Settings::get('version', '1.0.0'),
            'cacheDriver'    => Cache::driver(),
            'tabs'           => $tabs,
            'activeTab'      => $activeTab,
            'settings'       => Settings::all(),
            'frontendThemes' => Theme::listAvailable('frontend') ?: ['default'],
            'clientThemes'   => Theme::listAvailable('client') ?: ['booston-default'],
            'orderForms'     => Theme::listAvailable('orderform') ?: ['standard_cart'],
            'success'        => flash('success'),
            'error'          => flash('error'),
        ]);
    }

    public function saveGeneral(): void
    {
        Auth::requireAdmin();
        $textKeys = [
            // General
            'company_name', 'system_email', 'domain', 'logo_url', 'favicon_url', 'system_url', 'pay_to_text',
            'frontend_theme', 'client_theme', 'default_theme', 'header_style', 'records_per_page',
            'maintenance_message', 'maintenance_redirect_url',
            // Localisation
            'charset', 'date_format', 'client_date_format', 'default_country', 'default_language',
            // Ordering
            'orderform_template', 'tos_url', 'auto_redirect_checkout',
            // Domains
            'default_ns1', 'default_ns2', 'default_ns3', 'default_ns4',
            'domain_dns_price', 'domain_email_price', 'domain_idprotect_price',
            // Mail
            'mail_driver', 'mail_encoding', 'smtp_from_name', 'smtp_from_email', 'mail_bcc',
            'mail_signature', 'mail_header_html', 'mail_footer_html',
            // Support
            'support_ticket_mask', 'ticket_allowed_extensions',
            // Invoices
            'cron_invoice_days', 'invoice_due_days', 'invoice_start_number',
            'sequential_paid_format', 'sequential_paid_next', 'pdf_paper_size',
            'late_fee_type', 'late_fee_amount', 'late_fee_days',
            // Credit
            'credit_min_deposit', 'credit_max_deposit', 'credit_max_balance',
            // Affiliates
            'affiliate_commission_pct', 'affiliate_bonus_deposit', 'affiliate_min_payout',
            'affiliate_cookie_days', 'affiliate_delay_days',
            // Security
            'captcha_type', 'captcha_site_key', 'password_min_length',
            'admin_login_max_attempts', 'admin_login_lockout_mins', 'api_allowed_ips',
            // Social
            'social_twitter', 'social_facebook', 'social_linkedin', 'social_youtube', 'ga_measurement_id',
        ];
        foreach ($textKeys as $k) {
            if (isset($_POST[$k])) {
                Settings::set($k, trim((string) $_POST[$k]));
            }
        }

        if (!empty($_FILES['logo_file']['tmp_name']) && (int) ($_FILES['logo_file']['error'] ?? 4) === UPLOAD_ERR_OK) {
            $origName = (string) ($_FILES['logo_file']['name'] ?? '');
            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            if (in_array($ext, ['png', 'jpg', 'jpeg', 'webp', 'svg'], true) && (int) ($_FILES['logo_file']['size'] ?? 0) <= 2 * 1024 * 1024) {
                $upDir = base_path('public/uploads');
                if (!is_dir($upDir)) {
                    @mkdir($upDir, 0755, true);
                }
                $destName = 'company-logo.' . $ext;
                if (@move_uploaded_file($_FILES['logo_file']['tmp_name'], $upDir . DIRECTORY_SEPARATOR . $destName)) {
                    Settings::set('logo_url', '/public/uploads/' . $destName . '?v=' . time());
                }
            }
        }
        if (!empty($_FILES['favicon_file']['tmp_name']) && (int) ($_FILES['favicon_file']['error'] ?? 4) === UPLOAD_ERR_OK) {
            $origName = (string) ($_FILES['favicon_file']['name'] ?? '');
            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            if (in_array($ext, ['png', 'ico', 'webp', 'svg'], true) && (int) ($_FILES['favicon_file']['size'] ?? 0) <= 1024 * 1024) {
                $upDir = base_path('public/uploads');
                if (!is_dir($upDir)) {
                    @mkdir($upDir, 0755, true);
                }
                $destName = 'company-favicon.' . $ext;
                if (@move_uploaded_file($_FILES['favicon_file']['tmp_name'], $upDir . DIRECTORY_SEPARATOR . $destName)) {
                    Settings::set('favicon_url', '/public/uploads/' . $destName . '?v=' . time());
                }
            }
        }

        $boolKeys = [
            'maintenance_mode',
            'enable_language_menu', 'phone_cc_input',
            'enable_tos', 'allow_order_notes', 'block_existing_domains', 'only_auto_provision_existing', 'enable_cart_recommendations',
            'allow_domain_register', 'allow_domain_transfer', 'allow_own_domain', 'allow_idn_domains',
            'domain_dns_enabled', 'domain_email_enabled', 'domain_idprotect_enabled',
            'auto_renew_on_payment', 'domain_sync_enabled', 'domain_sync_next_due', 'allow_client_whois_edit',
            'ticket_client_only', 'show_closed_tickets', 'kb_suggest_on_ticket', 'ticket_rating_enabled', 'ticket_email_all_replies',
            'continuous_invoice_gen', 'sequential_paid_numbering', 'enable_invoice_tax',
            'credit_enabled', 'credit_require_active_order',
            'affiliate_enabled',
            'password_require_strong', 'allow_client_pw_reset',
            'enable_email_verification', 'require_email_verify_login', 'require_email_verify_provision',
            'allow_client_email_change', 'allow_client_contacts', 'allow_client_cancel',
            'marketing_emails_optin', 'display_errors', 'sql_debug_mode', 'whmcs_bridge_enabled',
        ];
        foreach ($boolKeys as $bk) {
            Settings::set($bk, !empty($_POST[$bk]) ? '1' : '0');
        }

        $captchaSecret = trim((string) ($_POST['captcha_secret_key'] ?? ''));
        if ($captchaSecret !== '') {
            $enc = (defined('APP_KEY') && APP_KEY !== '') ? Crypto::encrypt($captchaSecret, APP_KEY) : $captchaSecret;
            Settings::set('captcha_secret_key_enc', $enc);
        }

        $startNum = (int) ($_POST['invoice_start_number'] ?? 0);
        if ($startNum > 1) {
            $maxId = (int) Database::fetchColumn('SELECT COALESCE(MAX(id), 0) FROM invoices');
            if ($startNum > $maxId) {
                try {
                    Database::execute('ALTER TABLE invoices AUTO_INCREMENT = ' . $startNum);
                } catch (\Throwable) {
                }
            }
        }

        $activeTab = preg_replace('/[^a-z]/', '', (string) ($_POST['_active_tab'] ?? 'general')) ?: 'general';
        flash('success', 'General settings saved successfully.');
        redirect(admin_url('setup/general?tab=' . $activeTab));
    }

    public function menus(): void
    {
        $admin = Auth::requireAdmin();
        view('admin/setup/menus', [
            'pageTitle'   => 'Header & Menu Manager',
            'admin'       => $admin,
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'version'     => Settings::get('version', '1.0.0'),
            'cacheDriver' => Cache::driver(),
            'menuItems'   => header_menu_items(false),
            'logoUrl'     => Settings::get('header_logo_url', ''),
            'annEnabled'  => Settings::get('header_announcement_enabled', '0') === '1',
            'annText'     => Settings::get('header_announcement_text', ''),
            'annUrl'      => Settings::get('header_announcement_url', ''),
            'success'     => flash('success'),
            'error'       => flash('error'),
        ]);
    }

    public function saveMenus(): void
    {
        Auth::requireAdmin();
        if (!\App\Core\Csrf::verify()) {
            flash('error', 'Invalid CSRF token.');
            redirect(admin_url('setup/menus'));
        }

        if (($_POST['action'] ?? 'save') === 'reset') {
            Settings::set('header_menu_json', '');
            flash('success', 'Header navigation menu reset to default.');
            redirect(admin_url('setup/menus'));
        }

        $logoUrl = trim((string) ($_POST['header_logo_url'] ?? ''));
        if ($logoUrl !== '' && !preg_match('#^(https?://|/)#i', $logoUrl)) {
            $logoUrl = '/' . ltrim($logoUrl, '/');
        }
        Settings::set('header_logo_url', $logoUrl);
        Settings::set('header_announcement_enabled', !empty($_POST['header_announcement_enabled']) ? '1' : '0');
        Settings::set('header_announcement_text', trim((string) ($_POST['header_announcement_text'] ?? '')));
        Settings::set('header_announcement_url', trim((string) ($_POST['header_announcement_url'] ?? '')));

        $rawTree = trim((string) ($_POST['menu_tree_json'] ?? ''));
        $decoded = $rawTree !== '' ? json_decode($rawTree, true) : null;
        $parsed = [];

        if (is_array($decoded)) {
            foreach ($decoded as $it) {
                if (!is_array($it)) {
                    continue;
                }
                $label = trim((string) ($it['label'] ?? ''));
                if ($label === '') {
                    continue;
                }
                $url = trim((string) ($it['url'] ?? '/'));
                $vis = in_array($it['visibility'] ?? 'all', ['all', 'guest', 'client'], true) ? (string) $it['visibility'] : 'all';

                $children = [];
                if (!empty($it['children']) && is_array($it['children'])) {
                    foreach ($it['children'] as $ch) {
                        if (!is_array($ch)) {
                            continue;
                        }
                        $cLabel = trim((string) ($ch['label'] ?? ''));
                        if ($cLabel === '') {
                            continue;
                        }
                        $cUrl = trim((string) ($ch['url'] ?? '#'));
                        $children[] = [
                            'label'   => $cLabel,
                            'url'     => $cUrl !== '' ? $cUrl : '#',
                            'new_tab' => !empty($ch['new_tab']),
                        ];
                    }
                }

                $parsed[] = [
                    'label'      => $label,
                    'url'        => $url !== '' ? $url : ($children !== [] ? '#' : '/'),
                    'visibility' => $vis,
                    'new_tab'    => !empty($it['new_tab']),
                    'enabled'    => !empty($it['enabled']),
                    'children'   => $children,
                ];
            }
        }

        Settings::set('header_menu_json', json_encode($parsed, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        flash('success', 'Header & navigation menu saved (' . count($parsed) . ' items).');
        redirect(admin_url('setup/menus'));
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
            'INSERT INTO product_groups (name, slug, headline, tagline, hidden, sort_order) VALUES (:n, :s, :h, :t, :hd, :ord)',
            [
                'n'   => $name,
                's'   => $slug ?: ('group-' . time()),
                'h'   => trim((string) ($_POST['headline'] ?? '')),
                't'   => trim((string) ($_POST['tagline'] ?? '')),
                'hd'  => !empty($_POST['hidden']) ? 1 : 0,
                'ord' => (int) ($_POST['sort_order'] ?? 0),
            ]
        );
        flash('success', 'Product group created.');
        redirect(admin_url('setup/products'));
    }

    public function updateProductGroup(array $params): void
    {
        Auth::requireAdmin();
        $gid = (int) ($params['id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        if ($gid <= 0 || $name === '') {
            flash('error', 'Group name is required.');
            redirect(admin_url('setup/products'));
        }
        $slug = trim((string) ($_POST['slug'] ?? ''));
        if ($slug === '') {
            $slug = strtolower(trim((string) preg_replace('/[^a-z0-9]+/i', '-', $name), '-'));
        }
        Database::execute(
            'UPDATE product_groups SET name = :n, slug = :s, headline = :h, tagline = :t, hidden = :hd, sort_order = :ord WHERE id = :id',
            [
                'n'   => $name,
                's'   => $slug ?: ('group-' . $gid),
                'h'   => trim((string) ($_POST['headline'] ?? '')),
                't'   => trim((string) ($_POST['tagline'] ?? '')),
                'hd'  => !empty($_POST['hidden']) ? 1 : 0,
                'ord' => (int) ($_POST['sort_order'] ?? 0),
                'id'  => $gid,
            ]
        );
        flash('success', "Product group \"{$name}\" updated.");
        redirect(admin_url('setup/products'));
    }

    public function deleteProductGroup(array $params): void
    {
        Auth::requireAdmin();
        $gid = (int) ($params['id'] ?? 0);
        if ($gid > 0) {
            $cnt = (int) Database::fetchColumn('SELECT COUNT(*) FROM products WHERE group_id = :gid', ['gid' => $gid]);
            if ($cnt > 0) {
                flash('error', 'Cannot delete a product group that still contains products.');
            } else {
                Database::execute('DELETE FROM product_groups WHERE id = :id', ['id' => $gid]);
                flash('success', 'Product group deleted.');
            }
        }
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

    public function duplicateProduct(): void
    {
        Auth::requireAdmin();
        if (!\App\Core\Csrf::verify()) {
            flash('error', 'Invalid CSRF token.');
            redirect(admin_url('setup/products'));
        }
        $srcId = (int) ($_POST['source_product_id'] ?? 0);
        $newName = trim((string) ($_POST['new_name'] ?? ''));
        $src = Database::fetchOne('SELECT * FROM products WHERE id = :id LIMIT 1', ['id' => $srcId]);
        if (!$src) {
            flash('error', 'Source product not found.');
            redirect(admin_url('setup/products'));
        }
        $targetName = $newName !== '' ? $newName : ($src['name'] . ' (Copy)');
        $newId = Database::transaction(static function () use ($src, $srcId, $targetName): int {
            Database::execute(
                'INSERT INTO products (group_id, type, name, description, pay_type, server_module, server_group_id, module_config, auto_setup, stock_control, qty, hidden, sort_order)
                 VALUES (:gid, :ty, :nm, :ds, :pt, :sm, :sg, :mc, :as, :sc, :qt, :hd, :so)',
                [
                    'gid' => (int) $src['group_id'],
                    'ty'  => $src['type'],
                    'nm'  => $targetName,
                    'ds'  => $src['description'],
                    'pt'  => $src['pay_type'],
                    'sm'  => $src['server_module'],
                    'sg'  => $src['server_group_id'],
                    'mc'  => $src['module_config'],
                    'as'  => $src['auto_setup'],
                    'sc'  => (int) $src['stock_control'],
                    'qt'  => (int) $src['qty'],
                    'hd'  => (int) $src['hidden'],
                    'so'  => (int) $src['sort_order'],
                ]
            );
            $nid = (int) Database::lastInsertId();
            foreach (Database::fetchAll('SELECT * FROM product_pricing WHERE product_id = :pid', ['pid' => $srcId]) as $pp) {
                Database::execute(
                    'INSERT INTO product_pricing (product_id, currency_id, setup_fee, monthly, quarterly, semiannually, annually, biennially, triennially)
                     VALUES (:pid, :cid, :sf, :m, :q, :s, :a, :b, :t)',
                    [
                        'pid' => $nid, 'cid' => (int) $pp['currency_id'], 'sf' => $pp['setup_fee'],
                        'm' => $pp['monthly'], 'q' => $pp['quarterly'], 's' => $pp['semiannually'],
                        'a' => $pp['annually'], 'b' => $pp['biennially'], 't' => $pp['triennially'],
                    ]
                );
            }
            foreach (Database::fetchAll('SELECT * FROM product_custom_fields WHERE product_id = :pid', ['pid' => $srcId]) as $cf) {
                Database::execute(
                    'INSERT INTO product_custom_fields (product_id, field_name, field_type, description, field_options, reg_expr, admin_only, required, show_order, show_invoice, sort_order)
                     VALUES (:pid, :fn, :ft, :ds, :fo, :rx, :ao, :rq, :so, :si, :ord)',
                    [
                        'pid' => $nid, 'fn' => $cf['field_name'], 'ft' => $cf['field_type'], 'ds' => $cf['description'],
                        'fo' => $cf['field_options'], 'rx' => $cf['reg_expr'], 'ao' => (int) $cf['admin_only'],
                        'rq' => (int) $cf['required'], 'so' => (int) $cf['show_order'], 'si' => (int) $cf['show_invoice'], 'ord' => (int) $cf['sort_order'],
                    ]
                );
            }
            return $nid;
        });
        flash('success', "Duplicated product into #{$newId} ({$targetName}).");
        redirect(admin_url("setup/products/{$newId}"));
    }

    public function editProduct(array $params): void
    {
        $admin = Auth::requireAdmin();
        $id = (int) ($params['id'] ?? 0);
        $product = Database::fetchOne('SELECT * FROM products WHERE id = :id LIMIT 1', ['id' => $id]);
        if (!$product) {
            redirect(admin_url('setup/products'));
        }
        $currencies = all_currencies();
        $pricingRows = Database::fetchAll('SELECT * FROM product_pricing WHERE product_id = :pid', ['pid' => $id]);
        $pricingByCur = [];
        foreach ($pricingRows as $pr) {
            $pricingByCur[(int) $pr['currency_id']] = $pr;
        }
        $modCfg = json_decode((string) ($product['module_config'] ?? '{}'), true) ?: [];
        $customFields = Database::fetchAll('SELECT * FROM product_custom_fields WHERE product_id = :pid ORDER BY sort_order ASC, id ASC', ['pid' => $id]);
        $configGroups = Database::fetchAll('SELECT * FROM configurable_option_groups ORDER BY name ASC, id ASC');
        $allProducts  = Database::fetchAll(
            'SELECT p.id, p.name, pg.name AS group_name FROM products p LEFT JOIN product_groups pg ON pg.id = p.group_id WHERE p.id != :id ORDER BY pg.sort_order ASC, p.sort_order ASC, p.id ASC',
            ['id' => $id]
        );
        $tlds = Database::fetchAll('SELECT tld FROM domain_pricing ORDER BY sort_order ASC, tld ASC');

        view('admin/setup/product_edit', [
            'pageTitle'     => 'Edit Product — ' . $product['name'],
            'admin'         => $admin,
            'companyName'   => Settings::get('company_name', 'Booston Billing'),
            'version'       => Settings::get('version', '1.0.0'),
            'cacheDriver'   => Cache::driver(),
            'product'       => $product,
            'modCfg'        => $modCfg,
            'groups'        => Database::fetchAll('SELECT * FROM product_groups ORDER BY sort_order ASC, id ASC'),
            'serverGroups'  => Database::fetchAll('SELECT * FROM server_groups ORDER BY id ASC'),
            'serverModules' => ModuleLoader::listServerModules(),
            'currencies'    => $currencies,
            'pricingByCur'  => $pricingByCur,
            'emailTpls'     => Database::fetchAll("SELECT id, name FROM email_templates WHERE type IN ('product','general') ORDER BY name ASC"),
            'customFields'  => $customFields,
            'configGroups'  => $configGroups,
            'allProducts'   => $allProducts,
            'tlds'          => $tlds,
            'activeTab'     => (string) ($_GET['tab'] ?? 'details'),
            'success'       => flash('success'),
            'error'         => flash('error'),
        ]);
    }

    public function updateProduct(array $params): void
    {
        Auth::requireAdmin();
        if (!\App\Core\Csrf::verify()) {
            flash('error', 'Invalid CSRF token.');
            redirect(admin_url('setup/products/' . (int) ($params['id'] ?? 0)));
        }
        $id = (int) ($params['id'] ?? 0);
        $product = Database::fetchOne('SELECT * FROM products WHERE id = :id LIMIT 1', ['id' => $id]);
        if (!$product) {
            redirect(admin_url('setup/products'));
        }

        // Quick Custom Field Delete/Add sub-actions
        $subAct = (string) ($_POST['_sub_action'] ?? '');
        if ($subAct === 'add_custom_field') {
            $cfName = trim((string) ($_POST['new_cf_name'] ?? ''));
            if ($cfName !== '') {
                $cfType = in_array($_POST['new_cf_type'] ?? 'text', ['text', 'dropdown', 'tickbox', 'textarea', 'password'], true)
                    ? (string) $_POST['new_cf_type'] : 'text';
                Database::execute(
                    'INSERT INTO product_custom_fields (product_id, field_name, field_type, description, field_options, reg_expr, admin_only, required, show_order, show_invoice, sort_order)
                     VALUES (:pid, :fn, :ft, :ds, :fo, :rx, :ao, :rq, :so, :si, :ord)',
                    [
                        'pid' => $id,
                        'fn'  => $cfName,
                        'ft'  => $cfType,
                        'ds'  => trim((string) ($_POST['new_cf_desc'] ?? '')),
                        'fo'  => trim((string) ($_POST['new_cf_options'] ?? '')),
                        'rx'  => trim((string) ($_POST['new_cf_regex'] ?? '')),
                        'ao'  => !empty($_POST['new_cf_admin_only']) ? 1 : 0,
                        'rq'  => !empty($_POST['new_cf_required']) ? 1 : 0,
                        'so'  => !empty($_POST['new_cf_show_order']) ? 1 : 0,
                        'si'  => !empty($_POST['new_cf_show_invoice']) ? 1 : 0,
                        'ord' => (int) ($_POST['new_cf_sort'] ?? 0),
                    ]
                );
                flash('success', "Custom field '{$cfName}' added.");
            }
            redirect(admin_url("setup/products/{$id}?tab=customfields"));
        } elseif ($subAct === 'delete_custom_field') {
            $cfId = (int) ($_POST['delete_cf_id'] ?? 0);
            if ($cfId > 0) {
                Database::execute('DELETE FROM product_custom_fields WHERE id = :cid AND product_id = :pid', ['cid' => $cfId, 'pid' => $id]);
                flash('success', 'Custom field removed.');
            }
            redirect(admin_url("setup/products/{$id}?tab=customfields"));
        }

        $groupId   = max(1, (int) ($_POST['group_id'] ?? $product['group_id']));
        $type      = in_array($_POST['type'] ?? 'hostingaccount', ['hostingaccount', 'reselleraccount', 'server', 'other'], true)
            ? (string) $_POST['type'] : 'hostingaccount';
        $payType   = in_array($_POST['pay_type'] ?? 'recurring', ['free', 'onetime', 'recurring'], true)
            ? (string) $_POST['pay_type'] : 'recurring';
        $autoSetup = in_array($_POST['auto_setup'] ?? 'on_payment', ['on_order', 'on_payment', 'on_accept', 'manual'], true)
            ? (string) $_POST['auto_setup'] : 'on_payment';
        $srvGroup  = (int) ($_POST['server_group_id'] ?? 0);

        $existingCfg = json_decode((string) ($product['module_config'] ?? '{}'), true) ?: [];
        $slug = strtolower(trim((string) preg_replace('/[^a-z0-9-]+/i', '-', (string) ($_POST['slug'] ?? ($existingCfg['slug'] ?? ''))), '-'));
        $modCfgArr = array_merge($existingCfg, [
            'package'               => trim((string) ($_POST['package_name'] ?? 'default')),
            'welcome_email'         => trim((string) ($_POST['welcome_email'] ?? '')),
            'tagline'               => trim((string) ($_POST['tagline'] ?? '')),
            'short_description'     => trim((string) ($_POST['short_description'] ?? '')),
            'slug'                  => $slug,
            'color'                 => trim((string) ($_POST['product_color'] ?? '#2563eb')),
            'require_domain'        => !empty($_POST['require_domain']) ? 1 : 0,
            'apply_tax'             => !empty($_POST['apply_tax']) ? 1 : 0,
            'featured'              => !empty($_POST['featured']) ? 1 : 0,
            'retired'               => !empty($_POST['retired']) ? 1 : 0,
            'config_option_groups'  => array_values(array_map('intval', (array) ($_POST['config_option_groups'] ?? []))),
            'upgrade_products'      => array_values(array_map('intval', (array) ($_POST['upgrade_products'] ?? []))),
            'upgrade_config_opts'   => !empty($_POST['upgrade_config_opts']) ? 1 : 0,
            'free_domain_type'      => in_array($_POST['free_domain_type'] ?? 'none', ['none', 'once', 'recurring'], true) ? (string) $_POST['free_domain_type'] : 'none',
            'free_domain_terms'     => array_values(array_map('strval', (array) ($_POST['free_domain_terms'] ?? []))),
            'free_domain_tlds'      => array_values(array_map('strval', (array) ($_POST['free_domain_tlds'] ?? []))),
            'cross_sells'           => array_values(array_map('intval', (array) ($_POST['cross_sells'] ?? []))),
            'affiliate_mode'        => in_array($_POST['affiliate_mode'] ?? 'default', ['default', 'percentage', 'fixed', 'none'], true) ? (string) $_POST['affiliate_mode'] : 'default',
            'affiliate_amount'      => (float) ($_POST['affiliate_amount'] ?? 0),
            'auto_terminate_days'   => max(0, (int) ($_POST['auto_terminate_days'] ?? 0)),
        ]);
        $modCfg = json_encode($modCfgArr, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        Database::transaction(static function () use ($id, $groupId, $type, $payType, $autoSetup, $srvGroup, $modCfg, $modCfgArr): void {
            Database::execute(
                'UPDATE products SET group_id=:gid, type=:ty, name=:nm, description=:ds, pay_type=:pt, server_module=:sm, server_group_id=:sg, module_config=:mc, auto_setup=:as, stock_control=:sc, qty=:qt, hidden=:hd, sort_order=:so WHERE id=:id',
                [
                    'gid' => $groupId,
                    'ty'  => $type,
                    'nm'  => trim((string) ($_POST['name'] ?? '')),
                    'ds'  => trim((string) ($_POST['description'] ?? '')),
                    'pt'  => $payType,
                    'sm'  => preg_replace('/[^a-z0-9_]/i', '', (string) ($_POST['server_module'] ?? 'boostoncp')),
                    'sg'  => $srvGroup > 0 ? $srvGroup : null,
                    'mc'  => $modCfg,
                    'as'  => $autoSetup,
                    'sc'  => !empty($_POST['stock_control']) ? 1 : 0,
                    'qt'  => max(0, (int) ($_POST['qty'] ?? 0)),
                    'hd'  => !empty($_POST['hidden']) ? 1 : 0,
                    'so'  => (int) ($_POST['sort_order'] ?? 0),
                    'id'  => $id,
                ]
            );

            $postedPricing = is_array($_POST['pricing'] ?? null) ? $_POST['pricing'] : [];
            foreach ($postedPricing as $curId => $cols) {
                $cid = (int) $curId;
                if ($cid <= 0 || !is_array($cols)) {
                    continue;
                }
                Database::execute(
                    'INSERT INTO product_pricing (product_id, currency_id, setup_fee, monthly, quarterly, semiannually, annually, biennially, triennially)
                     VALUES (:pid, :cid, :sf, :m, :q, :s, :a, :b, :t)
                     ON DUPLICATE KEY UPDATE setup_fee=VALUES(setup_fee), monthly=VALUES(monthly), quarterly=VALUES(quarterly), semiannually=VALUES(semiannually), annually=VALUES(annually), biennially=VALUES(biennially), triennially=VALUES(triennially)',
                    [
                        'pid' => $id,
                        'cid' => $cid,
                        'sf'  => (float) ($cols['setup_fee'] ?? 0),
                        'm'   => (float) ($cols['monthly'] ?? -1),
                        'q'   => (float) ($cols['quarterly'] ?? -1),
                        's'   => (float) ($cols['semiannually'] ?? -1),
                        'a'   => (float) ($cols['annually'] ?? -1),
                        'b'   => (float) ($cols['biennially'] ?? -1),
                        't'   => (float) ($cols['triennially'] ?? -1),
                    ]
                );
            }

            // Sync product <-> configurable_option_groups assignment
            $assignedCogIds = $modCfgArr['config_option_groups'] ?? [];
            $allCog = Database::fetchAll('SELECT id, assigned_products FROM configurable_option_groups');
            foreach ($allCog as $cg) {
                $cgId = (int) $cg['id'];
                $pList = json_decode((string) ($cg['assigned_products'] ?? '[]'), true);
                if (!is_array($pList)) $pList = [];
                $pList = array_values(array_unique(array_map('intval', $pList)));
                if (in_array($cgId, $assignedCogIds, true)) {
                    if (!in_array($id, $pList, true)) $pList[] = $id;
                } else {
                    $pList = array_values(array_diff($pList, [$id]));
                }
                Database::execute('UPDATE configurable_option_groups SET assigned_products = :ap WHERE id = :id', ['ap' => json_encode($pList), 'id' => $cgId]);
            }
        });

        $tab = preg_replace('/[^a-z]/', '', (string) ($_POST['_active_tab'] ?? 'details')) ?: 'details';
        flash('success', 'Product configuration & pricing updated.');
        redirect(admin_url("setup/products/{$id}?tab={$tab}"));
    }

    public function deleteProduct(array $params): void
    {
        Auth::requireAdmin();
        $id = (int) ($params['id'] ?? 0);
        if ($id > 0) {
            Database::execute('DELETE FROM products WHERE id = :id', ['id' => $id]);
            flash('success', "Product #{$id} deleted.");
        }
        redirect(admin_url('setup/products'));
    }

    public function servers(): void
    {
        $admin = Auth::requireAdmin();
        $servers = Database::fetchAll('SELECT * FROM servers ORDER BY id DESC');
        $editId = (int) ($_GET['edit'] ?? 0);
        $editServer = $editId > 0 ? Database::fetchOne('SELECT * FROM servers WHERE id = :id LIMIT 1', ['id' => $editId]) : null;
        $remoteStats = [];
        foreach ($servers as $srv) {
            $sid = (int) $srv['id'];
            $remoteStats[$sid] = Cache::get("server:remote_stats:{$sid}");
        }

        $groups = Database::fetchAll(
            "SELECT sg.*, GROUP_CONCAT(s.name ORDER BY s.id ASC SEPARATOR ', ') AS server_names
             FROM server_groups sg
             LEFT JOIN servers s ON s.group_id = sg.id
             GROUP BY sg.id
             ORDER BY sg.id ASC"
        );
        $groupAction = (string) ($_GET['action'] ?? '');
        $editGroupId = (int) ($_GET['group_id'] ?? 0);
        $editGroup = $editGroupId > 0 ? Database::fetchOne('SELECT * FROM server_groups WHERE id = :id LIMIT 1', ['id' => $editGroupId]) : null;

        view('admin/setup/servers', [
            'pageTitle'     => 'Servers',
            'admin'         => $admin,
            'companyName'   => Settings::get('company_name', 'Booston Billing'),
            'version'       => Settings::get('version', '1.0.0'),
            'cacheDriver'   => Cache::driver(),
            'servers'       => $servers,
            'groups'        => $groups,
            'groupAction'   => $groupAction,
            'editGroup'     => $editGroup,
            'remoteStats'   => $remoteStats,
            'editServer'    => $editServer,
            'serverModules' => ModuleLoader::listServerModules(),
            'success'       => flash('success'),
            'error'         => flash('error'),
        ]);
    }

    public function saveServerGroup(): void
    {
        Auth::requireAdmin();
        $gid  = (int) ($_POST['group_id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        $fill = in_array($_POST['fill_type'] ?? 'least_used', ['least_used', 'fill_until_full'], true) ? (string) $_POST['fill_type'] : 'least_used';
        $sids = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['server_ids'] ?? [])))));

        if ($name === '') {
            flash('error', 'Server Group name is required.');
            redirect(admin_url('setup/servers'));
        }

        if ($gid > 0) {
            Database::execute('UPDATE server_groups SET name = :n, fill_type = :ft WHERE id = :id', ['n' => $name, 'ft' => $fill, 'id' => $gid]);
            flash('success', "Server group '{$name}' updated.");
        } else {
            Database::execute('INSERT INTO server_groups (name, fill_type) VALUES (:n, :ft)', ['n' => $name, 'ft' => $fill]);
            $gid = (int) Database::lastInsertId();
            flash('success', "Server group '{$name}' created.");
        }

        Database::execute('UPDATE servers SET group_id = NULL WHERE group_id = :gid', ['gid' => $gid]);
        if (!empty($sids)) {
            $inSql = implode(',', $sids);
            Database::execute("UPDATE servers SET group_id = :gid WHERE id IN ({$inSql})", ['gid' => $gid]);
        }
        redirect(admin_url('setup/servers'));
    }

    public function deleteServerGroup(array $params): void
    {
        Auth::requireAdmin();
        $gid = (int) ($params['id'] ?? 0);
        if ($gid > 0) {
            Database::execute('UPDATE servers SET group_id = NULL WHERE group_id = :gid', ['gid' => $gid]);
            Database::execute('DELETE FROM server_groups WHERE id = :id', ['id' => $gid]);
            flash('success', 'Server group deleted.');
        }
        redirect(admin_url('setup/servers'));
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
        if (!WhmcsBridge::includeModule($file)) {
            json_response(['ok' => false, 'message' => "Module '{$module}' not found."]);
        }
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
            'serverhostname'  => $hostname,
            'serverip'        => $ip,
            'serverport'      => (string) $port,
            'serversecure'    => $useSsl ? 'on' : '',
            'serverusername'  => $user,
            'serverpassword'  => $tok,
            'serveraccesshash'=> $tok,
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
        if (!WhmcsBridge::includeModule($file)) {
            flash('error', "Module '{$module}' not found.");
            redirect(admin_url('setup/servers'));
        }
        $fn = $module . '_TestConnection';
        if (!function_exists($fn)) {
            flash('error', "TestConnection not supported by {$module}.");
            redirect(admin_url('setup/servers'));
        }
        $res = $fn($this->serverParams($srv));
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
        if (!WhmcsBridge::includeModule($file)) {
            flash('error', "Module '{$module}' not found.");
            redirect(admin_url('setup/servers'));
        }
        $fn = $module . '_AdminSingleSignOn';
        if (!function_exists($fn)) {
            flash('error', "Admin Single Sign-On not supported by {$module}.");
            redirect(admin_url('setup/servers'));
        }
        $res = $fn($this->serverParams($srv));
        $ssoUrl = (string) ($res['url'] ?? $res['redirectTo'] ?? '');
        if (!empty($res['success']) && $ssoUrl !== '') {
            redirect($ssoUrl);
        }
        flash('error', (string) ($res['error'] ?? $res['errorMsg'] ?? 'Admin SSO failed.'));
        redirect(admin_url('setup/servers'));
    }

    private function serverParams(array $srv): array
    {
        $tok = '';
        if (!empty($srv['api_token_enc']) && defined('APP_KEY') && APP_KEY !== '') {
            try {
                $tok = Crypto::decrypt((string) $srv['api_token_enc'], APP_KEY);
            } catch (\Throwable) {
            }
        }
        $pass = '';
        if (!empty($srv['password_enc']) && defined('APP_KEY') && APP_KEY !== '') {
            try {
                $pass = Crypto::decrypt((string) $srv['password_enc'], APP_KEY);
            } catch (\Throwable) {
            }
        }
        $useSsl = (bool) $srv['use_ssl'];
        return [
            'server_hostname' => (string) $srv['hostname'],
            'server_ip'       => (string) ($srv['ip_address'] ?? ''),
            'server_port'     => (int) $srv['port'],
            'server_ssl'      => $useSsl,
            'server_user'     => (string) $srv['username'],
            'server_token'    => $tok,
            'serverhostname'  => (string) $srv['hostname'],
            'serverip'        => (string) ($srv['ip_address'] ?? ''),
            'serverport'      => (string) $srv['port'],
            'serversecure'    => $useSsl ? 'on' : '',
            'serverusername'  => (string) $srv['username'],
            'serverpassword'  => $pass ?: $tok,
            'serveraccesshash'=> $tok,
        ];
    }

    public function refreshServerStats(array $params): void
    {
        Auth::requireAdmin();
        $id = (int) ($params['id'] ?? 0);
        $srv = Database::fetchOne('SELECT * FROM servers WHERE id = :id LIMIT 1', ['id' => $id]);
        if (!$srv) {
            redirect(admin_url('setup/servers'));
        }
        ProvisioningService::syncServerAccountCount($id);

        $module = preg_replace('/[^a-z0-9_]/i', '', (string) $srv['module']);
        $file = base_path("modules/servers/{$module}/{$module}.php");
        if (WhmcsBridge::includeModule($file)) {
            $fn = $module . '_GetRemoteMetaData';
            if (function_exists($fn)) {
                $meta = $fn($this->serverParams($srv));
                if (!empty($meta['success'])) {
                    Cache::set("server:remote_stats:{$id}", $meta, 3600);
                    flash('success', "Stats refreshed for {$srv['name']}: {$meta['accounts']} remote accounts ({$meta['active_accounts']} active, Load {$meta['load_1']}).");
                } else {
                    flash('error', (string) ($meta['error'] ?? 'Failed to fetch remote stats.'));
                }
                redirect(admin_url('setup/servers'));
            }
        }
        flash('success', "Local account counts synced for {$srv['name']}.");
        redirect(admin_url('setup/servers'));
    }

    public function syncServer(array $params): void
    {
        $admin = Auth::requireAdmin();
        $id = (int) ($params['id'] ?? 0);
        $srv = Database::fetchOne('SELECT * FROM servers WHERE id = :id LIMIT 1', ['id' => $id]);
        if (!$srv) {
            flash('error', 'Server not found.');
            redirect(admin_url('setup/servers'));
        }
        $module = preg_replace('/[^a-z0-9_]/i', '', (string) $srv['module']);
        $file = base_path("modules/servers/{$module}/{$module}.php");
        if (!WhmcsBridge::includeModule($file)) {
            flash('error', "Server module '{$module}' not found.");
            redirect(admin_url('setup/servers'));
        }
        $fn = $module . '_ListAccounts';
        if (!function_exists($fn)) {
            flash('error', "Account sync is not supported by {$module} yet.");
            redirect(admin_url('setup/servers'));
        }

        $res = $fn($this->serverParams($srv));
        $remoteError = !empty($res['success']) ? null : (string) ($res['error'] ?? 'Failed to list remote accounts.');
        $remoteAccounts = !empty($res['success']) ? ($res['accounts'] ?? []) : [];

        // Also pull remote packages for display
        $pkgMap = [];
        $pkgFn = $module . '_ListPackages';
        if (function_exists($pkgFn)) {
            $pkgRes = $pkgFn($this->serverParams($srv));
            if (!empty($pkgRes['success'])) {
                foreach ($pkgRes['packages'] as $pk) {
                    $pkgMap[(string) ($pk['id'] ?? '')] = (string) ($pk['name'] ?? '');
                }
            }
        }

        // Local services for matching
        $localServices = Database::fetchAll(
            'SELECT hs.*, p.name AS product_name FROM hosting_services hs LEFT JOIN products p ON p.id = hs.product_id'
        );
        $byServerUser = [];
        $byDomain = [];
        foreach ($localServices as $ls) {
            if ((int) ($ls['server_id'] ?? 0) === $id && !empty($ls['username'])) {
                $byServerUser[strtolower((string) $ls['username'])] = $ls;
            }
            if (!empty($ls['domain'])) {
                $byDomain[strtolower((string) $ls['domain'])] = $ls;
            }
        }

        $rows = [];
        foreach ($remoteAccounts as $acc) {
            $uKey = strtolower((string) $acc['username']);
            $dKey = strtolower((string) $acc['domain']);
            $local = $byServerUser[$uKey] ?? ($dKey !== '' ? ($byDomain[$dKey] ?? null) : null);
            $pkgDisplay = $acc['package_name'] !== '' ? $acc['package_name'] : ($pkgMap[$acc['package_id']] ?? $acc['package_id']);
            $rows[] = [
                'remote'      => $acc,
                'pkg_display' => $pkgDisplay,
                'local'       => $local,
            ];
        }

        $products = Database::fetchAll('SELECT id, name FROM products ORDER BY id ASC');

        view('admin/setup/server_sync', [
            'pageTitle'   => 'Server Sync — ' . $srv['name'],
            'admin'       => $admin,
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'version'     => Settings::get('version', '1.0.0'),
            'cacheDriver' => Cache::driver(),
            'server'      => $srv,
            'rows'        => $rows,
            'products'    => $products,
            'remoteError' => $remoteError,
            'success'     => flash('success'),
            'error'       => flash('error'),
        ]);
    }

    public function runSyncServer(array $params): void
    {
        Auth::requireAdmin();
        $id = (int) ($params['id'] ?? 0);
        $srv = Database::fetchOne('SELECT * FROM servers WHERE id = :id LIMIT 1', ['id' => $id]);
        if (!$srv) {
            redirect(admin_url('setup/servers'));
        }
        $module = preg_replace('/[^a-z0-9_]/i', '', (string) $srv['module']);
        $file = base_path("modules/servers/{$module}/{$module}.php");
        if (!WhmcsBridge::includeModule($file)) {
            redirect(admin_url('setup/servers'));
        }
        $fn = $module . '_ListAccounts';
        $res = function_exists($fn) ? $fn($this->serverParams($srv)) : ['success' => false];
        if (empty($res['success'])) {
            flash('error', (string) ($res['error'] ?? 'Could not fetch remote accounts.'));
            redirect(admin_url("setup/servers/{$id}/sync"));
        }

        $selected = array_map('intval', is_array($_POST['selected'] ?? null) ? $_POST['selected'] : []);
        if (empty($selected)) {
            flash('error', 'No accounts selected for sync/import.');
            redirect(admin_url("setup/servers/{$id}/sync"));
        }

        $targetProdId = (int) ($_POST['target_product_id'] ?? 0);
        $pkgMap = [];
        $pkgFn = $module . '_ListPackages';
        if (function_exists($pkgFn)) {
            $pkgRes = $pkgFn($this->serverParams($srv));
            if (!empty($pkgRes['success'])) {
                foreach ($pkgRes['packages'] as $pk) {
                    $pkgMap[(string) ($pk['id'] ?? '')] = (string) ($pk['name'] ?? '');
                }
            }
        }

        $defaultGroupId = (int) Database::fetchColumn('SELECT id FROM product_groups ORDER BY id ASC LIMIT 1');
        if ($defaultGroupId <= 0) {
            Database::execute("INSERT INTO product_groups (name, slug, headline) VALUES ('Shared Hosting', 'shared-hosting', 'Imported Hosting Plans')");
            $defaultGroupId = (int) Database::lastInsertId();
        }

        $imported = 0;
        $updated  = 0;
        $accounts = $res['accounts'] ?? [];

        foreach ($selected as $idx) {
            if (!isset($accounts[$idx])) {
                continue;
            }
            $acc = $accounts[$idx];
            $username = (string) $acc['username'];
            $domain   = (string) $acc['domain'];
            $status   = (string) $acc['status'];
            $ip       = (string) $acc['primary_ip'];

            $existing = null;
            if ($username !== '') {
                $existing = Database::fetchOne(
                    'SELECT id FROM hosting_services WHERE server_id = :sid AND username = :u LIMIT 1',
                    ['sid' => $id, 'u' => $username]
                );
            }
            if (!$existing && $domain !== '') {
                $existing = Database::fetchOne('SELECT id FROM hosting_services WHERE domain = :d LIMIT 1', ['d' => $domain]);
            }

            if ($existing) {
                Database::execute(
                    'UPDATE hosting_services SET server_id = :sid, username = :u, status = :st, dedicated_ip = :ip WHERE id = :id',
                    ['sid' => $id, 'u' => $username, 'st' => $status, 'ip' => $ip, 'id' => (int) $existing['id']]
                );
                $updated++;
                continue;
            }

            // Resolve or auto-create client
            $email = filter_var($acc['email'], FILTER_VALIDATE_EMAIL)
                ? strtolower((string) $acc['email'])
                : strtolower(($username ?: 'user') . '@' . ($domain !== '' && str_contains($domain, '.') ? $domain : 'imported.local'));

            $clientId = (int) Database::fetchColumn('SELECT id FROM clients WHERE email = :e LIMIT 1', ['e' => $email]);
            if ($clientId <= 0) {
                $firstName = ucfirst($username ?: explode('@', $email)[0]);
                Database::execute(
                    'INSERT INTO clients (first_name, last_name, email, password_hash, status, created_at) VALUES (:fn, "", :em, :pw, "Active", NOW())',
                    ['fn' => $firstName, 'em' => $email, 'pw' => Auth::hashPassword(bin2hex(random_bytes(8)))]
                );
                $clientId = (int) Database::lastInsertId();
            }

            // Resolve or auto-create product for package
            $prodId = $targetProdId;
            if ($prodId <= 0) {
                $pkgKey = (string) ($acc['package_id'] !== '' ? $acc['package_id'] : ($acc['package_name'] ?: 'default'));
                $prodId = (int) Database::fetchColumn(
                    'SELECT id FROM products WHERE server_module = :m AND module_config LIKE :pat LIMIT 1',
                    ['m' => $module, 'pat' => '%"package":"' . $pkgKey . '"%']
                );
                if ($prodId <= 0) {
                    $pkgLabel = $acc['package_name'] ?: ($pkgMap[$pkgKey] ?? ('Plan ' . $pkgKey));
                    Database::execute(
                        'INSERT INTO products (group_id, type, name, server_module, module_config, auto_setup) VALUES (:gid, "hostingaccount", :n, :m, :cfg, "on_payment")',
                        ['gid' => $defaultGroupId, 'n' => $pkgLabel, 'm' => $module, 'cfg' => json_encode(['package' => $pkgKey])]
                    );
                    $prodId = (int) Database::lastInsertId();
                    Database::execute('INSERT INTO product_pricing (product_id, currency_id, monthly, annually) VALUES (:pid, 1, 2.99, 29.99)', ['pid' => $prodId]);
                }
            }

            Database::execute(
                'INSERT INTO hosting_services (client_id, product_id, server_id, domain, username, billing_cycle, amount, dedicated_ip, status, created_at)
                 VALUES (:cid, :pid, :sid, :dom, :u, "Monthly", 0.00, :ip, :st, NOW())',
                ['cid' => $clientId, 'pid' => $prodId, 'sid' => $id, 'dom' => $domain, 'u' => $username, 'ip' => $ip, 'st' => $status]
            );
            $imported++;
        }

        ProvisioningService::syncServerAccountCount($id);
        Cache::forget('admin:dashboard:stats');
        flash('success', "Server Sync complete: {$imported} imported, {$updated} updated.");
        redirect(admin_url("setup/servers/{$id}/sync"));
    }

    public function remotePackages(): void
    {
        Auth::requireAdmin();
        $module  = preg_replace('/[^a-z0-9_]/i', '', (string) ($_GET['module'] ?? 'boostoncp'));
        $groupId = (int) ($_GET['group_id'] ?? 0);
        $srv = ProvisioningService::pickDefaultServer($module, $groupId);
        if (!$srv) {
            json_response(['ok' => false, 'message' => 'No active server found for module ' . $module]);
        }
        $file = base_path("modules/servers/{$module}/{$module}.php");
        if (!WhmcsBridge::includeModule($file)) {
            json_response(['ok' => false, 'message' => 'Module missing.']);
        }
        $fn = $module . '_ListPackages';
        if (!function_exists($fn)) {
            json_response(['ok' => false, 'message' => 'Remote package listing not supported by ' . $module]);
        }
        $res = $fn($this->serverParams($srv));
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        json_response([
            'ok'       => !empty($res['success']),
            'packages' => $res['packages'] ?? [],
            'message'  => (string) ($res['error'] ?? ''),
        ]);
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
        $configs = Database::fetchAll("SELECT module_name, setting_key, setting_value FROM module_configs WHERE module_type = 'gateway'");
        $activeMap = [];
        foreach ($configs as $c) {
            $activeMap[$c['module_name']][$c['setting_key']] = $c['setting_value'];
        }

        $knownDesc = [
            'banktransfer'     => ['desc' => 'Accept bank deposits or manual payments.', 'cat' => 'Manual'],
            'mailin'           => ['desc' => 'Accept cheque or offline mail-in payments.', 'cat' => 'Manual'],
            'bkash'            => ['desc' => 'Bangladesh bKash merchant tokenized checkout.', 'cat' => 'Bangladesh'],
            'nagad'            => ['desc' => 'Nagad merchant payment gateway.', 'cat' => 'Bangladesh'],
            'rocket'           => ['desc' => 'DBBL Rocket mobile banking instructions.', 'cat' => 'Bangladesh'],
            'uddoktapay'       => ['desc' => 'UddoktaPay API v2 gateway (bKash/Nagad/Rocket/Cards).', 'cat' => 'Bangladesh'],
            'sslcommerz'       => ['desc' => 'SSLCommerz multi-channel Bangladesh gateway.', 'cat' => 'Bangladesh'],
            'stripe'           => ['desc' => 'International credit/debit cards via Stripe.', 'cat' => 'International'],
            'paypal'           => ['desc' => 'PayPal Standard checkout.', 'cat' => 'International'],
            'paypalcheckout'   => ['desc' => 'PayPal Express Checkout.', 'cat' => 'International'],
            'payeer'           => ['desc' => 'Payeer multi-currency gateway.', 'cat' => 'International'],
            'mpay'             => ['desc' => 'MPay online card & wallet checkout.', 'cat' => 'International'],
            'coinbasecommerce' => ['desc' => 'Coinbase Commerce Crypto Checkout.', 'cat' => 'Crypto'],
            'blockonomics'     => ['desc' => 'Decentralized Bitcoin (BTC) payments.', 'cat' => 'Crypto'],
        ];

        $gateways     = [];
        $schemaFields = [];
        $decValues    = [];
        foreach (ModuleLoader::listGatewayModules() as $slug) {
            $schema = ModuleLoader::getGatewaySchema($slug);
            $isActive = (($activeMap[$slug]['active'] ?? '0') === '1');
            $metaInfo = $knownDesc[$slug] ?? ['desc' => ucfirst($slug) . ' payment module', 'cat' => 'International'];
            $gateways[] = [
                'id'       => $slug,
                'name'     => $schema['name'],
                'desc'     => $metaInfo['desc'],
                'category' => $metaInfo['cat'],
                'active'   => $isActive,
            ];
            $schemaFields[$slug] = $schema['fields'];
            $decValues[$slug]    = GatewayConfig::getAll($slug);
        }

        usort($gateways, static fn($a, $b) => ($b['active'] <=> $a['active']) ?: strcmp($a['id'], $b['id']));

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

    public function registrars(): void
    {
        $admin = Auth::requireAdmin();
        $registrars = [];
        foreach (ModuleLoader::listRegistrarModules() as $slug) {
            $schema = ModuleLoader::getRegistrarSchema($slug);
            $registrars[] = [
                'id'     => $slug,
                'name'   => $schema['name'],
                'fields' => $schema['fields'],
                'values' => ModuleLoader::getRegistrarSettings($slug),
            ];
        }
        view('admin/setup/registrars', [
            'pageTitle'   => 'Domain Registrars',
            'admin'       => $admin,
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'version'     => Settings::get('version', '1.0.0'),
            'cacheDriver' => Cache::driver(),
            'registrars'  => $registrars,
            'success'     => flash('success'),
        ]);
    }

    public function saveRegistrarConfig(): void
    {
        Auth::requireAdmin();
        $module = preg_replace('/[^a-z0-9_]/i', '', (string) ($_POST['module'] ?? ''));
        $fields = $_POST['cfg'] ?? [];
        if ($module !== '' && is_array($fields)) {
            ModuleLoader::saveRegistrarSettings($module, $fields);
            flash('success', ucfirst($module) . ' registrar configuration saved.');
        }
        redirect(admin_url('setup/registrars'));
    }

    public function testRegistrarConfig(): void
    {
        Auth::requireAdmin();
        $module = preg_replace('/[^a-z0-9_]/i', '', (string) ($_POST['module'] ?? ''));
        $fields = is_array($_POST['cfg'] ?? null) ? $_POST['cfg'] : [];
        if ($module === '') {
            json_response(['ok' => false, 'message' => 'Missing registrar module name.']);
        }
        $res = ModuleLoader::testRegistrarConnection($module, $fields);
        json_response($res);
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
