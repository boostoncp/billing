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
        $q      = trim((string) ($_GET['q'] ?? ''));
        $gw     = trim((string) ($_GET['gateway'] ?? ''));
        $page   = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = max(10, min(200, (int) Settings::get('records_per_page', '25')));
        $offset = ($page - 1) * $perPage;

        $where = [];
        $params = [];
        if ($status !== '' && in_array($status, ['Draft', 'Unpaid', 'Paid', 'Overdue', 'Cancelled', 'Refunded'], true)) {
            $where[] = 'i.status = :status';
            $params['status'] = $status;
        }
        if ($gw !== '') {
            $where[] = 'i.payment_method = :gw';
            $params['gw'] = $gw;
        }
        if ($q !== '') {
            $where[] = '(i.invoice_num LIKE :q1 OR c.first_name LIKE :q2 OR c.last_name LIKE :q3 OR c.email LIKE :q4)';
            $like = '%' . $q . '%';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
            $params['q4'] = $like;
        }
        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        $total = (int) Database::fetchColumn("SELECT COUNT(*) FROM invoices i LEFT JOIN clients c ON c.id = i.client_id {$whereSql}", $params);
        $totalPages = max(1, (int) ceil($total / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
            $offset = ($page - 1) * $perPage;
        }

        $invoices = Database::fetchAll(
            "SELECT i.*, c.first_name, c.last_name
             FROM invoices i
             LEFT JOIN clients c ON c.id = i.client_id
             {$whereSql}
             ORDER BY i.id DESC LIMIT {$perPage} OFFSET {$offset}",
            $params
        );

        // Multi-currency Paid / Unpaid / Overdue summary
        $curTotals = Database::fetchAll(
            "SELECT COALESCE(cur.code, 'USD') AS code, COALESCE(cur.prefix, '$') AS prefix, COALESCE(cur.suffix, '') AS suffix,
                    COALESCE(SUM(CASE WHEN i.status='Paid' THEN i.total ELSE 0 END), 0) AS paid_sum,
                    COALESCE(SUM(CASE WHEN i.status='Unpaid' THEN i.total ELSE 0 END), 0) AS unpaid_sum,
                    COALESCE(SUM(CASE WHEN i.status='Overdue' THEN i.total ELSE 0 END), 0) AS overdue_sum
             FROM invoices i
             LEFT JOIN clients c ON c.id = i.client_id
             LEFT JOIN currencies cur ON cur.id = c.currency_id
             GROUP BY code, prefix, suffix"
        );

        view('admin/billing/invoices', [
            'pageTitle'   => 'Invoices',
            'admin'       => $admin,
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'version'     => Settings::get('version', '1.0.0'),
            'cacheDriver' => Cache::driver(),
            'invoices'    => $invoices,
            'curTotals'   => $curTotals,
            'total'       => $total,
            'page'        => $page,
            'totalPages'  => $totalPages,
            'status'      => $status,
            'q'           => $q,
            'gw'          => $gw,
            'gateways'    => \App\Services\ModuleLoader::listGatewayModules(),
            'success'     => flash('success'),
            'error'       => flash('error'),
        ]);
    }

    public function bulkInvoices(): void
    {
        Auth::requireAdmin();
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['inv_ids'] ?? [])))));
        $act = (string) ($_POST['bulk_action'] ?? '');
        if (empty($ids)) {
            flash('error', 'Select at least one invoice.');
            redirect(admin_url('billing/invoices'));
        }
        $count = 0;
        if ($act === 'merge' && count($ids) >= 2) {
            $inSql = implode(',', $ids);
            $rows = Database::fetchAll("SELECT * FROM invoices WHERE id IN ({$inSql}) ORDER BY id ASC");
            $cids = array_unique(array_column($rows, 'client_id'));
            if (count($cids) !== 1) {
                flash('error', 'Merge requires all selected invoices to belong to the same client.');
                redirect(admin_url('billing/invoices'));
            }
            $targetCid = (int) $cids[0];
            $newId = Database::transaction(static function () use ($rows, $inSql, $targetCid): int {
                $sub = array_sum(array_column($rows, 'subtotal'));
                $tot = array_sum(array_column($rows, 'total'));
                Database::execute('INSERT INTO invoices (client_id, date_created, due_date, subtotal, total, payment_method, status) VALUES (:cid, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 7 DAY), :s, :t, :pm, "Unpaid")', ['cid' => $targetCid, 's' => $sub, 't' => $tot, 'pm' => $rows[0]['payment_method'] ?: 'banktransfer']);
                $nid = (int) Database::lastInsertId();
                $num = 'INV-' . str_pad((string) $nid, 5, '0', STR_PAD_LEFT);
                Database::execute('UPDATE invoices SET invoice_num = :n WHERE id = :id', ['n' => $num, 'id' => $nid]);
                Database::execute("UPDATE invoice_items SET invoice_id = :nid WHERE invoice_id IN ({$inSql})", ['nid' => $nid]);
                Database::execute("UPDATE invoices SET status = 'Cancelled' WHERE id IN ({$inSql})");
                return $nid;
            });
            flash('success', "Merged " . count($rows) . " invoices into Invoice #{$newId}.");
            redirect(admin_url("billing/invoices/{$newId}"));
        }

        foreach ($ids as $iid) {
            if ($act === 'mark_paid') {
                Database::execute('UPDATE invoices SET status = "Paid", date_paid = NOW() WHERE id = :id', ['id' => $iid]);
                HookEngine::run('InvoicePaid', ['invoice_id' => $iid]);
                ProvisioningService::provisionPaidInvoice($iid);
                $count++;
            } elseif ($act === 'mark_unpaid') {
                Database::execute('UPDATE invoices SET status = "Unpaid", date_paid = NULL WHERE id = :id', ['id' => $iid]);
                $count++;
            } elseif ($act === 'mark_cancelled') {
                Database::execute('UPDATE invoices SET status = "Cancelled" WHERE id = :id', ['id' => $iid]);
                $count++;
            } elseif ($act === 'duplicate') {
                $src = Database::fetchOne('SELECT * FROM invoices WHERE id = :id LIMIT 1', ['id' => $iid]);
                if ($src) {
                    $newId = Database::transaction(static function () use ($src, $iid): int {
                        Database::execute('INSERT INTO invoices (client_id, date_created, due_date, subtotal, tax, tax_rate, total, payment_method, status) VALUES (:cid, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 7 DAY), :sub, :tax, :tr, :tot, :pm, "Unpaid")', ['cid' => (int) $src['client_id'], 'sub' => $src['subtotal'], 'tax' => $src['tax'], 'tr' => $src['tax_rate'], 'tot' => $src['total'], 'pm' => $src['payment_method']]);
                        $nid = (int) Database::lastInsertId();
                        Database::execute('UPDATE invoices SET invoice_num = :n WHERE id = :id', ['n' => 'INV-' . str_pad((string) $nid, 5, '0', STR_PAD_LEFT), 'id' => $nid]);
                        foreach (Database::fetchAll('SELECT * FROM invoice_items WHERE invoice_id = :iid', ['iid' => $iid]) as $it) {
                            Database::execute('INSERT INTO invoice_items (invoice_id, client_id, rel_type, rel_id, description, amount, taxed) VALUES (:iid, :cid, :rt, :rid, :d, :a, :tx)', ['iid' => $nid, 'cid' => (int) $src['client_id'], 'rt' => $it['rel_type'], 'rid' => $it['rel_id'], 'd' => $it['description'], 'a' => $it['amount'], 'tx' => $it['taxed']]);
                        }
                        return $nid;
                    });
                    $count++;
                }
            } elseif ($act === 'send_reminder') {
                $inv = Database::fetchOne('SELECT id, invoice_num, client_id, total, due_date FROM invoices WHERE id = :id LIMIT 1', ['id' => $iid]);
                if ($inv && MailerService::sendTemplate('Invoice Payment Reminder', (int) $inv['client_id'], [
                    'invoice_num' => $inv['invoice_num'] ?: (string) $inv['id'],
                    'total'       => format_currency($inv['total']),
                    'due_date'    => $inv['due_date'],
                    'invoice_url' => app_url('client/invoices/' . $inv['id']),
                ])) {
                    $count++;
                }
            } elseif ($act === 'delete') {
                if (($_POST['_danger_verified'] ?? '') !== '1') {
                    flash('error', 'Security verification required before deleting invoices.');
                    redirect(admin_url('billing/invoices'));
                }
                Database::execute('DELETE FROM invoice_items WHERE invoice_id = :id', ['id' => $iid]);
                Database::execute('DELETE FROM invoices WHERE id = :id', ['id' => $iid]);
                $count++;
            }
        }
        Cache::forget('admin:dashboard:stats');
        flash('success', "Processed {$act} on {$count} invoice(s).");
        redirect(admin_url('billing/invoices'));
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
        } elseif ($action === 'delete_items') {
            $itemIds = array_values(array_filter(array_map('intval', (array) ($_POST['item_ids'] ?? []))));
            if (!empty($itemIds)) {
                $inSql = implode(',', $itemIds);
                Database::transaction(static function () use ($id, $inSql): void {
                    Database::execute("DELETE FROM invoice_items WHERE invoice_id = :iid AND id IN ({$inSql})", ['iid' => $id]);
                    $sum = (float) Database::fetchColumn('SELECT COALESCE(SUM(amount), 0) FROM invoice_items WHERE invoice_id = :iid', ['iid' => $id]);
                    Database::execute('UPDATE invoices SET subtotal = :s, total = GREATEST(0, :t - credit) WHERE id = :id', ['s' => $sum, 't' => $sum, 'id' => $id]);
                });
                flash('success', count($itemIds) . ' line item(s) deleted and invoice recalculated.');
            }
        } elseif ($action === 'send_email' && !empty($invoice['email'])) {
            $tplName = trim((string) ($_POST['email_template'] ?? 'Invoice Created')) ?: 'Invoice Created';
            MailerService::sendTemplate($tplName, (int) $invoice['client_id'], [
                'invoice_num' => $invoice['invoice_num'] ?: (string) $id,
                'total'       => format_currency($invoice['total']),
                'amount'      => format_currency($invoice['total']),
                'due_date'    => $invoice['due_date'],
                'invoice_url' => app_url("client/invoices/{$id}"),
            ]);
            flash('success', "Sent '{$tplName}' email to client.");
        }

        Cache::forget('admin:dashboard:stats');
        redirect(admin_url("billing/invoices/{$id}"));
    }

    public function transactions(): void
    {
        $admin = Auth::requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $act = (string) ($_POST['act'] ?? '');
            $backUrl = admin_pagination_url('billing/transactions', max(1, (int) ($_POST['page'] ?? 1)), [
                'q'       => trim((string) ($_POST['q'] ?? '')),
                'gateway' => trim((string) ($_POST['gateway'] ?? '')),
                'from'    => trim((string) ($_POST['from'] ?? '')),
                'to'      => trim((string) ($_POST['to'] ?? '')),
            ], max(10, min(200, (int) ($_POST['per_page'] ?? 25))));

            if ($act === 'add') {
                $cid    = max(0, (int) ($_POST['client_id'] ?? 0));
                $iid    = max(0, (int) ($_POST['invoice_id'] ?? 0));
                $gw     = trim((string) ($_POST['gateway'] ?? 'manual')) ?: 'manual';
                $txid   = trim((string) ($_POST['trans_id'] ?? ''));
                $desc   = trim((string) ($_POST['description'] ?? 'Manual transaction'));
                $amtIn  = max(0.0, (float) ($_POST['amount_in'] ?? 0));
                $amtOut = max(0.0, (float) ($_POST['amount_out'] ?? 0));
                $fees   = max(0.0, (float) ($_POST['fees'] ?? 0));
                if ($cid > 0 && ($amtIn > 0 || $amtOut > 0)) {
                    Database::execute(
                        'INSERT INTO transactions (client_id, invoice_id, gateway, trans_id, description, amount_in, fees, amount_out, `date`)
                         VALUES (:cid, :iid, :gw, :txid, :d, :ai, :fe, :ao, NOW())',
                        [
                            'cid'  => $cid,
                            'iid'  => $iid > 0 ? $iid : null,
                            'gw'   => $gw,
                            'txid' => $txid !== '' ? $txid : ('MAN-' . time()),
                            'd'    => $desc !== '' ? $desc : 'Manual transaction',
                            'ai'   => $amtIn,
                            'fe'   => $fees,
                            'ao'   => $amtOut,
                        ]
                    );
                    Cache::forget('admin:dashboard:stats');
                    flash('success', 'Transaction added.');
                } else {
                    flash('error', 'Client and an Amount In or Amount Out value are required.');
                }
            } elseif ($act === 'delete') {
                $tid = (int) ($_POST['tx_id'] ?? 0);
                if ($tid > 0) {
                    Database::execute('DELETE FROM transactions WHERE id = :id', ['id' => $tid]);
                    Cache::forget('admin:dashboard:stats');
                    flash('success', "Transaction #{$tid} deleted.");
                }
            } elseif ($act === 'bulk_delete') {
                $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['tx_ids'] ?? [])))));
                if (empty($ids)) {
                    flash('error', 'Select at least one transaction.');
                    redirect($backUrl);
                }
                if (($_POST['_danger_verified'] ?? '') !== '1') {
                    flash('error', 'Security verification required before deleting transactions.');
                    redirect($backUrl);
                }
                $inSql = implode(',', $ids);
                Database::execute("DELETE FROM transactions WHERE id IN ({$inSql})");
                Cache::forget('admin:dashboard:stats');
                flash('success', 'Deleted ' . count($ids) . ' transaction(s).');
            }
            redirect($backUrl);
        }

        $q       = trim((string) ($_GET['q'] ?? ''));
        $gw      = trim((string) ($_GET['gateway'] ?? ''));
        $from    = trim((string) ($_GET['from'] ?? ''));
        $to      = trim((string) ($_GET['to'] ?? ''));
        $where   = [];
        $params  = [];
        if ($gw !== '') {
            $where[] = 't.gateway = :gw';
            $params['gw'] = $gw;
        }
        if ($from !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
            $where[] = 'DATE(t.`date`) >= :df';
            $params['df'] = $from;
        }
        if ($to !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            $where[] = 'DATE(t.`date`) <= :dt';
            $params['dt'] = $to;
        }
        if ($q !== '') {
            $where[] = '(t.trans_id LIKE :q1 OR t.description LIKE :q2 OR c.first_name LIKE :q3 OR c.last_name LIKE :q4)';
            $like = '%' . $q . '%';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
            $params['q4'] = $like;
        }
        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $csvRows = Database::fetchAll(
                "SELECT t.*, c.first_name, c.last_name
                 FROM transactions t
                 LEFT JOIN clients c ON c.id = t.client_id
                 {$whereSql}
                 ORDER BY t.id DESC LIMIT 5000",
                $params
            );
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="booston-transactions-' . date('Y-m-d') . '.csv"');
            $out = fopen('php://output', 'w');
            fputcsv($out, ['ID', 'Client', 'Invoice ID', 'Date', 'Gateway', 'Transaction ID', 'Description', 'Amount In', 'Fees', 'Amount Out']);
            foreach ($csvRows as $tx) {
                fputcsv($out, [
                    $tx['id'],
                    trim(($tx['first_name'] ?? '') . ' ' . ($tx['last_name'] ?? '')),
                    $tx['invoice_id'] ?? '',
                    $tx['date'],
                    $tx['gateway'],
                    $tx['trans_id'],
                    $tx['description'],
                    $tx['amount_in'],
                    $tx['fees'],
                    $tx['amount_out'],
                ]);
            }
            fclose($out);
            exit;
        }

        $total = (int) Database::fetchColumn(
            "SELECT COUNT(*) FROM transactions t LEFT JOIN clients c ON c.id = t.client_id {$whereSql}",
            $params
        );
        $pg = paginate_params($total);

        $transactions = Database::fetchAll(
            "SELECT t.*, c.first_name, c.last_name
             FROM transactions t
             LEFT JOIN clients c ON c.id = t.client_id
             {$whereSql}
             ORDER BY t.id DESC LIMIT {$pg['perPage']} OFFSET {$pg['offset']}",
            $params
        );

        $clients = Database::fetchAll('SELECT id, first_name, last_name FROM clients ORDER BY id DESC LIMIT 200');
        view('admin/billing/transactions', [
            'pageTitle'    => 'Transactions List',
            'admin'        => $admin,
            'companyName'  => Settings::get('company_name', 'Booston Billing'),
            'version'      => Settings::get('version', '1.0.0'),
            'cacheDriver'  => Cache::driver(),
            'transactions' => $transactions,
            'clients'      => $clients,
            'gateways'     => \App\Services\ModuleLoader::listGatewayModules(),
            'q'            => $q,
            'gw'           => $gw,
            'from'         => $from,
            'to'           => $to,
            'pg'           => $pg,
            'success'      => flash('success'),
            'error'        => flash('error'),
        ]);
    }
}
