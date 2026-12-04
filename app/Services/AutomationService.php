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

        $stats = [
            'invoices_generated' => 0,
            'invoices_overdue'   => 0,
            'services_suspended' => 0,
        ];

        // 1. Generate renewal invoices for active services due within $invoiceDaysBefore days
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
               AND NOT EXISTS (
                   SELECT 1 FROM invoice_items ii
                   JOIN invoices i ON i.id = ii.invoice_id
                   WHERE ii.rel_type = 'Hosting'
                     AND ii.rel_id = hs.id
                     AND i.status IN ('Unpaid', 'Overdue')
               )",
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

        Settings::set('cron_last_run', date('Y-m-d H:i:s'));
        Settings::set('cron_last_summary', json_encode($stats));
        Cache::forget('admin:dashboard:stats');

        Database::execute(
            'INSERT INTO activity_logs (description, ip_address, created_at) VALUES (:desc, :ip, NOW())',
            [
                'desc' => sprintf(
                    'Cron Run: %d invoices created, %d overdue, %d suspended',
                    $stats['invoices_generated'],
                    $stats['invoices_overdue'],
                    $stats['services_suspended']
                ),
                'ip' => client_ip(),
            ]
        );

        HookEngine::run('DailyCronJob', $stats);
        return $stats;
    }
}
