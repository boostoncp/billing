<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Cache;
use App\Core\Database;
use App\Core\HookEngine;
use App\Core\Settings;

final class BillingController
{
    public function invoices(): void
    {
        $admin = Auth::requireAdmin();
        $status = trim((string) ($_GET['status'] ?? ''));

        $whereSql = '';
        $params = [];
        if ($status !== '' && in_array($status, ['Draft', 'Unpaid', 'Paid', 'Overdue', 'Cancelled', 'Refunded'], true)) {
            $whereSql = 'WHERE i.status = :status';
            $params['status'] = $status;
        }

        $invoices = Database::fetchAll(
            "SELECT i.*, c.first_name, c.last_name
             FROM invoices i
             LEFT JOIN clients c ON c.id = i.client_id
             {$whereSql}
             ORDER BY i.id DESC LIMIT 100",
            $params
        );

        view('admin/billing/invoices', [
            'pageTitle'   => 'Invoices',
            'admin'       => $admin,
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'version'     => Settings::get('version', '1.0.0'),
            'cacheDriver' => Cache::driver(),
            'invoices'    => $invoices,
            'status'      => $status,
            'success'     => flash('success'),
            'error'       => flash('error'),
        ]);
    }

    public function showNewInvoice(): void
    {
        $admin = Auth::requireAdmin();
        $clients = Database::fetchAll('SELECT id, first_name, last_name, email FROM clients ORDER BY id DESC LIMIT 200');

        view('admin/billing/invoice_new', [
            'pageTitle'        => 'Create Invoice',
            'admin'            => $admin,
            'companyName'      => Settings::get('company_name', 'Booston Billing'),
            'version'          => Settings::get('version', '1.0.0'),
            'cacheDriver'      => Cache::driver(),
            'clients'          => $clients,
            'selectedClientId' => (int) ($_GET['client_id'] ?? 0),
            'error'            => flash('error'),
        ]);
    }

    public function storeInvoice(): void
    {
        $admin = Auth::requireAdmin();
        $clientId = (int) ($_POST['client_id'] ?? 0);
        $dueDate  = trim((string) ($_POST['due_date'] ?? date('Y-m-d', strtotime('+7 days'))));
        $desc     = trim((string) ($_POST['description'] ?? ''));
        $amount   = (float) ($_POST['amount'] ?? 0);

        if ($clientId <= 0 || $desc === '' || $amount <= 0) {
            flash('error', 'Client, description, and positive amount are required.');
            redirect(admin_url('billing/invoices/new'));
        }

        $invoiceId = Database::transaction(static function () use ($clientId, $dueDate, $desc, $amount, $admin): int {
            Database::execute(
                'INSERT INTO invoices (client_id, date_created, due_date, subtotal, total, payment_method, status)
                 VALUES (:cid, CURDATE(), :due, :sub, :tot, "banktransfer", "Unpaid")',
                ['cid' => $clientId, 'due' => $dueDate, 'sub' => $amount, 'tot' => $amount]
            );
            $id = (int) Database::lastInsertId();
            $invNum = 'INV-' . str_pad((string) $id, 5, '0', STR_PAD_LEFT);
            Database::execute('UPDATE invoices SET invoice_num = :n WHERE id = :id', ['n' => $invNum, 'id' => $id]);
            Database::execute(
                'INSERT INTO invoice_items (invoice_id, client_id, description, amount) VALUES (:iid, :cid, :d, :a)',
                ['iid' => $id, 'cid' => $clientId, 'd' => $desc, 'a' => $amount]
            );
            Database::execute(
                'INSERT INTO activity_logs (admin_id, client_id, description, ip_address, created_at) VALUES (:aid, :cid, :desc, :ip, NOW())',
                ['aid' => $admin['id'], 'cid' => $clientId, 'desc' => "Created Invoice {$invNum}", 'ip' => client_ip()]
            );
            return $id;
        });

        Cache::forget('admin:dashboard:stats');
        flash('success', 'Invoice created.');
        redirect(admin_url("billing/invoices/{$invoiceId}"));
    }

