<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Cache;
use App\Core\Crypto;
use App\Core\Database;
use App\Core\HookEngine;
use App\Core\Settings;
use App\Services\ProvisioningService;

final class OrdersController
{
    public function index(): void
    {
        $admin = Auth::requireAdmin();
        $status = trim((string) ($_GET['status'] ?? ''));

        $whereSql = '';
        $params = [];
        if ($status !== '' && in_array($status, ['Pending', 'Active', 'Fraud', 'Cancelled'], true)) {
            $whereSql = 'WHERE o.status = :status';
            $params['status'] = $status;
        }

        $orders = Database::fetchAll(
            "SELECT o.*, c.first_name, c.last_name, i.status AS invoice_status
             FROM orders o
             LEFT JOIN clients c ON c.id = o.client_id
             LEFT JOIN invoices i ON i.id = o.invoice_id
             {$whereSql}
             ORDER BY o.id DESC LIMIT 100",
            $params
        );

        view('admin/orders/index', [
            'pageTitle'   => 'Orders',
            'admin'       => $admin,
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'version'     => Settings::get('version', '1.0.0'),
            'cacheDriver' => Cache::driver(),
            'orders'      => $orders,
            'status'      => $status,
            'success'     => flash('success'),
            'error'       => flash('error'),
        ]);
    }

    public function showAdd(): void
    {
        $admin = Auth::requireAdmin();
        $clients = Database::fetchAll('SELECT id, first_name, last_name, email FROM clients WHERE status = "Active" ORDER BY id DESC LIMIT 200');
        $products = Database::fetchAll(
            'SELECT p.id, p.name, pg.name AS group_name, pp.monthly, pp.annually
             FROM products p
             LEFT JOIN product_groups pg ON pg.id = p.group_id
             LEFT JOIN product_pricing pp ON pp.product_id = p.id AND pp.currency_id = 1
             ORDER BY p.id DESC'
        );
        $servers = Database::fetchAll('SELECT id, name, module FROM servers WHERE disabled = 0 ORDER BY id ASC');

        view('admin/orders/add', [
            'pageTitle'        => 'Add New Order',
            'admin'            => $admin,
            'companyName'      => Settings::get('company_name', 'Booston Billing'),
            'version'          => Settings::get('version', '1.0.0'),
            'cacheDriver'      => Cache::driver(),
            'clients'          => $clients,
            'products'         => $products,
            'servers'          => $servers,
            'selectedClientId' => (int) ($_GET['client_id'] ?? 0),
            'error'            => flash('error'),
        ]);
    }

    public function store(): void
    {
        $admin = Auth::requireAdmin();
        $clientId  = (int) ($_POST['client_id'] ?? 0);
        $productId = (int) ($_POST['product_id'] ?? 0);
        $serverId  = (int) ($_POST['server_id'] ?? 0);
        $domain    = trim((string) ($_POST['domain'] ?? ''));
        $cycle     = in_array($_POST['billing_cycle'] ?? 'Monthly', ['Monthly', 'Annually'], true) ? (string) $_POST['billing_cycle'] : 'Monthly';
        $payment   = trim((string) ($_POST['payment_method'] ?? 'banktransfer'));

        if ($clientId <= 0 || $productId <= 0) {
            flash('error', 'Client and Product are required.');
            redirect(admin_url('orders/add'));
        }

        $product = Database::fetchOne(
            'SELECT p.*, pp.monthly, pp.annually FROM products p LEFT JOIN product_pricing pp ON pp.product_id = p.id AND pp.currency_id = 1 WHERE p.id = :id LIMIT 1',
            ['id' => $productId]
        );
        if (!$product) {
            flash('error', 'Selected product not found.');
            redirect(admin_url('orders/add'));
        }

        if ($serverId <= 0) {
            $autoSrv = ProvisioningService::pickDefaultServer((string) ($product['server_module'] ?: 'boostoncp'), (int) ($product['server_group_id'] ?? 0));
            $serverId = $autoSrv ? (int) $autoSrv['id'] : 0;
        }

        $amount = $cycle === 'Annually'
            ? max(0.0, (float) ($product['annually'] >= 0 ? $product['annually'] : $product['monthly']))
            : max(0.0, (float) ($product['monthly'] ?? 0));

        $orderNum = (string) random_int(10000000, 99999999);
        $dueDate = date('Y-m-d', strtotime($cycle === 'Annually' ? '+1 year' : '+1 month'));

        $orderId = Database::transaction(static function () use ($clientId, $productId, $serverId, $domain, $cycle, $payment, $amount, $orderNum, $dueDate, $product, $admin): int {
            Database::execute(
                'INSERT INTO invoices (client_id, date_created, due_date, subtotal, total, payment_method, status)
                 VALUES (:cid, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 7 DAY), :sub, :tot, :pm, "Unpaid")',
                ['cid' => $clientId, 'sub' => $amount, 'tot' => $amount, 'pm' => $payment]
            );
            $invoiceId = (int) Database::lastInsertId();
            $invNum = 'INV-' . str_pad((string) $invoiceId, 5, '0', STR_PAD_LEFT);
            Database::execute('UPDATE invoices SET invoice_num = :num WHERE id = :id', ['num' => $invNum, 'id' => $invoiceId]);

            Database::execute(
                'INSERT INTO orders (order_num, client_id, invoice_id, payment_method, amount, status, ip_address)
                 VALUES (:num, :cid, :iid, :pm, :amt, "Pending", :ip)',
                ['num' => $orderNum, 'cid' => $clientId, 'iid' => $invoiceId, 'pm' => $payment, 'amt' => $amount, 'ip' => client_ip()]
            );
            $orderId = (int) Database::lastInsertId();

            $svcUser = 'u' . $clientId . substr(bin2hex(random_bytes(3)), 0, 5);
            $svcPass = bin2hex(random_bytes(6));
            $svcPassEnc = defined('APP_KEY') && APP_KEY !== '' ? Crypto::encrypt($svcPass, APP_KEY) : '';

            Database::execute(
                'INSERT INTO hosting_services (client_id, order_id, product_id, server_id, domain, username, password_enc, billing_cycle, amount, next_due_date, status)
                 VALUES (:cid, :oid, :pid, :sid, :dom, :u, :p, :cyc, :amt, :due, "Pending")',
                [
                    'cid' => $clientId,
                    'oid' => $orderId,
                    'pid' => $productId,
                    'sid' => $serverId > 0 ? $serverId : null,
                    'dom' => $domain,
                    'u'   => $svcUser,
                    'p'   => $svcPassEnc,
                    'cyc' => $cycle,
                    'amt' => $amount,
                    'due' => $dueDate,
                ]
            );
            $serviceId = (int) Database::lastInsertId();

            $desc = $product['name'] . ($domain !== '' ? " - {$domain}" : '') . " ({$cycle})";
            Database::execute(
                'INSERT INTO invoice_items (invoice_id, client_id, rel_type, rel_id, description, amount)
                 VALUES (:iid, :cid, "Hosting", :sid, :desc, :amt)',
                ['iid' => $invoiceId, 'cid' => $clientId, 'sid' => $serviceId, 'desc' => $desc, 'amt' => $amount]
            );

            Database::execute(
                'INSERT INTO activity_logs (admin_id, client_id, description, ip_address, created_at) VALUES (:aid, :cid, :desc, :ip, NOW())',
                ['aid' => $admin['id'], 'cid' => $clientId, 'desc' => "Created Order #{$orderNum} (Invoice {$invNum})", 'ip' => client_ip()]
            );

            return $orderId;
        });

