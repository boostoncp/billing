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
            'GetClients' => $this->getClients($input),
            'AddClient'  => $this->addClient($input, $adminId),
            'GetInvoices' => $this->getInvoices($input),
            'AddInvoicePayment' => $this->addInvoicePayment($input, $adminId),
            'ModuleCreate' => $this->moduleCreate($input, $adminId),
            'GetSystemStats' => $this->getSystemStats(),
            default => json_response(['result' => 'error', 'message' => 'Unsupported or missing action.'], 400),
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
}
