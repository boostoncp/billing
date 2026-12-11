<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Cache;
use App\Core\Database;
use App\Core\Settings;
use App\Services\AutomationService;
use App\Services\DatabaseBackupService;

final class UtilitiesController
{
    public function automation(): void
    {
        $admin = Auth::requireAdmin();
        $summary = json_decode(Settings::get('cron_last_summary', '{}'), true) ?: [];
        $cronKey = Settings::get('cron_secret_key', '');
        if ($cronKey === '') {
            $cronKey = bin2hex(random_bytes(16));
            Settings::set('cron_secret_key', $cronKey);
        }

        view('admin/utilities/automation', [
            'pageTitle'   => 'Automation Status',
            'admin'       => $admin,
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'version'     => Settings::get('version', '1.0.0'),
            'cacheDriver' => Cache::driver(),
            'cronLastRun' => Settings::get('cron_last_run', 'Never'),
            'summary'     => $summary,
            'settings'    => Settings::all(),
            'cronPath'    => base_path('cron.php'),
            'cronWebUrl'  => app_url('cron?key=' . urlencode($cronKey)),
            'success'     => flash('success'),
            'error'       => flash('error'),
        ]);
    }

    public function runCronNow(): void
    {
        Auth::requireAdmin();
        if (!\App\Core\Csrf::verify()) {
            flash('error', 'Invalid CSRF token.');
            redirect(admin_url('utilities/automation'));
        }
        $stats = AutomationService::runAll();
        if (!empty($stats['locked'])) {
            flash('error', 'Another cron run is currently in progress. Please wait a few seconds.');
        } else {
            flash('success', sprintf(
                'Automation executed: %d invoices (%d domains), %d overdue, %d late fees, %d suspended, %d terminated, %d domains synced, %d tickets closed.',
                $stats['invoices_generated'] ?? 0,
                $stats['domains_invoiced'] ?? 0,
                $stats['invoices_overdue'] ?? 0,
                $stats['late_fees_applied'] ?? 0,
                $stats['services_suspended'] ?? 0,
                $stats['services_terminated'] ?? 0,
                $stats['domains_synced'] ?? 0,
                $stats['tickets_closed'] ?? 0
            ));
        }
        redirect(admin_url('utilities/automation'));
    }

