<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Cache;
use App\Core\Database;
use App\Core\HookEngine;
use App\Core\Settings;

/**
 * Daily billing, domain, ticket & provisioning automation engine.
 */
final class AutomationService
{
    public static function runAll(): array
    {
        // Prevent overlapping concurrent cron runs via non-blocking file lock
        $lockDir = base_path('storage/cache');
        if (!is_dir($lockDir)) {
            @mkdir($lockDir, 0755, true);
        }
        $lockFp = @fopen($lockDir . '/cron.lock', 'c');
        if ($lockFp && !@flock($lockFp, LOCK_EX | LOCK_NB)) {
            @fclose($lockFp);
            return [
                'locked'              => true,
                'invoices_generated'  => 0,
                'domains_invoiced'    => 0,
                'addons_invoiced'     => 0,
                'invoices_overdue'    => 0,
                'late_fees_applied'   => 0,
                'services_suspended'  => 0,
                'services_terminated' => 0,
                'domains_synced'      => 0,
                'tickets_closed'      => 0,
                'tickets_escalated'   => 0,
                'emails_imported'     => 0,
                'emails_sent'         => 0,
                'credits_applied'     => 0,
                'tld_prices_synced'   => 0,
                'db_backup'           => '',
            ];
        }

        try {
            return self::executePipeline();
        } finally {
            if ($lockFp) {
                @flock($lockFp, LOCK_UN);
                @fclose($lockFp);
            }
        }
    }

