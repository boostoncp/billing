<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Cache;
use App\Core\Database;
use App\Core\Settings;
use App\Services\MailerService;
use App\Services\ModuleLoader;

/**
 * Handles remaining WHMCS-parity pages for Clients, Billing, Utilities, and Setup (zero 404s).
 */
final class ExtrasController
{
    private function baseData(string $title): array
    {
        return [
            'pageTitle'   => $title,
            'admin'       => Auth::requireAdmin(),
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'version'     => Settings::get('version', '1.0.0'),
            'cacheDriver' => Cache::driver(),
            'success'     => flash('success'),
            'error'       => flash('error'),
        ];
    }

    public function users(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $admin = Auth::requireAdmin();
            $cid   = (int) ($_POST['client_id'] ?? 0);
            $act   = (string) ($_POST['act'] ?? '');
            if ($cid > 0 && $act === 'set_status') {
                $st = (string) ($_POST['status'] ?? '');
                if (in_array($st, ['Active', 'Inactive', 'Closed'], true)) {
                    Database::execute('UPDATE clients SET status = :s WHERE id = :id', ['s' => $st, 'id' => $cid]);
                    Database::execute(
                        'INSERT INTO activity_logs (admin_id, client_id, description, ip_address, created_at) VALUES (:aid, :cid, :d, :ip, NOW())',
                        ['aid' => (int) $admin['id'], 'cid' => $cid, 'd' => "User #{$cid} status updated to {$st}.", 'ip' => client_ip()]
                    );
                    Cache::forget('admin:dashboard:stats');
                    flash('success', "User #{$cid} status updated to {$st}.");
                }
            }
            redirect(admin_url('users'));
        }

