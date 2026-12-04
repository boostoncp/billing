<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Cache;
use App\Core\Database;
use App\Core\Settings;

final class DashboardController
{
    public function index(): void
    {
        $admin = Auth::requireAdmin();

        $stats = Cache::remember('admin:dashboard:stats', 60, static function (): array {
            $pendingOrders = (int) Database::fetchColumn(
                "SELECT COUNT(*) FROM orders WHERE status = 'Pending'"
            );
            $ticketsWaiting = (int) Database::fetchColumn(
                "SELECT COUNT(*) FROM tickets WHERE status IN ('Open','Customer-Reply')"
            );
            $pendingCancels = (int) Database::fetchColumn(
                "SELECT COUNT(*) FROM cancellation_requests WHERE status = 'Pending'"
            );
            $pendingModule = (int) Database::fetchColumn(
                "SELECT COUNT(*) FROM hosting_services WHERE status = 'Pending'"
            );
            $unpaidInvoices = (int) Database::fetchColumn(
                "SELECT COUNT(*) FROM invoices WHERE status IN ('Unpaid','Overdue')"
            );
            $overdueInvoices = (int) Database::fetchColumn(
                "SELECT COUNT(*) FROM invoices WHERE status = 'Overdue'"
            );
            $activeClients = (int) Database::fetchColumn(
                "SELECT COUNT(*) FROM clients WHERE status = 'Active'"
            );
            $activeServices = (int) Database::fetchColumn(
                "SELECT COUNT(*) FROM hosting_services WHERE status = 'Active'"
            );
            $incomeToday = (float) Database::fetchColumn(
                "SELECT COALESCE(SUM(amount_in - amount_out), 0) FROM transactions WHERE DATE(`date`) = CURDATE()"
            );
            $incomeMonth = (float) Database::fetchColumn(
                "SELECT COALESCE(SUM(amount_in - amount_out), 0) FROM transactions WHERE YEAR(`date`) = YEAR(CURDATE()) AND MONTH(`date`) = MONTH(CURDATE())"
            );
            $incomeYear = (float) Database::fetchColumn(
                "SELECT COALESCE(SUM(amount_in - amount_out), 0) FROM transactions WHERE YEAR(`date`) = YEAR(CURDATE())"
            );
            $incomeAll = (float) Database::fetchColumn(
                "SELECT COALESCE(SUM(amount_in - amount_out), 0) FROM transactions"
            );

            return [
                'pending_orders'  => $pendingOrders,
                'tickets_waiting' => $ticketsWaiting,
                'pending_cancels' => $pendingCancels,
                'pending_module'  => $pendingModule,
                'unpaid_invoices' => $unpaidInvoices,
                'overdue_invoices'=> $overdueInvoices,
                'active_clients'  => $activeClients,
                'active_services' => $activeServices,
                'income_today'    => $incomeToday,
                'income_month'    => $incomeMonth,
                'income_year'     => $incomeYear,
                'income_all'      => $incomeAll,
            ];
        });

        // Build Chart Datasets (Today hourly, Last 30 Days daily, Last 1 Year monthly)
        $chartData = Cache::remember('admin:dashboard:charts', 120, static function (): array {
            // Today (0..23h)
            $tLabels = [];
            $tOrders = array_fill(0, 24, 0);
            $tActive = array_fill(0, 24, 0);
            $tIncome = array_fill(0, 24, 0.0);
            for ($h = 0; $h < 24; $h++) {
                $tLabels[] = date('ga', mktime($h, 0, 0));
            }
            foreach (Database::fetchAll("SELECT HOUR(created_at) AS hr, status, COUNT(*) AS cnt FROM orders WHERE DATE(created_at) = CURDATE() GROUP BY HOUR(created_at), status") as $r) {
                $hr = (int) $r['hr'];
                $tOrders[$hr] += (int) $r['cnt'];
                if ($r['status'] === 'Active') $tActive[$hr] += (int) $r['cnt'];
            }
            foreach (Database::fetchAll("SELECT HOUR(`date`) AS hr, COALESCE(SUM(amount_in - amount_out), 0) AS amt FROM transactions WHERE DATE(`date`) = CURDATE() GROUP BY HOUR(`date`)") as $r) {
                $tIncome[(int) $r['hr']] = round((float) $r['amt'], 2);
            }

            // Last 30 Days
            $dLabels = [];
            $dMap = [];
            for ($i = 29; $i >= 0; $i--) {
                $dKey = date('Y-m-d', strtotime("-{$i} days"));
                $dLabels[] = date('M j', strtotime($dKey));
                $dMap[$dKey] = ['orders' => 0, 'active' => 0, 'income' => 0.0];
            }
            foreach (Database::fetchAll("SELECT DATE(created_at) AS dt, status, COUNT(*) AS cnt FROM orders WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 29 DAY) GROUP BY DATE(created_at), status") as $r) {
                $k = (string) $r['dt'];
                if (isset($dMap[$k])) {
                    $dMap[$k]['orders'] += (int) $r['cnt'];
                    if ($r['status'] === 'Active') $dMap[$k]['active'] += (int) $r['cnt'];
                }
            }
            foreach (Database::fetchAll("SELECT DATE(`date`) AS dt, COALESCE(SUM(amount_in - amount_out), 0) AS amt FROM transactions WHERE `date` >= DATE_SUB(CURDATE(), INTERVAL 29 DAY) GROUP BY DATE(`date`)") as $r) {
                $k = (string) $r['dt'];
                if (isset($dMap[$k])) $dMap[$k]['income'] = round((float) $r['amt'], 2);
            }

            // Last 1 Year (12 months)
            $yLabels = [];
            $yMap = [];
            for ($i = 11; $i >= 0; $i--) {
                $mKey = date('Y-m', strtotime("first day of -{$i} months"));
                $yLabels[] = date('M Y', strtotime($mKey . '-01'));
                $yMap[$mKey] = ['orders' => 0, 'active' => 0, 'income' => 0.0];
            }
            foreach (Database::fetchAll("SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, status, COUNT(*) AS cnt FROM orders WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 11 MONTH) GROUP BY DATE_FORMAT(created_at, '%Y-%m'), status") as $r) {
                $k = (string) $r['ym'];
                if (isset($yMap[$k])) {
                    $yMap[$k]['orders'] += (int) $r['cnt'];
                    if ($r['status'] === 'Active') $yMap[$k]['active'] += (int) $r['cnt'];
                }
            }
            foreach (Database::fetchAll("SELECT DATE_FORMAT(`date`, '%Y-%m') AS ym, COALESCE(SUM(amount_in - amount_out), 0) AS amt FROM transactions WHERE `date` >= DATE_SUB(CURDATE(), INTERVAL 11 MONTH) GROUP BY DATE_FORMAT(`date`, '%Y-%m')") as $r) {
                $k = (string) $r['ym'];
                if (isset($yMap[$k])) $yMap[$k]['income'] = round((float) $r['amt'], 2);
            }

            return [
                'today' => ['labels' => $tLabels, 'orders' => $tOrders, 'active' => $tActive, 'income' => $tIncome],
                '30d'   => ['labels' => $dLabels, 'orders' => array_column($dMap, 'orders'), 'active' => array_column($dMap, 'active'), 'income' => array_column($dMap, 'income')],
                '1y'    => ['labels' => $yLabels, 'orders' => array_column($yMap, 'orders'), 'active' => array_column($yMap, 'active'), 'income' => array_column($yMap, 'income')],
            ];
        });

        $cronStats = json_decode((string) Settings::get('cron_last_stats', '{}'), true) ?: [];
        $recentActivity = Database::fetchAll('SELECT description, ip_address, created_at FROM activity_logs ORDER BY id DESC LIMIT 6');
        $recentClients = Database::fetchAll('SELECT id, first_name, last_name, email, last_login_ip, created_at FROM clients WHERE status = "Active" ORDER BY id DESC LIMIT 5');
        $servers = Database::fetchAll('SELECT id, name, hostname, module, disabled FROM servers ORDER BY id ASC LIMIT 6');
        $onlineStaff = Database::fetchAll('SELECT username, first_name, last_name, last_login_at FROM admins WHERE status = "active" ORDER BY last_login_at DESC LIMIT 5');
        $todos = Database::fetchAll('SELECT id, title, status, due_date FROM todos WHERE status != "Completed" ORDER BY id DESC LIMIT 5');

        $healthScore = 70;
        if (Settings::get('cron_last_run', '') !== '') $healthScore += 15;
        if (is_file(base_path('storage/install.lock'))) $healthScore += 15;

        view('admin/dashboard/index', [
            'pageTitle'      => 'Dashboard',
            'admin'          => $admin,
            'companyName'    => Settings::get('company_name', 'Booston Billing'),
            'version'        => Settings::get('version', '1.0.0'),
            'cronLastRun'    => Settings::get('cron_last_run', 'Never'),
            'cronStats'      => $cronStats,
            'cacheDriver'    => Cache::driver(),
            'stats'          => $stats,
            'chartData'      => $chartData,
            'recentActivity' => $recentActivity,
            'recentClients'  => $recentClients,
            'servers'        => $servers,
            'onlineStaff'    => $onlineStaff,
            'todos'          => $todos,
            'healthScore'    => min(100, $healthScore),
        ]);
    }
}
