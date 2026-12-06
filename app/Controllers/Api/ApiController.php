<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\Cache;
use App\Core\Database;
use App\Core\Settings;
use App\Services\ProvisioningService;

/**
 * WHMCS-style External JSON REST API (/api/v1).
 * Auth via HTTP headers (X-API-Identifier, X-API-Secret) or POST body (identifier, secret).
 */
final class ApiController
{
    public function handle(): void
    {
        $allowedRaw = trim(Settings::get('api_allowed_ips', ''));
        if ($allowedRaw !== '') {
            $allowedIps = array_filter(array_map('trim', preg_split('/[\r\n,]+/', $allowedRaw) ?: []));
            if (!empty($allowedIps) && !in_array(client_ip(), $allowedIps, true)) {
                json_response(['result' => 'error', 'message' => 'API access denied for IP ' . client_ip() . '.'], 403);
            }
        }
        $rawJson = file_get_contents('php://input');
        $body    = ($rawJson !== false && $rawJson !== '') ? (json_decode($rawJson, true) ?: []) : [];
        $input   = array_merge($_POST, $body);

        $identifier = trim((string) ($_SERVER['HTTP_X_API_IDENTIFIER'] ?? $input['identifier'] ?? ''));
        $secret     = trim((string) ($_SERVER['HTTP_X_API_SECRET'] ?? $input['secret'] ?? ''));
        $action     = trim((string) ($input['action'] ?? $_GET['action'] ?? ''));

        if ($identifier === '' || $secret === '') {
            json_response(['result' => 'error', 'message' => 'Missing API credentials.'], 401);
        }

        $cred = Database::fetchOne(
            'SELECT * FROM api_credentials WHERE identifier = :id AND active = 1 LIMIT 1',
            ['id' => $identifier]
        );
        if (!$cred || !hash_equals((string) $cred['secret_hash'], hash('sha256', $secret))) {
            json_response(['result' => 'error', 'message' => 'Authentication failed.'], 401);
        }

        Database::execute('UPDATE api_credentials SET last_used_at = NOW() WHERE id = :id', ['id' => (int) $cred['id']]);
        $adminId = (int) $cred['admin_id'];

        match ($action) {
            'GetClients'        => $this->getClients($input),
            'AddClient'         => $this->addClient($input, $adminId),
            'GetInvoices'       => $this->getInvoices($input),
            'AddInvoicePayment' => $this->addInvoicePayment($input, $adminId),
            'GetOrders'         => $this->getOrders($input),
            'AcceptOrder'       => $this->acceptOrder($input, $adminId),
            'GetServices'       => $this->getServices($input),
            'GetTickets'        => $this->getTickets($input),
            'OpenTicket'        => $this->openTicket($input),
            'ModuleCreate'      => $this->moduleCreate($input, $adminId),
            'GetSystemStats'    => $this->getSystemStats(),
            default             => json_response(['result' => 'error', 'message' => 'Unsupported or missing action.'], 400),
        };
    }

    private function getClients(array $input): never
    {
        $limit = min(200, max(1, (int) ($input['limitnum'] ?? 50)));
        $rows = Database::fetchAll("SELECT id, first_name, last_name, company_name, email, status, created_at FROM clients ORDER BY id DESC LIMIT {$limit}");
        json_response(['result' => 'success', 'totalresults' => count($rows), 'clients' => $rows]);
    }

    private function addClient(array $input, int $adminId): never
    {
        $fn = trim((string) ($input['firstname'] ?? $input['first_name'] ?? ''));
        $ln = trim((string) ($input['lastname'] ?? $input['last_name'] ?? ''));
        $em = trim((string) ($input['email'] ?? ''));
        $pw = (string) ($input['password'] ?? bin2hex(random_bytes(8)));
        if ($fn === '' || !filter_var($em, FILTER_VALIDATE_EMAIL)) {
            json_response(['result' => 'error', 'message' => 'firstname and valid email required.'], 422);
        }
        if (Database::fetchColumn('SELECT id FROM clients WHERE email = :e LIMIT 1', ['e' => $em])) {
            json_response(['result' => 'error', 'message' => 'Email already exists.'], 409);
        }
        Database::execute(
            'INSERT INTO clients (first_name, last_name, email, password_hash, status) VALUES (:fn, :ln, :em, :pw, "Active")',
            ['fn' => $fn, 'ln' => $ln, 'em' => $em, 'pw' => Auth::hashPassword($pw)]
        );
        $cid = (int) Database::lastInsertId();
        Cache::forget('admin:dashboard:stats');
        json_response(['result' => 'success', 'clientid' => $cid]);
    }

