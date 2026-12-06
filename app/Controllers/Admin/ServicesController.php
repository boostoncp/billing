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
            'configRows'  => \App\Services\ConfigOptionsService::getServiceConfigDetails($id)['rows'],
            'success'     => flash('success'),
            'error'       => flash('error'),
        ]);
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
