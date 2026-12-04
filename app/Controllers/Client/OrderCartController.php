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

        Theme::orderform('checkout', [
            'pageTitle'   => 'Configure & Checkout — ' . $product['name'],
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'product'     => $product,
            'client'      => Auth::client(),
            'error'       => flash('error'),
        ]);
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

        $client = Auth::client();
        $clientId = $client ? (int) $client['id'] : 0;

        if ($clientId === 0) {
            $first = trim((string) ($_POST['first_name'] ?? ''));
            $last  = trim((string) ($_POST['last_name'] ?? ''));
            $email = trim((string) ($_POST['email'] ?? ''));
            $pass  = (string) ($_POST['password'] ?? '');
            if ($first === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 8) {
                flash('error', 'Please log in or provide valid registration details (8+ char password).');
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

        $finalAmount = max(0.0, $baseAmount - $discount);
        $orderNum = (string) random_int(10000000, 99999999);
        $dueDate  = date('Y-m-d', strtotime($cycle === 'Annually' ? '+1 year' : '+1 month'));

        $invoiceId = Database::transaction(static function () use ($clientId, $pid, $domain, $cycle, $gateway, $promo, $finalAmount, $orderNum, $dueDate, $product): int {
            Database::execute(
                'INSERT INTO invoices (client_id, date_created, due_date, subtotal, total, payment_method, status)
                 VALUES (:cid, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 7 DAY), :sub, :tot, :pm, :st)',
                ['cid' => $clientId, 'sub' => $finalAmount, 'tot' => $finalAmount, 'pm' => $gateway, 'st' => $finalAmount <= 0 ? 'Paid' : 'Unpaid']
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

            $svcUser = 'u' . $clientId . substr(bin2hex(random_bytes(3)), 0, 5);
            $svcPassEnc = defined('APP_KEY') && APP_KEY !== '' ? Crypto::encrypt(bin2hex(random_bytes(6)), APP_KEY) : '';
            Database::execute(
                'INSERT INTO hosting_services (client_id, order_id, product_id, domain, username, password_enc, billing_cycle, amount, next_due_date, status)
                 VALUES (:cid, :oid, :pid, :dom, :u, :p, :cyc, :amt, :due, "Pending")',
                ['cid' => $clientId, 'oid' => $orderId, 'pid' => $pid, 'dom' => $domain, 'u' => $svcUser, 'p' => $svcPassEnc, 'cyc' => $cycle, 'amt' => $finalAmount, 'due' => $dueDate]
            );
            $serviceId = (int) Database::lastInsertId();

            $desc = $product['name'] . ($domain !== '' ? " - {$domain}" : '') . " ({$cycle})";
            Database::execute(
                'INSERT INTO invoice_items (invoice_id, client_id, rel_type, rel_id, description, amount) VALUES (:iid, :cid, "Hosting", :sid, :d, :a)',
                ['iid' => $invId, 'cid' => $clientId, 'sid' => $serviceId, 'd' => $desc, 'a' => $finalAmount]
            );
            return $invId;
        });

        Cache::forget('admin:dashboard:stats');
        HookEngine::run('AfterShoppingCartCheckout', ['invoice_id' => $invoiceId]);
        $invNum = 'INV-' . str_pad((string) $invoiceId, 5, '0', STR_PAD_LEFT);
        MailerService::sendTemplate('Invoice Created', $clientId, [
            'invoice_num' => $invNum,
            'total'       => format_currency($finalAmount),
            'due_date'    => date('Y-m-d', strtotime('+7 days')),
            'invoice_url' => app_url("client/invoices/{$invoiceId}"),
        ]);
        redirect(app_url("client/invoices/{$invoiceId}"));
    }
}
