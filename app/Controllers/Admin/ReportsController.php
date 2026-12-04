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
        $report = (string) ($_GET['report'] ?? 'annual_income_report');

        $monthlyIncome = Database::fetchAll(
            "SELECT DATE_FORMAT(`date`, '%Y-%m') AS ym,
                    COALESCE(SUM(amount_in), 0) AS gross_in,
                    COALESCE(SUM(fees), 0) AS fees,
                    COALESCE(SUM(amount_out), 0) AS amount_out,
                    COALESCE(SUM(amount_in - fees - amount_out), 0) AS net_income
             FROM transactions
             WHERE `date` >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
             GROUP BY ym
             ORDER BY ym DESC"
        );

        $newClients = Database::fetchAll(
            "SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) AS total
             FROM clients
             WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
             GROUP BY ym ORDER BY ym DESC"
        );

        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="booston-income-report-' . date('Y-m-d') . '.csv"');
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Month', 'Gross Income', 'Fees', 'Refunds/Out', 'Net Income']);
            foreach ($monthlyIncome as $row) {
                fputcsv($out, [$row['ym'], $row['gross_in'], $row['fees'], $row['amount_out'], $row['net_income']]);
            }
            fclose($out);
            exit;
        }

        view('admin/reports/index', [
            'pageTitle'     => 'Reports',
            'admin'         => $admin,
            'companyName'   => Settings::get('company_name', 'Booston Billing'),
            'version'       => Settings::get('version', '1.0.0'),
            'cacheDriver'   => Cache::driver(),
            'report'        => $report,
            'monthlyIncome' => $monthlyIncome,
            'newClients'    => $newClients,
        ]);
    }
}
