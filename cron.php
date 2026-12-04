<?php
declare(strict_types=1);

/**
 * Automation Cron Entrypoint (run every 5 minutes via cPanel/VPS/aaPanel crontab).
 * Example: * /5 * * * * php /path/to/booston-billing/cron.php >/dev/null 2>&1
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI access only. Use /cron?key=... for web cron.');
}

require_once __DIR__ . '/app/Core/bootstrap.php';

use App\Services\AutomationService;

$stats = AutomationService::runAll();

if (!empty($stats['locked'])) {
    echo "[" . date('Y-m-d H:i:s') . "] Skipped: previous cron run still active.\n";
    exit(0);
}

echo sprintf(
    "[%s] Booston Billing cron completed: invoices=%d (domains=%d), overdue=%d, late_fees=%d, suspended=%d, terminated=%d, domains_synced=%d, tickets_closed=%d, emails=%d\n",
    date('Y-m-d H:i:s'),
    $stats['invoices_generated'] ?? 0,
    $stats['domains_invoiced'] ?? 0,
    $stats['invoices_overdue'] ?? 0,
    $stats['late_fees_applied'] ?? 0,
    $stats['services_suspended'] ?? 0,
    $stats['services_terminated'] ?? 0,
    $stats['domains_synced'] ?? 0,
    $stats['tickets_closed'] ?? 0,
    $stats['emails_sent'] ?? 0
);