    public function saveAutomationSettings(): void
    {
        Auth::requireAdmin();
        if (!\App\Core\Csrf::verify()) {
            flash('error', 'Invalid CSRF token.');
            redirect(admin_url('utilities/automation'));
        }
        if (($_POST['action'] ?? '') === 'regen_key') {
            Settings::set('cron_secret_key', bin2hex(random_bytes(16)));
            flash('success', 'Web cron secret key regenerated.');
            redirect(admin_url('utilities/automation'));
        }
        Settings::set('cron_time_of_day', (string) max(0, min(23, (int) ($_POST['cron_time_of_day'] ?? 18))));
        Settings::set('cron_invoice_days', (string) max(1, (int) ($_POST['cron_invoice_days'] ?? 7)));
        Settings::set('cron_unpaid_reminder_days', (string) max(0, (int) ($_POST['cron_unpaid_reminder_days'] ?? 7)));
        Settings::set('cron_overdue_1_days', (string) max(0, (int) ($_POST['cron_overdue_1_days'] ?? 1)));
        Settings::set('cron_overdue_2_days', (string) max(0, (int) ($_POST['cron_overdue_2_days'] ?? 2)));
        Settings::set('cron_overdue_3_days', (string) max(0, (int) ($_POST['cron_overdue_3_days'] ?? 3)));
        Settings::set('late_fee_days', (string) max(0, (int) ($_POST['late_fee_days'] ?? 5)));
        Settings::set('cron_suspend_days', (string) max(1, (int) ($_POST['cron_suspend_days'] ?? 5)));
        Settings::set('cron_terminate_days', (string) max(7, (int) ($_POST['cron_terminate_days'] ?? 30)));
        Settings::set('cron_close_tickets_hours', (string) max(0, (int) ($_POST['cron_close_tickets_hours'] ?? 0)));
        Settings::set('cron_auto_suspend', isset($_POST['cron_auto_suspend']) ? '1' : '0');
        Settings::set('cron_auto_unsuspend', isset($_POST['cron_auto_unsuspend']) ? '1' : '0');
        Settings::set('cron_auto_terminate', isset($_POST['cron_auto_terminate']) ? '1' : '0');
        Settings::set('cron_process_cancellations', isset($_POST['cron_process_cancellations']) ? '1' : '0');
        Settings::set('cron_send_emails', isset($_POST['cron_send_emails']) ? '1' : '0');
        Settings::set('cron_send_suspend_email', isset($_POST['cron_send_suspend_email']) ? '1' : '0');
        Settings::set('cron_send_unsuspend_email', isset($_POST['cron_send_unsuspend_email']) ? '1' : '0');
        Settings::set('cron_auto_apply_credit', isset($_POST['cron_auto_apply_credit']) ? '1' : '0');
        Settings::set('cron_sync_exchange_rates', isset($_POST['cron_sync_exchange_rates']) ? '1' : '0');
        Settings::set('cron_sync_product_prices', isset($_POST['cron_sync_product_prices']) ? '1' : '0');
        Settings::set('domain_sync_enabled', isset($_POST['domain_sync_enabled']) ? '1' : '0');
        Settings::set('domain_sync_next_due', isset($_POST['domain_sync_next_due']) ? '1' : '0');
        Settings::set('domain_sync_advance_days', (string) max(0, (int) ($_POST['domain_sync_advance_days'] ?? 0)));
        Settings::set('domain_sync_notify_only', isset($_POST['domain_sync_notify_only']) ? '1' : '0');
        Settings::set('dom_rem_free', isset($_POST['dom_rem_free']) ? '1' : '0');
        for ($i = 1; $i <= 5; $i++) {
            Settings::set("dom_rem_{$i}_days", (string) max(0, (int) ($_POST["dom_rem_{$i}_days"] ?? 0)));
            Settings::set("dom_rem_{$i}_when", (($_POST["dom_rem_{$i}_when"] ?? 'before') === 'after') ? 'after' : 'before');
        }
        $cm = (string) ($_POST['cron_client_status_mode'] ?? 'active_products');
        Settings::set('cron_client_status_mode', in_array($cm, ['disabled', 'active_products', 'active_and_login'], true) ? $cm : 'active_products');
        $lm = (string) ($_POST['cron_log_prune_mode'] ?? 'never');
        Settings::set('cron_log_prune_mode', $lm === 'prune' ? 'prune' : 'never');
        Settings::set('cron_log_prune_days', (string) max(7, (int) ($_POST['cron_log_prune_days'] ?? 30)));
        flash('success', 'Automation settings saved.');
        redirect(admin_url('utilities/automation'));
    }

    public function webCron(): void
    {
        $expected = Settings::get('cron_secret_key', '');
        $provided = (string) ($_GET['key'] ?? '');
        if ($expected === '' || $provided === '' || !hash_equals($expected, $provided)) {
            json_response(['ok' => false, 'error' => 'Unauthorized cron key'], 403);
        }
        $stats = AutomationService::runAll();
        json_response(['ok' => true, 'timestamp' => date('Y-m-d H:i:s'), 'stats' => $stats]);
    }

