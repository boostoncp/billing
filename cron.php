<?php
declare(strict_types=1);

/**
 * Automation Cron Entrypoint (run every 5 minutes via cPanel/VPS crontab).
 * Example: * /5 * * * * php /path/to/booston-billing/cron.php >/dev/null 2>&1
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI access only.');
}

require_once __DIR__ . '/app/Core/bootstrap.php';

use App\Services\AutomationService;

$stats = AutomationService::runAll();

echo sprintf(
    "[%s] Booston Billing cron completed: invoices=%d, overdue=%d, suspended=%d\n",
    date('Y-m-d H:i:s'),
    $stats['invoices_generated'],
    $stats['invoices_overdue'],
    $stats['services_suspended']
);
