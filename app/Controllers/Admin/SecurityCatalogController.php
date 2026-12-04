<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Cache;
use App\Core\Crypto;
use App\Core\Database;
use App\Core\Settings;
use App\Core\Totp;

final class SecurityCatalogController
{
    private function base(string $title): array
    {
        return [
            'pageTitle'   => $title,
            'admin'       => Auth::requireAdmin(),
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'version'     => Settings::get('version', '1.0.0'),
            'cacheDriver' => Cache::driver(),
            'success'     => flash('success'),
            'error'       => flash('error'),
        ];
    }

    public function apiCredentials(): void
    {
        $items = Database::fetchAll(
            'SELECT ac.*, a.username AS admin_user FROM api_credentials ac LEFT JOIN admins a ON a.id = ac.admin_id ORDER BY ac.id DESC'
        );
        view('admin/setup/api_credentials', $this->base('API Credentials') + [
            'items'     => $items,
            'newSecret' => flash('new_api_secret'),
            'newIdent'  => flash('new_api_ident'),
        ]);
    }

    public function createApiCredential(): void
    {
        $admin = Auth::requireAdmin();
        $desc = trim((string) ($_POST['description'] ?? 'API Client'));
        $ident = 'bb_' . bin2hex(random_bytes(10));
        $secret = bin2hex(random_bytes(24));

        Database::execute(
            'INSERT INTO api_credentials (admin_id, description, identifier, secret_hash) VALUES (:aid, :d, :id, :sh)',
            ['aid' => (int) $admin['id'], 'd' => $desc, 'id' => $ident, 'sh' => hash('sha256', $secret)]
        );
        flash('new_api_ident', $ident);
        flash('new_api_secret', $secret);
        flash('success', 'API Credential generated. Copy the Secret below—it will not be shown again.');
        redirect(admin_url('setup/api-credentials'));
    }

    public function revokeApiCredential(array $params): void
    {
        Auth::requireAdmin();
        Database::execute('DELETE FROM api_credentials WHERE id = :id', ['id' => (int) ($params['id'] ?? 0)]);
        flash('success', 'API credential revoked.');
        redirect(admin_url('setup/api-credentials'));
    }

    public function security(): void
    {
        $ips    = Database::fetchAll('SELECT * FROM banned_ips ORDER BY id DESC');
        $emails = Database::fetchAll('SELECT * FROM banned_emails ORDER BY id DESC');
        $roles  = Database::fetchAll('SELECT * FROM admin_roles ORDER BY id ASC');
        view('admin/setup/security', $this->base('Security & Access Control') + [
            'ips'    => $ips,
            'emails' => $emails,
            'roles'  => $roles,
        ]);
    }

    public function addBannedIp(): void
    {
        Auth::requireAdmin();
        $ip = trim((string) ($_POST['ip_address'] ?? ''));
        if (filter_var($ip, FILTER_VALIDATE_IP)) {
            Database::execute(
                'INSERT IGNORE INTO banned_ips (ip_address, reason) VALUES (:ip, :r)',
                ['ip' => $ip, 'r' => trim((string) ($_POST['reason'] ?? ''))]
            );
            flash('success', "IP {$ip} banned.");
        } else {
            flash('error', 'Invalid IP address.');
        }
        redirect(admin_url('setup/security'));
    }

    public function addBannedEmail(): void
    {
        Auth::requireAdmin();
        $em = strtolower(trim((string) ($_POST['domain_or_email'] ?? '')));
        if ($em !== '') {
            Database::execute('INSERT IGNORE INTO banned_emails (domain_or_email) VALUES (:e)', ['e' => $em]);
            flash('success', "Email/domain '{$em}' banned.");
        }
        redirect(admin_url('setup/security'));
    }

