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

use App\Core\HookEngine;
use App\Core\Settings;

Settings::set('cron_last_run', date('Y-m-d H:i:s'));
HookEngine::run('DailyCronJob', ['timestamp' => time()]);

echo '[' . date('Y-m-d H:i:s') . "] Booston Billing cron completed.\n";
