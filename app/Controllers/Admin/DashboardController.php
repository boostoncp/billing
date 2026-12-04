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

            return [
                'pending_orders'   => $pendingOrders,
                'tickets_waiting'  => $ticketsWaiting,
                'unpaid_invoices'  => $unpaidInvoices,
                'overdue_invoices' => $overdueInvoices,
                'active_clients'   => $activeClients,
                'active_services'  => $activeServices,
                'income_today'     => $incomeToday,
                'income_month'     => $incomeMonth,
                'income_year'      => $incomeYear,
            ];
        });

        $recentActivity = Database::fetchAll(
            'SELECT description, ip_address, created_at FROM activity_logs ORDER BY id DESC LIMIT 6'
        );

        $onlineStaff = Database::fetchAll(
            'SELECT username, first_name, last_name, last_login_at FROM admins WHERE status = "active" ORDER BY last_login_at DESC LIMIT 5'
        );

        $todos = Database::fetchAll(
            'SELECT id, title, status, due_date FROM todos WHERE status != "Completed" ORDER BY id DESC LIMIT 5'
        );

        view('admin/dashboard/index', [
            'pageTitle'      => 'Dashboard',
            'admin'          => $admin,
            'companyName'    => Settings::get('company_name', 'Booston Billing'),
            'version'        => Settings::get('version', '1.0.0'),
            'cronLastRun'    => Settings::get('cron_last_run', 'Never'),
            'cacheDriver'    => Cache::driver(),
            'stats'          => $stats,
            'recentActivity' => $recentActivity,
            'onlineStaff'    => $onlineStaff,
            'todos'          => $todos,
        ]);
    }
}