    public function activityLog(): void
    {
        $admin = Auth::requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $act = (string) ($_POST['act'] ?? '');
            $backUrl = admin_pagination_url('utilities/activity-log', max(1, (int) ($_POST['page'] ?? 1)), [
                'q' => trim((string) ($_POST['q'] ?? '')),
            ], max(10, min(200, (int) ($_POST['per_page'] ?? 25))));

            if ($act === 'bulk_delete') {
                $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['log_ids'] ?? [])))));
                if (empty($ids)) {
                    flash('error', 'Select at least one activity log entry.');
                    redirect($backUrl);
                }
                if (($_POST['_danger_verified'] ?? '') !== '1') {
                    flash('error', 'Security verification required before deleting logs.');
                    redirect($backUrl);
                }
                $inSql = implode(',', $ids);
                Database::execute("DELETE FROM activity_logs WHERE id IN ({$inSql})");
                flash('success', 'Deleted ' . count($ids) . ' activity log entry(ies).');
            }
            redirect($backUrl);
        }

        $q = trim((string) ($_GET['q'] ?? ''));
        $whereSql = '';
        $params = [];
        if ($q !== '') {
            $whereSql = 'WHERE (al.description LIKE :q1 OR al.ip_address LIKE :q2 OR a.username LIKE :q3)';
            $like = '%' . $q . '%';
            $params = ['q1' => $like, 'q2' => $like, 'q3' => $like];
        }

        $total = (int) Database::fetchColumn(
            "SELECT COUNT(*) FROM activity_logs al LEFT JOIN admins a ON a.id = al.admin_id {$whereSql}",
            $params
        );
        $pg = paginate_params($total);

        $logs = Database::fetchAll(
            "SELECT al.*, a.username AS admin_user
             FROM activity_logs al
             LEFT JOIN admins a ON a.id = al.admin_id
             {$whereSql}
             ORDER BY al.id DESC LIMIT {$pg['perPage']} OFFSET {$pg['offset']}",
            $params
        );

        view('admin/utilities/activity_log', [
            'pageTitle'   => 'System Activity Log',
            'admin'       => $admin,
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'version'     => Settings::get('version', '1.0.0'),
            'cacheDriver' => Cache::driver(),
            'logs'        => $logs,
            'q'           => $q,
            'pg'          => $pg,
            'success'     => flash('success'),
            'error'       => flash('error'),
        ]);
    }

    public function emailLog(): void
    {
        $admin = Auth::requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $act = (string) ($_POST['act'] ?? '');
            $backUrl = admin_pagination_url('utilities/email-log', max(1, (int) ($_POST['page'] ?? 1)), [
                'q'      => trim((string) ($_POST['q'] ?? '')),
                'status' => trim((string) ($_POST['status'] ?? '')),
            ], max(10, min(200, (int) ($_POST['per_page'] ?? 25))));

            if ($act === 'bulk_delete') {
                $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['email_ids'] ?? [])))));
                if (empty($ids)) {
                    flash('error', 'Select at least one email log entry.');
                    redirect($backUrl);
                }
                if (($_POST['_danger_verified'] ?? '') !== '1') {
                    flash('error', 'Security verification required before deleting email logs.');
                    redirect($backUrl);
                }
                $inSql = implode(',', $ids);
                Database::execute("DELETE FROM email_logs WHERE id IN ({$inSql})");
                flash('success', 'Deleted ' . count($ids) . ' email log entry(ies).');
            }
            redirect($backUrl);
        }

        $q      = trim((string) ($_GET['q'] ?? ''));
        $status = trim((string) ($_GET['status'] ?? ''));
        $where  = [];
        $params = [];
        if ($status !== '' && in_array($status, ['sent', 'failed'], true)) {
            $where[] = 'status = :st';
            $params['st'] = $status;
        } else {
            $status = '';
        }
        if ($q !== '') {
            $where[] = '(to_email LIKE :q1 OR subject LIKE :q2)';
            $like = '%' . $q . '%';
            $params['q1'] = $like;
            $params['q2'] = $like;
        }
        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        $total = (int) Database::fetchColumn("SELECT COUNT(*) FROM email_logs {$whereSql}", $params);
        $pg = paginate_params($total);

        $logs = Database::fetchAll(
            "SELECT * FROM email_logs {$whereSql} ORDER BY id DESC LIMIT {$pg['perPage']} OFFSET {$pg['offset']}",
            $params
        );

        view('admin/utilities/email_log', [
            'pageTitle'   => 'Email Message Log',
            'admin'       => $admin,
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'version'     => Settings::get('version', '1.0.0'),
            'cacheDriver' => Cache::driver(),
            'logs'        => $logs,
            'q'           => $q,
            'status'      => $status,
            'pg'          => $pg,
            'success'     => flash('success'),
            'error'       => flash('error'),
        ]);
    }

    public function todolist(): void
    {
        $admin  = Auth::requireAdmin();
        $todos  = Database::fetchAll('SELECT * FROM todos ORDER BY FIELD(status,"New","Pending","In Progress","Postponed","Completed"), id DESC LIMIT 100');
        $editId = (int) ($_GET['edit'] ?? 0);

        view('admin/utilities/todolist', [
            'pageTitle'   => 'To-Do List',
            'admin'       => $admin,
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'version'     => Settings::get('version', '1.0.0'),
            'cacheDriver' => Cache::driver(),
            'todos'       => $todos,
            'editTodo'    => $editId > 0 ? Database::fetchOne('SELECT * FROM todos WHERE id = :id LIMIT 1', ['id' => $editId]) : null,
            'success'     => flash('success'),
        ]);
    }

    public function storeTodo(): void
    {
        $admin = Auth::requireAdmin();
        $act   = (string) ($_POST['act'] ?? 'save');
        $id    = (int) ($_POST['id'] ?? 0);
        if ($act === 'delete' && $id > 0) {
            Database::execute('DELETE FROM todos WHERE id = :id', ['id' => $id]);
            flash('success', 'To-Do item deleted.');
            redirect(admin_url('utilities/todolist'));
        }
        $title  = trim((string) ($_POST['title'] ?? ''));
        $due    = trim((string) ($_POST['due_date'] ?? ''));
        $desc   = trim((string) ($_POST['description'] ?? ''));
        $status = in_array($_POST['status'] ?? 'New', ['New', 'Pending', 'In Progress', 'Completed', 'Postponed'], true)
            ? (string) $_POST['status'] : 'New';
        if ($title !== '') {
            if ($id > 0) {
                Database::execute(
                    'UPDATE todos SET title = :t, description = :d, status = :st, due_date = :due WHERE id = :id',
                    ['t' => $title, 'd' => $desc, 'st' => $status, 'due' => $due !== '' ? $due : null, 'id' => $id]
                );
                flash('success', 'To-Do item updated.');
            } else {
                Database::execute(
                    'INSERT INTO todos (admin_id, title, description, status, due_date) VALUES (:aid, :t, :d, :st, :due)',
                    ['aid' => (int) $admin['id'], 't' => $title, 'd' => $desc, 'st' => $status, 'due' => $due !== '' ? $due : null]
                );
                flash('success', 'To-Do item added.');
            }
        }
        redirect(admin_url('utilities/todolist'));
    }

    public function completeTodo(array $params): void
    {
        Auth::requireAdmin();
        $id = (int) ($params['id'] ?? 0);
        Database::execute('UPDATE todos SET status = "Completed" WHERE id = :id', ['id' => $id]);
        flash('success', 'To-Do marked completed.');
        redirect(admin_url('utilities/todolist'));
    }

    public function whois(): void
    {
        $admin = Auth::requireAdmin();
        $domain = strtolower(trim((string) ($_GET['domain'] ?? '')));
        $output = '';
        if ($domain !== '' && preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$/i', $domain)) {
            $tld = substr($domain, strrpos($domain, '.') + 1);
            $server = match ($tld) {
                'com', 'net' => 'whois.verisign-grs.com',
                'org'        => 'whois.pir.org',
                'io'         => 'whois.nic.io',
                default      => 'whois.iana.org',
            };
            $fp = @fsockopen($server, 43, $errno, $errstr, 8);
            if ($fp) {
                fwrite($fp, $domain . "\r\n");
                while (!feof($fp)) {
                    $output .= fgets($fp, 1024);
                }
                fclose($fp);
            } else {
                $output = "Unable to connect to {$server}: {$errstr}";
            }
        }

        view('admin/utilities/whois', [
            'pageTitle'   => 'WHOIS Lookup',
            'admin'       => $admin,
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'version'     => Settings::get('version', '1.0.0'),
            'cacheDriver' => Cache::driver(),
            'domain'      => $domain,
            'output'      => $output,
        ]);
    }

    public function databaseStatus(): void
    {
        $admin = Auth::requireAdmin();
        $tables = Database::fetchAll('SHOW TABLE STATUS');
        view('admin/utilities/database', [
            'pageTitle'         => 'Database Status & Backups',
            'admin'             => $admin,
            'companyName'       => Settings::get('company_name', 'Booston Billing'),
            'version'           => Settings::get('version', '1.0.0'),
            'cacheDriver'       => Cache::driver(),
            'tables'            => $tables,
            'backups'           => DatabaseBackupService::listBackups(),
            'autoBackupEnabled' => Settings::get('cron_auto_db_backup', '1') === '1',
            'autoBackupKeep'    => max(1, min(90, (int) Settings::get('cron_auto_db_backup_keep', '7'))),
            'lastBackupDate'    => Settings::get('cron_auto_db_backup_last_date', ''),
            'lastBackupFile'    => Settings::get('cron_auto_db_backup_last_file', ''),
        ]);
    }

    public function downloadDatabaseBackup(): void
    {
        $admin = Auth::requireAdmin();
        if (!\App\Core\Csrf::verify()) {
            flash('error', 'Invalid CSRF token.');
            redirect(admin_url('utilities/database'));
        }
        $pdo = Database::pdo();
        $dbName = (string) ($pdo->query('SELECT DATABASE()')->fetchColumn() ?: 'booston_billing');
        $dateTag = date('Y-m-d_His');
        $filename = preg_replace('/[^a-z0-9_-]/i', '_', $dbName) . "_{$dateTag}.sql";

        try {
            Database::execute(
                'INSERT INTO activity_logs (client_id, description, ip_address, created_at) VALUES (NULL, :d, :ip, NOW())',
                ['d' => "Admin #{$admin['id']} exported SQL database backup ({$filename})", 'ip' => client_ip()]
            );
        } catch (\Throwable) {
        }

        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: application/sql; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        DatabaseBackupService::streamSqlDump(static function (string $chunk): void {
            echo $chunk;
        });
        exit;
    }

    public function saveDatabaseBackupSettings(): void
    {
        Auth::requireAdmin();
        if (!\App\Core\Csrf::verify()) {
            flash('error', 'Invalid CSRF token.');
            redirect(admin_url('utilities/database'));
        }
        $enabled = !empty($_POST['cron_auto_db_backup']) ? '1' : '0';
        $keep = max(1, min(90, (int) ($_POST['cron_auto_db_backup_keep'] ?? 7)));
        Settings::set('cron_auto_db_backup', $enabled);
        Settings::set('cron_auto_db_backup_keep', (string) $keep);
        $pruned = DatabaseBackupService::pruneBackups($keep);
        flash('success', 'Automated backup settings saved.' . ($pruned > 0 ? " Pruned {$pruned} older backup(s)." : ''));
        redirect(admin_url('utilities/database'));
    }

    public function createDatabaseSnapshot(): void
    {
        $admin = Auth::requireAdmin();
        if (!\App\Core\Csrf::verify()) {
            flash('error', 'Invalid CSRF token.');
            redirect(admin_url('utilities/database'));
        }
        $keep = max(1, min(90, (int) Settings::get('cron_auto_db_backup_keep', '7')));
        $res = DatabaseBackupService::createCompressedBackup($keep);
        if (!empty($res['ok'])) {
            Settings::set('cron_auto_db_backup_last_date', date('Y-m-d'));
            Settings::set('cron_auto_db_backup_last_file', (string) $res['filename']);
            try {
                Database::execute(
                    'INSERT INTO activity_logs (client_id, description, ip_address, created_at) VALUES (NULL, :d, :ip, NOW())',
                    ['d' => "Admin #{$admin['id']} created database snapshot {$res['filename']}", 'ip' => client_ip()]
                );
            } catch (\Throwable) {
            }
            flash('success', "Backup snapshot created: {$res['filename']}" . (!empty($res['pruned']) ? " ({$res['pruned']} old backup pruned)" : ''));
        } else {
            flash('error', (string) ($res['message'] ?? 'Backup creation failed.'));
        }
        redirect(admin_url('utilities/database'));
    }

    public function downloadSavedBackup(): void
    {
        Auth::requireAdmin();
        $file = (string) ($_GET['file'] ?? '');
        $path = DatabaseBackupService::resolveBackupPath($file);
        if ($path === null) {
            flash('error', 'Backup file not found.');
            redirect(admin_url('utilities/database'));
        }
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        $isGz = str_ends_with($path, '.gz');
        header('Content-Type: ' . ($isGz ? 'application/gzip' : 'application/sql'));
        header('Content-Disposition: attachment; filename="' . basename($path) . '"');
        header('Content-Length: ' . (string) filesize($path));
        header('Pragma: no-cache');
        readfile($path);
        exit;
    }

    public function deleteSavedBackup(): void
    {
        Auth::requireAdmin();
        if (!\App\Core\Csrf::verify()) {
            flash('error', 'Invalid CSRF token.');
            redirect(admin_url('utilities/database'));
        }
        $file = (string) ($_POST['file'] ?? '');
        if (DatabaseBackupService::deleteBackup($file)) {
            flash('success', 'Deleted backup file ' . basename($file) . '.');
        } else {
            flash('error', 'Backup file not found.');
        }
        redirect(admin_url('utilities/database'));
    }

    public function admins(): void
    {
        $admin  = Auth::requireAdmin();
        $admins = Database::fetchAll(
            'SELECT a.*, r.name AS role_name FROM admins a LEFT JOIN admin_roles r ON r.id = a.role_id ORDER BY a.id ASC'
        );
        $roles  = Database::fetchAll('SELECT * FROM admin_roles ORDER BY id ASC');
        $editId = (int) ($_GET['edit'] ?? 0);
        view('admin/setup/admins', [
            'pageTitle'   => 'Administrator Users',
            'admin'       => $admin,
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'version'     => Settings::get('version', '1.0.0'),
            'cacheDriver' => Cache::driver(),
            'admins'      => $admins,
            'roles'       => $roles,
            'editAdmin'   => $editId > 0 ? Database::fetchOne('SELECT id, role_id, username, email, first_name, last_name, status FROM admins WHERE id = :id LIMIT 1', ['id' => $editId]) : null,
            'success'     => flash('success'),
            'error'       => flash('error'),
        ]);
    }

    public function storeAdmin(): void
    {
        $cur = Auth::requireAdmin();
        $act = (string) ($_POST['act'] ?? 'save');
        $id  = (int) ($_POST['id'] ?? 0);

        if ($act === 'delete' && $id > 0) {
            if ($id === (int) $cur['id']) {
                flash('error', 'You cannot delete your currently logged-in administrator account.');
            } else {
                Database::execute('DELETE FROM admins WHERE id = :id', ['id' => $id]);
                flash('success', 'Administrator user deleted.');
            }
            redirect(admin_url('setup/admins'));
        }
        if ($act === 'toggle_status' && $id > 0) {
            if ($id === (int) $cur['id']) {
                flash('error', 'You cannot disable your currently logged-in administrator account.');
            } else {
                Database::execute("UPDATE admins SET status = IF(status = 'active', 'disabled', 'active') WHERE id = :id", ['id' => $id]);
                flash('success', 'Administrator status updated.');
            }
            redirect(admin_url('setup/admins'));
        }

        $first  = trim((string) ($_POST['first_name'] ?? ''));
        $last   = trim((string) ($_POST['last_name'] ?? ''));
        $user   = trim((string) ($_POST['username'] ?? ''));
        $email  = trim((string) ($_POST['email'] ?? ''));
        $roleId = max(1, (int) ($_POST['role_id'] ?? 1));
        $status = ($_POST['status'] ?? 'active') === 'disabled' ? 'disabled' : 'active';
        $pass   = (string) ($_POST['password'] ?? '');

        if ($id > 0) {
            if ($first === '' || $user === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                flash('error', 'Valid first name, username, and email are required.');
                redirect(admin_url("setup/admins?edit={$id}"));
            }
            if ($id === (int) $cur['id']) {
                $status = 'active';
            }
            if ($pass !== '') {
                if (strlen($pass) < 8) {
                    flash('error', 'New password must be at least 8 characters.');
                    redirect(admin_url("setup/admins?edit={$id}"));
                }
                Database::execute(
                    'UPDATE admins SET role_id = :r, username = :u, email = :e, first_name = :fn, last_name = :ln, status = :st, password_hash = :p WHERE id = :id',
                    ['r' => $roleId, 'u' => $user, 'e' => $email, 'fn' => $first, 'ln' => $last, 'st' => $status, 'p' => Auth::hashPassword($pass), 'id' => $id]
                );
            } else {
                Database::execute(
                    'UPDATE admins SET role_id = :r, username = :u, email = :e, first_name = :fn, last_name = :ln, status = :st WHERE id = :id',
                    ['r' => $roleId, 'u' => $user, 'e' => $email, 'fn' => $first, 'ln' => $last, 'st' => $status, 'id' => $id]
                );
            }
            flash('success', 'Administrator user updated.');
            redirect(admin_url('setup/admins'));
        }

        if ($first === '' || $user === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 8) {
            flash('error', 'Valid name, username, email, and 8+ char password required.');
            redirect(admin_url('setup/admins'));
        }

        Database::execute(
            'INSERT INTO admins (role_id, username, email, password_hash, first_name, last_name, status) VALUES (:r, :u, :e, :p, :fn, :ln, :st)',
            ['r' => $roleId, 'u' => $user, 'e' => $email, 'p' => Auth::hashPassword($pass), 'fn' => $first, 'ln' => $last, 'st' => $status]
        );
        flash('success', 'Administrator user created.');
        redirect(admin_url('setup/admins'));
    }

    public function myAccount(): void
    {
        $admin = Auth::requireAdmin();
        $row   = Database::fetchOne('SELECT two_factor_secret FROM admins WHERE id = :id LIMIT 1', ['id' => (int) $admin['id']]);
        $has2fa = !empty($row['two_factor_secret']);
        $newSecret = $has2fa ? '' : \App\Core\Totp::generateSecret();

        view('admin/setup/my_account', [
            'pageTitle'   => 'My Account',
            'admin'       => $admin,
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'version'     => Settings::get('version', '1.0.0'),
            'cacheDriver' => Cache::driver(),
            'has2fa'      => $has2fa,
            'newSecret'   => $newSecret,
            'totpUri'     => $newSecret !== '' ? \App\Core\Totp::getUri('BoostonBilling', (string) $admin['email'], $newSecret) : '',
            'success'     => flash('success'),
            'error'       => flash('error'),
        ]);
    }

    public function updateMyAccount(): void
    {
        $admin = Auth::requireAdmin();
        $first = trim((string) ($_POST['first_name'] ?? $admin['first_name']));
        $last  = trim((string) ($_POST['last_name'] ?? $admin['last_name']));
        $pass  = (string) ($_POST['new_password'] ?? '');

        Database::execute('UPDATE admins SET first_name = :fn, last_name = :ln WHERE id = :id', ['fn' => $first, 'ln' => $last, 'id' => (int) $admin['id']]);
        if ($pass !== '') {
            if (strlen($pass) < 8) {
                flash('error', 'New password must be at least 8 characters.');
                redirect(admin_url('my-account'));
            }
            Database::execute('UPDATE admins SET password_hash = :p WHERE id = :id', ['p' => Auth::hashPassword($pass), 'id' => (int) $admin['id']]);
        }
        $_SESSION['_booston_admin']['first_name'] = $first;
        $_SESSION['_booston_admin']['last_name']  = $last;
        flash('success', 'Account updated.');
        redirect(admin_url('my-account'));
    }

    public function updater(): void
    {
        $admin = Auth::requireAdmin();
        $curVersion = Settings::get('version', '1.0.0');
        $localCommit = '';
        if (function_exists('shell_exec')) {
            $localCommit = trim((string) @shell_exec('cd ' . escapeshellarg(base_path()) . ' && git rev-parse --short HEAD 2>/dev/null'));
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $act = (string) ($_POST['action'] ?? 'check');
            if ($act === 'save_config') {
                Settings::set('update_channel', in_array($_POST['update_channel'] ?? 'stable', ['stable', 'beta'], true) ? (string) $_POST['update_channel'] : 'stable');
                Settings::set('auto_check_updates', !empty($_POST['auto_check_updates']) ? '1' : '0');
                flash('success', 'Update settings saved.');
                redirect(admin_url('utilities/update'));
            } elseif ($act === 'update_now') {
                if (!function_exists('shell_exec')) {
                    flash('error', 'shell_exec is disabled on this PHP server; pull updates via webhook or hosting control panel.');
                    redirect(admin_url('utilities/update'));
                }
                $out = trim((string) @shell_exec('cd ' . escapeshellarg(base_path()) . ' && git pull origin main 2>&1'));
                \App\Core\SchemaSync::ensure();
                flash('success', 'Update executed: ' . substr($out !== '' ? $out : 'Already up to date.', 0, 260));
                redirect(admin_url('utilities/update'));
            }
            Cache::forget('system:latest_release_check');
        }

        $remote = Cache::get('system:latest_release_check', null);
        if (!is_array($remote) || ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'check')) {
            $remote = ['version' => $curVersion, 'commit' => '', 'checked_at' => date('Y-m-d H:i:s'), 'notes' => ''];
            if (function_exists('curl_init')) {
                $ch = curl_init('https://api.github.com/repos/boostoncp/billing/commits/main');
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT        => 6,
                    CURLOPT_HTTPHEADER     => ['User-Agent: BoostonBilling-Updater/1.0', 'Accept: application/vnd.github+json'],
                ]);
                $resp = curl_exec($ch);
                $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
                if ($code === 200 && is_string($resp)) {
                    $json = json_decode($resp, true);
                    if (is_array($json) && !empty($json['sha'])) {
                        $remote['commit'] = substr((string) $json['sha'], 0, 7);
                        $remote['notes']  = (string) ($json['commit']['message'] ?? '');
                    }
                }
            }
            Cache::set('system:latest_release_check', $remote, 3600);
        }

        view('admin/utilities/update', [
            'pageTitle'    => 'Update Booston Billing',
            'admin'        => $admin,
            'companyName'  => Settings::get('company_name', 'Booston Billing'),
            'version'      => $curVersion,
            'cacheDriver'  => Cache::driver(),
            'localCommit'  => $localCommit,
            'remote'       => $remote,
            'channel'      => Settings::get('update_channel', 'stable'),
            'autoCheck'    => Settings::get('auto_check_updates', '1') === '1',
            'success'      => flash('success'),
            'error'        => flash('error'),
        ]);
    }
}
