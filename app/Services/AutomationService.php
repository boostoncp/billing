<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Cache;
use App\Core\Database;
use App\Core\HookEngine;
use App\Core\Settings;

/**
 * Daily billing & provisioning automation engine.
 */
final class AutomationService
{
    public static function runAll(): array
    {
        $invoiceDaysBefore = max(1, (int) Settings::get('cron_invoice_days', '7'));
        $suspendDaysAfter  = max(1, (int) Settings::get('cron_suspend_days', '5'));
        $autoSuspend       = Settings::get('cron_auto_suspend', '1') === '1';
        $continuousGen     = Settings::get('continuous_invoice_gen', '0') === '1';

        $stats = [
            'invoices_generated' => 0,
            'invoices_overdue'   => 0,
            'late_fees_applied'  => 0,
            'services_suspended' => 0,
        ];

        // 1. Generate renewal invoices for active services due within $invoiceDaysBefore days
        $dupGuardSql = $continuousGen
            ? ''
            : "AND NOT EXISTS (
                   SELECT 1 FROM invoice_items ii
                   JOIN invoices i ON i.id = ii.invoice_id
                   WHERE ii.rel_type = 'Hosting'
                     AND ii.rel_id = hs.id
                     AND i.status IN ('Unpaid', 'Overdue')
               )";
        $dueServices = Database::fetchAll(
            "SELECT hs.*, p.name AS product_name, c.email AS client_email
             FROM hosting_services hs
             JOIN clients c ON c.id = hs.client_id
             LEFT JOIN products p ON p.id = hs.product_id
             WHERE hs.status = 'Active'
               AND hs.billing_cycle != 'Free'
               AND hs.amount > 0
               AND hs.next_due_date IS NOT NULL
               AND hs.next_due_date <= DATE_ADD(CURDATE(), INTERVAL :days DAY)
               {$dupGuardSql}",
            ['days' => $invoiceDaysBefore]
        );

        foreach ($dueServices as $svc) {
            Database::transaction(static function () use ($svc, &$stats): void {
                $amount = (float) $svc['amount'];
                $dueDate = (string) $svc['next_due_date'];
                $clientId = (int) $svc['client_id'];

                Database::execute(
                    'INSERT INTO invoices (client_id, date_created, due_date, subtotal, total, payment_method, status)
                     VALUES (:cid, CURDATE(), :due, :sub, :tot, "banktransfer", "Unpaid")',
                    ['cid' => $clientId, 'due' => $dueDate, 'sub' => $amount, 'tot' => $amount]
                );
                $invoiceId = (int) Database::lastInsertId();
                $invNum = 'INV-' . str_pad((string) $invoiceId, 5, '0', STR_PAD_LEFT);
                Database::execute('UPDATE invoices SET invoice_num = :n WHERE id = :id', ['n' => $invNum, 'id' => $invoiceId]);

                $desc = ($svc['product_name'] ?? 'Hosting Service')
                    . ($svc['domain'] !== '' ? ' - ' . $svc['domain'] : '')
                    . " ({$svc['billing_cycle']}) Renewal";

                Database::execute(
                    'INSERT INTO invoice_items (invoice_id, client_id, rel_type, rel_id, description, amount)
                     VALUES (:iid, :cid, "Hosting", :sid, :desc, :amt)',
                    ['iid' => $invoiceId, 'cid' => $clientId, 'sid' => (int) $svc['id'], 'desc' => $desc, 'amt' => $amount]
                );

                $stats['invoices_generated']++;
            });
        }

        // 2. Mark past-due Unpaid invoices as Overdue
        $stats['invoices_overdue'] = Database::execute(
            "UPDATE invoices SET status = 'Overdue' WHERE status = 'Unpaid' AND due_date < CURDATE()"
        );

