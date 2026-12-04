<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Cache;
use App\Core\Database;
use App\Core\HookEngine;
use App\Core\Settings;
use App\Services\MailerService;
use App\Services\ProvisioningService;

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
        $invNum = 'INV-' . str_pad((string) $invoiceId, 5, '0', STR_PAD_LEFT);
        MailerService::sendTemplate('Invoice Created', $clientId, [
            'invoice_num' => $invNum,
            'total'       => format_currency($amount),
            'due_date'    => $dueDate,
            'invoice_url' => app_url("client/invoices/{$invoiceId}"),
        ]);
        flash('success', 'Invoice created.');
        redirect(admin_url("billing/invoices/{$invoiceId}"));
    }

    public function showInvoice(array $params): void
    {
        $admin = Auth::requireAdmin();
        $id = (int) ($params['id'] ?? 0);
        $invoice = Database::fetchOne(
            'SELECT i.*, c.first_name, c.last_name, c.company_name, c.email, c.address1, c.city, c.country, c.credit AS client_credit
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

    public function printInvoice(array $params): void
    {
        Auth::requireAdmin();
        $id = (int) ($params['id'] ?? 0);
        $invoice = Database::fetchOne(
            'SELECT i.*, c.first_name, c.last_name, c.company_name, c.email, c.address1, c.city, c.postcode, c.country
             FROM invoices i LEFT JOIN clients c ON c.id = i.client_id
             WHERE i.id = :id LIMIT 1',
            ['id' => $id]
        );
        if (!$invoice) {
            redirect(admin_url('billing/invoices'));
        }
        $items = Database::fetchAll('SELECT * FROM invoice_items WHERE invoice_id = :id ORDER BY id ASC', ['id' => $id]);
        $transactions = Database::fetchAll('SELECT * FROM transactions WHERE invoice_id = :id ORDER BY id DESC', ['id' => $id]);
        $companyName = Settings::get('company_name', 'Booston Billing');
        $companyEmail = Settings::get('system_email', '');
        $backUrl = admin_url("billing/invoices/{$id}");
        require base_path('templates/shared/invoice_print.php');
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
        $invStatus = Database::fetchColumn('SELECT status FROM invoices WHERE id = :id LIMIT 1', ['id' => $id]);
        if ($invStatus === 'Paid') {
            ProvisioningService::provisionPaidInvoice($id);
        }
        MailerService::sendTemplate('Invoice Payment Confirmation', (int) $invoice['client_id'], [
            'invoice_num' => $invoice['invoice_num'] ?: (string) $id,
            'amount'      => format_currency($amount),
            'gateway'     => ucfirst($gateway),
            'trans_id'    => $transId,
        ]);
        flash('success', 'Payment recorded.');
        redirect(admin_url("billing/invoices/{$id}"));
    }

    public function updateInvoice(array $params): void
    {
        $admin = Auth::requireAdmin();
        $id = (int) ($params['id'] ?? 0);
        $action = (string) ($_POST['action'] ?? '');
        $invoice = Database::fetchOne('SELECT i.*, c.email, c.credit AS client_credit FROM invoices i LEFT JOIN clients c ON c.id = i.client_id WHERE i.id = :id LIMIT 1', ['id' => $id]);
        if (!$invoice) {
            redirect(admin_url('billing/invoices'));
        }

        if ($action === 'mark_unpaid') {
            Database::execute('UPDATE invoices SET status = "Unpaid", date_paid = NULL WHERE id = :id', ['id' => $id]);
            flash('success', 'Invoice marked Unpaid.');
        } elseif ($action === 'mark_cancelled') {
            Database::execute('UPDATE invoices SET status = "Cancelled" WHERE id = :id', ['id' => $id]);
            flash('success', 'Invoice marked Cancelled.');
        } elseif ($action === 'mark_paid') {
            Database::execute('UPDATE invoices SET status = "Paid", date_paid = NOW() WHERE id = :id', ['id' => $id]);
            HookEngine::run('InvoicePaid', ['invoice_id' => $id]);
            ProvisioningService::provisionPaidInvoice($id);
            flash('success', 'Invoice marked Paid.');
        } elseif ($action === 'update_options') {
            Database::execute(
                'UPDATE invoices SET date_created = :dc, due_date = :dd, payment_method = :pm WHERE id = :id',
                ['dc' => $_POST['date_created'] ?? $invoice['date_created'], 'dd' => $_POST['due_date'] ?? $invoice['due_date'], 'pm' => $_POST['payment_method'] ?? $invoice['payment_method'], 'id' => $id]
            );
            flash('success', 'Invoice options updated.');
        } elseif ($action === 'save_notes') {
            Database::execute('UPDATE invoices SET notes = :n WHERE id = :id', ['n' => (string) ($_POST['notes'] ?? ''), 'id' => $id]);
            flash('success', 'Invoice notes saved.');
        } elseif ($action === 'add_item') {
            $desc = trim((string) ($_POST['description'] ?? ''));
            $amt  = (float) ($_POST['amount'] ?? 0);
            if ($desc !== '' && $amt != 0.0) {
                Database::transaction(static function () use ($id, $invoice, $desc, $amt): void {
                    Database::execute('INSERT INTO invoice_items (invoice_id, client_id, description, amount) VALUES (:iid, :cid, :d, :a)', ['iid' => $id, 'cid' => (int) $invoice['client_id'], 'd' => $desc, 'a' => $amt]);
                    $sum = (float) Database::fetchColumn('SELECT COALESCE(SUM(amount), 0) FROM invoice_items WHERE invoice_id = :iid', ['iid' => $id]);
                    Database::execute('UPDATE invoices SET subtotal = :s, total = GREATEST(0, :t - credit) WHERE id = :id', ['s' => $sum, 't' => $sum, 'id' => $id]);
                });
                flash('success', 'Line item added.');
            }
        } elseif ($action === 'apply_credit') {
            $amt = (float) ($_POST['credit_amount'] ?? 0);
            if ($amt > 0 && $amt <= (float) $invoice['client_credit']) {
                $newTotal = max(0.0, (float) $invoice['total'] - $amt);
                $status = $newTotal <= 0 ? 'Paid' : $invoice['status'];
                Database::transaction(static function () use ($id, $invoice, $amt, $newTotal, $status): void {
                    Database::execute('UPDATE clients SET credit = credit - :a WHERE id = :cid', ['a' => $amt, 'cid' => (int) $invoice['client_id']]);
                    Database::execute('UPDATE invoices SET credit = credit + :a, total = :tot, status = :st, date_paid = IF(:st2 = "Paid", NOW(), date_paid) WHERE id = :id', ['a' => $amt, 'tot' => $newTotal, 'st' => $status, 'st2' => $status, 'id' => $id]);
                });
                if ($status === 'Paid' && $invoice['status'] !== 'Paid') {
                    HookEngine::run('InvoicePaid', ['invoice_id' => $id]);
                    ProvisioningService::provisionPaidInvoice($id);
                }
                flash('success', 'Credit applied to invoice.');
            } else {
                flash('error', 'Insufficient client credit balance.');
            }
        } elseif ($action === 'refund') {
            $amt = (float) ($_POST['refund_amount'] ?? $invoice['total']);
            if ($amt > 0) {
                Database::transaction(static function () use ($id, $invoice, $amt): void {
                    Database::execute(
                        'INSERT INTO transactions (client_id, invoice_id, gateway, trans_id, description, amount_out, date) VALUES (:cid, :iid, :gw, :tid, :desc, :amt, NOW())',
                        ['cid' => (int) $invoice['client_id'], 'iid' => $id, 'gw' => $invoice['payment_method'], 'tid' => 'REF-' . strtoupper(bin2hex(random_bytes(4))), 'desc' => 'Refund Invoice #' . ($invoice['invoice_num'] ?: $id), 'amt' => $amt]
                    );
                    Database::execute('UPDATE invoices SET status = "Refunded" WHERE id = :id', ['id' => $id]);
                });
                \App\Services\MailerService::sendTemplate('Invoice Refund Confirmation', (int) $invoice['client_id'], [
                    'invoice_num' => $invoice['invoice_num'] ?: (string) $id,
                    'amount'      => format_currency($amt),
                ]);
                flash('success', 'Refund recorded.');
            }
        } elseif ($action === 'send_email' && !empty($invoice['email'])) {
            \App\Services\MailerService::send((int) $invoice['client_id'], (string) $invoice['email'], 'Invoice #' . ($invoice['invoice_num'] ?: $id), 'Your invoice total is ' . format_currency($invoice['total']) . ' due on ' . $invoice['due_date'] . '.');
            flash('success', 'Invoice email sent.');
        }

        Cache::forget('admin:dashboard:stats');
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