    public function toggle2fa(): void
    {
        $admin = Auth::requireAdmin();
        $action = (string) ($_POST['action'] ?? '');
        if ($action === 'disable') {
            Database::execute('UPDATE admins SET two_factor_secret = NULL WHERE id = :id', ['id' => (int) $admin['id']]);
            flash('success', 'Two-Factor Authentication disabled.');
        } elseif ($action === 'enable') {
            $secret = trim((string) ($_POST['secret'] ?? ''));
            $code   = trim((string) ($_POST['code'] ?? ''));
            if ($secret !== '' && Totp::verify($secret, $code)) {
                $stored = (defined('APP_KEY') && APP_KEY !== '') ? Crypto::encrypt($secret, APP_KEY) : $secret;
                Database::execute('UPDATE admins SET two_factor_secret = :s WHERE id = :id', ['s' => $stored, 'id' => (int) $admin['id']]);
                flash('success', 'Two-Factor Authentication enabled!');
            } else {
                flash('error', 'Invalid 6-digit verification code. 2FA not enabled.');
            }
        }
        redirect(admin_url('my-account'));
    }

    public function domainPricing(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $tld = '.' . ltrim(strtolower(trim((string) ($_POST['tld'] ?? ''))), '.');
            if (strlen($tld) > 1) {
                Database::execute(
                    'INSERT INTO domain_pricing (tld, registrar, register_price, transfer_price, renew_price)
                     VALUES (:t, :reg, :rp, :tp, :np)
                     ON DUPLICATE KEY UPDATE registrar=VALUES(registrar), register_price=VALUES(register_price), transfer_price=VALUES(transfer_price), renew_price=VALUES(renew_price)',
                    [
                        't'   => $tld,
                        'reg' => trim((string) ($_POST['registrar'] ?? 'resellerclub')),
                        'rp'  => (float) ($_POST['register_price'] ?? 12.99),
                        'tp'  => (float) ($_POST['transfer_price'] ?? 12.99),
                        'np'  => (float) ($_POST['renew_price'] ?? 12.99),
                    ]
                );
                flash('success', "Domain pricing for {$tld} saved.");
            }
            redirect(admin_url('setup/domain-pricing'));
        }
        $items = Database::fetchAll('SELECT * FROM domain_pricing ORDER BY sort_order ASC, id ASC');
        view('admin/setup/domain_pricing', $this->base('Domain Pricing') + ['items' => $items]);
    }

    public function configurableOptions(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $g = trim((string) ($_POST['group_name'] ?? ''));
            $n = trim((string) ($_POST['option_name'] ?? ''));
            if ($g !== '' && $n !== '') {
                Database::execute(
                    'INSERT INTO configurable_options (group_name, option_name, option_type, monthly_price) VALUES (:g, :n, :t, :p)',
                    ['g' => $g, 'n' => $n, 't' => in_array($_POST['option_type'] ?? 'dropdown', ['dropdown', 'quantity', 'yesno'], true) ? $_POST['option_type'] : 'dropdown', 'p' => (float) ($_POST['monthly_price'] ?? 0)]
                );
                flash('success', 'Configurable option added.');
            }
            redirect(admin_url('setup/configurable-options'));
        }
        $items = Database::fetchAll('SELECT * FROM configurable_options ORDER BY id DESC');
        view('admin/setup/configurable_options', $this->base('Configurable Options') + ['items' => $items]);
    }

    public function productAddons(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $n = trim((string) ($_POST['name'] ?? ''));
            if ($n !== '') {
                Database::execute(
                    'INSERT INTO product_addons (name, description, billing_cycle, price) VALUES (:n, :d, :b, :p)',
                    ['n' => $n, 'd' => trim((string) ($_POST['description'] ?? '')), 'b' => trim((string) ($_POST['billing_cycle'] ?? 'Monthly')), 'p' => (float) ($_POST['price'] ?? 0)]
                );
                flash('success', 'Product addon created.');
            }
            redirect(admin_url('setup/product-addons'));
        }
        $items = Database::fetchAll('SELECT * FROM product_addons ORDER BY id DESC');
        view('admin/setup/product_addons', $this->base('Product Addons') + ['items' => $items]);
    }
}