        $q      = trim((string) ($_GET['q'] ?? ''));
        $status = (string) ($_GET['status'] ?? 'all');
        $where  = [];
        $params = [];
        if ($status !== 'all' && in_array($status, ['Active', 'Inactive', 'Closed'], true)) {
            $where[] = 'status = :st';
            $params['st'] = $status;
        }
        if ($q !== '') {
            $where[] = '(first_name LIKE :q1 OR last_name LIKE :q2 OR email LIKE :q3)';
            $like = '%' . $q . '%';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
        }
        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';
        $rows = Database::fetchAll(
            "SELECT id, first_name, last_name, email, status, last_login_at, created_at FROM clients {$whereSql} ORDER BY id DESC LIMIT 100",
            $params
        );
        view('admin/extras/users', $this->baseData('Manage Users') + [
            'users'  => $rows,
            'q'      => $q,
            'status' => $status,
        ]);
    }

    public function serviceAddons(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $admin = Auth::requireAdmin();
            $act   = (string) ($_POST['act'] ?? '');
            $backUrl = admin_pagination_url('addons/services', max(1, (int) ($_POST['page'] ?? 1)), [
                'status' => trim((string) ($_POST['filter_status'] ?? 'all')) !== 'all' ? trim((string) $_POST['filter_status']) : '',
                'q'      => trim((string) ($_POST['q'] ?? '')),
            ], max(10, min(200, (int) ($_POST['per_page'] ?? 25))));

            if ($act === 'bulk') {
                $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['ha_ids'] ?? [])))));
                $bulkAct = (string) ($_POST['bulk_action'] ?? '');
                if (empty($ids)) {
                    flash('error', 'Select at least one service addon.');
                    redirect($backUrl);
                }
                $inSql = implode(',', $ids);
                if (in_array($bulkAct, ['Pending', 'Active', 'Suspended', 'Cancelled', 'Terminated'], true)) {
                    Database::execute("UPDATE hosting_addons SET status = :st WHERE id IN ({$inSql})", ['st' => $bulkAct]);
                    flash('success', 'Updated ' . count($ids) . " service addon(s) to {$bulkAct}.");
                } elseif ($bulkAct === 'delete') {
                    if (($_POST['_danger_verified'] ?? '') !== '1') {
                        flash('error', 'Security verification required before deleting service addons.');
                        redirect($backUrl);
                    }
                    Database::execute("DELETE FROM hosting_addons WHERE id IN ({$inSql})");
                    flash('success', 'Deleted ' . count($ids) . ' service addon(s).');
                }
                redirect($backUrl);
            }

            $haId = (int) ($_POST['ha_id'] ?? 0);
            $row  = $haId > 0 ? Database::fetchOne(
                'SELECT ha.*, hs.client_id FROM hosting_addons ha LEFT JOIN hosting_services hs ON hs.id = ha.service_id WHERE ha.id = :id LIMIT 1',
                ['id' => $haId]
            ) : null;
            if (!$row) {
                flash('error', 'Service addon not found.');
                redirect($backUrl);
            }
            if ($act === 'set_status') {
                $newStatus = (string) ($_POST['status'] ?? '');
                if (in_array($newStatus, ['Pending', 'Active', 'Suspended', 'Cancelled', 'Terminated'], true)) {
                    Database::execute('UPDATE hosting_addons SET status = :st WHERE id = :id', ['st' => $newStatus, 'id' => $haId]);
                    Database::execute(
                        'INSERT INTO activity_logs (admin_id, client_id, description, ip_address, created_at) VALUES (:aid, :cid, :d, :ip, NOW())',
                        ['aid' => (int) $admin['id'], 'cid' => (int) ($row['client_id'] ?? 0), 'd' => "Service addon #{$haId} ({$row['name']}) status updated to {$newStatus}.", 'ip' => client_ip()]
                    );
                    flash('success', "Service addon #{$haId} updated to {$newStatus}.");
                }
            } elseif ($act === 'delete') {
                Database::execute('DELETE FROM hosting_addons WHERE id = :id', ['id' => $haId]);
                Database::execute(
                    'INSERT INTO activity_logs (admin_id, client_id, description, ip_address, created_at) VALUES (:aid, :cid, :d, :ip, NOW())',
                    ['aid' => (int) $admin['id'], 'cid' => (int) ($row['client_id'] ?? 0), 'd' => "Service addon #{$haId} ({$row['name']}) deleted by admin.", 'ip' => client_ip()]
                );
                flash('success', "Service addon #{$haId} deleted.");
            }
            redirect($backUrl);
        }

        $filter = trim((string) ($_GET['status'] ?? 'all'));
        if (!in_array($filter, ['all', 'Pending', 'Active', 'Suspended', 'Cancelled', 'Terminated'], true)) {
            $filter = 'all';
        }
        $q      = trim((string) ($_GET['q'] ?? ''));
        $where  = [];
        $params = [];
        if ($filter !== 'all') {
            $where[] = 'ha.status = :st';
            $params['st'] = $filter;
        }
        if ($q !== '') {
            $where[] = '(ha.name LIKE :q1 OR hs.domain LIKE :q2 OR c.first_name LIKE :q3 OR c.last_name LIKE :q4 OR p.name LIKE :q5)';
            $like = '%' . $q . '%';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
            $params['q4'] = $like;
            $params['q5'] = $like;
        }
        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        $total = (int) Database::fetchColumn(
            "SELECT COUNT(*) FROM hosting_addons ha
             LEFT JOIN hosting_services hs ON hs.id = ha.service_id
             LEFT JOIN clients c ON c.id = hs.client_id
             LEFT JOIN products p ON p.id = hs.product_id
             {$whereSql}",
            $params
        );
        $pg = paginate_params($total);

        $rows = Database::fetchAll(
            "SELECT ha.*, hs.domain, hs.client_id, c.first_name, c.last_name, p.name AS product_name
             FROM hosting_addons ha
             LEFT JOIN hosting_services hs ON hs.id = ha.service_id
             LEFT JOIN clients c ON c.id = hs.client_id
             LEFT JOIN products p ON p.id = hs.product_id
             {$whereSql}
             ORDER BY ha.id DESC LIMIT {$pg['perPage']} OFFSET {$pg['offset']}",
            $params
        );
        view('admin/extras/service_addons', $this->baseData('Service Addons') + [
            'addons' => $rows,
            'filter' => $filter,
            'q'      => $q,
            'pg'     => $pg,
        ]);
    }

    public function domains(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $admin = Auth::requireAdmin();
            $act   = (string) ($_POST['act'] ?? '');
            $backUrl = admin_pagination_url('domains', max(1, (int) ($_POST['page'] ?? 1)), [
                'status' => trim((string) ($_POST['filter_status'] ?? 'all')) !== 'all' ? trim((string) $_POST['filter_status']) : '',
                'q'      => trim((string) ($_POST['q'] ?? '')),
            ], max(10, min(200, (int) ($_POST['per_page'] ?? 25))));

            if ($act === 'bulk') {
                $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['domain_ids'] ?? [])))));
                $bulkAct = (string) ($_POST['bulk_action'] ?? '');
                if (empty($ids)) {
                    flash('error', 'Select at least one domain.');
                    redirect($backUrl);
                }
                $inSql = implode(',', $ids);
                if (in_array($bulkAct, ['Active', 'Pending', 'Expired', 'Cancelled'], true)) {
                    Database::execute("UPDATE domains SET status = :s WHERE id IN ({$inSql})", ['s' => $bulkAct]);
                    flash('success', 'Updated status to ' . $bulkAct . ' for ' . count($ids) . ' domain(s).');
                } elseif ($bulkAct === 'sync') {
                    $synced = 0;
                    $rows = Database::fetchAll("SELECT * FROM domains WHERE id IN ({$inSql})");
                    foreach ($rows as $row) {
                        $slug = preg_replace('/[^a-z0-9_]/i', '', (string) ($row['registrar'] ?? ''));
                        if ($slug === '' || $slug === 'manual') {
                            continue;
                        }
                        $res = ModuleLoader::runRegistrarAction($row, 'Sync');
                        if (!empty($res['ok']) && is_array($res['data'] ?? null)) {
                            $d   = $res['data'];
                            $exp = trim((string) ($d['expirydate'] ?? ''));
                            $st  = !empty($d['expired']) ? 'Expired' : (!empty($d['active']) ? 'Active' : (string) $row['status']);
                            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $exp)) {
                                Database::execute('UPDATE domains SET expiry_date = :e, status = :s WHERE id = :id', ['e' => $exp, 's' => $st, 'id' => (int) $row['id']]);
                            } else {
                                Database::execute('UPDATE domains SET status = :s WHERE id = :id', ['s' => $st, 'id' => (int) $row['id']]);
                            }
                            $synced++;
                        }
                    }
                    flash('success', "Synced {$synced} domain(s) with registrar.");
                } elseif ($bulkAct === 'delete') {
                    if (($_POST['_danger_verified'] ?? '') !== '1') {
                        flash('error', 'Security verification required before deleting domains.');
                        redirect($backUrl);
                    }
                    Database::execute("DELETE FROM domains WHERE id IN ({$inSql})");
                    flash('success', 'Deleted ' . count($ids) . ' domain(s).');
                } else {
                    flash('error', 'Invalid bulk action.');
                }
                Cache::forget('admin:dashboard:stats');
                redirect($backUrl);
            }

            $domId = (int) ($_POST['domain_id'] ?? 0);
            $dom   = $domId > 0 ? Database::fetchOne('SELECT * FROM domains WHERE id = :id LIMIT 1', ['id' => $domId]) : null;
            if (!$dom) {
                flash('error', 'Domain record not found.');
                redirect($backUrl);
            }

            if ($act === 'sync') {
                $slug = preg_replace('/[^a-z0-9_]/i', '', (string) ($dom['registrar'] ?? ''));
                if ($slug === '' || $slug === 'manual') {
                    flash('error', 'Manual domains cannot be synced via a registrar API.');
                } else {
                    $res = ModuleLoader::runRegistrarAction($dom, 'Sync');
                    if (!empty($res['ok']) && is_array($res['data'] ?? null)) {
                        $d   = $res['data'];
                        $exp = trim((string) ($d['expirydate'] ?? ''));
                        $st  = !empty($d['expired']) ? 'Expired' : (!empty($d['active']) ? 'Active' : (string) $dom['status']);
                        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $exp)) {
                            Database::execute('UPDATE domains SET expiry_date = :e, status = :s WHERE id = :id', ['e' => $exp, 's' => $st, 'id' => $domId]);
                        } else {
                            Database::execute('UPDATE domains SET status = :s WHERE id = :id', ['s' => $st, 'id' => $domId]);
                        }
                        flash('success', "Domain {$dom['domain']} synced with {$slug} (Status: {$st}).");
                    } else {
                        flash('error', 'Registrar sync failed: ' . (string) ($res['error'] ?? 'Unknown error'));
                    }
                }
            } elseif ($act === 'renew') {
                $yrs = max(1, (int) ($dom['registration_period'] ?? 1));
                $res = ModuleLoader::runRegistrarAction(array_merge($dom, ['registration_period' => $yrs]), 'RenewDomain');
                if (!empty($res['ok'])) {
                    $baseExp = (!empty($dom['expiry_date']) && $dom['expiry_date'] > date('Y-m-d')) ? (string) $dom['expiry_date'] : date('Y-m-d');
                    $newExp  = date('Y-m-d', strtotime($baseExp . " +{$yrs} year"));
                    Database::execute("UPDATE domains SET expiry_date = :e, next_due_date = :d, status = 'Active' WHERE id = :id", ['e' => $newExp, 'd' => $newExp, 'id' => $domId]);
                    Database::execute(
                        'INSERT INTO activity_logs (admin_id, client_id, description, ip_address, created_at) VALUES (:aid, :cid, :d, :ip, NOW())',
                        ['aid' => (int) $admin['id'], 'cid' => (int) $dom['client_id'], 'd' => "Domain {$dom['domain']} renewed for {$yrs} yr(s).", 'ip' => client_ip()]
                    );
                    flash('success', "Domain {$dom['domain']} renewed until {$newExp}.");
                } else {
                    flash('error', 'Registrar renew failed: ' . (string) ($res['error'] ?? 'Unknown error'));
                }
            } elseif ($act === 'set_status') {
                $st = (string) ($_POST['status'] ?? '');
                if (in_array($st, ['Pending', 'Active', 'Expired', 'Cancelled', 'Transferred Away', 'Fraud'], true)) {
                    Database::execute('UPDATE domains SET status = :s WHERE id = :id', ['s' => $st, 'id' => $domId]);
                    Database::execute(
                        'INSERT INTO activity_logs (admin_id, client_id, description, ip_address, created_at) VALUES (:aid, :cid, :d, :ip, NOW())',
                        ['aid' => (int) $admin['id'], 'cid' => (int) $dom['client_id'], 'd' => "Domain {$dom['domain']} status updated to {$st}.", 'ip' => client_ip()]
                    );
                    flash('success', "Domain {$dom['domain']} status updated to {$st}.");
                }
            }
            redirect($backUrl);
        }

        $filter = trim((string) ($_GET['status'] ?? 'all'));
        if (!in_array($filter, ['all', 'Pending', 'Active', 'Expired', 'Cancelled', 'Transferred Away', 'Fraud'], true)) {
            $filter = 'all';
        }
        $q = trim((string) ($_GET['q'] ?? ''));

        $where  = [];
        $params = [];
        if ($filter !== 'all') {
            $where[] = 'd.status = :st';
            $params['st'] = $filter;
        }
        if ($q !== '') {
            $where[] = '(d.domain LIKE :q1 OR d.registrar LIKE :q2 OR c.first_name LIKE :q3 OR c.last_name LIKE :q4 OR c.email LIKE :q5)';
            $like = '%' . $q . '%';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
            $params['q4'] = $like;
            $params['q5'] = $like;
        }
        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        $total = (int) Database::fetchColumn(
            "SELECT COUNT(*) FROM domains d LEFT JOIN clients c ON c.id = d.client_id {$whereSql}",
            $params
        );
        $pg = paginate_params($total);

        $rows = Database::fetchAll(
            "SELECT d.*, c.first_name, c.last_name
             FROM domains d
             LEFT JOIN clients c ON c.id = d.client_id
             {$whereSql}
             ORDER BY d.id DESC LIMIT {$pg['perPage']} OFFSET {$pg['offset']}",
            $params
        );
        view('admin/extras/domains', $this->baseData('Domain Registrations') + [
            'domains' => $rows,
            'filter'  => $filter,
            'q'       => $q,
            'pg'      => $pg,
        ]);
    }

    public function cancellations(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $admin = Auth::requireAdmin();
            $act   = (string) ($_POST['act'] ?? '');
            $backUrl = admin_pagination_url('cancellations', max(1, (int) ($_POST['page'] ?? 1)), [
                'status' => trim((string) ($_POST['filter_status'] ?? 'all')) !== 'all' ? trim((string) $_POST['filter_status']) : '',
                'q'      => trim((string) ($_POST['q'] ?? '')),
            ], max(10, min(200, (int) ($_POST['per_page'] ?? 25))));

            if ($act === 'bulk') {
                $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['request_ids'] ?? [])))));
                $bulkAct = (string) ($_POST['bulk_action'] ?? '');
                if (empty($ids)) {
                    flash('error', 'Select at least one cancellation request.');
                    redirect($backUrl);
                }
                $inSql = implode(',', $ids);
                if ($bulkAct === 'mark_completed') {
                    Database::execute("UPDATE cancellation_requests SET status = 'Completed' WHERE id IN ({$inSql})");
                    flash('success', 'Marked ' . count($ids) . ' cancellation request(s) Completed.');
                } elseif ($bulkAct === 'delete') {
                    if (($_POST['_danger_verified'] ?? '') !== '1') {
                        flash('error', 'Security verification required.');
                        redirect($backUrl);
                    }
                    Database::execute("DELETE FROM cancellation_requests WHERE id IN ({$inSql})");
                    flash('success', 'Removed ' . count($ids) . ' cancellation request(s).');
                }
                Cache::forget('admin:dashboard:stats');
                redirect($backUrl);
            }

            $reqId = (int) ($_POST['request_id'] ?? 0);
            $req   = $reqId > 0 ? Database::fetchOne(
                'SELECT cr.*, hs.status AS service_status, hs.client_id AS svc_client_id
                 FROM cancellation_requests cr
                 LEFT JOIN hosting_services hs ON hs.id = cr.service_id
                 WHERE cr.id = :id LIMIT 1',
                ['id' => $reqId]
            ) : null;

            if (!$req) {
                flash('error', 'Cancellation request not found.');
                redirect($backUrl);
            }

            $svcId     = (int) ($req['service_id'] ?? 0);
            $svcStatus = (string) ($req['service_status'] ?? '');
            $clientId  = (int) ($req['client_id'] ?? ($req['svc_client_id'] ?? 0));

            if ($act === 'terminate_complete') {
                if ($svcId <= 0 || $svcStatus === '' || in_array($svcStatus, ['Terminated', 'Cancelled'], true)) {
                    Database::execute("UPDATE cancellation_requests SET status = 'Completed' WHERE id = :id", ['id' => $reqId]);
                    flash('success', "Cancellation request #{$reqId} marked Completed (service was already terminated or removed).");
                } else {
                    $res = \App\Services\ProvisioningService::runAction($svcId, 'TerminateAccount', (int) $admin['id']);
                    if (!empty($res['ok'])) {
                        Database::execute("UPDATE cancellation_requests SET status = 'Completed' WHERE id = :id", ['id' => $reqId]);
                        flash('success', "Service #{$svcId} terminated and cancellation request #{$reqId} completed.");
                    } else {
                        flash('error', 'Server terminate failed: ' . (string) ($res['message'] ?? 'Unknown error') . " — Use 'Mark Completed' to resolve manually if the server account no longer exists.");
                    }
                }
            } elseif ($act === 'mark_completed') {
                Database::transaction(static function () use ($reqId, $svcId, $svcStatus, $clientId, $admin): void {
                    Database::execute("UPDATE cancellation_requests SET status = 'Completed' WHERE id = :id", ['id' => $reqId]);
                    if ($svcId > 0 && $svcStatus !== '' && !in_array($svcStatus, ['Terminated', 'Cancelled'], true)) {
                        Database::execute("UPDATE hosting_services SET status = 'Cancelled' WHERE id = :sid", ['sid' => $svcId]);
                    }
                    Database::execute(
                        'INSERT INTO activity_logs (admin_id, client_id, description, ip_address, created_at) VALUES (:aid, :cid, :d, :ip, NOW())',
                        [
                            'aid' => (int) $admin['id'],
                            'cid' => $clientId,
                            'd'   => "Cancellation request #{$reqId} (Service #{$svcId}) manually resolved as Completed.",
                            'ip'  => client_ip(),
                        ]
                    );
                });
                flash('success', "Cancellation request #{$reqId} resolved and marked Completed.");
            } elseif ($act === 'dismiss') {
                Database::execute('DELETE FROM cancellation_requests WHERE id = :id', ['id' => $reqId]);
                Database::execute(
                    'INSERT INTO activity_logs (admin_id, client_id, description, ip_address, created_at) VALUES (:aid, :cid, :d, :ip, NOW())',
                    [
                        'aid' => (int) $admin['id'],
                        'cid' => $clientId,
                        'd'   => "Cancellation request #{$reqId} (Service #{$svcId}) dismissed by admin.",
                        'ip'  => client_ip(),
                    ]
                );
                flash('success', "Cancellation request #{$reqId} dismissed.");
            }

            Cache::forget('admin:dashboard:stats');
            redirect(admin_url('cancellations'));
        }

        $filter = trim((string) ($_GET['status'] ?? 'all'));
        if (!in_array($filter, ['all', 'Pending', 'Completed'], true)) {
            $filter = 'all';
        }
        $q      = trim((string) ($_GET['q'] ?? ''));
        $where  = [];
        $params = [];
        if ($filter !== 'all') {
            $where[] = 'cr.status = :st';
            $params['st'] = $filter;
        }
        if ($q !== '') {
            $where[] = '(cr.reason LIKE :q1 OR hs.domain LIKE :q2 OR c.first_name LIKE :q3 OR c.last_name LIKE :q4 OR c.email LIKE :q5 OR p.name LIKE :q6)';
            $like = '%' . $q . '%';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
            $params['q4'] = $like;
            $params['q5'] = $like;
            $params['q6'] = $like;
        }
        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        $pendingCount = (int) Database::fetchColumn("SELECT COUNT(*) FROM cancellation_requests WHERE status = 'Pending'");
        $total = (int) Database::fetchColumn(
            "SELECT COUNT(*) FROM cancellation_requests cr
             LEFT JOIN clients c ON c.id = cr.client_id
             LEFT JOIN hosting_services hs ON hs.id = cr.service_id
             LEFT JOIN products p ON p.id = hs.product_id
             {$whereSql}",
            $params
        );
        $pg = paginate_params($total);

        $rows = Database::fetchAll(
            "SELECT cr.*, c.first_name, c.last_name, c.email AS client_email,
                    hs.domain, hs.status AS service_status, hs.next_due_date, hs.billing_cycle,
                    p.name AS product_name
             FROM cancellation_requests cr
             LEFT JOIN clients c ON c.id = cr.client_id
             LEFT JOIN hosting_services hs ON hs.id = cr.service_id
             LEFT JOIN products p ON p.id = hs.product_id
             {$whereSql}
             ORDER BY FIELD(cr.status, 'Pending', 'Completed'), cr.id DESC LIMIT {$pg['perPage']} OFFSET {$pg['offset']}",
            $params
        );

        view('admin/extras/cancellations', $this->baseData('Cancellation Requests') + [
            'requests'     => $rows,
            'filter'       => $filter,
            'q'            => $q,
            'pg'           => $pg,
            'pendingCount' => $pendingCount,
        ]);
    }

    public function affiliates(): void
    {
        \App\Services\AffiliateService::maturePendingCommissions();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $act = (string) ($_POST['act'] ?? '');
            if ($act === 'process_withdrawal') {
                $wdId = (int) ($_POST['withdrawal_id'] ?? 0);
                $dec  = (string) ($_POST['decision'] ?? '');
                $note = trim((string) ($_POST['admin_note'] ?? ''));
                $res = \App\Services\AffiliateService::processWithdrawal($wdId, $dec, $note);
                flash($res['ok'] ? 'success' : 'error', (string) ($res['message'] ?? $res['error'] ?? 'Action failed.'));
            } elseif ($act === 'clear_referral') {
                $rid = (int) ($_POST['referral_id'] ?? 0);
                $ref = Database::fetchOne("SELECT * FROM affiliate_referrals WHERE id = :id AND status = 'Pending' LIMIT 1", ['id' => $rid]);
                if ($ref) {
                    Database::transaction(static function () use ($ref): void {
                        Database::execute("UPDATE affiliate_referrals SET status = 'Completed' WHERE id = :id", ['id' => (int) $ref['id']]);
                        Database::execute('UPDATE affiliates SET balance = balance + :c WHERE id = :aid', ['c' => (float) $ref['commission'], 'aid' => (int) $ref['affiliate_id']]);
                    });
                    flash('success', 'Referral commission approved and credited to balance.');
                }
            } elseif ($act === 'reverse_referral') {
                $rid = (int) ($_POST['referral_id'] ?? 0);
                $ref = Database::fetchOne('SELECT * FROM affiliate_referrals WHERE id = :id LIMIT 1', ['id' => $rid]);
                if ($ref && ($ref['status'] ?? '') !== 'Reversed') {
                    Database::transaction(static function () use ($ref): void {
                        if (($ref['status'] ?? '') === 'Completed') {
                            Database::execute('UPDATE affiliates SET balance = GREATEST(0, balance - :c) WHERE id = :aid', ['c' => (float) $ref['commission'], 'aid' => (int) $ref['affiliate_id']]);
                        }
                        Database::execute("UPDATE affiliate_referrals SET status = 'Reversed' WHERE id = :id", ['id' => (int) $ref['id']]);
                    });
                    flash('success', 'Referral commission reversed.');
                }
            }
            redirect(admin_url('affiliates'));
        }

        $q = trim((string) ($_GET['q'] ?? ''));
        $affWhere = '';
        $wdWhere  = '';
        $rfWhere  = '';
        $affParams = [];
        $wdParams  = [];
        $rfParams  = [];
        if ($q !== '') {
            $like = '%' . $q . '%';
            $affWhere  = 'WHERE (c.first_name LIKE :q1 OR c.last_name LIKE :q2 OR c.email LIKE :q3)';
            $affParams = ['q1' => $like, 'q2' => $like, 'q3' => $like];
            $wdWhere   = 'WHERE (c.first_name LIKE :q1 OR c.last_name LIKE :q2 OR c.email LIKE :q3 OR aw.payment_details LIKE :q4)';
            $wdParams  = ['q1' => $like, 'q2' => $like, 'q3' => $like, 'q4' => $like];
            $rfWhere   = 'WHERE (pc.first_name LIKE :q1 OR pc.last_name LIKE :q2 OR rc.first_name LIKE :q3 OR rc.last_name LIKE :q4 OR ar.status LIKE :q5)';
            $rfParams  = ['q1' => $like, 'q2' => $like, 'q3' => $like, 'q4' => $like, 'q5' => $like];
        }

        $affTotal = (int) Database::fetchColumn(
            "SELECT COUNT(*) FROM affiliates a LEFT JOIN clients c ON c.id = a.client_id {$affWhere}",
            $affParams
        );
        $affiliates = Database::fetchAll(
            "SELECT a.*, c.first_name, c.last_name, c.email FROM affiliates a LEFT JOIN clients c ON c.id = a.client_id {$affWhere} ORDER BY a.id DESC LIMIT 200",
            $affParams
        );
        $withdrawals = Database::fetchAll(
            "SELECT aw.*, c.first_name, c.last_name, c.email FROM affiliate_withdrawals aw LEFT JOIN clients c ON c.id = aw.client_id {$wdWhere} ORDER BY FIELD(aw.status,'Pending','Paid','Rejected'), aw.id DESC LIMIT 100",
            $wdParams
        );

        $rfTotal = (int) Database::fetchColumn(
            "SELECT COUNT(*) FROM affiliate_referrals ar
             LEFT JOIN affiliates ac ON ac.id = ar.affiliate_id
             LEFT JOIN clients pc ON pc.id = ac.client_id
             LEFT JOIN clients rc ON rc.id = ar.client_id
             {$rfWhere}",
            $rfParams
        );
        $pg = paginate_params($rfTotal);

        $referrals = Database::fetchAll(
            "SELECT ar.*, rc.first_name AS ref_first, rc.last_name AS ref_last, ac.client_id AS aff_client_id, pc.first_name AS aff_first, pc.last_name AS aff_last
             FROM affiliate_referrals ar
             LEFT JOIN affiliates ac ON ac.id = ar.affiliate_id
             LEFT JOIN clients pc ON pc.id = ac.client_id
             LEFT JOIN clients rc ON rc.id = ar.client_id
             {$rfWhere}
             ORDER BY ar.id DESC LIMIT {$pg['perPage']} OFFSET {$pg['offset']}",
            $rfParams
        );
        view('admin/extras/affiliates', $this->baseData('Manage Affiliates & Payouts') + [
            'affiliates'  => $affiliates,
            'affTotal'    => $affTotal,
            'withdrawals' => $withdrawals,
            'referrals'   => $referrals,
            'q'           => $q,
            'pg'          => $pg,
        ]);
    }

    public function billableItems(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $admin = Auth::requireAdmin();
            $act   = (string) ($_POST['act'] ?? '');
            if ($act === 'add') {
                $cid  = (int) ($_POST['client_id'] ?? 0);
                $desc = trim((string) ($_POST['description'] ?? ''));
                $amt  = max(0.0, (float) ($_POST['amount'] ?? 0));
                $rec  = in_array($_POST['recur'] ?? 'One Time', ['One Time', 'Monthly', 'Quarterly', 'Semi-Annually', 'Annually'], true) ? (string) $_POST['recur'] : 'One Time';
                $ia   = in_array($_POST['invoice_action'] ?? 'no_invoice', ['no_invoice', 'next_cron'], true) ? (string) $_POST['invoice_action'] : 'no_invoice';
                if ($cid > 0 && $desc !== '') {
                    Database::execute(
                        'INSERT INTO billable_items (client_id, description, amount, recur, invoice_action) VALUES (:cid, :d, :a, :r, :ia)',
                        ['cid' => $cid, 'd' => $desc, 'a' => $amt, 'r' => $rec, 'ia' => $ia]
                    );
                    flash('success', 'Billable item added.');
                } else {
                    flash('error', 'Client and description are required.');
                }
            } elseif ($act === 'invoice_now') {
                $bid  = (int) ($_POST['billable_id'] ?? 0);
                $item = $bid > 0 ? Database::fetchOne('SELECT * FROM billable_items WHERE id = :id LIMIT 1', ['id' => $bid]) : null;
                if ($item && ($item['invoice_action'] ?? '') !== 'invoiced') {
                    $cid = (int) $item['client_id'];
                    $amt = max(0.0, (float) $item['amount']);
                    $iid = Database::transaction(static function () use ($bid, $cid, $amt, $item, $admin): int {
                        Database::execute(
                            'INSERT INTO invoices (client_id, date_created, due_date, subtotal, total, payment_method, status)
                             VALUES (:cid, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 7 DAY), :s, :t, "banktransfer", "Unpaid")',
                            ['cid' => $cid, 's' => $amt, 't' => $amt]
                        );
                        $invId = (int) Database::lastInsertId();
                        $num   = 'INV-' . str_pad((string) $invId, 5, '0', STR_PAD_LEFT);
                        Database::execute('UPDATE invoices SET invoice_num = :n WHERE id = :id', ['n' => $num, 'id' => $invId]);
                        Database::execute(
                            'INSERT INTO invoice_items (invoice_id, client_id, rel_type, rel_id, description, amount)
                             VALUES (:iid, :cid, "BillableItem", :bid, :d, :a)',
                            ['iid' => $invId, 'cid' => $cid, 'bid' => $bid, 'd' => $item['description'], 'a' => $amt]
                        );
                        Database::execute("UPDATE billable_items SET invoice_action = 'invoiced' WHERE id = :id", ['id' => $bid]);
                        Database::execute(
                            'INSERT INTO activity_logs (admin_id, client_id, description, ip_address, created_at) VALUES (:aid, :cid, :d, :ip, NOW())',
                            ['aid' => (int) $admin['id'], 'cid' => $cid, 'd' => "Billable item #{$bid} invoiced as Invoice #{$invId}.", 'ip' => client_ip()]
                        );
                        return $invId;
                    });
                    Cache::forget('admin:dashboard:stats');
                    flash('success', "Invoice #{$iid} created from billable item #{$bid}.");
                    redirect(admin_url("billing/invoices/{$iid}"));
                }
            } elseif ($act === 'delete') {
                $bid = (int) ($_POST['billable_id'] ?? 0);
                if ($bid > 0) {
                    Database::execute('DELETE FROM billable_items WHERE id = :id', ['id' => $bid]);
                    flash('success', "Billable item #{$bid} deleted.");
                }
            } elseif ($act === 'bulk_delete') {
                $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['billable_ids'] ?? [])))));
                if (empty($ids)) {
                    flash('error', 'Select at least one billable item.');
                } elseif (($_POST['_danger_verified'] ?? '') !== '1') {
                    flash('error', 'Security verification required.');
                } else {
                    $inSql = implode(',', $ids);
                    Database::execute("DELETE FROM billable_items WHERE id IN ({$inSql})");
                    flash('success', 'Deleted ' . count($ids) . ' billable item(s).');
                }
            }
            redirect(admin_pagination_url('billing/billable-items', max(1, (int) ($_POST['page'] ?? 1)), [
                'status' => trim((string) ($_POST['filter_status'] ?? '')),
                'q'      => trim((string) ($_POST['q'] ?? '')),
            ], max(10, min(200, (int) ($_POST['per_page'] ?? 25)))));
        }

        $status = trim((string) ($_GET['status'] ?? ''));
        if (!in_array($status, ['no_invoice', 'next_cron', 'invoiced'], true)) {
            $status = '';
        }
        $q      = trim((string) ($_GET['q'] ?? ''));
        $where  = [];
        $params = [];
        if ($status !== '') {
            $where[] = 'bi.invoice_action = :ia';
            $params['ia'] = $status;
        }
        if ($q !== '') {
            $where[] = '(bi.description LIKE :q1 OR c.first_name LIKE :q2 OR c.last_name LIKE :q3)';
            $like = '%' . $q . '%';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
        }
        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        $total = (int) Database::fetchColumn(
            "SELECT COUNT(*) FROM billable_items bi LEFT JOIN clients c ON c.id = bi.client_id {$whereSql}",
            $params
        );
        $pg = paginate_params($total);

        $rows = Database::fetchAll(
            "SELECT bi.*, c.first_name, c.last_name FROM billable_items bi LEFT JOIN clients c ON c.id = bi.client_id {$whereSql} ORDER BY bi.id DESC LIMIT {$pg['perPage']} OFFSET {$pg['offset']}",
            $params
        );
        $clients = Database::fetchAll('SELECT id, first_name, last_name FROM clients ORDER BY id DESC LIMIT 200');
        view('admin/extras/billable_items', $this->baseData('Billable Items') + [
            'items'   => $rows,
            'clients' => $clients,
            'status'  => $status,
            'q'       => $q,
            'pg'      => $pg,
        ]);
    }

    private function convertQuoteToInvoice(int $qid, int $adminId): ?int
    {
        $q = Database::fetchOne('SELECT * FROM quotes WHERE id = :id LIMIT 1', ['id' => $qid]);
        if (!$q || (int) ($q['client_id'] ?? 0) <= 0) {
            return null;
        }
        $cid = (int) $q['client_id'];
        $amt = max(0.0, (float) ($q['total'] ?? 0));
        $sub = (string) ($q['subject'] ?? 'Quote #' . $qid);

        $invId = Database::transaction(static function () use ($qid, $cid, $amt, $sub, $adminId): int {
            Database::execute(
                'INSERT INTO invoices (client_id, date_created, due_date, subtotal, total, payment_method, status)
                 VALUES (:cid, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 7 DAY), :s, :t, "banktransfer", "Unpaid")',
                ['cid' => $cid, 's' => $amt, 't' => $amt]
            );
            $iid = (int) Database::lastInsertId();
            $num = 'INV-' . str_pad((string) $iid, 5, '0', STR_PAD_LEFT);
            Database::execute('UPDATE invoices SET invoice_num = :n WHERE id = :id', ['n' => $num, 'id' => $iid]);
            Database::execute(
                'INSERT INTO invoice_items (invoice_id, client_id, rel_type, rel_id, description, amount)
                 VALUES (:iid, :cid, "Quote", :qid, :d, :a)',
                ['iid' => $iid, 'cid' => $cid, 'qid' => $qid, 'd' => "Quote #{$qid}: {$sub}", 'a' => $amt]
            );
            Database::execute("UPDATE quotes SET stage = 'Accepted' WHERE id = :id", ['id' => $qid]);
            Database::execute(
                'INSERT INTO activity_logs (admin_id, client_id, description, ip_address, created_at) VALUES (:aid, :cid, :d, :ip, NOW())',
                ['aid' => $adminId, 'cid' => $cid, 'd' => "Quote #{$qid} converted to Invoice #{$iid}.", 'ip' => client_ip()]
            );
            return $iid;
        });

        Cache::forget('admin:dashboard:stats');
        return $invId;
    }

    public function quotes(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $admin = Auth::requireAdmin();
            $qid   = (int) ($_POST['quote_id'] ?? 0);
            $act   = (string) ($_POST['act'] ?? '');
            if ($qid > 0 && $act === 'convert_invoice') {
                $invId = $this->convertQuoteToInvoice($qid, (int) $admin['id']);
                if ($invId !== null) {
                    flash('success', "Quote #{$qid} converted to Invoice #{$invId}.");
                    redirect(admin_url("billing/invoices/{$invId}"));
                }
                flash('error', 'Assign a client to the quote before converting it to an invoice.');
            } elseif ($qid > 0 && $act === 'delete') {
                Database::execute('DELETE FROM quotes WHERE id = :id', ['id' => $qid]);
                flash('success', "Quote #{$qid} deleted.");
            } elseif ($act === 'bulk_delete') {
                $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['quote_ids'] ?? [])))));
                if (empty($ids)) {
                    flash('error', 'Select at least one quote.');
                } elseif (($_POST['_danger_verified'] ?? '') !== '1') {
                    flash('error', 'Security verification required.');
                } else {
                    $inSql = implode(',', $ids);
                    Database::execute("DELETE FROM quotes WHERE id IN ({$inSql})");
                    flash('success', 'Deleted ' . count($ids) . ' quote(s).');
                }
            }
            redirect(admin_pagination_url('billing/quotes', max(1, (int) ($_POST['page'] ?? 1)), [
                'stage' => trim((string) ($_POST['filter_stage'] ?? '')),
                'q'     => trim((string) ($_POST['q'] ?? '')),
            ], max(10, min(200, (int) ($_POST['per_page'] ?? 25)))));
        }

        $stage = trim((string) ($_GET['stage'] ?? ''));
        if (!in_array($stage, ['Draft', 'Delivered', 'On Hold', 'Accepted', 'Lost', 'Dead'], true)) {
            $stage = '';
        }
        $q      = trim((string) ($_GET['q'] ?? ''));
        $where  = [];
        $params = [];
        if ($stage !== '') {
            $where[] = 'q.stage = :st';
            $params['st'] = $stage;
        }
        if ($q !== '') {
            $where[] = '(q.subject LIKE :q1 OR c.first_name LIKE :q2 OR c.last_name LIKE :q3 OR c.email LIKE :q4)';
            $like = '%' . $q . '%';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
            $params['q4'] = $like;
        }
        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        $total = (int) Database::fetchColumn(
            "SELECT COUNT(*) FROM quotes q LEFT JOIN clients c ON c.id = q.client_id {$whereSql}",
            $params
        );
        $pg = paginate_params($total);

        $rows = Database::fetchAll(
            "SELECT q.*, c.first_name, c.last_name, c.email AS client_email FROM quotes q LEFT JOIN clients c ON c.id = q.client_id {$whereSql} ORDER BY q.id DESC LIMIT {$pg['perPage']} OFFSET {$pg['offset']}",
            $params
        );
        view('admin/extras/quotes', $this->baseData('Quotes') + [
            'quotes' => $rows,
            'stage'  => $stage,
            'q'      => $q,
            'pg'     => $pg,
        ]);
    }

    public function showNewQuote(): void
    {
        $clients = Database::fetchAll('SELECT id, first_name, last_name, email FROM clients ORDER BY id DESC LIMIT 200');
        view('admin/extras/quotes_new', $this->baseData('Create New Quote') + [
            'clients'          => $clients,
            'selectedClientId' => (int) ($_GET['client_id'] ?? 0),
        ]);
    }

    public function storeQuote(): void
    {
        Auth::requireAdmin();
        $clientId = (int) ($_POST['client_id'] ?? 0);
        $subject  = trim((string) ($_POST['subject'] ?? ''));
        $total    = (float) ($_POST['total'] ?? 0);
        $valid    = trim((string) ($_POST['valid_until'] ?? date('Y-m-d', strtotime('+14 days'))));
        $stage    = in_array($_POST['stage'] ?? 'Draft', ['Draft', 'Delivered', 'On Hold', 'Accepted', 'Lost', 'Dead'], true) ? (string) $_POST['stage'] : 'Draft';

        if ($subject === '') {
            flash('error', 'Quote subject is required.');
            redirect(admin_url('billing/quotes/new'));
        }

        Database::execute(
            'INSERT INTO quotes (client_id, subject, stage, valid_until, total, proposal) VALUES (:cid, :sub, :st, :vu, :tot, :prop)',
            ['cid' => $clientId > 0 ? $clientId : null, 'sub' => $subject, 'st' => $stage, 'vu' => $valid, 'tot' => $total, 'prop' => trim((string) ($_POST['proposal'] ?? ''))]
        );
        $qid = (int) Database::lastInsertId();
        if ($clientId > 0 && $stage === 'Delivered') {
            \App\Services\MailerService::sendTemplate('Quote Delivery', $clientId, [
                'quote_id'    => (string) $qid,
                'subject'     => $subject,
                'total'       => format_currency($total),
                'valid_until' => $valid,
                'quote_url'   => app_url('client/quotes'),
            ]);
        }
        flash('success', 'Quote created.');
        redirect(admin_url('billing/quotes'));
    }

    public function editQuote(array $params): void
    {
        $qid   = (int) ($params['id'] ?? 0);
        $quote = $qid > 0 ? Database::fetchOne('SELECT * FROM quotes WHERE id = :id LIMIT 1', ['id' => $qid]) : null;
        if (!$quote) {
            flash('error', 'Quote not found.');
            redirect(admin_url('billing/quotes'));
        }
        $clients = Database::fetchAll('SELECT id, first_name, last_name, email FROM clients ORDER BY id DESC LIMIT 200');
        view('admin/extras/quote_edit', $this->baseData("Edit Quote #{$qid}") + [
            'quote'   => $quote,
            'clients' => $clients,
        ]);
    }

    public function updateQuote(array $params): void
    {
        $admin = Auth::requireAdmin();
        $qid   = (int) ($params['id'] ?? 0);
        $quote = $qid > 0 ? Database::fetchOne('SELECT * FROM quotes WHERE id = :id LIMIT 1', ['id' => $qid]) : null;
        if (!$quote) {
            flash('error', 'Quote not found.');
            redirect(admin_url('billing/quotes'));
        }

        $act = (string) ($_POST['act'] ?? 'save');
        if ($act === 'delete') {
            Database::execute('DELETE FROM quotes WHERE id = :id', ['id' => $qid]);
            flash('success', "Quote #{$qid} deleted.");
            redirect(admin_url('billing/quotes'));
        }
        if ($act === 'convert_invoice') {
            $invId = $this->convertQuoteToInvoice($qid, (int) $admin['id']);
            if ($invId !== null) {
                flash('success', "Quote #{$qid} converted to Invoice #{$invId}.");
                redirect(admin_url("billing/invoices/{$invId}"));
            }
            flash('error', 'Assign a client to the quote before converting it to an invoice.');
            redirect(admin_url("billing/quotes/{$qid}"));
        }

        $clientId = (int) ($_POST['client_id'] ?? 0);
        $subject  = trim((string) ($_POST['subject'] ?? ''));
        $total    = max(0.0, (float) ($_POST['total'] ?? 0));
        $valid    = trim((string) ($_POST['valid_until'] ?? ''));
        $stage    = in_array($_POST['stage'] ?? 'Draft', ['Draft', 'Delivered', 'On Hold', 'Accepted', 'Lost', 'Dead'], true) ? (string) $_POST['stage'] : 'Draft';
        $proposal = trim((string) ($_POST['proposal'] ?? ''));

        if ($subject === '') {
            flash('error', 'Quote subject is required.');
            redirect(admin_url("billing/quotes/{$qid}"));
        }

        Database::execute(
            'UPDATE quotes SET client_id = :cid, subject = :sub, stage = :st, valid_until = :vu, total = :tot, proposal = :prop WHERE id = :id',
            [
                'cid'  => $clientId > 0 ? $clientId : null,
                'sub'  => $subject,
                'st'   => $stage,
                'vu'   => $valid !== '' ? $valid : null,
                'tot'  => $total,
                'prop' => $proposal,
                'id'   => $qid,
            ]
        );
        if ($clientId > 0 && $stage === 'Delivered' && !empty($_POST['send_email'])) {
            \App\Services\MailerService::sendTemplate('Quote Delivery', $clientId, [
                'quote_id'    => (string) $qid,
                'subject'     => $subject,
                'total'       => format_currency($total),
                'valid_until' => $valid,
                'quote_url'   => app_url('client/quotes'),
            ]);
        }
        flash('success', "Quote #{$qid} updated.");
        redirect(admin_url("billing/quotes/{$qid}"));
    }

    public function disputes(): void
    {
        \App\Core\SchemaSync::ensure();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $admin = Auth::requireAdmin();
            $act   = (string) ($_POST['act'] ?? '');
            if ($act === 'add') {
                $cid    = max(0, (int) ($_POST['client_id'] ?? 0));
                $iid    = max(0, (int) ($_POST['invoice_id'] ?? 0));
                $gw     = trim((string) ($_POST['gateway'] ?? ''));
                $trx    = trim((string) ($_POST['transaction_id'] ?? ''));
                $amt    = max(0.0, (float) ($_POST['amount'] ?? 0));
                $reason = trim((string) ($_POST['reason'] ?? ''));
                if ($gw !== '' && $trx !== '') {
                    Database::execute(
                        'INSERT INTO payment_disputes (client_id, invoice_id, gateway, transaction_id, amount, reason, status)
                         VALUES (:cid, :iid, :gw, :trx, :amt, :rsn, "Open")',
                        ['cid' => $cid, 'iid' => $iid, 'gw' => $gw, 'trx' => $trx, 'amt' => $amt, 'rsn' => $reason]
                    );
                    Database::execute(
                        'INSERT INTO activity_logs (admin_id, client_id, description, ip_address, created_at) VALUES (:aid, :cid, :d, :ip, NOW())',
                        ['aid' => (int) $admin['id'], 'cid' => $cid, 'd' => "Payment dispute recorded ({$gw} / {$trx}).", 'ip' => client_ip()]
                    );
                    flash('success', 'Payment dispute recorded.');
                } else {
                    flash('error', 'Gateway and Transaction ID are required.');
                }
            } elseif ($act === 'update_status') {
                $did    = (int) ($_POST['dispute_id'] ?? 0);
                $status = (string) ($_POST['status'] ?? '');
                if ($did > 0 && in_array($status, ['Open', 'Under Review', 'Won', 'Lost', 'Closed'], true)) {
                    $resolved = in_array($status, ['Won', 'Lost', 'Closed'], true) ? date('Y-m-d H:i:s') : null;
                    Database::execute(
                        'UPDATE payment_disputes SET status = :st, resolved_at = :ra WHERE id = :id',
                        ['st' => $status, 'ra' => $resolved, 'id' => $did]
                    );
                    flash('success', "Dispute #{$did} updated to {$status}.");
                }
            } elseif ($act === 'delete') {
                $did = (int) ($_POST['dispute_id'] ?? 0);
                if ($did > 0) {
                    Database::execute('DELETE FROM payment_disputes WHERE id = :id', ['id' => $did]);
                    flash('success', "Dispute #{$did} deleted.");
                }
            } elseif ($act === 'bulk_delete') {
                $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['dispute_ids'] ?? [])))));
                if (empty($ids)) {
                    flash('error', 'Select at least one dispute.');
                } elseif (($_POST['_danger_verified'] ?? '') !== '1') {
                    flash('error', 'Security verification required.');
                } else {
                    $inSql = implode(',', $ids);
                    Database::execute("DELETE FROM payment_disputes WHERE id IN ({$inSql})");
                    flash('success', 'Deleted ' . count($ids) . ' dispute(s).');
                }
            }
            redirect(admin_pagination_url('billing/disputes', max(1, (int) ($_POST['page'] ?? 1)), [
                'status' => trim((string) ($_POST['filter_status'] ?? '')),
                'q'      => trim((string) ($_POST['q'] ?? '')),
            ], max(10, min(200, (int) ($_POST['per_page'] ?? 25)))));
        }

        $status = trim((string) ($_GET['status'] ?? ''));
        if (!in_array($status, ['Open', 'Under Review', 'Won', 'Lost', 'Closed'], true)) {
            $status = '';
        }
        $q      = trim((string) ($_GET['q'] ?? ''));
        $where  = [];
        $params = [];
        if ($status !== '') {
            $where[] = 'pd.status = :st';
            $params['st'] = $status;
        }
        if ($q !== '') {
            $where[] = '(pd.gateway LIKE :q1 OR pd.transaction_id LIKE :q2 OR pd.reason LIKE :q3 OR c.first_name LIKE :q4 OR c.last_name LIKE :q5)';
            $like = '%' . $q . '%';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
            $params['q4'] = $like;
            $params['q5'] = $like;
        }
        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        $total = (int) Database::fetchColumn(
            "SELECT COUNT(*) FROM payment_disputes pd LEFT JOIN clients c ON c.id = pd.client_id {$whereSql}",
            $params
        );
        $pg = paginate_params($total);

        $rows = Database::fetchAll(
            "SELECT pd.*, c.first_name, c.last_name
             FROM payment_disputes pd
             LEFT JOIN clients c ON c.id = pd.client_id
             {$whereSql}
             ORDER BY FIELD(pd.status, 'Open', 'Under Review', 'Won', 'Lost', 'Closed'), pd.id DESC LIMIT {$pg['perPage']} OFFSET {$pg['offset']}",
            $params
        );
        $clients = Database::fetchAll('SELECT id, first_name, last_name FROM clients ORDER BY id DESC LIMIT 200');
        view('admin/extras/disputes', $this->baseData('Disputes') + [
            'disputes' => $rows,
            'clients'  => $clients,
            'gateways' => ModuleLoader::listGatewayModules(),
            'status'   => $status,
            'q'        => $q,
            'pg'       => $pg,
        ]);
    }

    public function gatewayLog(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Auth::requireAdmin();
            $act = (string) ($_POST['act'] ?? '');
            $backUrl = admin_pagination_url('billing/gateway-log', max(1, (int) ($_POST['page'] ?? 1)), [
                'gateway' => trim((string) ($_POST['gateway'] ?? '')),
                'result'  => trim((string) ($_POST['result'] ?? '')),
                'q'       => trim((string) ($_POST['q'] ?? '')),
            ], max(10, min(200, (int) ($_POST['per_page'] ?? 25))));

            if ($act === 'clear_all') {
                Database::execute('DELETE FROM gateway_logs');
                flash('success', 'All gateway callback logs cleared.');
            } elseif ($act === 'prune_old') {
                Database::execute('DELETE FROM gateway_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)');
                flash('success', 'Gateway logs older than 30 days pruned.');
            } elseif ($act === 'bulk_delete') {
                $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['glog_ids'] ?? [])))));
                if (empty($ids)) {
                    flash('error', 'Select at least one log entry.');
                } elseif (($_POST['_danger_verified'] ?? '') !== '1') {
                    flash('error', 'Security verification required.');
                } else {
                    $inSql = implode(',', $ids);
                    Database::execute("DELETE FROM gateway_logs WHERE id IN ({$inSql})");
                    flash('success', 'Deleted ' . count($ids) . ' gateway log(s).');
                }
            }
            redirect($backUrl);
        }

        $gw     = trim((string) ($_GET['gateway'] ?? ''));
        $res    = trim((string) ($_GET['result'] ?? ''));
        $q      = trim((string) ($_GET['q'] ?? ''));
        $where  = [];
        $params = [];
        if ($gw !== '') {
            $where[] = 'gateway = :gw';
            $params['gw'] = $gw;
        }
        if ($res !== '') {
            $where[] = 'result LIKE :r';
            $params['r'] = '%' . $res . '%';
        }
        if ($q !== '') {
            $where[] = '(data LIKE :q1 OR gateway LIKE :q2 OR result LIKE :q3)';
            $like = '%' . $q . '%';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
        }
        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        $total = (int) Database::fetchColumn("SELECT COUNT(*) FROM gateway_logs {$whereSql}", $params);
        $pg = paginate_params($total);

        $rows = Database::fetchAll(
            "SELECT * FROM gateway_logs {$whereSql} ORDER BY id DESC LIMIT {$pg['perPage']} OFFSET {$pg['offset']}",
            $params
        );
        view('admin/extras/gateway_log', $this->baseData('Gateway Log') + [
            'logs'     => $rows,
            'gw'       => $gw,
            'res'      => $res,
            'q'        => $q,
            'pg'       => $pg,
            'gateways' => ModuleLoader::listGatewayModules(),
        ]);
    }

    public function moduleQueue(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $admin = Auth::requireAdmin();
            $svcId = (int) ($_POST['service_id'] ?? 0);
            $act   = (string) ($_POST['act'] ?? '');
            if ($svcId > 0 && $act === 'retry_create') {
                $res = \App\Services\ProvisioningService::runAction($svcId, 'CreateAccount', (int) $admin['id']);
                Cache::forget('admin:dashboard:stats');
                flash(!empty($res['ok']) ? 'success' : 'error', (string) ($res['message'] ?? 'Provisioning completed.'));
            } elseif ($svcId > 0 && $act === 'mark_cancelled') {
                $svc = Database::fetchOne('SELECT client_id FROM hosting_services WHERE id = :id LIMIT 1', ['id' => $svcId]);
                Database::execute("UPDATE hosting_services SET status = 'Cancelled' WHERE id = :id AND status = 'Pending'", ['id' => $svcId]);
                if ($svc) {
                    Database::execute(
                        'INSERT INTO activity_logs (admin_id, client_id, description, ip_address, created_at) VALUES (:aid, :cid, :d, :ip, NOW())',
                        ['aid' => (int) $admin['id'], 'cid' => (int) $svc['client_id'], 'd' => "Pending module queue service #{$svcId} cancelled by admin.", 'ip' => client_ip()]
                    );
                }
                Cache::forget('admin:dashboard:stats');
                flash('success', "Service #{$svcId} removed from queue and marked Cancelled.");
            }
            redirect(admin_url('utilities/module-queue'));
        }

        $rows = Database::fetchAll(
            "SELECT hs.id, hs.client_id, hs.domain, hs.status, hs.created_at, p.name AS product_name, p.server_module, s.name AS server_name, c.first_name, c.last_name
             FROM hosting_services hs
             LEFT JOIN products p ON p.id = hs.product_id
             LEFT JOIN servers s ON s.id = hs.server_id
             LEFT JOIN clients c ON c.id = hs.client_id
             WHERE hs.status = 'Pending' ORDER BY hs.id DESC LIMIT 50"
        );
        view('admin/extras/module_queue', $this->baseData('Module Queue') + [
            'items' => $rows,
        ]);
    }

    public function tldSync(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!\App\Core\Csrf::verify()) {
                flash('error', 'Invalid CSRF token.');
                redirect(admin_url('utilities/tld-sync'));
            }

            $act = (string) ($_POST['action'] ?? 'sync_tlds');
            if ($act === 'sync_domains') {
                $singleId = (int) ($_POST['domain_id'] ?? 0);
                $doms = $singleId > 0
                    ? Database::fetchAll("SELECT d.* FROM domains d WHERE d.id = :id LIMIT 1", ['id' => $singleId])
                    : Database::fetchAll("SELECT d.* FROM domains d WHERE d.status IN ('Active','Pending') AND d.registrar IS NOT NULL AND d.registrar != '' AND d.registrar != 'manual' ORDER BY d.id ASC LIMIT 100");

                $synced = 0;
                $failed = 0;
                $lastErr = '';
                foreach ($doms as $dom) {
                    $slug = preg_replace('/[^a-z0-9_]/i', '', (string) ($dom['registrar'] ?? ''));
                    if ($slug === '') {
                        continue;
                    }
                    $caps = ModuleLoader::registrarCapabilities($slug);
                    if (empty($caps['Sync'])) {
                        $failed++;
                        $lastErr = ucfirst($slug) . ' module does not implement _Sync().';
                        continue;
                    }
                    $res = ModuleLoader::runRegistrarAction($dom, 'Sync');
                    if (!empty($res['ok']) && is_array($res['data'] ?? null)) {
                        $d = $res['data'];
                        $exp = trim((string) ($d['expirydate'] ?? ''));
                        $newStatus = !empty($d['expired']) ? 'Expired' : (!empty($d['active']) ? 'Active' : (string) $dom['status']);
                        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $exp)) {
                            Database::execute(
                                'UPDATE domains SET expiry_date = :exp, status = :st WHERE id = :id',
                                ['exp' => $exp, 'st' => $newStatus, 'id' => (int) $dom['id']]
                            );
                        } else {
                            Database::execute('UPDATE domains SET status = :st WHERE id = :id', ['st' => $newStatus, 'id' => (int) $dom['id']]);
                        }
                        $synced++;
                    } else {
                        $failed++;
                        $lastErr = (string) ($res['error'] ?? 'Sync failed');
                    }
                }
                if ($synced > 0) {
                    flash('success', "Domain sync completed: {$synced} updated" . ($failed > 0 ? ", {$failed} skipped/failed ({$lastErr})." : '.'));
                } else {
                    flash('error', $failed > 0 ? "No domains synced ({$lastErr})." : 'No active registrar domains found to sync.');
                }
                redirect(admin_url('utilities/tld-sync'));
            }

            // Sync TLD wholesale pricing from Porkbun Public Pricing API v3 + markup
            $scope = (string) ($_POST['scope'] ?? 'popular');
            $registrar = preg_replace('/[^a-z0-9_]/i', '', strtolower(trim((string) ($_POST['registrar'] ?? 'porkbun')))) ?: 'porkbun';
            $markup = max(0.0, min(500.0, (float) ($_POST['markup_percent'] ?? 15)));
            $mult = 1.0 + ($markup / 100.0);

            $ch = curl_init('https://api.porkbun.com/api/json/v3/pricing/get');
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 20,
                CURLOPT_HTTPHEADER     => ['Accept: application/json', 'User-Agent: BoostonBilling/1.0'],
            ]);
            $raw = curl_exec($ch);
            $err = curl_error($ch);

            $json = is_string($raw) ? json_decode($raw, true) : null;
            if (!is_array($json) || strtoupper((string) ($json['status'] ?? '')) !== 'SUCCESS' || !is_array($json['pricing'] ?? null)) {
                flash('error', 'Failed to fetch live registrar pricing: ' . ($err ?: 'Invalid API response'));
                redirect(admin_url('utilities/tld-sync'));
            }

            $pricingMap = $json['pricing'];
            $popularList = ['com', 'net', 'org', 'info', 'biz', 'xyz', 'io', 'co', 'ai', 'me', 'dev', 'app', 'shop', 'online', 'site', 'store', 'cloud', 'top', 'tech', 'club'];
            $existingRows = Database::fetchAll('SELECT tld FROM domain_pricing');
            $existingList = array_map(static fn($r) => ltrim(strtolower((string) $r['tld']), '.'), $existingRows);

            if ($scope === 'existing') {
                $targets = $existingList;
            } elseif ($scope === 'all') {
                $targets = array_slice(array_keys($pricingMap), 0, 250);
            } else {
                $targets = array_values(array_unique(array_merge($popularList, $existingList)));
            }

            $updated = 0;
            foreach ($targets as $idx => $tldBare) {
                $tldBare = ltrim(strtolower((string) $tldBare), '.');
                if ($tldBare === '' || !isset($pricingMap[$tldBare]) || !is_array($pricingMap[$tldBare])) {
                    continue;
                }
                $p = $pricingMap[$tldBare];
                $reg = round(max(0.0, (float) ($p['registration'] ?? 0) * $mult), 2);
                $ren = round(max(0.0, (float) ($p['renewal'] ?? ($p['registration'] ?? 0)) * $mult), 2);
                $trn = round(max(0.0, (float) ($p['transfer'] ?? ($p['registration'] ?? 0)) * $mult), 2);
                if ($reg <= 0) {
                    continue;
                }
                $tldDot = '.' . $tldBare;
                Database::execute(
                    'INSERT INTO domain_pricing (tld, registrar, register_price, transfer_price, renew_price, sort_order)
                     VALUES (:tld, :regmod, :rp, :tp, :rnp, :so)
                     ON DUPLICATE KEY UPDATE registrar = VALUES(registrar), register_price = VALUES(register_price), transfer_price = VALUES(transfer_price), renew_price = VALUES(renew_price)',
                    [
                        'tld'    => $tldDot,
                        'regmod' => $registrar,
                        'rp'     => $reg,
                        'tp'     => $trn,
                        'rnp'    => $ren,
                        'so'     => (int) $idx + 1,
                    ]
                );
                $updated++;
            }

            flash('success', "Synced {$updated} TLDs from live registrar pricing with {$markup}% markup (registrar: {$registrar}).");
            redirect(admin_url('utilities/tld-sync'));
        }

        $tlds = Database::fetchAll('SELECT * FROM domain_pricing ORDER BY sort_order ASC, tld ASC');
        $domains = Database::fetchAll(
            'SELECT d.id, d.client_id, d.domain, d.registrar, d.status, d.expiry_date, d.next_due_date, c.first_name, c.last_name
             FROM domains d
             LEFT JOIN clients c ON c.id = d.client_id
             ORDER BY d.id DESC LIMIT 30'
        );
        $registrars = ModuleLoader::listRegistrarModules();

        view('admin/extras/tld_sync', $this->baseData('Registrar TLD & Domain Sync') + [
            'tlds'       => $tlds,
            'domains'    => $domains,
            'registrars' => $registrars,
        ]);
    }

    public function emailCampaigns(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $sub  = trim((string) ($_POST['subject'] ?? ''));
            $body = trim((string) ($_POST['body'] ?? ''));
            $sent = 0;
            if ($sub !== '' && $body !== '') {
                $clients = Database::fetchAll("SELECT id, email FROM clients WHERE status = 'Active' LIMIT 200");
                foreach ($clients as $c) {
                    if (MailerService::send((int) $c['id'], (string) $c['email'], $sub, nl2br(e($body)))) {
                        $sent++;
                    }
                }
                flash('success', "Mass email queued/sent to {$sent} active client(s).");
            }
            redirect(admin_url('utilities/email-campaigns'));
        }
        view('admin/extras/email_campaigns', $this->baseData('Email Campaigns / Mass Mail'));
    }

    public function calendar(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $admin = Auth::requireAdmin();
            $act   = (string) ($_POST['act'] ?? '');
            if ($act === 'add') {
                $title = trim((string) ($_POST['title'] ?? ''));
                $due   = trim((string) ($_POST['due_date'] ?? ''));
                if ($title !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $due)) {
                    Database::execute(
                        'INSERT INTO todos (admin_id, title, description, status, due_date) VALUES (:aid, :t, :d, "New", :due)',
                        ['aid' => (int) $admin['id'], 't' => $title, 'd' => trim((string) ($_POST['description'] ?? '')), 'due' => $due]
                    );
                    flash('success', 'Calendar task added.');
                }
            } elseif ($act === 'complete') {
                $tid = (int) ($_POST['todo_id'] ?? 0);
                if ($tid > 0) {
                    Database::execute('UPDATE todos SET status = "Completed" WHERE id = :id', ['id' => $tid]);
                    flash('success', 'Task marked Completed.');
                }
            } elseif ($act === 'delete') {
                $tid = (int) ($_POST['todo_id'] ?? 0);
                if ($tid > 0) {
                    Database::execute('DELETE FROM todos WHERE id = :id', ['id' => $tid]);
                    flash('success', 'Task deleted.');
                }
            }
            redirect(admin_url('utilities/calendar'));
        }

        $todos = Database::fetchAll('SELECT * FROM todos WHERE due_date IS NOT NULL ORDER BY FIELD(status,"New","Pending","In Progress","Postponed","Completed"), due_date ASC LIMIT 50');
        $dueInvoices = Database::fetchAll(
            "SELECT i.id, i.invoice_num, i.due_date, i.total, i.status, c.first_name, c.last_name
             FROM invoices i LEFT JOIN clients c ON c.id = i.client_id
             WHERE i.status IN ('Unpaid','Overdue') AND i.due_date IS NOT NULL
             ORDER BY i.due_date ASC LIMIT 20"
        );
        view('admin/extras/calendar', $this->baseData('Calendar') + [
            'todos'       => $todos,
            'dueInvoices' => $dueInvoices,
        ]);
    }

    public function cleanup(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $act = (string) ($_POST['action'] ?? '');
            if ($act === 'flush_cache') {
                Cache::forget('admin:dashboard:stats');
                Cache::forget('system:settings:all');
                foreach (glob(base_path('storage/cache/*.cache.json')) ?: [] as $f) {
                    @unlink($f);
                }
                flash('success', 'System cache cleared.');
            } elseif ($act === 'prune_logs') {
                Database::execute('DELETE FROM activity_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 90 DAY)');
                flash('success', 'Activity logs older than 90 days pruned.');
            }
            redirect(admin_url('utilities/cleanup'));
        }
        view('admin/extras/cleanup', $this->baseData('System Cleanup'));
    }

    public function phpInfo(): void
    {
        $rows = [
            ['PHP Version', PHP_VERSION],
            ['SAPI', PHP_SAPI],
            ['Memory Limit', (string) ini_get('memory_limit')],
            ['Max Execution Time', (string) ini_get('max_execution_time') . 's'],
            ['Upload Max Filesize', (string) ini_get('upload_max_filesize')],
            ['PDO MySQL', extension_loaded('pdo_mysql') ? 'Enabled' : 'Disabled'],
            ['OpenSSL', extension_loaded('openssl') ? 'Enabled' : 'Disabled'],
            ['Redis Extension', extension_loaded('redis') ? 'Enabled (' . Cache::driver() . ')' : 'Not loaded (File fallback)'],
        ];
        view('admin/extras/list', $this->baseData('PHP Info') + [
            'headers' => ['Directive / Extension', 'Value'],
            'rows'    => array_map(static fn($r) => [e($r[0]), '<code>' . e($r[1]) . '</code>'], $rows),
            'empty'   => '',
        ]);
    }

    public function addons(): void
    {
        $slugs = ModuleLoader::listAddonModules();
        $modules = [];
        foreach ($slugs as $slug) {
            $meta = ModuleLoader::getAddonMeta($slug);
            $active = ModuleLoader::isAddonActive($slug);
            $values = ModuleLoader::getAddonSettings($slug);
            $modules[] = [
                'slug'   => $slug,
                'meta'   => $meta,
                'active' => $active,
                'values' => $values,
            ];
        }
        view('admin/extras/addons', $this->baseData('Addon Modules') + ['modules' => $modules]);
    }

    public function toggleAddon(): void
    {
        $slug = preg_replace('/[^a-z0-9_]/i', '', (string) ($_POST['module'] ?? ''));
        $act  = ($_POST['enable'] ?? '0') === '1';
        $res  = ModuleLoader::toggleAddon($slug, $act);
        flash(($res['status'] ?? '') === 'error' ? 'error' : 'success', (string) ($res['description'] ?? 'Addon status updated.'));
        redirect(admin_url('addons'));
    }

    public function saveAddonConfig(): void
    {
        $slug = preg_replace('/[^a-z0-9_]/i', '', (string) ($_POST['module'] ?? ''));
        ModuleLoader::saveAddonSettings($slug, $_POST);
        flash('success', "Configuration saved for {$slug}.");
        redirect(admin_url('addons'));
    }

    public function addonPage(array $params): void
    {
        $slug = preg_replace('/[^a-z0-9_]/i', '', (string) ($params['slug'] ?? ''));
        if (!ModuleLoader::isAddonActive($slug)) {
            flash('error', 'Please activate this addon module first.');
            redirect(admin_url('addons'));
        }
        $meta = ModuleLoader::getAddonMeta($slug);
        $outputHtml = ModuleLoader::renderAddonOutput($slug);
        view('admin/extras/addon_output', $this->baseData($meta['name'] ?? $slug) + [
            'slug'       => $slug,
            'meta'       => $meta,
            'outputHtml' => $outputHtml,
        ]);
    }

    public function apps(): void
    {
        $servers   = Database::fetchAll('SELECT id, name, hostname, module, disabled, active_accounts FROM servers ORDER BY id ASC');
        $gwActive  = Database::fetchAll("SELECT module_name FROM module_configs WHERE module_type = 'gateway' AND setting_key = 'active' AND setting_value = '1' ORDER BY module_name ASC");
        $regActive = Database::fetchAll("SELECT DISTINCT module_name FROM module_configs WHERE module_type = 'registrar' ORDER BY module_name ASC");
        $addonsAll = ModuleLoader::listAddonModules();
        $addons    = [];
        foreach ($addonsAll as $slug) {
            if (ModuleLoader::isAddonActive($slug)) {
                $addons[] = $slug;
            }
        }
        view('admin/extras/apps', $this->baseData('Apps & Integrations') + [
            'servers'       => $servers,
            'activeGateways'=> array_column($gwActive, 'module_name'),
            'allGateways'   => ModuleLoader::listGatewayModules(),
            'activeRegs'    => array_column($regActive, 'module_name'),
            'allRegs'       => ModuleLoader::listRegistrarModules(),
            'activeAddons'  => $addons,
            'allAddons'     => $addonsAll,
            'cacheDriver'   => strtoupper(Cache::driver()),
        ]);
    }

    public function health(): void
    {
        $checks = [
            ['PHP 8.2+ Runtime', version_compare(PHP_VERSION, '8.2.0', '>='), PHP_VERSION],
            ['Database Connection', true, 'Connected (MySQL PDO)'],
            ['Cache Engine', true, strtoupper(Cache::driver())],
            ['Writable storage/cache', is_writable(base_path('storage/cache')), is_writable(base_path('storage/cache')) ? 'OK' : 'Not writable'],
            ['Installer Locked', is_file(base_path('storage/install.lock')), is_file(base_path('storage/install.lock')) ? 'Locked' : 'Unlocked'],
            ['Automation Cron', Settings::get('cron_last_run', '') !== '', Settings::get('cron_last_run', 'Never run')],
        ];
        view('admin/extras/health', $this->baseData('System Health') + ['checks' => $checks]);
    }

    public function promotions(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $act = (string) ($_POST['action'] ?? 'save');
            if ($act === 'expire') {
                $pid = (int) ($_POST['id'] ?? 0);
                if ($pid > 0) {
                    Database::execute('UPDATE promotions SET expires_at = DATE_SUB(CURDATE(), INTERVAL 1 DAY) WHERE id = :id', ['id' => $pid]);
                    flash('success', 'Promotion expired.');
                }
                redirect(admin_url('setup/promotions'));
            } elseif ($act === 'duplicate') {
                $pid = (int) ($_POST['id'] ?? 0);
                $src = $pid > 0 ? Database::fetchOne('SELECT * FROM promotions WHERE id = :id LIMIT 1', ['id' => $pid]) : null;
                if ($src) {
                    $newCode = strtoupper(substr((string) $src['code'], 0, 52)) . '_' . substr(bin2hex(random_bytes(2)), 0, 4);
                    Database::execute(
                        'INSERT INTO promotions (code, type, value, recurring, recur_for, applies_to, requires, existing_qualify, cycles, start_date, expires_at, max_uses, uses, lifetime, apply_once, new_signups, once_per_client, existing_client, upgrades, notes)
                         VALUES (:c, :t, :v, :r, :rf, :at, :rq, :eq, :cy, :sd, :ed, :mu, 0, :lt, :ao, :ns, :oc, :ec, :up, :nt)',
                        [
                            'c'  => $newCode,
                            't'  => $src['type'],
                            'v'  => $src['value'],
                            'r'  => (int) $src['recurring'],
                            'rf' => (int) ($src['recur_for'] ?? 0),
                            'at' => $src['applies_to'] ?? null,
                            'rq' => $src['requires'] ?? null,
                            'eq' => (int) ($src['existing_qualify'] ?? 0),
                            'cy' => $src['cycles'] ?? null,
                            'sd' => $src['start_date'] ?? null,
                            'ed' => $src['expires_at'] ?? null,
                            'mu' => (int) $src['max_uses'],
                            'lt' => (int) ($src['lifetime'] ?? 0),
                            'ao' => (int) ($src['apply_once'] ?? 0),
                            'ns' => (int) ($src['new_signups'] ?? 0),
                            'oc' => (int) ($src['once_per_client'] ?? 0),
                            'ec' => (int) ($src['existing_client'] ?? 0),
                            'up' => (int) ($src['upgrades'] ?? 0),
                            'nt' => $src['notes'] ?? null,
                        ]
                    );
                    flash('success', "Promotion duplicated as {$newCode}.");
                }
                redirect(admin_url('setup/promotions'));
            } elseif ($act === 'delete') {
                $pid = (int) ($_POST['id'] ?? 0);
                if ($pid > 0) {
                    Database::execute('DELETE FROM promotions WHERE id = :id', ['id' => $pid]);
                    flash('success', 'Promotion deleted.');
                }
                redirect(admin_url('setup/promotions'));
            } else {
                $pid  = (int) ($_POST['id'] ?? 0);
                $code = strtoupper(trim((string) ($_POST['code'] ?? '')));
                $type = in_array($_POST['type'] ?? 'Percentage', ['Percentage', 'Fixed Amount', 'Free Setup'], true) ? (string) $_POST['type'] : 'Percentage';
                $val  = (float) ($_POST['value'] ?? 0);
                if ($code !== '') {
                    $params = [
                        'c'  => $code,
                        't'  => $type,
                        'v'  => $val,
                        'r'  => !empty($_POST['recurring']) ? 1 : 0,
                        'rf' => max(0, (int) ($_POST['recur_for'] ?? 0)),
                        'at' => json_encode(array_values(array_map('intval', (array) ($_POST['applies_to'] ?? [])))),
                        'rq' => json_encode(array_values(array_map('intval', (array) ($_POST['requires'] ?? [])))),
                        'eq' => !empty($_POST['existing_qualify']) ? 1 : 0,
                        'cy' => json_encode(array_values(array_map('strval', (array) ($_POST['cycles'] ?? [])))),
                        'sd' => ($_POST['start_date'] ?? '') !== '' ? $_POST['start_date'] : null,
                        'ed' => ($_POST['expires_at'] ?? '') !== '' ? $_POST['expires_at'] : null,
                        'mu' => max(0, (int) ($_POST['max_uses'] ?? 0)),
                        'us' => max(0, (int) ($_POST['uses'] ?? 0)),
                        'lt' => !empty($_POST['lifetime']) ? 1 : 0,
                        'ao' => !empty($_POST['apply_once']) ? 1 : 0,
                        'ns' => !empty($_POST['new_signups']) ? 1 : 0,
                        'oc' => !empty($_POST['once_per_client']) ? 1 : 0,
                        'ec' => !empty($_POST['existing_client']) ? 1 : 0,
                        'up' => !empty($_POST['upgrades']) ? 1 : 0,
                        'nt' => trim((string) ($_POST['notes'] ?? '')),
                    ];
                    if ($pid > 0) {
                        $params['id'] = $pid;
                        Database::execute(
                            'UPDATE promotions SET code=:c, type=:t, value=:v, recurring=:r, recur_for=:rf, applies_to=:at, requires=:rq, existing_qualify=:eq, cycles=:cy, start_date=:sd, expires_at=:ed, max_uses=:mu, uses=:us, lifetime=:lt, apply_once=:ao, new_signups=:ns, once_per_client=:oc, existing_client=:ec, upgrades=:up, notes=:nt WHERE id=:id',
                            $params
                        );
                        flash('success', "Promotion {$code} updated.");
                    } else {
                        Database::execute(
                            'INSERT INTO promotions (code, type, value, recurring, recur_for, applies_to, requires, existing_qualify, cycles, start_date, expires_at, max_uses, uses, lifetime, apply_once, new_signups, once_per_client, existing_client, upgrades, notes)
                             VALUES (:c, :t, :v, :r, :rf, :at, :rq, :eq, :cy, :sd, :ed, :mu, :us, :lt, :ao, :ns, :oc, :ec, :up, :nt)',
                            $params
                        );
                        flash('success', "Promotion {$code} created.");
                    }
                }
            }
            redirect(admin_url('setup/promotions'));
        }

        $action = (string) ($_GET['action'] ?? '');
        $editId = (int) ($_GET['id'] ?? 0);
        if ($action === 'new' || ($action === 'edit' && $editId > 0)) {
            $editing = $editId > 0 ? Database::fetchOne('SELECT * FROM promotions WHERE id = :id LIMIT 1', ['id' => $editId]) : null;
            $products = Database::fetchAll('SELECT p.id, p.name, pg.name AS group_name FROM products p LEFT JOIN product_groups pg ON pg.id = p.group_id ORDER BY pg.sort_order ASC, p.name ASC');
            view('admin/extras/promotions', $this->baseData('Promotions & Coupons') + [
                'mode'     => 'form',
                'editing'  => $editing,
                'products' => $products,
            ]);
            return;
        }

        $filter = (string) ($_GET['filter'] ?? 'active');
        $today = date('Y-m-d');
        $all = Database::fetchAll('SELECT * FROM promotions ORDER BY id DESC');
        $items = array_values(array_filter($all, static function (array $p) use ($filter, $today): bool {
            $expired = (!empty($p['expires_at']) && $p['expires_at'] < $today) || ((int) $p['max_uses'] > 0 && (int) $p['uses'] >= (int) $p['max_uses']);
            if ($filter === 'expired') return $expired;
            if ($filter === 'active') return !$expired;
            return true;
        }));
        view('admin/extras/promotions', $this->baseData('Promotions & Coupons') + [
            'mode'   => 'list',
            'filter' => $filter,
            'items'  => $items,
        ]);
    }

    public function currencies(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $act = (string) ($_POST['action'] ?? 'add');
            if ($act === 'make_default') {
                $id = (int) ($_POST['id'] ?? 0);
                if ($id > 0) {
                    Database::execute('UPDATE currencies SET is_default = 0');
                    Database::execute('UPDATE currencies SET is_default = 1, rate = 1.000000 WHERE id = :id', ['id' => $id]);
                    Cache::forget('system:currencies:all');
                    flash('success', 'Default currency updated.');
                }
            } elseif ($act === 'delete') {
                $id = (int) ($_POST['id'] ?? 0);
                if ($id > 1) {
                    Database::execute('DELETE FROM currencies WHERE id = :id AND is_default = 0', ['id' => $id]);
                    Cache::forget('system:currencies:all');
                    flash('success', 'Currency removed.');
                }
            } elseif ($act === 'update_rate') {
                $id = (int) ($_POST['id'] ?? 0);
                if ($id > 0) {
                    Database::execute(
                        'UPDATE currencies SET prefix = :p, suffix = :s, rate = :r WHERE id = :id',
                        [
                            'p'  => trim((string) ($_POST['prefix'] ?? '$')),
                            's'  => (string) ($_POST['suffix'] ?? ''),
                            'r'  => max(0.000001, (float) ($_POST['rate'] ?? 1)),
                            'id' => $id,
                        ]
                    );
                    Cache::forget('system:currencies:all');
                    flash('success', 'Currency updated.');
                }
            } else {
                $code = strtoupper(substr(trim((string) ($_POST['code'] ?? '')), 0, 3));
                if ($code !== '') {
                    Database::execute(
                        'INSERT INTO currencies (code, prefix, suffix, rate) VALUES (:c, :p, :s, :r)
                         ON DUPLICATE KEY UPDATE prefix=VALUES(prefix), suffix=VALUES(suffix), rate=VALUES(rate)',
                        [
                            'c' => $code,
                            'p' => trim((string) ($_POST['prefix'] ?? '$')),
                            's' => (string) ($_POST['suffix'] ?? ' ' . $code),
                            'r' => max(0.000001, (float) ($_POST['rate'] ?? 1)),
                        ]
                    );
                    Cache::forget('system:currencies:all');
                    flash('success', "Currency {$code} saved.");
                }
            }
            redirect(admin_url('setup/currencies'));
        }
        $items = Database::fetchAll('SELECT * FROM currencies ORDER BY is_default DESC, id ASC');
        view('admin/extras/currencies', $this->baseData('Currencies') + ['items' => $items]);
    }

    public function tax(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $name = trim((string) ($_POST['name'] ?? ''));
            $rate = (float) ($_POST['rate'] ?? 0);
            if ($name !== '') {
                Database::execute(
                    'INSERT INTO tax_rules (name, country, rate, level) VALUES (:n, :c, :r, 1)',
                    ['n' => $name, 'c' => strtoupper(substr(trim((string) ($_POST['country'] ?? '')), 0, 2)), 'r' => $rate]
                );
                flash('success', 'Tax rule added.');
            }
            redirect(admin_url('setup/tax'));
        }
        $items = Database::fetchAll('SELECT * FROM tax_rules ORDER BY id DESC');
        view('admin/extras/tax', $this->baseData('Tax Configuration') + ['items' => $items]);
    }

    public function emailTemplates(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!\App\Core\Csrf::verify()) {
                flash('error', 'Invalid CSRF token.');
                redirect(admin_url('setup/email-templates'));
            }
            $act = (string) ($_POST['action'] ?? 'save');
            if ($act === 'sync_defaults') {
                $added = 0;
                foreach (\App\Services\MailerService::defaultTemplates() as $tplName => $tpl) {
                    $exists = Database::fetchColumn('SELECT id FROM email_templates WHERE name = :n LIMIT 1', ['n' => $tplName]);
                    if (!$exists) {
                        Database::execute(
                            'INSERT INTO email_templates (type, name, subject, message, disabled) VALUES (:t, :n, :s, :m, 0)',
                            ['t' => $tpl['type'], 'n' => $tplName, 's' => $tpl['subject'], 'm' => $tpl['message']]
                        );
                        $added++;
                    }
                }
                flash('success', "Synced default email templates ({$added} added).");
                redirect(admin_url('setup/email-templates'));
            } elseif ($act === 'toggle') {
                $id = (int) ($_POST['id'] ?? 0);
                if ($id > 0) {
                    Database::execute('UPDATE email_templates SET disabled = IF(disabled = 1, 0, 1) WHERE id = :id', ['id' => $id]);
                    flash('success', 'Email template status updated.');
                }
                redirect(admin_url('setup/email-templates'));
            } elseif ($act === 'delete') {
                $id = (int) ($_POST['id'] ?? 0);
                if ($id > 0) {
                    Database::execute('DELETE FROM email_templates WHERE id = :id', ['id' => $id]);
                    flash('success', 'Email template deleted.');
                }
                redirect(admin_url('setup/email-templates'));
            }

            $editId    = (int) ($_POST['id'] ?? 0);
            $type      = preg_replace('/[^a-z]/', '', strtolower(trim((string) ($_POST['type'] ?? 'general')))) ?: 'general';
            $name      = trim((string) ($_POST['name'] ?? ''));
            $sub       = trim((string) ($_POST['subject'] ?? ''));
            $msg       = trim((string) ($_POST['message'] ?? ''));
            $dis       = !empty($_POST['disabled']) ? 1 : 0;
            $fromName  = trim((string) ($_POST['from_name'] ?? ''));
            $fromEmail = trim((string) ($_POST['from_email'] ?? ''));
            $copyTo    = trim((string) ($_POST['copy_to'] ?? ''));
            $plainText = !empty($_POST['plain_text']) ? 1 : 0;

            if ($name !== '' && $sub !== '') {
                if ($editId > 0) {
                    Database::execute(
                        'UPDATE email_templates SET type = :t, name = :n, subject = :s, message = :m, disabled = :d, from_name = :fn, from_email = :fe, copy_to = :ct, plain_text = :pt WHERE id = :id',
                        ['t' => $type, 'n' => $name, 's' => $sub, 'm' => $msg, 'd' => $dis, 'fn' => $fromName, 'fe' => $fromEmail, 'ct' => $copyTo, 'pt' => $plainText, 'id' => $editId]
                    );
                } else {
                    Database::execute(
                        'INSERT INTO email_templates (type, name, subject, message, disabled, from_name, from_email, copy_to, plain_text)
                         VALUES (:t, :n, :s, :m, :d, :fn, :fe, :ct, :pt)
                         ON DUPLICATE KEY UPDATE type = VALUES(type), subject = VALUES(subject), message = VALUES(message), disabled = VALUES(disabled), from_name = VALUES(from_name), from_email = VALUES(from_email), copy_to = VALUES(copy_to), plain_text = VALUES(plain_text)',
                        ['t' => $type, 'n' => $name, 's' => $sub, 'm' => $msg, 'd' => $dis, 'fn' => $fromName, 'fe' => $fromEmail, 'ct' => $copyTo, 'pt' => $plainText]
                    );
                }
                flash('success', "Email template '{$name}' saved.");
            }
            redirect(admin_url('setup/email-templates'));
        }

        // Ensure default templates exist if table still sparse
        foreach (\App\Services\MailerService::defaultTemplates() as $tplName => $tpl) {
            Database::execute(
                'INSERT IGNORE INTO email_templates (type, name, subject, message) VALUES (:t, :n, :s, :m)',
                ['t' => $tpl['type'], 'n' => $tplName, 's' => $tpl['subject'], 'm' => $tpl['message']]
            );
        }

        $action = (string) ($_GET['action'] ?? '');
        $editId = (int) ($_GET['edit'] ?? ($_GET['id'] ?? 0));
        if ($action === 'new' || ($action === 'edit' && $editId > 0) || $editId > 0) {
            $editing = $editId > 0 ? Database::fetchOne('SELECT * FROM email_templates WHERE id = :id LIMIT 1', ['id' => $editId]) : null;
            view('admin/extras/email_template_edit', $this->baseData($editing ? 'Edit Email Template — ' . $editing['name'] : 'Create New Email Template') + [
                'editing' => $editing,
            ]);
            return;
        }

        $items = Database::fetchAll('SELECT * FROM email_templates ORDER BY type ASC, name ASC');
        view('admin/extras/email_templates', $this->baseData('Email Templates') + [
            'items' => $items,
        ]);
    }

    public function emailSignatures(): void
    {
        $rawList = Settings::get('email_signatures_json', '');
        $sigs = $rawList !== '' ? json_decode($rawList, true) : null;
        $company = Settings::get('company_name', 'Booston Hosting');
        $sysEmail = Settings::get('system_email', 'support@' . ($_SERVER['HTTP_HOST'] ?? 'example.com'));
        $sysUrl = Settings::get('domain', '') ?: Settings::get('system_url', app_url());
        $logoUrl = brand_logo_url('invoice') ?: app_url('public/assets/img/brand/icon.svg');

        if (!is_array($sigs) || empty($sigs)) {
            $sigs = [[
                'id'         => 'default',
                'name'       => 'Default Signature',
                'template'   => 2,
                'full_name'  => 'Support Team',
                'title'      => 'Customer Success & Technical Operations',
                'department' => 'Support Department',
                'company'    => $company,
                'phone'      => '+880 1800-000000',
                'email'      => $sysEmail,
                'website'    => $sysUrl,
                'address'    => 'Dhaka, Bangladesh',
                'facebook'   => '',
                'linkedin'   => '',
                'twitter'    => '',
                'cta_label'  => 'Client Portal',
                'logo_url'   => $logoUrl,
                'img_shape'  => 'circle',
                'img_size'   => 72,
                'color'      => '#1858a8',
                'font'       => 'Inter, Arial, sans-serif',
                'divider'    => 'solid',
                'raw_html'   => Settings::get('mail_signature', ''),
                'mode'       => 'visual',
            ]];
        }

        $uploadSigImage = static function (string $sigId): ?string {
            if (empty($_FILES['sig_logo_file']['tmp_name']) || (int) ($_FILES['sig_logo_file']['error'] ?? 4) !== UPLOAD_ERR_OK) {
                return null;
            }
            $ext = strtolower(pathinfo((string) ($_FILES['sig_logo_file']['name'] ?? ''), PATHINFO_EXTENSION));
            if (!in_array($ext, ['png', 'jpg', 'jpeg', 'webp', 'svg'], true) || (int) ($_FILES['sig_logo_file']['size'] ?? 0) > 2 * 1024 * 1024) {
                return null;
            }
            $upDir = base_path('public/uploads');
            if (!is_dir($upDir)) {
                @mkdir($upDir, 0755, true);
            }
            $safeId = preg_replace('/[^a-z0-9_-]/i', '', $sigId) ?: 'default';
            $destName = 'sig-logo-' . $safeId . '.' . $ext;
            if (!@move_uploaded_file($_FILES['sig_logo_file']['tmp_name'], $upDir . DIRECTORY_SEPARATOR . $destName)) {
                return null;
            }
            return app_url('public/uploads/' . $destName . '?v=' . time());
        };

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $act = (string) ($_POST['action'] ?? 'save');
            if ($act === 'upload_logo') {
                if (!\App\Core\Csrf::verify()) {
                    json_response(['ok' => false, 'message' => 'Invalid CSRF token.'], 403);
                }
                $uploadedUrl = $uploadSigImage((string) ($_POST['active_sig_id'] ?? 'default'));
                if ($uploadedUrl === null) {
                    json_response(['ok' => false, 'message' => 'Please select a valid PNG, JPG, WEBP, or SVG image (max 2MB).']);
                }
                json_response(['ok' => true, 'url' => $uploadedUrl]);
            }
            if ($act === 'save') {
                $postedJson = trim((string) ($_POST['signatures_json'] ?? ''));
                $decoded = $postedJson !== '' ? json_decode($postedJson, true) : null;
                $activeId = (string) ($_POST['active_sig_id'] ?? 'default');
                $newUse = (string) ($_POST['mail_signature_new'] ?? $activeId);
                $replyUse = (string) ($_POST['mail_signature_reply'] ?? $activeId);
                $renderedHtml = (string) ($_POST['rendered_html'] ?? '');

                $uploadedUrl = $uploadSigImage($activeId);
                if (is_array($decoded) && !empty($decoded)) {
                    if ($uploadedUrl !== null) {
                        foreach ($decoded as &$item) {
                            if (($item['id'] ?? '') === $activeId && empty($item['logo_url'])) {
                                $item['logo_url'] = $uploadedUrl;
                            }
                        }
                        unset($item);
                    }
                    Settings::set('email_signatures_json', json_encode($decoded, JSON_UNESCAPED_UNICODE));
                }
                Settings::set('mail_signature_new', $newUse);
                Settings::set('mail_signature_reply', $replyUse);
                if (trim($renderedHtml) !== '') {
                    Settings::set('mail_signature', $renderedHtml);
                }
                flash('success', 'Email signature design saved & applied to {$signature} across all transactional emails.');
            }
            redirect(admin_url('setup/email-signatures'));
        }

        view('admin/extras/email_signatures', $this->baseData('Visual Email Signature Builder') + [
            'signatures'    => $sigs,
            'newUse'        => Settings::get('mail_signature_new', 'default'),
            'replyUse'      => Settings::get('mail_signature_reply', 'default'),
            'presetLogoUrl' => $logoUrl,
        ]);
    }

    public function departments(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $act = (string) ($_POST['action'] ?? 'save');
            $did = (int) ($_POST['id'] ?? 0);
            if ($act === 'delete' && $did > 0) {
                Database::execute('DELETE FROM ticket_departments WHERE id = :id', ['id' => $did]);
                flash('success', 'Support department deleted.');
                redirect(admin_url('setup/departments'));
            } elseif ($act === 'test_mail') {
                $host = trim((string) ($_POST['mail_host'] ?? ''));
                $port = max(1, (int) ($_POST['mail_port'] ?? 110));
                if ($host === '') {
                    json_response(['ok' => false, 'message' => 'Enter Mail Hostname first.']);
                }
                $fp = @fsockopen($host, $port, $errno, $errstr, 5);
                if ($fp) {
                    fclose($fp);
                    json_response(['ok' => true, 'message' => "Connected to {$host}:{$port} successfully."]);
                }
                json_response(['ok' => false, 'message' => "Connection failed ({$errno}): {$errstr}"]);
            } elseif ($act === 'add_field' && $did > 0) {
                $row = Database::fetchOne('SELECT custom_fields FROM ticket_departments WHERE id = :id LIMIT 1', ['id' => $did]);
                $cfs = json_decode((string) ($row['custom_fields'] ?? '[]'), true) ?: [];
                $fn = trim((string) ($_POST['field_name'] ?? ''));
                if ($fn !== '') {
                    $cfs[] = [
                        'name'        => $fn,
                        'order'       => (int) ($_POST['field_order'] ?? 0),
                        'type'        => (string) ($_POST['field_type'] ?? 'Text Box'),
                        'description' => trim((string) ($_POST['field_desc'] ?? '')),
                        'validation'  => trim((string) ($_POST['field_validation'] ?? '')),
                        'options'     => trim((string) ($_POST['field_options'] ?? '')),
                        'admin_only'  => !empty($_POST['field_admin_only']) ? 1 : 0,
                        'required'    => !empty($_POST['field_required']) ? 1 : 0,
                    ];
                    Database::execute('UPDATE ticket_departments SET custom_fields = :cf WHERE id = :id', ['cf' => json_encode($cfs), 'id' => $did]);
                    flash('success', "Custom field '{$fn}' added.");
                }
                redirect(admin_url("setup/departments?action=edit&id={$did}&tab=fields"));
            } elseif ($act === 'del_field' && $did > 0) {
                $idx = (int) ($_POST['field_idx'] ?? -1);
                $row = Database::fetchOne('SELECT custom_fields FROM ticket_departments WHERE id = :id LIMIT 1', ['id' => $did]);
                $cfs = json_decode((string) ($row['custom_fields'] ?? '[]'), true) ?: [];
                if (isset($cfs[$idx])) {
                    array_splice($cfs, $idx, 1);
                    Database::execute('UPDATE ticket_departments SET custom_fields = :cf WHERE id = :id', ['cf' => json_encode(array_values($cfs)), 'id' => $did]);
                    flash('success', 'Custom field removed.');
                }
                redirect(admin_url("setup/departments?action=edit&id={$did}&tab=fields"));
            } else {
                $name = trim((string) ($_POST['name'] ?? ''));
                if ($name !== '') {
                    $mailCfg = [
                        'provider' => (string) ($_POST['mail_provider'] ?? 'POP3/IMAP'),
                        'host'     => trim((string) ($_POST['mail_host'] ?? '')),
                        'port'     => (int) ($_POST['mail_port'] ?? 110),
                        'email'    => trim((string) ($_POST['mail_email'] ?? '')),
                        'pass'     => (string) ($_POST['mail_pass'] ?? ''),
                    ];
                    $params = [
                        'n'   => $name,
                        'd'   => trim((string) ($_POST['description'] ?? '')),
                        'e'   => trim((string) ($_POST['email'] ?? '')),
                        'aa'  => json_encode(array_values(array_map('intval', (array) ($_POST['assigned_admins'] ?? [])))),
                        'co'  => !empty($_POST['clients_only']) ? 1 : 0,
                        'pr'  => !empty($_POST['pipe_replies_only']) ? 1 : 0,
                        'na'  => !empty($_POST['no_autoresponder']) ? 1 : 0,
                        'fr'  => !empty($_POST['feedback_request']) ? 1 : 0,
                        'hd'  => !empty($_POST['hidden']) ? 1 : 0,
                        'mc'  => json_encode($mailCfg),
                    ];
                    if ($did > 0) {
                        $params['id'] = $did;
                        Database::execute(
                            'UPDATE ticket_departments SET name=:n, description=:d, email=:e, assigned_admins=:aa, clients_only=:co, pipe_replies_only=:pr, no_autoresponder=:na, feedback_request=:fr, hidden=:hd, mail_config=:mc WHERE id=:id',
                            $params
                        );
                        flash('success', "Department '{$name}' updated.");
                        redirect(admin_url("setup/departments?action=edit&id={$did}"));
                    } else {
                        Database::execute(
                            'INSERT INTO ticket_departments (name, description, email, assigned_admins, clients_only, pipe_replies_only, no_autoresponder, feedback_request, hidden, mail_config) VALUES (:n, :d, :e, :aa, :co, :pr, :na, :fr, :hd, :mc)',
                            $params
                        );
                        flash('success', "Department '{$name}' created.");
                    }
                }
                redirect(admin_url('setup/departments'));
            }
        }

        $action = (string) ($_GET['action'] ?? '');
        $editId = (int) ($_GET['id'] ?? 0);
        if ($action === 'new' || ($action === 'edit' && $editId > 0)) {
            $editing = $editId > 0 ? Database::fetchOne('SELECT * FROM ticket_departments WHERE id = :id LIMIT 1', ['id' => $editId]) : null;
            $admins = Database::fetchAll('SELECT id, username, first_name, last_name FROM admins ORDER BY id ASC');
            view('admin/extras/departments', $this->baseData($editing ? 'Edit Department — ' . $editing['name'] : 'Add Support Department') + [
                'mode'    => 'form',
                'editing' => $editing,
                'admins'  => $admins,
                'tab'     => (string) ($_GET['tab'] ?? 'details'),
            ]);
            return;
        }

        $items = Database::fetchAll('SELECT * FROM ticket_departments ORDER BY sort_order ASC, id ASC');
        view('admin/extras/departments', $this->baseData('Support Ticket Departments') + [
            'mode'  => 'list',
            'items' => $items,
        ]);
    }

    public function spamControl(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $act = (string) ($_POST['action'] ?? 'add');
            if ($act === 'delete') {
                $sid = (int) ($_POST['id'] ?? 0);
                if ($sid > 0) {
                    Database::execute('DELETE FROM ticket_spam_filters WHERE id = :id', ['id' => $sid]);
                    flash('success', 'Spam filter removed.');
                }
            } else {
                $type = in_array($_POST['type'] ?? 'sender', ['sender', 'subject', 'phrase'], true) ? (string) $_POST['type'] : 'sender';
                $val  = trim((string) ($_POST['content'] ?? ''));
                if ($val !== '') {
                    Database::execute('INSERT INTO ticket_spam_filters (type, content) VALUES (:t, :c)', ['t' => $type, 'c' => $val]);
                    flash('success', 'Added spam control rule.');
                }
                redirect(admin_url('setup/spam-control?tab=' . $type));
            }
            redirect(admin_url('setup/spam-control'));
        }
        $tab = in_array($_GET['tab'] ?? 'sender', ['sender', 'subject', 'phrase'], true) ? (string) $_GET['tab'] : 'sender';
        $items = Database::fetchAll('SELECT * FROM ticket_spam_filters WHERE type = :t ORDER BY id DESC', ['t' => $tab]);
        $counts = [
            'sender'  => (int) Database::fetchColumn("SELECT COUNT(*) FROM ticket_spam_filters WHERE type='sender'"),
            'subject' => (int) Database::fetchColumn("SELECT COUNT(*) FROM ticket_spam_filters WHERE type='subject'"),
            'phrase'  => (int) Database::fetchColumn("SELECT COUNT(*) FROM ticket_spam_filters WHERE type='phrase'"),
        ];
        view('admin/extras/spam_control', $this->baseData('Support Ticket Spam Control') + [
            'tab'    => $tab,
            'items'  => $items,
            'counts' => $counts,
        ]);
    }

    public function clientGroups(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $act = (string) ($_POST['action'] ?? 'add');
            if ($act === 'delete') {
                $gid = (int) ($_POST['id'] ?? 0);
                if ($gid > 0) {
                    Database::execute('UPDATE clients SET group_id = NULL WHERE group_id = :gid', ['gid' => $gid]);
                    Database::execute('DELETE FROM client_groups WHERE id = :id', ['id' => $gid]);
                    flash('success', 'Client group deleted.');
                }
            } else {
                $name = trim((string) ($_POST['group_name'] ?? ''));
                $color = preg_match('/^#[0-9a-f]{6}$/i', (string) ($_POST['group_colour'] ?? '')) ? (string) $_POST['group_colour'] : '#1858a8';
                $disc = max(0.0, min(100.0, (float) ($_POST['discount_percent'] ?? 0)));
                if ($name !== '') {
                    Database::execute('INSERT INTO client_groups (name, color, discount_percent) VALUES (:n, :c, :d)', ['n' => $name, 'c' => $color, 'd' => $disc]);
                    flash('success', "Client group '{$name}' created.");
                }
            }
            redirect(admin_url('setup/client-groups'));
        }
        $items = Database::fetchAll('SELECT cg.*, (SELECT COUNT(*) FROM clients c WHERE c.group_id = cg.id) AS member_count FROM client_groups cg ORDER BY cg.id ASC');
        view('admin/extras/client_groups', $this->baseData('Client Groups') + ['items' => $items]);
    }

    public function customClientFields(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $act = (string) ($_POST['action'] ?? 'add');
            if ($act === 'delete') {
                $fid = (int) ($_POST['id'] ?? 0);
                if ($fid > 0) {
                    Database::execute('DELETE FROM custom_client_fields WHERE id = :id', ['id' => $fid]);
                    flash('success', 'Custom client field deleted.');
                }
            } else {
                $name = trim((string) ($_POST['field_name'] ?? ''));
                $type = in_array($_POST['field_type'] ?? 'text', ['text', 'dropdown', 'tickbox', 'textarea', 'password'], true) ? (string) $_POST['field_type'] : 'text';
                if ($name !== '') {
                    Database::execute(
                        'INSERT INTO custom_client_fields (field_name, field_type, description, field_options, reg_expr, admin_only, required, show_order, show_invoice, sort_order)
                         VALUES (:fn, :ft, :d, :fo, :rx, :ao, :rq, :so, :si, :ord)',
                        [
                            'fn'  => $name,
                            'ft'  => $type,
                            'd'   => trim((string) ($_POST['description'] ?? '')),
                            'fo'  => trim((string) ($_POST['field_options'] ?? '')),
                            'rx'  => trim((string) ($_POST['reg_expr'] ?? '')),
                            'ao'  => !empty($_POST['admin_only']) ? 1 : 0,
                            'rq'  => !empty($_POST['required']) ? 1 : 0,
                            'so'  => !empty($_POST['show_order']) ? 1 : 0,
                            'si'  => !empty($_POST['show_invoice']) ? 1 : 0,
                            'ord' => (int) ($_POST['sort_order'] ?? 0),
                        ]
                    );
                    flash('success', "Custom field '{$name}' added.");
                }
            }
            redirect(admin_url('setup/custom-fields'));
        }
        $items = Database::fetchAll('SELECT * FROM custom_client_fields ORDER BY sort_order ASC, id ASC');
        view('admin/extras/custom_client_fields', $this->baseData('Custom Client Fields') + ['items' => $items]);
    }

    public function escalationRules(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $act = (string) ($_POST['action'] ?? 'add');
            if ($act === 'delete') {
                $rid = (int) ($_POST['id'] ?? 0);
                if ($rid > 0) {
                    Database::execute('DELETE FROM ticket_escalation_rules WHERE id = :id', ['id' => $rid]);
                    flash('success', 'Escalation rule deleted.');
                }
            } else {
                $name = trim((string) ($_POST['name'] ?? ''));
                if ($name !== '') {
                    Database::execute(
                        'INSERT INTO ticket_escalation_rules (name, department_id, match_status, match_priority, elapsed_minutes, new_priority, new_department_id, new_status, notify_admins)
                         VALUES (:n, :did, :ms, :mp, :em, :np, :ndid, :ns, :na)',
                        [
                            'n'    => $name,
                            'did'  => (int) ($_POST['department_id'] ?? 0),
                            'ms'   => (string) ($_POST['match_status'] ?? ''),
                            'mp'   => (string) ($_POST['match_priority'] ?? ''),
                            'em'   => max(5, (int) ($_POST['elapsed_minutes'] ?? 60)),
                            'np'   => (string) ($_POST['new_priority'] ?? ''),
                            'ndid' => (int) ($_POST['new_department_id'] ?? 0),
                            'ns'   => (string) ($_POST['new_status'] ?? ''),
                            'na'   => !empty($_POST['notify_admins']) ? 1 : 0,
                        ]
                    );
                    flash('success', "Escalation rule '{$name}' created.");
                }
            }
            redirect(admin_url('setup/escalation-rules'));
        }
        $items = Database::fetchAll('SELECT * FROM ticket_escalation_rules ORDER BY id ASC');
        $depts = Database::fetchAll('SELECT id, name FROM ticket_departments ORDER BY id ASC');
        view('admin/extras/escalation_rules', $this->baseData('Ticket Escalation Rules') + ['items' => $items, 'depts' => $depts]);
    }
}
