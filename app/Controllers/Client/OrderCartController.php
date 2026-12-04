<?php
declare(strict_types=1);

namespace App\Controllers\Client;

use App\Core\Auth;
use App\Core\Cache;
use App\Core\Crypto;
use App\Core\Database;
use App\Core\HookEngine;
use App\Core\Settings;
use App\Core\Theme;
use App\Services\MailerService;
use App\Services\ModuleLoader;
use App\Services\ProvisioningService;

final class OrderCartController
{
    public function index(): void
    {
        $groupId = (int) ($_GET['group'] ?? 0);
        $groups = Database::fetchAll('SELECT * FROM product_groups WHERE hidden = 0 ORDER BY sort_order ASC, id ASC');
        if ($groupId === 0 && !empty($groups)) {
            $groupId = (int) $groups[0]['id'];
        }

        $products = $groupId > 0
            ? Database::fetchAll(
                'SELECT p.*, pp.monthly, pp.annually FROM products p LEFT JOIN product_pricing pp ON pp.product_id = p.id AND pp.currency_id = 1 WHERE p.group_id = :gid AND p.hidden = 0 ORDER BY p.sort_order ASC, p.id ASC',
                ['gid' => $groupId]
            )
            : [];

        Theme::orderform('index', [
            'pageTitle'   => 'Order Products & Services',
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'groups'      => $groups,
            'activeGroup' => $groupId,
            'products'    => $products,
        ]);
    }

    public function checkDomain(): void
    {
        $domain = strtolower(trim((string) ($_GET['domain'] ?? '')));
        if (!preg_match('/^[a-z0-9-]+(\.[a-z]{2,})+$/i', $domain)) {
            json_response(['ok' => false, 'message' => 'Enter a valid domain name (e.g. example.com).']);
        }
        $hasDns = checkdnsrr($domain, 'ANY') || checkdnsrr($domain, 'NS') || checkdnsrr($domain, 'A');
        json_response([
            'ok'        => true,
            'domain'    => $domain,
            'available' => !$hasDns,
            'message'   => $hasDns ? "{$domain} is already registered." : "Congratulations! {$domain} appears available!",
        ]);
    }

    public function configure(array $params): void
    {
        $pid = (int) ($params['id'] ?? 0);
        $product = Database::fetchOne(
            'SELECT p.*, pg.name AS group_name, pp.monthly, pp.annually FROM products p LEFT JOIN product_groups pg ON pg.id = p.group_id LEFT JOIN product_pricing pp ON pp.product_id = p.id AND pp.currency_id = 1 WHERE p.id = :id LIMIT 1',
            ['id' => $pid]
        );
        if (!$product) {
            redirect(app_url('cart'));
        }

        $configOptions = Database::fetchAll('SELECT * FROM configurable_options ORDER BY group_name ASC, id ASC');
        $addons = Database::fetchAll('SELECT * FROM product_addons WHERE hidden = 0 ORDER BY id ASC');
        $client = Auth::client();
        $taxRule = $this->resolveTaxRule($client ? (int) $client['id'] : 0);
        $activeGateways = $this->activeGateways();
        $addonsList = Settings::get('enable_cart_recommendations', '1') === '1' ? $addons : [];

        Theme::orderform('checkout', [
            'pageTitle'     => 'Configure & Checkout — ' . $product['name'],
            'companyName'   => Settings::get('company_name', 'Booston Billing'),
            'product'       => $product,
            'client'        => $client,
            'configOptions' => $configOptions,
            'addons'        => $addonsList,
            'taxRule'       => $taxRule,
            'gateways'      => $activeGateways,
            'error'         => flash('error'),
        ]);
    }

    public function checkPromo(): void
    {
        $code = strtoupper(trim((string) ($_GET['code'] ?? '')));
        if ($code === '') {
            json_response(['ok' => false, 'message' => 'Enter a promo code.']);
        }
        $pRow = Database::fetchOne('SELECT * FROM promotions WHERE code = :c LIMIT 1', ['c' => $code]);
        if (!$pRow) {
            json_response(['ok' => false, 'message' => 'Invalid promo code.']);
        }
        if ((int) $pRow['max_uses'] > 0 && (int) $pRow['uses'] >= (int) $pRow['max_uses']) {
            json_response(['ok' => false, 'message' => 'Promo code usage limit reached.']);
        }
        if (!empty($pRow['expires_at']) && $pRow['expires_at'] < date('Y-m-d')) {
            json_response(['ok' => false, 'message' => 'Promo code has expired.']);
        }
        json_response([
            'ok'      => true,
            'code'    => $pRow['code'],
            'type'    => $pRow['type'],
            'value'   => (float) $pRow['value'],
            'message' => "Promo applied: {$pRow['code']} (" . ($pRow['type'] === 'Percentage' ? $pRow['value'] . '% off' : format_currency($pRow['value']) . ' off') . ')',
        ]);
    }