    private function getInvoices(array $input): never
    {
        $cid = (int) ($input['userid'] ?? $input['client_id'] ?? 0);
        $rows = $cid > 0
            ? Database::fetchAll('SELECT id, invoice_num, client_id, date_created, due_date, total, status FROM invoices WHERE client_id = :cid ORDER BY id DESC LIMIT 100', ['cid' => $cid])
            : Database::fetchAll('SELECT id, invoice_num, client_id, date_created, due_date, total, status FROM invoices ORDER BY id DESC LIMIT 100');
        json_response(['result' => 'success', 'totalresults' => count($rows), 'invoices' => $rows]);
    }

    private function addInvoicePayment(array $input, int $adminId): never
    {
        $invId = (int) ($input['invoiceid'] ?? $input['invoice_id'] ?? 0);
        $trans = trim((string) ($input['transid'] ?? ('API-' . strtoupper(bin2hex(random_bytes(4))))));
        $gw    = trim((string) ($input['gateway'] ?? 'api'));
        $inv   = Database::fetchOne('SELECT * FROM invoices WHERE id = :id LIMIT 1', ['id' => $invId]);
        if (!$inv) {
            json_response(['result' => 'error', 'message' => 'Invoice not found.'], 404);
        }
        $amt = (float) ($input['amount'] ?? $inv['total']);
        Database::transaction(static function () use ($inv, $invId, $gw, $trans, $amt, $adminId): void {
            Database::execute(
                'INSERT INTO transactions (client_id, invoice_id, gateway, trans_id, description, amount_in, date) VALUES (:cid, :iid, :gw, :tid, :desc, :amt, NOW())',
                ['cid' => (int) $inv['client_id'], 'iid' => $invId, 'gw' => $gw, 'tid' => $trans, 'desc' => 'API Payment #' . $invId, 'amt' => $amt]
            );
            Database::execute('UPDATE invoices SET status = "Paid", date_paid = NOW() WHERE id = :id', ['id' => $invId]);
        });
        Cache::forget('admin:dashboard:stats');
        json_response(['result' => 'success', 'invoiceid' => $invId]);
    }

    private function moduleCreate(array $input, int $adminId): never
    {
        $svcId = (int) ($input['serviceid'] ?? $input['service_id'] ?? 0);
        $res = ProvisioningService::runAction($svcId, 'CreateAccount', $adminId);
        json_response(['result' => $res['ok'] ? 'success' : 'error', 'message' => $res['message']], $res['ok'] ? 200 : 400);
    }

    private function getSystemStats(): never
    {
        json_response([
            'result'  => 'success',
            'clients' => (int) Database::fetchColumn('SELECT COUNT(*) FROM clients'),
            'orders'  => (int) Database::fetchColumn('SELECT COUNT(*) FROM orders'),
            'unpaid'  => (int) Database::fetchColumn("SELECT COUNT(*) FROM invoices WHERE status IN ('Unpaid','Overdue')"),
        ]);
    }

    private function getOrders(array $input): never
    {
        $limit = min(200, max(1, (int) ($input['limitnum'] ?? 50)));
        $cid   = (int) ($input['userid'] ?? $input['client_id'] ?? 0);
        $rows  = $cid > 0
            ? Database::fetchAll("SELECT id, order_num, client_id, invoice_id, amount, payment_method, status, created_at FROM orders WHERE client_id = :cid ORDER BY id DESC LIMIT {$limit}", ['cid' => $cid])
            : Database::fetchAll("SELECT id, order_num, client_id, invoice_id, amount, payment_method, status, created_at FROM orders ORDER BY id DESC LIMIT {$limit}");
        json_response(['result' => 'success', 'totalresults' => count($rows), 'orders' => $rows]);
    }

    private function acceptOrder(array $input, int $adminId): never
    {
        $oid = (int) ($input['orderid'] ?? $input['order_id'] ?? 0);
        $ord = Database::fetchOne('SELECT * FROM orders WHERE id = :id LIMIT 1', ['id' => $oid]);
        if (!$ord) {
            json_response(['result' => 'error', 'message' => 'Order not found.'], 404);
        }
        Database::execute('UPDATE orders SET status = "Active" WHERE id = :id', ['id' => $oid]);
        $svcs = Database::fetchAll('SELECT id FROM hosting_services WHERE order_id = :oid AND status = "Pending"', ['oid' => $oid]);
        $provisioned = [];
        foreach ($svcs as $s) {
            $res = ProvisioningService::runAction((int) $s['id'], 'CreateAccount', $adminId);
            $provisioned[] = ['service_id' => (int) $s['id'], 'ok' => !empty($res['ok']), 'message' => $res['message'] ?? ''];
        }
        Cache::forget('admin:dashboard:stats');
        json_response(['result' => 'success', 'orderid' => $oid, 'provisioned' => $provisioned]);
    }

