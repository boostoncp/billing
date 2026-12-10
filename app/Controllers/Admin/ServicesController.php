<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Cache;
use App\Core\Database;
use App\Core\Settings;
use App\Services\ProvisioningService;

final class ServicesController
{
    public function index(): void
    {
        $admin = Auth::requireAdmin();
        $services = Database::fetchAll(
            'SELECT hs.*, c.first_name, c.last_name, p.name AS product_name, s.name AS server_name
             FROM hosting_services hs
             LEFT JOIN clients c ON c.id = hs.client_id
             LEFT JOIN products p ON p.id = hs.product_id
             LEFT JOIN servers s ON s.id = hs.server_id
             ORDER BY hs.id DESC LIMIT 100'
        );

        view('admin/services/index', [
            'pageTitle'   => 'Products / Services',
            'admin'       => $admin,
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'version'     => Settings::get('version', '1.0.0'),
            'cacheDriver' => Cache::driver(),
            'services'    => $services,
            'success'     => flash('success'),
            'error'       => flash('error'),
        ]);
    }

    public function show(array $params): void
    {
        $admin = Auth::requireAdmin();
        $id = (int) ($params['id'] ?? 0);
        $service = Database::fetchOne(
            'SELECT hs.*, c.first_name, c.last_name, c.email AS client_email, p.name AS product_name, p.server_module, s.name AS server_name
             FROM hosting_services hs
             LEFT JOIN clients c ON c.id = hs.client_id
             LEFT JOIN products p ON p.id = hs.product_id
             LEFT JOIN servers s ON s.id = hs.server_id
             WHERE hs.id = :id LIMIT 1',
            ['id' => $id]
        );
        if (!$service) {
            flash('error', 'Service not found.');
            redirect(admin_url('services'));
        }

        view('admin/services/view', [
            'pageTitle'   => "Service #{$id}",
            'admin'       => $admin,
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'version'     => Settings::get('version', '1.0.0'),
            'cacheDriver' => Cache::driver(),
            'service'     => $service,
            'products'    => Database::fetchAll('SELECT id, name FROM products ORDER BY name ASC'),
            'servers'     => Database::fetchAll('SELECT id, name, module FROM servers ORDER BY name ASC'),
            'configRows'  => \App\Services\ConfigOptionsService::getServiceConfigDetails($id)['rows'],
            'success'     => flash('success'),
            'error'       => flash('error'),
        ]);
    }

    public function update(array $params): void
    {
        $admin = Auth::requireAdmin();
        $id    = (int) ($params['id'] ?? 0);
        $svc   = $id > 0 ? Database::fetchOne('SELECT id, client_id, server_id FROM hosting_services WHERE id = :id LIMIT 1', ['id' => $id]) : null;
        if (!$svc) {
            flash('error', 'Service not found.');
            redirect(admin_url('services'));
        }

        $allowedStatus = ['Pending', 'Active', 'Suspended', 'Terminated', 'Cancelled', 'Fraud'];
        $allowedCycles = ['Free Account', 'One Time', 'Monthly', 'Quarterly', 'Semi-Annually', 'Annually', 'Biennially', 'Triennially'];
        $productId     = max(1, (int) ($_POST['product_id'] ?? 1));
        $serverId      = (int) ($_POST['server_id'] ?? 0);
        $domain        = trim((string) ($_POST['domain'] ?? ''));
        $username      = trim((string) ($_POST['username'] ?? ''));
        $cycle         = in_array($_POST['billing_cycle'] ?? 'Monthly', $allowedCycles, true) ? (string) $_POST['billing_cycle'] : 'Monthly';
        $amount        = max(0.0, (float) ($_POST['amount'] ?? 0));
        $nextDue       = trim((string) ($_POST['next_due_date'] ?? ''));
        $status        = in_array($_POST['status'] ?? 'Pending', $allowedStatus, true) ? (string) $_POST['status'] : 'Pending';
        $notes         = trim((string) ($_POST['notes'] ?? ''));

        Database::execute(
            'UPDATE hosting_services
             SET product_id = :pid, server_id = :sid, domain = :dom, username = :usr,
                 billing_cycle = :cyc, amount = :amt, next_due_date = :due, status = :st, notes = :nt
             WHERE id = :id',
            [
                'pid' => $productId,
                'sid' => $serverId > 0 ? $serverId : null,
                'dom' => $domain,
                'usr' => $username,
                'cyc' => $cycle,
                'amt' => $amount,
                'due' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $nextDue) ? $nextDue : null,
                'st'  => $status,
                'nt'  => $notes,
                'id'  => $id,
            ]
        );

        if (!empty($svc['server_id'])) {
            ProvisioningService::syncServerAccountCount((int) $svc['server_id']);
        }
        if ($serverId > 0 && $serverId !== (int) ($svc['server_id'] ?? 0)) {
            ProvisioningService::syncServerAccountCount($serverId);
        }
        if (in_array($status, ['Terminated', 'Cancelled'], true)) {
            Database::execute(
                "UPDATE cancellation_requests SET status = 'Completed' WHERE service_id = :sid AND status = 'Pending'",
                ['sid' => $id]
            );
        }
        Database::execute(
            'INSERT INTO activity_logs (admin_id, client_id, description, ip_address, created_at) VALUES (:aid, :cid, :d, :ip, NOW())',
            ['aid' => (int) $admin['id'], 'cid' => (int) $svc['client_id'], 'd' => "Service #{$id} details updated manually (Status: {$status}).", 'ip' => client_ip()]
        );
        Cache::forget('admin:dashboard:stats');
        flash('success', "Service #{$id} updated.");
        redirect(admin_url("services/{$id}"));
    }

    public function moduleCommand(array $params): void
    {
        $admin = Auth::requireAdmin();
        $id = (int) ($params['id'] ?? 0);
        $cmd = (string) ($_POST['command'] ?? '');
        $allowed = ['CreateAccount', 'SuspendAccount', 'UnsuspendAccount', 'TerminateAccount'];

        if (!in_array($cmd, $allowed, true)) {
            flash('error', 'Invalid module command.');
            redirect(admin_url("services/{$id}"));
        }

        $res = ProvisioningService::runAction($id, $cmd, (int) $admin['id']);
        Cache::forget('admin:dashboard:stats');
        flash($res['ok'] ? 'success' : 'error', $res['message']);
        redirect(admin_url("services/{$id}"));
    }
}