    private function resolveTaxRule(int $clientId): array
    {
        if (Settings::get('enable_invoice_tax', '1') !== '1') {
            return ['name' => 'Tax', 'rate' => 0.0];
        }
        $country = '';
        if ($clientId > 0) {
            $cl = Database::fetchOne('SELECT country, tax_exempt FROM clients WHERE id = :id LIMIT 1', ['id' => $clientId]);
            if ($cl && !empty($cl['tax_exempt'])) {
                return ['name' => 'Tax Exempt', 'rate' => 0.0];
            }
            $country = strtoupper(trim((string) ($cl['country'] ?? '')));
        }
        if ($country !== '') {
            $rule = Database::fetchOne('SELECT name, rate FROM tax_rules WHERE UPPER(country) = :c ORDER BY level ASC, id ASC LIMIT 1', ['c' => $country]);
            if ($rule) {
                return ['name' => (string) $rule['name'], 'rate' => (float) $rule['rate']];
            }
        }
        $fallback = Database::fetchOne("SELECT name, rate FROM tax_rules WHERE country = '' ORDER BY level ASC, id ASC LIMIT 1");
        return $fallback
            ? ['name' => (string) $fallback['name'], 'rate' => (float) $fallback['rate']]
            : ['name' => 'Tax', 'rate' => 0.0];
    }

    private function activeGateways(): array
    {
        $rows = Database::fetchAll("SELECT module_name FROM module_configs WHERE module_type = 'gateway' AND setting_key = 'active' AND setting_value = '1'");
        if (!empty($rows)) {
            return array_column($rows, 'module_name');
        }
        return ModuleLoader::listGatewayModules() ?: ['banktransfer'];
    }