        Cache::forget('admin:dashboard:stats');
        HookEngine::run('AfterShoppingCartCheckout', ['order_id' => $orderId]);
        flash('success', "Order #{$orderNum} created.");
        redirect(admin_url("orders/{$orderId}"));
    }

    public function show(array $params): void
    {
        $admin = Auth::requireAdmin();
        $id = (int) ($params['id'] ?? 0);
        $order = Database::fetchOne(
            'SELECT o.*, c.first_name, c.last_name, c.email, i.invoice_num, i.status AS invoice_status
             FROM orders o
             LEFT JOIN clients c ON c.id = o.client_id
             LEFT JOIN invoices i ON i.id = o.invoice_id
             WHERE o.id = :id LIMIT 1',
            ['id' => $id]
        );
        if (!$order) {
            flash('error', 'Order not found.');
            redirect(admin_url('orders'));
        }

        $services = Database::fetchAll(
            'SELECT hs.*, p.name AS product_name FROM hosting_services hs LEFT JOIN products p ON p.id = hs.product_id WHERE hs.order_id = :oid',
            ['oid' => $id]
        );

        view('admin/orders/view', [
            'pageTitle'   => "Order #{$order['order_num']}",
            'admin'       => $admin,
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'version'     => Settings::get('version', '1.0.0'),
            'cacheDriver' => Cache::driver(),
            'order'       => $order,
            'services'    => $services,
            'success'     => flash('success'),
            'error'       => flash('error'),
        ]);
    }

    public function updateStatus(array $params): void
    {
        $admin = Auth::requireAdmin();
        $id = (int) ($params['id'] ?? 0);
        $action = (string) ($_POST['action'] ?? '');

        $order = Database::fetchOne('SELECT * FROM orders WHERE id = :id LIMIT 1', ['id' => $id]);
        if (!$order) {
            flash('error', 'Order not found.');
            redirect(admin_url('orders'));
        }

        if ($action === 'accept') {
            Database::execute('UPDATE orders SET status = "Active" WHERE id = :id', ['id' => $id]);
            $services = Database::fetchAll('SELECT id, server_id FROM hosting_services WHERE order_id = :oid', ['oid' => $id]);
            foreach ($services as $svc) {
                if (!empty($svc['server_id']) && isset($_POST['run_provision'])) {
                    ProvisioningService::runAction((int) $svc['id'], 'CreateAccount', (int) $admin['id']);
                } else {
                    Database::execute('UPDATE hosting_services SET status = "Active" WHERE id = :id', ['id' => (int) $svc['id']]);
                }
            }
            flash('success', 'Order accepted.');
        } elseif (in_array($action, ['fraud', 'cancel', 'pending'], true)) {
            $map = ['fraud' => 'Fraud', 'cancel' => 'Cancelled', 'pending' => 'Pending'];
            Database::execute('UPDATE orders SET status = :st WHERE id = :id', ['st' => $map[$action], 'id' => $id]);
            flash('success', "Order marked as {$map[$action]}.");
        }

        Cache::forget('admin:dashboard:stats');
        redirect(admin_url("orders/{$id}"));
    }
}