    private static function executePipeline(): array
    {
        $invoiceDaysBefore = max(1, (int) Settings::get('cron_invoice_days', '7'));
        $suspendDaysAfter  = max(1, (int) Settings::get('cron_suspend_days', '5'));
        $autoSuspend       = Settings::get('cron_auto_suspend', '1') === '1';
        $autoTerminate     = Settings::get('cron_auto_terminate', '0') === '1';
        $terminateDays     = max(7, (int) Settings::get('cron_terminate_days', '30'));
        $closeTicketHours  = (int) Settings::get('cron_close_tickets_hours', (string) ((int) Settings::get('cron_close_tickets_days', '7') * 24));
        $continuousGen     = Settings::get('continuous_invoice_gen', '0') === '1';
        $sendEmails        = Settings::get('cron_send_emails', '1') === '1';
        $autoApplyCredit   = Settings::get('cron_auto_apply_credit', '1') === '1';

        $stats = [
            'invoices_generated'  => 0,
            'domains_invoiced'    => 0,
            'addons_invoiced'     => 0,
            'invoices_overdue'    => 0,
            'late_fees_applied'   => 0,
            'services_suspended'  => 0,
            'services_terminated' => 0,
            'domains_synced'      => 0,
            'tickets_closed'      => 0,
            'tickets_escalated'   => 0,
            'emails_imported'     => 0,
            'emails_sent'         => 0,
            'credits_applied'     => 0,
            'tld_prices_synced'   => 0,
            'db_backup'           => '',
        ];

        $taxEnabled = Settings::get('enable_invoice_tax', '1') === '1';

        // 1a. Generate renewal invoices for active hosting services due within $invoiceDaysBefore days
        $dupGuardSql = $continuousGen
            ? "AND NOT EXISTS (
                   SELECT 1 FROM invoice_items ii
                   JOIN invoices i ON i.id = ii.invoice_id
                   WHERE ii.rel_type = 'Hosting'
                     AND ii.rel_id = hs.id
                     AND i.due_date = hs.next_due_date
                     AND i.status != 'Cancelled'
               )"
            : "AND NOT EXISTS (
                   SELECT 1 FROM invoice_items ii
                   JOIN invoices i ON i.id = ii.invoice_id
                   WHERE ii.rel_type = 'Hosting'
                     AND ii.rel_id = hs.id
                     AND i.status IN ('Unpaid', 'Overdue')
               )";

        $dueServices = Database::fetchAll(
            "SELECT hs.*, p.name AS product_name, c.email AS client_email, c.country AS client_country, c.tax_exempt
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
            $desc = ($svc['product_name'] ?? 'Hosting Service')
                . ($svc['domain'] !== '' ? ' - ' . $svc['domain'] : '')
                . " ({$svc['billing_cycle']}) Renewal";

            $created = self::createRenewalInvoice(
                (int) $svc['client_id'],
                (string) ($svc['client_country'] ?? ''),
                !empty($svc['tax_exempt']),
                $taxEnabled,
                $autoApplyCredit,
                'Hosting',
                (int) $svc['id'],
                $desc,
                (float) $svc['amount'],
                (string) $svc['next_due_date'],
                $sendEmails,
                $stats
            );
            if ($created) {
                $stats['invoices_generated']++;
            }
        }

        // 1b. Generate renewal invoices for active domains (respecting do_not_renew)
        $domGuardSql = "AND NOT EXISTS (
            SELECT 1 FROM invoice_items ii
            JOIN invoices i ON i.id = ii.invoice_id
            WHERE ii.rel_type = 'Domain'
              AND ii.rel_id = d.id
              AND (i.status IN ('Unpaid', 'Overdue') OR i.due_date = d.next_due_date)
              AND i.status != 'Cancelled'
        )";
        $dueDomains = Database::fetchAll(
            "SELECT d.*, c.country AS client_country, c.tax_exempt
             FROM domains d
             JOIN clients c ON c.id = d.client_id
             WHERE d.status = 'Active'
               AND (d.do_not_renew IS NULL OR d.do_not_renew = 0)
               AND d.recurring_amount > 0
               AND d.next_due_date IS NOT NULL
               AND d.next_due_date <= DATE_ADD(CURDATE(), INTERVAL :days DAY)
               {$domGuardSql}",
            ['days' => $invoiceDaysBefore]
        );

        foreach ($dueDomains as $dom) {
            $yrs = max(1, (int) ($dom['registration_period'] ?? 1));
            $desc = 'Domain Renewal - ' . $dom['domain'] . " ({$yrs} Year" . ($yrs > 1 ? 's' : '') . ')';
            $created = self::createRenewalInvoice(
                (int) $dom['client_id'],
                (string) ($dom['client_country'] ?? ''),
                !empty($dom['tax_exempt']),
                $taxEnabled,
                $autoApplyCredit,
                'Domain',
                (int) $dom['id'],
                $desc,
                (float) $dom['recurring_amount'],
                (string) $dom['next_due_date'],
                $sendEmails,
                $stats
            );
            if ($created) {
                $stats['domains_invoiced']++;
                $stats['invoices_generated']++;
            }
        }

        // 1c. Generate renewal invoices for active recurring hosting addons
        $addonGuardSql = $continuousGen
            ? "AND NOT EXISTS (
                   SELECT 1 FROM invoice_items ii
                   JOIN invoices i ON i.id = ii.invoice_id
                   WHERE ii.rel_type = 'Addon'
                     AND ii.description LIKE CONCAT('%[ha:', ha.id, ']%')
                     AND i.due_date = ha.next_due_date
                     AND i.status != 'Cancelled'
               )"
            : "AND NOT EXISTS (
                   SELECT 1 FROM invoice_items ii
                   JOIN invoices i ON i.id = ii.invoice_id
                   WHERE ii.rel_type = 'Addon'
                     AND ii.description LIKE CONCAT('%[ha:', ha.id, ']%')
                     AND i.status IN ('Unpaid', 'Overdue')
               )";
        $dueAddons = Database::fetchAll(
            "SELECT ha.*, hs.client_id, hs.domain AS service_domain, c.country AS client_country, c.tax_exempt
             FROM hosting_addons ha
             JOIN hosting_services hs ON hs.id = ha.service_id
             JOIN clients c ON c.id = hs.client_id
             WHERE ha.status = 'Active'
               AND hs.status = 'Active'
               AND ha.billing_cycle NOT IN ('One Time', 'Free', 'Free Account')
               AND ha.recurring > 0
               AND ha.next_due_date IS NOT NULL
               AND ha.next_due_date <= DATE_ADD(CURDATE(), INTERVAL :days DAY)
               {$addonGuardSql}",
            ['days' => $invoiceDaysBefore]
        );
        foreach ($dueAddons as $ha) {
            $desc = 'Addon Renewal: ' . $ha['name']
                . ($ha['service_domain'] !== '' ? ' (' . $ha['service_domain'] . ')' : '')
                . " ({$ha['billing_cycle']}) [ha:{$ha['id']}]";
            $created = self::createRenewalInvoice(
                (int) $ha['client_id'],
                (string) ($ha['client_country'] ?? ''),
                !empty($ha['tax_exempt']),
                $taxEnabled,
                $autoApplyCredit,
                'Addon',
                (int) ($ha['addon_id'] ?? 0),
                $desc,
                (float) $ha['recurring'],
                (string) $ha['next_due_date'],
                $sendEmails,
                $stats
            );
            if ($created) {
                $stats['addons_invoiced']++;
                $stats['invoices_generated']++;
            }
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

        // 2c. Send Upcoming Payment Reminder + 3-Step Overdue Invoice Notices
        if ($sendEmails) {
            $unpaidDays = max(0, (int) Settings::get('cron_unpaid_reminder_days', '7'));
            if ($unpaidDays > 0) {
                $upcomingInv = Database::fetchAll(
                    "SELECT i.id, i.invoice_num, i.total, i.due_date, i.client_id
                     FROM invoices i
                     JOIN clients c ON c.id = i.client_id
                     WHERE i.status = 'Unpaid'
                       AND i.due_date >= CURDATE()
                       AND i.due_date <= DATE_ADD(CURDATE(), INTERVAL :days DAY)
                       AND (c.overdue_notices IS NULL OR c.overdue_notices = 1)
                     ORDER BY i.id ASC LIMIT 25",
                    ['days' => $unpaidDays]
                );
                foreach ($upcomingInv as $ui) {
                    $invNum = (string) ($ui['invoice_num'] ?: $ui['id']);
                    $sent = Database::fetchColumn(
                        "SELECT id FROM email_logs WHERE client_id = :cid AND subject LIKE :sub LIMIT 1",
                        ['cid' => (int) $ui['client_id'], 'sub' => '%Upcoming Payment Reminder%' . $invNum . '%']
                    );
                    if (!$sent && MailerService::sendTemplate('Invoice Payment Reminder', (int) $ui['client_id'], [
                        'invoice_num' => $invNum,
                        'total'       => format_currency($ui['total']),
                        'due_date'    => (string) $ui['due_date'],
                        'invoice_url' => app_url('client/invoices/' . (int) $ui['id']),
                    ])) {
                        $stats['emails_sent']++;
                    }
                }
            }

            $overdueStages = [
                ['days' => max(1, (int) Settings::get('cron_overdue_1_days', '1')), 'tpl' => 'First Invoice Overdue Notice',  'match' => 'First Overdue Notice%'],
                ['days' => max(2, (int) Settings::get('cron_overdue_2_days', '2')), 'tpl' => 'Second Invoice Overdue Notice', 'match' => 'Second Overdue Notice%'],
                ['days' => max(3, (int) Settings::get('cron_overdue_3_days', '3')), 'tpl' => 'Third Invoice Overdue Notice',  'match' => 'Final Overdue Notice%'],
            ];
            $overdueNotices = Database::fetchAll(
                "SELECT i.id, i.invoice_num, i.total, i.due_date, i.client_id, DATEDIFF(CURDATE(), i.due_date) AS days_past
                 FROM invoices i
                 JOIN clients c ON c.id = i.client_id
                 WHERE i.status = 'Overdue'
                   AND (c.overdue_notices IS NULL OR c.overdue_notices = 1)
                 ORDER BY i.id ASC LIMIT 30"
            );
            foreach ($overdueNotices as $ov) {
                $invNum = (string) ($ov['invoice_num'] ?: $ov['id']);
                $daysPast = (int) ($ov['days_past'] ?? 0);
                foreach ($overdueStages as $st) {
                    if ($daysPast < $st['days']) {
                        continue;
                    }
                    $already = Database::fetchColumn(
                        "SELECT id FROM email_logs WHERE client_id = :cid AND subject LIKE :m AND subject LIKE :n LIMIT 1",
                        ['cid' => (int) $ov['client_id'], 'm' => $st['match'], 'n' => '%' . $invNum . '%']
                    );
                    if (!$already) {
                        if (MailerService::sendTemplate($st['tpl'], (int) $ov['client_id'], [
                            'invoice_num' => $invNum,
                            'total'       => format_currency($ov['total']),
                            'due_date'    => (string) $ov['due_date'],
                            'invoice_url' => app_url('client/invoices/' . (int) $ov['id']),
                        ])) {
                            $stats['emails_sent']++;
                        }
                        break; // send at most 1 escalation email per invoice per run
                    }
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

        // 3b. Auto-terminate long-suspended services (disabled by default for safety)
        if ($autoTerminate) {
            $termServices = Database::fetchAll(
                "SELECT id FROM hosting_services
                 WHERE status = 'Suspended'
                   AND next_due_date IS NOT NULL
                   AND next_due_date <= DATE_SUB(CURDATE(), INTERVAL :days DAY)",
                ['days' => $terminateDays]
            );
            foreach ($termServices as $ts) {
                $res = ProvisioningService::runAction((int) $ts['id'], 'TerminateAccount', null);
                if ($res['ok']) {
                    $stats['services_terminated']++;
                }
            }
        }

        // 3c. Process Client Cancellation Requests (Immediate or End of Billing Period when due)
        AffiliateService::maturePendingCommissions();
        if (Settings::get('cron_process_cancellations', '1') === '1') {
            $cancels = Database::fetchAll(
                "SELECT cr.id AS req_id, cr.type, hs.id AS svc_id, hs.status AS svc_status, hs.next_due_date
                 FROM cancellation_requests cr
                 INNER JOIN hosting_services hs ON hs.id = cr.service_id
                 WHERE cr.status = 'Pending'
                   AND hs.status IN ('Active', 'Suspended')
                   AND (cr.type = 'Immediate' OR hs.next_due_date IS NULL OR hs.next_due_date <= CURDATE())
                 ORDER BY cr.id ASC LIMIT 25"
            );
            foreach ($cancels as $cr) {
                $res = ProvisioningService::runAction((int) $cr['svc_id'], 'TerminateAccount', null);
                if (!empty($res['ok'])) {
                    Database::execute("UPDATE cancellation_requests SET status = 'Completed' WHERE id = :id", ['id' => (int) $cr['req_id']]);
                    $stats['services_terminated']++;
                }
            }
        }

        // 4. Registrar Domain Expiry & Status Sync
        $syncNextDue = Settings::get('domain_sync_next_due', '1') === '1';
        $syncAdvDays = max(0, (int) Settings::get('domain_sync_advance_days', '0'));
        $syncNotify  = Settings::get('domain_sync_notify_only', '0') === '1';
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
                    $caps = ModuleLoader::registrarCapabilities($slug);
                    if (empty($caps['Sync'])) {
                        continue;
                    }
                    $res = ModuleLoader::runRegistrarAction($dom, 'Sync');
                    if (!empty($res['ok']) && is_array($res['data'] ?? null)) {
                        $d = $res['data'];
                        $exp = trim((string) ($d['expirydate'] ?? ''));
                        $newStatus = !empty($d['expired']) ? 'Expired' : (string) $dom['status'];
                        if (!$syncNotify) {
                            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $exp)) {
                                $dueCalc = $syncAdvDays > 0 ? date('Y-m-d', strtotime($exp . " -{$syncAdvDays} days")) : $exp;
                                if ($syncNextDue) {
                                    Database::execute(
                                        'UPDATE domains SET expiry_date = :exp, next_due_date = :due, status = :st WHERE id = :id',
                                        ['exp' => $exp, 'due' => $dueCalc, 'st' => $newStatus, 'id' => (int) $dom['id']]
                                    );
                                } else {
                                    Database::execute(
                                        'UPDATE domains SET expiry_date = :exp, status = :st WHERE id = :id',
                                        ['exp' => $exp, 'st' => $newStatus, 'id' => (int) $dom['id']]
                                    );
                                }
                            } else {
                                Database::execute('UPDATE domains SET status = :st WHERE id = :id', ['st' => $newStatus, 'id' => (int) $dom['id']]);
                            }
                        }
                        $stats['domains_synced']++;
                    }
                } catch (\Throwable) {
                }
            }
        }

        // 4b. Domain Upcoming Renewal & Expired Notices (Configurable 1st-5th Reminders)
        if ($sendEmails) {
            $freeDomRem = Settings::get('dom_rem_free', '0') === '1';
            $remRules = [
                ['days' => (int) Settings::get('dom_rem_1_days', '30'), 'when' => Settings::get('dom_rem_1_when', 'before')],
                ['days' => (int) Settings::get('dom_rem_2_days', '7'),  'when' => Settings::get('dom_rem_2_when', 'before')],
                ['days' => (int) Settings::get('dom_rem_3_days', '3'),  'when' => Settings::get('dom_rem_3_when', 'after')],
                ['days' => (int) Settings::get('dom_rem_4_days', '0'),  'when' => Settings::get('dom_rem_4_when', 'before')],
                ['days' => (int) Settings::get('dom_rem_5_days', '0'),  'when' => Settings::get('dom_rem_5_when', 'before')],
            ];
            $freeFilter = $freeDomRem ? '' : 'AND recurring_amount > 0';
            $domAlerts = Database::fetchAll(
                "SELECT id, client_id, domain, expiry_date, DATEDIFF(expiry_date, CURDATE()) AS days_left
                 FROM domains
                 WHERE status IN ('Active','Expired')
                   AND expiry_date IS NOT NULL
                   AND (do_not_renew IS NULL OR do_not_renew = 0)
                   {$freeFilter}
                 ORDER BY id ASC LIMIT 50"
            );
            foreach ($domAlerts as $da) {
                $daysLeft = (int) ($da['days_left'] ?? 0);
                foreach ($remRules as $rule) {
                    if ($rule['days'] <= 0) {
                        continue;
                    }
                    $targetLeft = ($rule['when'] === 'after') ? -$rule['days'] : $rule['days'];
                    $matched = ($rule['when'] === 'after')
                        ? ($daysLeft <= $targetLeft && $daysLeft >= ($targetLeft - 2))
                        : ($daysLeft <= $targetLeft && $daysLeft >= max(0, $targetLeft - 2));
                    if (!$matched) {
                        continue;
                    }
                    $isExpired = $daysLeft < 0;
                    $tplName = $isExpired ? 'Expired Domain Notice' : 'Upcoming Domain Renewal Notice';
                    $sent = Database::fetchColumn(
                        "SELECT id FROM email_logs WHERE client_id = :cid AND subject LIKE :dom AND created_at >= DATE_SUB(NOW(), INTERVAL 4 DAY) LIMIT 1",
                        ['cid' => (int) $da['client_id'], 'dom' => '%' . $da['domain'] . '%']
                    );
                    if (!$sent) {
                        if (MailerService::sendTemplate($tplName, (int) $da['client_id'], [
                            'domain'      => (string) $da['domain'],
                            'expiry_date' => (string) $da['expiry_date'],
                            'days_until'  => (string) max(0, $daysLeft),
                            'domain_url'  => app_url('client/domains/' . (int) $da['id']),
                        ])) {
                            $stats['emails_sent']++;
                        }
                    }
                    break;
                }
            }
        }

        // 5. Auto-close inactive answered support tickets + notify client (hours)
        if ($closeTicketHours > 0) {
            $closingTickets = Database::fetchAll(
                "SELECT id, tid, client_id, subject FROM tickets
                 WHERE status = 'Answered'
                   AND COALESCE(last_reply_at, created_at) <= DATE_SUB(NOW(), INTERVAL :hrs HOUR)
                 LIMIT 50",
                ['hrs' => $closeTicketHours]
            );
            foreach ($closingTickets as $ct) {
                Database::execute("UPDATE tickets SET status = 'Closed' WHERE id = :id", ['id' => (int) $ct['id']]);
                $stats['tickets_closed']++;
                if ($sendEmails && !empty($ct['client_id'])) {
                    if (MailerService::sendTemplate('Support Ticket Auto Close Notification', (int) $ct['client_id'], [
                        'tid'        => (string) $ct['tid'],
                        'subject'    => (string) $ct['subject'],
                        'ticket_url' => app_url('client/tickets/' . (int) $ct['id']),
                    ])) {
                        $stats['emails_sent']++;
                    }
                }
            }
        }

        // 6. Daily Currency Exchange Rate Auto-Sync & Optional Product Pricing Recalc
        if (Settings::get('cron_sync_exchange_rates', '1') === '1' && Settings::get('cron_fx_last_sync', '') < date('Y-m-d')) {
            try {
                $defCur = Database::fetchOne('SELECT id, code FROM currencies WHERE is_default = 1 LIMIT 1');
                $defId = (int) ($defCur['id'] ?? 1);
                $baseCode = strtoupper(trim((string) ($defCur['code'] ?? 'USD'))) ?: 'USD';
                $nonDef = Database::fetchAll('SELECT id, code FROM currencies WHERE is_default = 0');
                if (!empty($nonDef)) {
                    $ch = curl_init('https://open.er-api.com/v6/latest/' . urlencode($baseCode));
                    if ($ch !== false) {
                        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8, CURLOPT_HTTPHEADER => ['Accept: application/json']]);
                        $raw = curl_exec($ch);
                        $fx = is_string($raw) ? json_decode($raw, true) : null;
                        if (is_array($fx) && ($fx['result'] ?? '') === 'success' && is_array($fx['rates'] ?? null)) {
                            $syncProdPrices = Settings::get('cron_sync_product_prices', '0') === '1';
                            foreach ($nonDef as $nc) {
                                $cCode = strtoupper(trim((string) $nc['code']));
                                if (isset($fx['rates'][$cCode]) && (float) $fx['rates'][$cCode] > 0) {
                                    $newRate = round((float) $fx['rates'][$cCode], 6);
                                    Database::execute('UPDATE currencies SET rate = :r WHERE id = :id', ['r' => $newRate, 'id' => (int) $nc['id']]);
                                    if ($syncProdPrices) {
                                        $baseRows = Database::fetchAll('SELECT * FROM product_pricing WHERE currency_id = :did', ['did' => $defId]);
                                        foreach ($baseRows as $br) {
                                            Database::execute(
                                                'INSERT INTO product_pricing (product_id, currency_id, setup_fee, monthly, quarterly, semiannually, annually, biennially, triennially)
                                                 VALUES (:pid, :cid, :sf, :m, :q, :s, :a, :b, :t)
                                                 ON DUPLICATE KEY UPDATE setup_fee=VALUES(setup_fee), monthly=VALUES(monthly), quarterly=VALUES(quarterly), semiannually=VALUES(semiannually), annually=VALUES(annually), biennially=VALUES(biennially), triennially=VALUES(triennially)',
                                                [
                                                    'pid' => (int) $br['product_id'],
                                                    'cid' => (int) $nc['id'],
                                                    'sf'  => (float) $br['setup_fee'] > 0 ? round((float) $br['setup_fee'] * $newRate, 2) : (float) $br['setup_fee'],
                                                    'm'   => (float) $br['monthly'] > 0 ? round((float) $br['monthly'] * $newRate, 2) : (float) $br['monthly'],
                                                    'q'   => (float) $br['quarterly'] > 0 ? round((float) $br['quarterly'] * $newRate, 2) : (float) $br['quarterly'],
                                                    's'   => (float) $br['semiannually'] > 0 ? round((float) $br['semiannually'] * $newRate, 2) : (float) $br['semiannually'],
                                                    'a'   => (float) $br['annually'] > 0 ? round((float) $br['annually'] * $newRate, 2) : (float) $br['annually'],
                                                    'b'   => (float) $br['biennially'] > 0 ? round((float) $br['biennially'] * $newRate, 2) : (float) $br['biennially'],
                                                    't'   => (float) $br['triennially'] > 0 ? round((float) $br['triennially'] * $newRate, 2) : (float) $br['triennially'],
                                                ]
                                            );
                                        }
                                    }
                                }
                            }
                            Cache::forget('system:currencies:all');
                            Settings::set('cron_fx_last_sync', date('Y-m-d'));
                        }
                    }
                }
            } catch (\Throwable) {
            }
        }

        // 7. Client Status Auto-Update
        $clientMode = Settings::get('cron_client_status_mode', Settings::get('cron_update_client_status', '1') === '1' ? 'active_products' : 'disabled');
        if ($clientMode !== 'disabled') {
            Database::execute(
                "UPDATE clients c SET c.status = 'Active'
                 WHERE c.status = 'Inactive'
                   AND (EXISTS (SELECT 1 FROM hosting_services hs WHERE hs.client_id = c.id AND hs.status = 'Active')
                        OR EXISTS (SELECT 1 FROM domains d WHERE d.client_id = c.id AND d.status = 'Active'))"
            );
            $extraInactiveSql = ($clientMode === 'active_and_login') ? 'AND (c.last_login IS NULL OR c.last_login < DATE_SUB(NOW(), INTERVAL 3 MONTH))' : '';
            Database::execute(
                "UPDATE clients c SET c.status = 'Inactive'
                 WHERE c.status = 'Active'
                   AND c.created_at < DATE_SUB(NOW(), INTERVAL 7 DAY)
                   {$extraInactiveSql}
                   AND NOT EXISTS (SELECT 1 FROM hosting_services hs WHERE hs.client_id = c.id AND hs.status = 'Active')
                   AND NOT EXISTS (SELECT 1 FROM domains d WHERE d.client_id = c.id AND d.status = 'Active')"
            );
        }

        // 8. Log Pruning (if enabled)
        if (Settings::get('cron_log_prune_mode', 'never') === 'prune') {
            $pruneDays = max(7, (int) Settings::get('cron_log_prune_days', '30'));
            Database::execute('DELETE FROM gateway_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL :d DAY)', ['d' => $pruneDays]);
        }

        // 9. POP3/IMAP Email-to-Ticket Importer (when PHP imap extension is enabled)
        $stats['emails_imported'] = self::importSupportEmails($sendEmails, $stats);

        // 10. Support Ticket Escalation Rules
        $stats['tickets_escalated'] = self::runEscalationRules();

        // 11. Scheduled Domain TLD Wholesale Auto-Pricing Sync
        $stats['tld_prices_synced'] = DomainPricingSyncService::runScheduledIfDue();

        // 12. Daily Automated Compressed SQL Database Backup + Retention
        $stats['db_backup'] = DatabaseBackupService::runScheduledIfDue();

        Settings::set('cron_last_run', date('Y-m-d H:i:s'));
        Settings::set('cron_last_summary', json_encode($stats));
        Settings::set('cron_last_stats', json_encode($stats));
        Cache::forget('admin:dashboard:stats');

        Database::execute(
            'INSERT INTO activity_logs (description, ip_address, created_at) VALUES (:desc, :ip, NOW())',
            [
                'desc' => sprintf(
                    'Cron Run: %d invoices (%d domains), %d overdue, %d late fees, %d suspended, %d terminated, %d domains synced, %d tickets closed',
                    $stats['invoices_generated'],
                    $stats['domains_invoiced'],
                    $stats['invoices_overdue'],
                    $stats['late_fees_applied'],
                    $stats['services_suspended'],
                    $stats['services_terminated'],
                    $stats['domains_synced'],
                    $stats['tickets_closed']
                ),
                'ip' => client_ip(),
            ]
        );

        HookEngine::run('DailyCronJob', $stats);
        return $stats;
    }

    private static function createRenewalInvoice(
        int $clientId,
        string $country,
        bool $taxExempt,
        bool $taxEnabled,
        bool $autoApplyCredit,
        string $relType,
        int $relId,
        string $desc,
        float $subtotal,
        string $dueDate,
        bool $sendEmails,
        array &$stats
    ): bool {
        $taxRate = 0.0;
        if ($taxEnabled && !$taxExempt) {
            $rule = null;
            if ($country !== '') {
                $rule = Database::fetchOne('SELECT rate FROM tax_rules WHERE country = :c LIMIT 1', ['c' => strtoupper($country)]);
            }
            if (!$rule) {
                $rule = Database::fetchOne("SELECT rate FROM tax_rules WHERE country = '' OR country = '*' LIMIT 1");
            }
            $taxRate = $rule ? (float) $rule['rate'] : 0.0;
        }
        $taxAmt = $taxRate > 0 ? round($subtotal * ($taxRate / 100), 2) : 0.0;
        $total  = round($subtotal + $taxAmt, 2);

        $invId = 0;
        $invNum = '';
        $paidByCredit = false;

        Database::transaction(static function () use (
            $clientId, $relType, $relId, $desc, $subtotal, $taxAmt, $taxRate, $total, $dueDate,
            $autoApplyCredit, &$invId, &$invNum, &$paidByCredit, &$stats
        ): void {
            $creditApplied = 0.0;
            $status = 'Unpaid';
            if ($autoApplyCredit && $total > 0) {
                $bal = (float) Database::fetchColumn('SELECT credit FROM clients WHERE id = :id FOR UPDATE', ['id' => $clientId]);
                if ($bal > 0) {
                    $creditApplied = round(min($bal, $total), 2);
                    Database::execute('UPDATE clients SET credit = credit - :a WHERE id = :id', ['a' => $creditApplied, 'id' => $clientId]);
                    $stats['credits_applied']++;
                }
            }
            $netTotal = round(max(0.0, $total - $creditApplied), 2);
            if ($netTotal <= 0) {
                $status = 'Paid';
                $paidByCredit = true;
            }

            Database::execute(
                'INSERT INTO invoices (client_id, date_created, due_date, subtotal, tax, tax_rate, credit, total, payment_method, status, date_paid)
                 VALUES (:cid, CURDATE(), :due, :sub, :tax, :tr, :cr, :tot, "banktransfer", :st, IF(:st2 = "Paid", NOW(), NULL))',
                [
                    'cid' => $clientId,
                    'due' => $dueDate,
                    'sub' => $subtotal,
                    'tax' => $taxAmt,
                    'tr'  => $taxRate,
                    'cr'  => $creditApplied,
                    'tot' => $netTotal,
                    'st'  => $status,
                    'st2' => $status,
                ]
            );
            $invId = (int) Database::lastInsertId();
            $invNum = 'INV-' . str_pad((string) $invId, 5, '0', STR_PAD_LEFT);
            Database::execute('UPDATE invoices SET invoice_num = :n WHERE id = :id', ['n' => $invNum, 'id' => $invId]);

            Database::execute(
                'INSERT INTO invoice_items (invoice_id, client_id, rel_type, rel_id, description, amount, taxed)
                 VALUES (:iid, :cid, :rt, :rid, :desc, :amt, 1)',
                ['iid' => $invId, 'cid' => $clientId, 'rt' => $relType, 'rid' => $relId, 'desc' => $desc, 'amt' => $subtotal]
            );
        });

        if ($paidByCredit && $invId > 0) {
            HookEngine::run('InvoicePaid', ['invoice_id' => $invId]);
            ProvisioningService::provisionPaidInvoice($invId);
        } elseif ($sendEmails && $invId > 0) {
            $ok = MailerService::sendTemplate('Invoice Created', $clientId, [
                'invoice_num' => $invNum,
                'total'       => format_currency($total),
                'due_date'    => $dueDate,
                'invoice_url' => app_url('client/invoices/' . $invId),
            ]);
            if ($ok) {
                $stats['emails_sent']++;
            }
        }

        return $invId > 0;
    }

    private static function importSupportEmails(bool $sendEmails, array &$stats): int
    {
        if (!function_exists('imap_open')) {
            return 0;
        }
        $imported = 0;
        $spamRules = Database::fetchAll('SELECT type, content FROM ticket_spam_filters');
        $depts = Database::fetchAll('SELECT * FROM ticket_departments WHERE mail_config IS NOT NULL');
        foreach ($depts as $dept) {
            $mc = json_decode((string) ($dept['mail_config'] ?? '{}'), true);
            if (!is_array($mc) || empty($mc['host']) || empty($mc['email']) || empty($mc['pass'])) {
                continue;
            }
            $port = max(1, (int) ($mc['port'] ?? 993));
            $proto = in_array($port, [110, 995], true) ? 'pop3' : 'imap';
            $sslFlag = in_array($port, [993, 995], true) ? '/ssl' : '';
            $mboxStr = '{' . $mc['host'] . ':' . $port . '/' . $proto . $sslFlag . '/novalidate-cert}INBOX';
            $inbox = @imap_open($mboxStr, (string) $mc['email'], (string) $mc['pass'], 0, 1);
            if (!$inbox) {
                continue;
            }
            $emails = @imap_search($inbox, 'UNSEEN');
            if (is_array($emails)) {
                foreach (array_slice($emails, 0, 20) as $msgNo) {
                    $hdr = @imap_headerinfo($inbox, $msgNo);
                    $fromAddr = isset($hdr->from[0]->mailbox, $hdr->from[0]->host) ? strtolower($hdr->from[0]->mailbox . '@' . $hdr->from[0]->host) : '';
                    $fromName = trim((string) ($hdr->from[0]->personal ?? $fromAddr));
                    $subj = trim((string) (function_exists('imap_utf8') ? imap_utf8((string) ($hdr->subject ?? '')) : ($hdr->subject ?? 'Support Request')));
                    $body = trim(strip_tags((string) (@imap_fetchbody($inbox, $msgNo, '1') ?: '')));
                    @imap_setflag_full($inbox, (string) $msgNo, '\\Seen');
                    if ($fromAddr === '' || $body === '') continue;

                    $blocked = false;
                    foreach ($spamRules as $sr) {
                        $n = strtolower(trim((string) $sr['content']));
                        if ($n === '') continue;
                        if (($sr['type'] === 'sender' && str_contains($fromAddr, $n))
                            || ($sr['type'] === 'subject' && str_contains(strtolower($subj), $n))
                            || ($sr['type'] === 'phrase' && str_contains(strtolower($subj . ' ' . $body), $n))) {
                            $blocked = true;
                            break;
                        }
                    }
                    if ($blocked) continue;

                    $client = Database::fetchOne('SELECT id, first_name, last_name FROM clients WHERE LOWER(email) = :e LIMIT 1', ['e' => $fromAddr]);
                    if (!empty($dept['clients_only']) && !$client) {
                        continue;
                    }
                    $cid = $client ? (int) $client['id'] : null;

                    if (preg_match('/\[Ticket #([A-Z0-9-]+)\]/i', $subj, $m)) {
                        $tRow = Database::fetchOne('SELECT id FROM tickets WHERE tid = :tid LIMIT 1', ['tid' => strtoupper($m[1])]);
                        if ($tRow) {
                            Database::execute('INSERT INTO ticket_replies (ticket_id, client_id, message) VALUES (:tid, :cid, :msg)', ['tid' => (int) $tRow['id'], 'cid' => $cid, 'msg' => $body]);
                            Database::execute("UPDATE tickets SET status = 'Customer-Reply', last_reply_at = NOW() WHERE id = :id", ['id' => (int) $tRow['id']]);
                            $imported++;
                            continue;
                        }
                    }

                    $tid = generate_ticket_tid();
                    Database::execute(
                        'INSERT INTO tickets (tid, department_id, client_id, name, email, subject, priority, status, last_reply_at) VALUES (:tid, :did, :cid, :nm, :em, :sub, "Medium", "Open", NOW())',
                        ['tid' => $tid, 'did' => (int) $dept['id'], 'cid' => $cid, 'nm' => $fromName, 'em' => $fromAddr, 'sub' => substr($subj, 0, 200)]
                    );
                    $newTicketId = (int) Database::lastInsertId();
                    Database::execute('INSERT INTO ticket_replies (ticket_id, client_id, message) VALUES (:tid, :cid, :msg)', ['tid' => $newTicketId, 'cid' => $cid, 'msg' => $body]);
                    $imported++;
                    if ($sendEmails && empty($dept['no_autoresponder']) && $cid) {
                        if (MailerService::sendTemplate('Support Ticket Opened', $cid, ['tid' => $tid, 'subject' => $subj])) {
                            $stats['emails_sent']++;
                        }
                    }
                }
            }
            @imap_close($inbox);
        }
        return $imported;
    }

    private static function runEscalationRules(): int
    {
        $rules = Database::fetchAll('SELECT * FROM ticket_escalation_rules ORDER BY id ASC');
        if (empty($rules)) {
            return 0;
        }
        $escalated = 0;
        foreach ($rules as $r) {
            $mins = max(5, (int) ($r['elapsed_minutes'] ?? 60));
            $where = ["status != 'Closed'", 'COALESCE(last_reply_at, created_at) <= DATE_SUB(NOW(), INTERVAL :mins MINUTE)'];
            $params = ['mins' => $mins];
            if ((int) $r['department_id'] > 0) {
                $where[] = 'department_id = :did';
                $params['did'] = (int) $r['department_id'];
            }
            if ((string) $r['match_status'] !== '') {
                $where[] = 'status = :ms';
                $params['ms'] = (string) $r['match_status'];
            }
            if ((string) $r['match_priority'] !== '') {
                $where[] = 'priority = :mp';
                $params['mp'] = (string) $r['match_priority'];
            }
            $matches = Database::fetchAll('SELECT id, tid, subject FROM tickets WHERE ' . implode(' AND ', $where) . ' LIMIT 25', $params);
            foreach ($matches as $tk) {
                $sets = [];
                $uParams = ['id' => (int) $tk['id']];
                if ((string) $r['new_priority'] !== '') {
                    $sets[] = 'priority = :np';
                    $uParams['np'] = (string) $r['new_priority'];
                }
                if ((int) $r['new_department_id'] > 0) {
                    $sets[] = 'department_id = :nd';
                    $uParams['nd'] = (int) $r['new_department_id'];
                }
                if ((string) $r['new_status'] !== '') {
                    $sets[] = 'status = :ns';
                    $uParams['ns'] = (string) $r['new_status'];
                }
                if (!empty($sets)) {
                    Database::execute('UPDATE tickets SET ' . implode(', ', $sets) . ' WHERE id = :id', $uParams);
                    $escalated++;
                    if (!empty($r['notify_admins'])) {
                        MailerService::sendAdminTemplate('Admin: Escalation Rule Notification', [
                            'tid'     => (string) $tk['tid'],
                            'subject' => (string) $tk['subject'] . ' (' . $r['name'] . ')',
                        ]);
                    }
                }
            }
        }
        return $escalated;
    }
}