    public function checkout(): void
    {
        $pid     = (int) ($_POST['product_id'] ?? 0);
        $domain  = trim((string) ($_POST['domain'] ?? ''));
        $cycle   = ($_POST['billing_cycle'] ?? 'Monthly') === 'Annually' ? 'Annually' : 'Monthly';
        $promo   = strtoupper(trim((string) ($_POST['promo_code'] ?? '')));
        $gateway = preg_replace('/[^a-z0-9_]/i', '', (string) ($_POST['payment_method'] ?? 'banktransfer'));

        $product = Database::fetchOne(
            'SELECT p.*, pp.monthly, pp.annually FROM products p LEFT JOIN product_pricing pp ON pp.product_id = p.id AND pp.currency_id = 1 WHERE p.id = :id LIMIT 1',
            ['id' => $pid]
        );
        if (!$product) {
            redirect(app_url('cart'));
        }

        if (Settings::get('enable_tos', '0') === '1' && empty($_POST['tos_agreed'])) {
            flash('error', 'You must accept the Terms of Service before completing your order.');
            redirect(app_url("cart/configure/{$pid}"));
        }

        if (Settings::get('block_existing_domains', '0') === '1' && $domain !== '') {
            $existsDom = Database::fetchColumn(
                "SELECT id FROM hosting_services WHERE LOWER(domain) = :d AND status IN ('Active','Pending') LIMIT 1",
                ['d' => strtolower($domain)]
            );
            if ($existsDom) {
                flash('error', 'That domain is already registered in an active service on our system.');
                redirect(app_url("cart/configure/{$pid}"));
            }
        }

        $client = Auth::client();
        $clientId = $client ? (int) $client['id'] : 0;

        if ($clientId === 0) {
            $first = trim((string) ($_POST['first_name'] ?? ''));
            $last  = trim((string) ($_POST['last_name'] ?? ''));
            $email = trim((string) ($_POST['email'] ?? ''));
            $pass  = (string) ($_POST['password'] ?? '');
            $pwErr = check_password_policy($pass);
            if ($first === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $pwErr !== null) {
                flash('error', $pwErr ?: 'Please log in or provide valid registration details.');
                redirect(app_url("cart/configure/{$pid}"));
            }
            if (Database::fetchColumn('SELECT id FROM clients WHERE email = :e LIMIT 1', ['e' => $email])) {
                flash('error', 'Email already exists. Please sign in first.');
                redirect(app_url('login'));
            }
            Database::execute(
                'INSERT INTO clients (first_name, last_name, email, password_hash, status, created_at) VALUES (:fn, :ln, :em, :pw, "Active", NOW())',
                ['fn' => $first, 'ln' => $last, 'em' => $email, 'pw' => Auth::hashPassword($pass)]
            );
            $clientId = (int) Database::lastInsertId();
            MailerService::sendTemplate('Client Signup Welcome Email', $clientId);
            Auth::loginClientById($clientId);
        }

        $baseAmount = $cycle === 'Annually'
            ? max(0.0, (float) ($product['annually'] >= 0 ? $product['annually'] : $product['monthly']))
            : max(0.0, (float) ($product['monthly'] ?? 0));

        $discount = 0.0;
        if ($promo !== '') {
            $pRow = Database::fetchOne('SELECT * FROM promotions WHERE code = :c LIMIT 1', ['c' => $promo]);
            if ($pRow && ((int) $pRow['max_uses'] === 0 || (int) $pRow['uses'] < (int) $pRow['max_uses']) && (empty($pRow['expires_at']) || $pRow['expires_at'] >= date('Y-m-d'))) {
                if ($pRow['type'] === 'Percentage') {
                    $discount = round($baseAmount * ((float) $pRow['value'] / 100), 2);
                } elseif ($pRow['type'] === 'Fixed Amount') {
                    $discount = min($baseAmount, (float) $pRow['value']);
                }
                Database::execute('UPDATE promotions SET uses = uses + 1 WHERE id = :id', ['id' => (int) $pRow['id']]);
            }
        }

        // Configurable options & product addons
        $cycleMult = ($cycle === 'Annually') ? 12 : 1;
        $extraItems = [];
        $postedOpts = is_array($_POST['config_opt'] ?? null) ? $_POST['config_opt'] : [];
        if (!empty($postedOpts)) {
            $allOpts = Database::fetchAll('SELECT * FROM configurable_options');
            foreach ($allOpts as $opt) {
                $oid = (int) $opt['id'];
                $qty = (int) ($postedOpts[$oid] ?? 0);
                if ($qty > 0 && (float) $opt['monthly_price'] >= 0) {
                    $lineAmt = round((float) $opt['monthly_price'] * $qty * $cycleMult, 2);
                    $extraItems[] = [
                        'rel_type' => 'ConfigOption',
                        'rel_id'   => $oid,
                        'desc'     => $opt['group_name'] . ': ' . $opt['option_name'] . ($qty > 1 ? " x{$qty}" : ''),
                        'amount'   => $lineAmt,
                    ];
                }
            }
        }

        $postedAddons = is_array($_POST['addons'] ?? null) ? array_map('intval', $_POST['addons']) : [];
        if (!empty($postedAddons)) {
            $allAddons = Database::fetchAll('SELECT * FROM product_addons WHERE hidden = 0');
            foreach ($allAddons as $ad) {
                if (in_array((int) $ad['id'], $postedAddons, true)) {
                    $extraItems[] = [
                        'rel_type' => 'Addon',
                        'rel_id'   => (int) $ad['id'],
                        'desc'     => 'Addon: ' . $ad['name'] . ' (' . $ad['billing_cycle'] . ')',
                        'amount'   => (float) $ad['price'],
                    ];
                }
            }
        }

        $extrasSum = array_sum(array_column($extraItems, 'amount'));
        $discountedProduct = max(0.0, $baseAmount - $discount);
        $subtotal = round($discountedProduct + $extrasSum, 2);
        $taxRule  = $this->resolveTaxRule($clientId);
        $taxRate  = (float) $taxRule['rate'];
        $taxAmt   = $taxRate > 0 ? round($subtotal * ($taxRate / 100), 2) : 0.0;
        $finalAmount = round($subtotal + $taxAmt, 2);

        $orderNum = (string) random_int(10000000, 99999999);
        $dueDate  = date('Y-m-d', strtotime($cycle === 'Annually' ? '+1 year' : '+1 month'));
        $invDueDays = max(0, (int) Settings::get('invoice_due_days', '7'));
        $orderNotes = trim((string) ($_POST['order_notes'] ?? ''));

        $invoiceId = Database::transaction(static function () use ($clientId, $pid, $domain, $cycle, $gateway, $promo, $discountedProduct, $subtotal, $taxAmt, $taxRate, $finalAmount, $orderNum, $dueDate, $invDueDays, $orderNotes, $product, $extraItems): int {
            Database::execute(
                'INSERT INTO invoices (client_id, date_created, due_date, subtotal, tax, tax_rate, total, payment_method, status)
                 VALUES (:cid, CURDATE(), DATE_ADD(CURDATE(), INTERVAL :dueDays DAY), :sub, :tax, :tr, :tot, :pm, :st)',
                ['cid' => $clientId, 'dueDays' => $invDueDays, 'sub' => $subtotal, 'tax' => $taxAmt, 'tr' => $taxRate, 'tot' => $finalAmount, 'pm' => $gateway, 'st' => $finalAmount <= 0 ? 'Paid' : 'Unpaid']
            );
            $invId = (int) Database::lastInsertId();
            $invNum = 'INV-' . str_pad((string) $invId, 5, '0', STR_PAD_LEFT);
            Database::execute('UPDATE invoices SET invoice_num = :n WHERE id = :id', ['n' => $invNum, 'id' => $invId]);

            Database::execute(
                'INSERT INTO orders (order_num, client_id, invoice_id, payment_method, amount, promo_code, status, ip_address)
                 VALUES (:num, :cid, :iid, :pm, :amt, :pr, "Pending", :ip)',
                ['num' => $orderNum, 'cid' => $clientId, 'iid' => $invId, 'pm' => $gateway, 'amt' => $finalAmount, 'pr' => $promo, 'ip' => client_ip()]
            );
            $orderId = (int) Database::lastInsertId();

            $assignedSrv = ProvisioningService::pickDefaultServer((string) ($product['server_module'] ?: 'boostoncp'), (int) ($product['server_group_id'] ?? 0));
            $assignedSrvId = $assignedSrv ? (int) $assignedSrv['id'] : null;
            $svcUser = 'u' . $clientId . substr(bin2hex(random_bytes(3)), 0, 5);
            $svcPassEnc = defined('APP_KEY') && APP_KEY !== '' ? Crypto::encrypt(bin2hex(random_bytes(6)), APP_KEY) : '';
            Database::execute(
                'INSERT INTO hosting_services (client_id, order_id, product_id, server_id, domain, username, password_enc, billing_cycle, amount, next_due_date, status)
                 VALUES (:cid, :oid, :pid, :sid, :dom, :u, :p, :cyc, :amt, :due, "Pending")',
                ['cid' => $clientId, 'oid' => $orderId, 'pid' => $pid, 'sid' => $assignedSrvId, 'dom' => $domain, 'u' => $svcUser, 'p' => $svcPassEnc, 'cyc' => $cycle, 'amt' => $discountedProduct, 'due' => $dueDate]
            );
            $serviceId = (int) Database::lastInsertId();

            $desc = $product['name'] . ($domain !== '' ? " - {$domain}" : '') . " ({$cycle})";
            Database::execute(
                'INSERT INTO invoice_items (invoice_id, client_id, rel_type, rel_id, description, amount, taxed) VALUES (:iid, :cid, "Hosting", :sid, :d, :a, 1)',
                ['iid' => $invId, 'cid' => $clientId, 'sid' => $serviceId, 'd' => $desc, 'a' => $discountedProduct]
            );
            foreach ($extraItems as $ei) {
                Database::execute(
                    'INSERT INTO invoice_items (invoice_id, client_id, rel_type, rel_id, description, amount, taxed) VALUES (:iid, :cid, :rt, :rid, :d, :a, 1)',
                    ['iid' => $invId, 'cid' => $clientId, 'rt' => $ei['rel_type'], 'rid' => $ei['rel_id'], 'd' => $ei['desc'], 'a' => $ei['amount']]
                );
            }
            return $invId;
        });

        Cache::forget('admin:dashboard:stats');
        HookEngine::run('AfterShoppingCartCheckout', ['invoice_id' => $invoiceId]);
        if ($finalAmount <= 0) {
            ProvisioningService::provisionPaidInvoice($invoiceId);
        }
        $invNum = 'INV-' . str_pad((string) $invoiceId, 5, '0', STR_PAD_LEFT);
        if ($orderNotes !== '') {
            Database::execute(
                'INSERT INTO activity_logs (client_id, description, ip_address, created_at) VALUES (:cid, :d, :ip, NOW())',
                ['cid' => $clientId, 'd' => "Order #{$orderNum} notes: " . substr($orderNotes, 0, 420), 'ip' => client_ip()]
            );
        }
        MailerService::sendTemplate('Invoice Created', $clientId, [
            'invoice_num' => $invNum,
            'total'       => format_currency($finalAmount),
            'due_date'    => format_date(date('Y-m-d', strtotime("+{$invDueDays} days")), true),
            'invoice_url' => app_url("client/invoices/{$invoiceId}"),
        ]);
        $redirMode = Settings::get('auto_redirect_checkout', 'invoice');
        if ($redirMode === 'complete') {
            flash('success', "Order #{$orderNum} placed successfully!");
            redirect(app_url("client/invoices/{$invoiceId}"));
        }
        redirect(app_url("client/invoices/{$invoiceId}"));
    }
}
