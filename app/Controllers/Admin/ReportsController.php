<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Cache;
use App\Core\Database;
use App\Core\Settings;

final class ReportsController
{
    public function index(): void
    {
        $admin = Auth::requireAdmin();
        $allowed = ['annual_income_report', 'daily_performance', 'income_forecast', 'monthly_transactions', 'sales_by_product', 'new_clients', 'aging_invoices', 'ticket_resolution'];
        $report = in_array($_GET['report'] ?? '', $allowed, true) ? (string) $_GET['report'] : 'annual_income_report';

        $monthlyIncome = Database::fetchAll(
            "SELECT DATE_FORMAT(`date`, '%Y-%m') AS ym,
                    COALESCE(SUM(amount_in), 0) AS gross_in,
                    COALESCE(SUM(fees), 0) AS fees,
                    COALESCE(SUM(amount_out), 0) AS amount_out,
                    COALESCE(SUM(amount_in - fees - amount_out), 0) AS net_income
             FROM transactions
             WHERE `date` >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
             GROUP BY ym ORDER BY ym DESC"
        );

        $dailyPerformance = Database::fetchAll(
            "SELECT DATE(`date`) AS ymd,
                    COUNT(*) AS tx_count,
                    COALESCE(SUM(amount_in), 0) AS gross_in,
                    COALESCE(SUM(fees), 0) AS fees,
                    COALESCE(SUM(amount_out), 0) AS amount_out,
                    COALESCE(SUM(amount_in - fees - amount_out), 0) AS net_income
             FROM transactions
             WHERE `date` >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
             GROUP BY ymd ORDER BY ymd DESC"
        );

        $forecastServices = Database::fetchAll(
            "SELECT billing_cycle, COUNT(*) AS unit_count, COALESCE(SUM(amount), 0) AS cycle_total
             FROM hosting_services
             WHERE status = 'Active'
             GROUP BY billing_cycle"
        );
        $forecastDomains = Database::fetchOne(
            "SELECT COUNT(*) AS dom_count, COALESCE(SUM(recurring_amount), 0) AS dom_total
             FROM domains WHERE status = 'Active'"
        ) ?: ['dom_count' => 0, 'dom_total' => 0];
        $forecastRows = [];
        $totalAnnualized = 0.0;
        $cycleDiv = [
            'Monthly'       => 12.0,
            'Quarterly'     => 4.0,
            'Semi-Annually' => 2.0,
            'Annually'      => 1.0,
            'Biennially'    => 0.5,
            'Triennially'   => 1.0 / 3.0,
        ];
        foreach ($forecastServices as $fs) {
            $cyc = (string) ($fs['billing_cycle'] ?? 'Monthly');
            $tot = (float) ($fs['cycle_total'] ?? 0);
            $mult = $cycleDiv[$cyc] ?? 0.0;
            $ann  = round($tot * $mult, 2);
            $totalAnnualized += $ann;
            $forecastRows[] = [
                'source'     => 'Hosting (' . $cyc . ')',
                'units'      => (int) ($fs['unit_count'] ?? 0),
                'cycle_amt'  => $tot,
                'annual_est' => $ann,
            ];
        }
        $domAnn = round((float) ($forecastDomains['dom_total'] ?? 0), 2);
        $totalAnnualized += $domAnn;
        $forecastRows[] = [
            'source'     => 'Active Domains (Annual)',
            'units'      => (int) ($forecastDomains['dom_count'] ?? 0),
            'cycle_amt'  => (float) ($forecastDomains['dom_total'] ?? 0),
            'annual_est' => $domAnn,
        ];

        $monthlyTx = Database::fetchAll(
            "SELECT DATE_FORMAT(`date`, '%Y-%m') AS ym, gateway, COUNT(*) AS tx_count,
                    COALESCE(SUM(amount_in), 0) AS total_in, COALESCE(SUM(fees), 0) AS total_fees
             FROM transactions
             WHERE `date` >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
             GROUP BY ym, gateway ORDER BY ym DESC, total_in DESC"
        );

        $salesByProduct = Database::fetchAll(
            "SELECT p.id, p.name, pg.name AS group_name, COUNT(hs.id) AS total_units,
                    SUM(CASE WHEN hs.status = 'Active' THEN 1 ELSE 0 END) AS active_units,
                    COALESCE(SUM(hs.amount), 0) AS mrr_value
             FROM products p
             LEFT JOIN product_groups pg ON pg.id = p.group_id
             LEFT JOIN hosting_services hs ON hs.product_id = p.id
             GROUP BY p.id, p.name, pg.name
             ORDER BY total_units DESC, p.id ASC"
        );

        $newClients = Database::fetchAll(
            "SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) AS total
             FROM clients
             WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
             GROUP BY ym ORDER BY ym DESC"
        );

        $agingInvoices = Database::fetchAll(
            "SELECT i.id, i.invoice_num, i.due_date, i.total, i.status,
                    DATEDIFF(CURDATE(), i.due_date) AS days_overdue,
                    CONCAT(c.first_name, ' ', c.last_name) AS client_name, c.email
             FROM invoices i
             INNER JOIN clients c ON c.id = i.client_id
             WHERE i.status IN ('Unpaid','Overdue')
             ORDER BY days_overdue DESC, i.id DESC LIMIT 100"
        );

        $ticketStats = Database::fetchAll(
            "SELECT COALESCE(d.name, 'General') AS dept_name, t.status, COUNT(*) AS cnt
             FROM tickets t
             LEFT JOIN ticket_departments d ON d.id = t.department_id
             GROUP BY dept_name, t.status
             ORDER BY dept_name ASC, cnt DESC"
        );

        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="booston-' . $report . '-' . date('Y-m-d') . '.csv"');
            $out = fopen('php://output', 'w');
            if ($report === 'monthly_transactions') {
                fputcsv($out, ['Month', 'Gateway', 'Count', 'Gross In', 'Fees']);
                foreach ($monthlyTx as $r) fputcsv($out, [$r['ym'], $r['gateway'], $r['tx_count'], $r['total_in'], $r['total_fees']]);
            } elseif ($report === 'daily_performance') {
                fputcsv($out, ['Date', 'Transactions', 'Gross In', 'Fees', 'Refunds/Out', 'Net Income']);
                foreach ($dailyPerformance as $r) fputcsv($out, [$r['ymd'], $r['tx_count'], $r['gross_in'], $r['fees'], $r['amount_out'], $r['net_income']]);
            } elseif ($report === 'income_forecast') {
                fputcsv($out, ['Source', 'Active Units', 'Cycle Total', 'Annualized Est']);
                foreach ($forecastRows as $r) fputcsv($out, [$r['source'], $r['units'], $r['cycle_amt'], $r['annual_est']]);
            } elseif ($report === 'sales_by_product') {
                fputcsv($out, ['Product', 'Group', 'Total Units', 'Active Units', 'Recurring Value']);
                foreach ($salesByProduct as $r) fputcsv($out, [$r['name'], $r['group_name'], $r['total_units'], $r['active_units'], $r['mrr_value']]);
            } elseif ($report === 'aging_invoices') {
                fputcsv($out, ['Invoice', 'Client', 'Due Date', 'Days Overdue', 'Total', 'Status']);
                foreach ($agingInvoices as $r) fputcsv($out, [$r['invoice_num'], $r['client_name'], $r['due_date'], $r['days_overdue'], $r['total'], $r['status']]);
            } elseif ($report === 'ticket_resolution') {
                fputcsv($out, ['Department', 'Status', 'Tickets']);
                foreach ($ticketStats as $r) fputcsv($out, [$r['dept_name'], $r['status'], $r['cnt']]);
            } elseif ($report === 'new_clients') {
                fputcsv($out, ['Month', 'New Clients']);
                foreach ($newClients as $nc) fputcsv($out, [$nc['ym'], $nc['total']]);
            } else {
                fputcsv($out, ['Month', 'Gross Income', 'Fees', 'Refunds/Out', 'Net Income']);
                foreach ($monthlyIncome as $r) fputcsv($out, [$r['ym'], $r['gross_in'], $r['fees'], $r['amount_out'], $r['net_income']]);
            }
            fclose($out);
            exit;
        }

        view('admin/reports/index', [
            'pageTitle'        => 'Reports',
            'admin'            => $admin,
            'companyName'      => Settings::get('company_name', 'Booston Billing'),
            'version'          => Settings::get('version', '1.0.0'),
            'cacheDriver'      => Cache::driver(),
            'report'           => $report,
            'monthlyIncome'    => $monthlyIncome,
            'dailyPerformance' => $dailyPerformance,
            'forecastRows'     => $forecastRows,
            'totalAnnualized'  => $totalAnnualized,
            'monthlyTx'        => $monthlyTx,
            'salesByProduct'   => $salesByProduct,
            'newClients'       => $newClients,
            'agingInvoices'    => $agingInvoices,
            'ticketStats'      => $ticketStats,
        ]);
    }
}