        // 2b. Apply Late Fees to overdue invoices past late_fee_days (respecting client late_fee_override)
        $lateFeeAmt  = max(0.0, (float) Settings::get('late_fee_amount', '0'));
        $lateFeeDays = max(0, (int) Settings::get('late_fee_days', '3'));
        $lateFeeType = Settings::get('late_fee_type', 'Percentage') === 'Fixed' ? 'Fixed' : 'Percentage';
        if ($lateFeeAmt > 0) {
            $lateInvoices = Database::fetchAll(
                "SELECT i.id, i.client_id, i.subtotal, i.total
                 FROM invoices i
                 JOIN clients c ON c.id = i.client_id
                 WHERE i.status = 'Overdue'
                   AND (c.late_fee_override IS NULL OR c.late_fee_override = 0)
                   AND i.due_date <= DATE_SUB(CURDATE(), INTERVAL :days DAY)
                   AND NOT EXISTS (
                       SELECT 1 FROM invoice_items ii WHERE ii.invoice_id = i.id AND ii.rel_type = 'LateFee'
                   )",
                ['days' => $lateFeeDays]
            );
            foreach ($lateInvoices as $li) {
                $fee = $lateFeeType === 'Fixed'
                    ? round($lateFeeAmt, 2)
                    : round(((float) $li['total']) * ($lateFeeAmt / 100), 2);
                if ($fee > 0) {
                    Database::execute(
                        'INSERT INTO invoice_items (invoice_id, client_id, rel_type, description, amount, taxed) VALUES (:iid, :cid, "LateFee", "Late Payment Fee", :amt, 0)',
                        ['iid' => (int) $li['id'], 'cid' => (int) $li['client_id'], 'amt' => $fee]
                    );
                    Database::execute(
                        'UPDATE invoices SET subtotal = subtotal + :f1, total = total + :f2 WHERE id = :id',
                        ['f1' => $fee, 'f2' => $fee, 'id' => (int) $li['id']]
                    );
                    $stats['late_fees_applied']++;
                }
            }
        }

        // 3. Auto-suspend overdue services
        if ($autoSuspend) {
            $overdueServices = Database::fetchAll(
                "SELECT id FROM hosting_services
                 WHERE status = 'Active'
                   AND next_due_date IS NOT NULL
                   AND next_due_date <= DATE_SUB(CURDATE(), INTERVAL :days DAY)",
                ['days' => $suspendDaysAfter]
            );

            foreach ($overdueServices as $svc) {
                $res = ProvisioningService::runAction((int) $svc['id'], 'SuspendAccount', null);
                if ($res['ok']) {
                    $stats['services_suspended']++;
                }
            }
        }

        // 4. Registrar Domain Expiry & Status Sync
        $domainsSynced = 0;
        if (Settings::get('domain_sync_enabled', '1') === '1') {
            $syncDomains = Database::fetchAll(
                "SELECT * FROM domains
                 WHERE status = 'Active'
                   AND registrar IS NOT NULL
                   AND registrar != ''
                   AND registrar != 'manual'
                 ORDER BY id ASC
                 LIMIT 25"
            );
            foreach ($syncDomains as $dom) {
                try {
                    $slug = preg_replace('/[^a-z0-9_]/i', '', (string) ($dom['registrar'] ?? ''));
                    if ($slug === '') {
                        continue;
                    }
                    $caps = \App\Services\ModuleLoader::registrarCapabilities($slug);
                    if (empty($caps['Sync'])) {
                        continue;
                    }
                    $res = \App\Services\ModuleLoader::runRegistrarAction($dom, 'Sync');
                    if (!empty($res['ok']) && is_array($res['data'] ?? null)) {
                        $d = $res['data'];
                        $exp = trim((string) ($d['expirydate'] ?? ''));
                        $newStatus = !empty($d['expired']) ? 'Expired' : (string) $dom['status'];
                        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $exp)) {
                            Database::execute(
                                'UPDATE domains SET expiry_date = :exp, status = :st WHERE id = :id',
                                ['exp' => $exp, 'st' => $newStatus, 'id' => (int) $dom['id']]
                            );
                        } else {
                            Database::execute('UPDATE domains SET status = :st WHERE id = :id', ['st' => $newStatus, 'id' => (int) $dom['id']]);
                        }
                        $domainsSynced++;
                    }
                } catch (\Throwable) {
                }
            }
        }
        $stats['domains_synced'] = $domainsSynced;

        Settings::set('cron_last_run', date('Y-m-d H:i:s'));
        Settings::set('cron_last_summary', json_encode($stats));
        Cache::forget('admin:dashboard:stats');

        Database::execute(
            'INSERT INTO activity_logs (description, ip_address, created_at) VALUES (:desc, :ip, NOW())',
            [
                'desc' => sprintf(
                    'Cron Run: %d invoices created, %d overdue, %d suspended, %d domains synced',
                    $stats['invoices_generated'],
                    $stats['invoices_overdue'],
                    $stats['services_suspended'],
                    $domainsSynced
                ),
                'ip' => client_ip(),
            ]
        );

        HookEngine::run('DailyCronJob', $stats);
        return $stats;
    }
}