    private function getServices(array $input): never
    {
        $limit = min(200, max(1, (int) ($input['limitnum'] ?? 50)));
        $cid   = (int) ($input['userid'] ?? $input['client_id'] ?? 0);
        $rows  = $cid > 0
            ? Database::fetchAll("SELECT hs.id, hs.client_id, hs.product_id, p.name AS product_name, hs.domain, hs.billing_cycle, hs.recurring_amount, hs.next_due_date, hs.status FROM hosting_services hs LEFT JOIN products p ON p.id = hs.product_id WHERE hs.client_id = :cid ORDER BY hs.id DESC LIMIT {$limit}", ['cid' => $cid])
            : Database::fetchAll("SELECT hs.id, hs.client_id, hs.product_id, p.name AS product_name, hs.domain, hs.billing_cycle, hs.recurring_amount, hs.next_due_date, hs.status FROM hosting_services hs LEFT JOIN products p ON p.id = hs.product_id ORDER BY hs.id DESC LIMIT {$limit}");
        json_response(['result' => 'success', 'totalresults' => count($rows), 'services' => $rows]);
    }

    private function getTickets(array $input): never
    {
        $limit = min(200, max(1, (int) ($input['limitnum'] ?? 50)));
        $cid   = (int) ($input['userid'] ?? $input['client_id'] ?? 0);
        $rows  = $cid > 0
            ? Database::fetchAll("SELECT id, tid, department_id, client_id, subject, priority, status, last_reply_at FROM tickets WHERE client_id = :cid ORDER BY last_reply_at DESC LIMIT {$limit}", ['cid' => $cid])
            : Database::fetchAll("SELECT id, tid, department_id, client_id, subject, priority, status, last_reply_at FROM tickets ORDER BY last_reply_at DESC LIMIT {$limit}");
        json_response(['result' => 'success', 'totalresults' => count($rows), 'tickets' => $rows]);
    }

    private function openTicket(array $input): never
    {
        $cid     = (int) ($input['clientid'] ?? $input['userid'] ?? 0);
        $deptId  = max(1, (int) ($input['deptid'] ?? 1));
        $subject = trim((string) ($input['subject'] ?? ''));
        $message = trim((string) ($input['message'] ?? ''));
        $prio    = in_array($input['priority'] ?? 'Medium', ['Low', 'Medium', 'High'], true) ? (string) $input['priority'] : 'Medium';
        if ($cid <= 0 || $subject === '' || $message === '') {
            json_response(['result' => 'error', 'message' => 'clientid, subject, and message are required.'], 422);
        }
        $cl = Database::fetchOne('SELECT id, first_name, last_name, email FROM clients WHERE id = :id LIMIT 1', ['id' => $cid]);
        if (!$cl) {
            json_response(['result' => 'error', 'message' => 'Client not found.'], 404);
        }
        $tid = generate_ticket_tid();
        $ticketId = Database::transaction(static function () use ($tid, $deptId, $cl, $subject, $prio, $message): int {
            Database::execute(
                'INSERT INTO tickets (tid, department_id, client_id, name, email, subject, priority, status, last_reply_at) VALUES (:tid, :did, :cid, :nm, :em, :sub, :pri, "Open", NOW())',
                ['tid' => $tid, 'did' => $deptId, 'cid' => (int) $cl['id'], 'nm' => $cl['first_name'] . ' ' . $cl['last_name'], 'em' => $cl['email'], 'sub' => $subject, 'pri' => $prio]
            );
            $id = (int) Database::lastInsertId();
            Database::execute('INSERT INTO ticket_replies (ticket_id, client_id, message) VALUES (:tid, :cid, :msg)', ['tid' => $id, 'cid' => (int) $cl['id'], 'msg' => $message]);
            return $id;
        });
        Cache::forget('admin:dashboard:stats');
        json_response(['result' => 'success', 'id' => $ticketId, 'tid' => $tid]);
    }
}