    public function showInvoice(array $params): void
    {
        $admin = Auth::requireAdmin();
        $id = (int) ($params['id'] ?? 0);
        $invoice = Database::fetchOne(
            'SELECT i.*, c.first_name, c.last_name, c.company_name, c.email, c.address1, c.city, c.country
             FROM invoices i
             LEFT JOIN clients c ON c.id = i.client_id
             WHERE i.id = :id LIMIT 1',
            ['id' => $id]
        );
        if (!$invoice) {
            flash('error', 'Invoice not found.');
            redirect(admin_url('billing/invoices'));
        }

        $items = Database::fetchAll('SELECT * FROM invoice_items WHERE invoice_id = :id ORDER BY id ASC', ['id' => $id]);
        $transactions = Database::fetchAll('SELECT * FROM transactions WHERE invoice_id = :id ORDER BY id DESC', ['id' => $id]);

        view('admin/billing/invoice_view', [
            'pageTitle'    => 'Invoice #' . ($invoice['invoice_num'] ?: $id),
            'admin'        => $admin,
            'companyName'  => Settings::get('company_name', 'Booston Billing'),
            'version'      => Settings::get('version', '1.0.0'),
            'cacheDriver'  => Cache::driver(),
            'invoice'      => $invoice,
            'items'        => $items,
            'transactions' => $transactions,
            'success'      => flash('success'),
            'error'        => flash('error'),
        ]);
    }

    public function addPayment(array $params): void
    {
        $admin = Auth::requireAdmin();
        $id = (int) ($params['id'] ?? 0);
        $gateway = trim((string) ($_POST['gateway'] ?? 'banktransfer'));
        $transId = trim((string) ($_POST['trans_id'] ?? ('TXN-' . strtoupper(bin2hex(random_bytes(4))))));
        $amount  = (float) ($_POST['amount'] ?? 0);

        $invoice = Database::fetchOne('SELECT * FROM invoices WHERE id = :id LIMIT 1', ['id' => $id]);
        if (!$invoice || $amount <= 0) {
            flash('error', 'Invalid invoice or payment amount.');
            redirect(admin_url("billing/invoices/{$id}"));
        }

        Database::transaction(static function () use ($invoice, $id, $gateway, $transId, $amount, $admin): void {
            Database::execute(
                'INSERT INTO transactions (client_id, invoice_id, gateway, trans_id, description, amount_in, date)
                 VALUES (:cid, :iid, :gw, :tid, :desc, :amt, NOW())',
                [
                    'cid'  => (int) $invoice['client_id'],
                    'iid'  => $id,
                    'gw'   => $gateway,
                    'tid'  => $transId,
                    'desc' => 'Invoice Payment #' . ($invoice['invoice_num'] ?: $id),
                    'amt'  => $amount,
                ]
            );
            $paidTotal = (float) Database::fetchColumn(
                'SELECT COALESCE(SUM(amount_in - amount_out), 0) FROM transactions WHERE invoice_id = :iid',
                ['iid' => $id]
            );
            if ($paidTotal >= (float) $invoice['total']) {
                Database::execute('UPDATE invoices SET status = "Paid", date_paid = NOW() WHERE id = :id', ['id' => $id]);
            }
            Database::execute(
                'INSERT INTO activity_logs (admin_id, client_id, description, ip_address, created_at) VALUES (:aid, :cid, :desc, :ip, NOW())',
                ['aid' => $admin['id'], 'cid' => (int) $invoice['client_id'], 'desc' => "Added payment {$transId} to Invoice #{$id}", 'ip' => client_ip()]
            );
        });

        Cache::forget('admin:dashboard:stats');
        HookEngine::run('InvoicePaid', ['invoice_id' => $id]);
        flash('success', 'Payment recorded.');
        redirect(admin_url("billing/invoices/{$id}"));
    }

    public function transactions(): void
    {
        $admin = Auth::requireAdmin();
        $transactions = Database::fetchAll(
            'SELECT t.*, c.first_name, c.last_name
             FROM transactions t
             LEFT JOIN clients c ON c.id = t.client_id
             ORDER BY t.id DESC LIMIT 100'
        );

        view('admin/billing/transactions', [
            'pageTitle'    => 'Transactions List',
            'admin'        => $admin,
            'companyName'  => Settings::get('company_name', 'Booston Billing'),
            'version'      => Settings::get('version', '1.0.0'),
            'cacheDriver'  => Cache::driver(),
            'transactions' => $transactions,
        ]);
    }
}
