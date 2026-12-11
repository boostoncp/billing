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
        $admin     = Auth::requireAdmin();
        $status    = trim((string) ($_GET['status'] ?? ''));
        $productId = max(0, (int) ($_GET['product_id'] ?? 0));
        $serverId  = max(0, (int) ($_GET['server_id'] ?? 0));
        $q         = trim((string) ($_GET['q'] ?? ''));

        $where  = [];
        $params = [];
        if ($status !== '' && in_array($status, ['Pending', 'Active', 'Suspended', 'Terminated', 'Cancelled', 'Fraud'], true)) {
            $where[] = 'hs.status = :st';
            $params['st'] = $status;
        } else {
            $status = '';
        }
        if ($productId > 0) {
            $where[] = 'hs.product_id = :pid';
            $params['pid'] = $productId;
        }
        if ($serverId > 0) {
            $where[] = 'hs.server_id = :sid';
            $params['sid'] = $serverId;
        }
        if ($q !== '') {
            $where[] = '(hs.domain LIKE :q1 OR hs.username LIKE :q2 OR p.name LIKE :q3 OR c.first_name LIKE :q4 OR c.last_name LIKE :q5 OR c.email LIKE :q6)';
            $like = '%' . $q . '%';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
            $params['q4'] = $like;
            $params['q5'] = $like;
            $params['q6'] = $like;
        }
        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        $total = (int) Database::fetchColumn(
            "SELECT COUNT(*) FROM hosting_services hs
             LEFT JOIN clients c ON c.id = hs.client_id
             LEFT JOIN products p ON p.id = hs.product_id
             {$whereSql}",
            $params
        );
        $pg = paginate_params($total);

        $services = Database::fetchAll(
            "SELECT hs.*, c.first_name, c.last_name, p.name AS product_name, s.name AS server_name
             FROM hosting_services hs
             LEFT JOIN clients c ON c.id = hs.client_id
             LEFT JOIN products p ON p.id = hs.product_id
             LEFT JOIN servers s ON s.id = hs.server_id
             {$whereSql}
             ORDER BY hs.id DESC LIMIT {$pg['perPage']} OFFSET {$pg['offset']}",
            $params
        );

        view('admin/services/index', [
            'pageTitle'   => 'Products / Services',
            'admin'       => $admin,
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'version'     => Settings::get('version', '1.0.0'),
            'cacheDriver' => Cache::driver(),
            'services'    => $services,
            'products'    => Database::fetchAll('SELECT id, name FROM products ORDER BY name ASC'),
            'servers'     => Database::fetchAll('SELECT id, name FROM servers ORDER BY name ASC'),
            'status'      => $status,
            'productId'   => $productId,
            'serverId'    => $serverId,
            'q'           => $q,
            'pg'          => $pg,
            'success'     => flash('success'),
            'error'       => flash('error'),
        ]);
    }

    public function bulkAction(): void
    {
        $admin = Auth::requireAdmin();
        $backUrl = admin_pagination_url('services', max(1, (int) ($_POST['page'] ?? 1)), [
            'status'     => trim((string) ($_POST['status'] ?? '')),
            'product_id' => max(0, (int) ($_POST['product_id'] ?? 0)),
            'server_id'  => max(0, (int) ($_POST['server_id'] ?? 0)),
            'q'          => trim((string) ($_POST['q'] ?? '')),
        ], max(10, min(200, (int) ($_POST['per_page'] ?? 25))));

        $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['service_ids'] ?? [])))));
        $act = (string) ($_POST['bulk_action'] ?? '');
        if (empty($ids)) {
            flash('error', 'Select at least one service.');
            redirect($backUrl);
        }
        $inSql = implode(',', $ids);

        if ($act === 'activate') {
            Database::execute("UPDATE hosting_services SET status = 'Active' WHERE id IN ({$inSql})");
            flash('success', 'Marked ' . count($ids) . ' service(s) Active.');
        } elseif ($act === 'cancel') {
            Database::execute("UPDATE hosting_services SET status = 'Cancelled' WHERE id IN ({$inSql})");
            flash('success', 'Marked ' . count($ids) . ' service(s) Cancelled.');
        } elseif (in_array($act, ['suspend', 'unsuspend', 'terminate'], true)) {
            $cmdMap = [
                'suspend'   => 'SuspendAccount',
                'unsuspend' => 'UnsuspendAccount',
                'terminate' => 'TerminateAccount',
            ];
            $okCnt = 0;
            $errMsgs = [];
            foreach ($ids as $sid) {
                $res = ProvisioningService::runAction($sid, $cmdMap[$act], (int) $admin['id']);
                if (!empty($res['ok'])) {
                    $okCnt++;
                } else {
                    $errMsgs[] = "#{$sid}: " . ($res['message'] ?? 'Failed');
                }
            }
            if ($okCnt > 0) {
                flash('success', "{$cmdMap[$act]} succeeded on {$okCnt} service(s).");
            }
            if (!empty($errMsgs)) {
                flash('error', implode(' | ', array_slice($errMsgs, 0, 4)));
            }
        } elseif ($act === 'delete') {
            if (($_POST['_danger_verified'] ?? '') !== '1') {
                flash('error', 'Security verification required before deleting services.');
                redirect($backUrl);
            }
            $sids = Database::fetchAll("SELECT DISTINCT server_id FROM hosting_services WHERE id IN ({$inSql}) AND server_id IS NOT NULL");
            Database::execute("DELETE FROM hosting_addons WHERE service_id IN ({$inSql})");
            Database::execute("DELETE FROM cancellation_requests WHERE service_id IN ({$inSql})");
            Database::execute("DELETE FROM hosting_services WHERE id IN ({$inSql})");
            foreach ($sids as $sr) {
                ProvisioningService::syncServerAccountCount((int) $sr['server_id']);
            }
            flash('success', 'Deleted ' . count($ids) . ' service(s).');
        } else {
            flash('error', 'Invalid bulk action.');
        }

        Cache::forget('admin:dashboard:stats');
        redirect($backUrl);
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
