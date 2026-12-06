<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Cache;
use App\Core\Crypto;
use App\Core\Database;
use App\Core\HookEngine;
use App\Core\Settings;
use App\Services\ConfigOptionsService;
use App\Services\MailerService;
use App\Services\ModuleLoader;
use App\Services\ProvisioningService;

final class ClientsController
{
    private const PROFILE_TABS = [
        'summary'      => 'Summary',
        'profile'      => 'Profile',
        'users'        => 'Users',
        'contacts'     => 'Contacts',
        'services'     => 'Products/Services',
        'domains'      => 'Domains',
        'billable'     => 'Billable Items',
        'invoices'     => 'Invoices',
        'quotes'       => 'Quotes',
        'transactions' => 'Transactions',
        'tickets'      => 'Tickets',
        'emails'       => 'Emails',
        'notes'        => 'Notes',
        'log'          => 'Log',
    ];

    public function index(): void
    {
        $admin = Auth::requireAdmin();
        $q = trim((string) ($_GET['q'] ?? ''));
        $status = trim((string) ($_GET['status'] ?? ''));
        $hideInactive = ($_GET['hide_inactive'] ?? '0') === '1';
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = max(10, min(200, (int) Settings::get('records_per_page', '25')));
        $offset = ($page - 1) * $perPage;

        $where = [];
        $params = [];
        if ($status !== '' && in_array($status, ['Active', 'Inactive', 'Closed'], true)) {
            $where[] = 'c.status = :status';
            $params['status'] = $status;
        } elseif ($hideInactive) {
            $where[] = "c.status = 'Active'";
        }
        if ($q !== '') {
            $where[] = '(c.first_name LIKE :q1 OR c.last_name LIKE :q2 OR c.company_name LIKE :q3 OR c.email LIKE :q4)';
            $like = '%' . $q . '%';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
            $params['q4'] = $like;
        }

        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        $total = (int) Database::fetchColumn(
            "SELECT COUNT(*) FROM clients c {$whereSql}",
            $params
        );
        $inactiveCount = (int) Database::fetchColumn("SELECT COUNT(*) FROM clients WHERE status != 'Active'");
        $totalPages = max(1, (int) ceil($total / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
            $offset = ($page - 1) * $perPage;
        }

        $clients = Database::fetchAll(
            "SELECT c.*,
                    (SELECT COUNT(*) FROM hosting_services hs WHERE hs.client_id = c.id AND hs.status = 'Active') AS active_services,
                    (SELECT COUNT(*) FROM hosting_services hs2 WHERE hs2.client_id = c.id) AS total_services
             FROM clients c
             {$whereSql}
             ORDER BY c.id DESC
             LIMIT {$perPage} OFFSET {$offset}",
            $params
        );

        view('admin/clients/index', [
            'pageTitle'     => 'Clients',
            'admin'         => $admin,
            'companyName'   => Settings::get('company_name', 'Booston Billing'),
            'version'       => Settings::get('version', '1.0.0'),
            'cacheDriver'   => Cache::driver(),
            'clients'       => $clients,
            'total'         => $total,
            'inactiveCount' => $inactiveCount,
            'hideInactive'  => $hideInactive,
            'page'          => $page,
            'perPage'       => $perPage,
            'totalPages'    => $totalPages,
            'q'             => $q,
            'status'        => $status,
            'success'       => flash('success'),
            'error'         => flash('error'),
        ]);
    }

    public function bulkAction(): void
    {
        Auth::requireAdmin();
        \App\Core\Csrf::verifyRequest();
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['client_ids'] ?? [])), static fn($v) => $v > 0)));
        $act = (string) ($_POST['bulk_action'] ?? '');
        if (empty($ids)) {
            flash('error', 'Select at least one client first.');
            redirect(admin_url('clients'));
        }
        $inSql = implode(',', $ids);
        if (in_array($act, ['set_active', 'set_inactive', 'set_closed'], true)) {
            $status = $act === 'set_active' ? 'Active' : ($act === 'set_inactive' ? 'Inactive' : 'Closed');
            Database::execute("UPDATE clients SET status = :st WHERE id IN ({$inSql})", ['st' => $status]);
            Cache::forget('admin:dashboard:stats');
            flash('success', "Updated status to {$status} for " . count($ids) . ' client(s).');
        } elseif ($act === 'delete') {
            if (($_POST['_danger_verified'] ?? '') !== '1') {
                flash('error', 'Security verification required before deleting clients.');
                redirect(admin_url('clients'));
            }
            Database::transaction(static function () use ($inSql): void {
                Database::execute("DELETE FROM transactions WHERE client_id IN ({$inSql})");
                Database::execute("DELETE FROM quotes WHERE client_id IN ({$inSql})");
                Database::execute("DELETE FROM affiliates WHERE client_id IN ({$inSql})");
                Database::execute("DELETE FROM cancellation_requests WHERE client_id IN ({$inSql})");
                Database::execute("DELETE FROM tickets WHERE client_id IN ({$inSql})");
                Database::execute("DELETE FROM migration_id_maps WHERE target_table = 'clients' AND target_id IN ({$inSql})");
                Database::execute("DELETE FROM clients WHERE id IN ({$inSql})");
            });
            Cache::forget('admin:dashboard:stats');
            flash('success', 'Permanently deleted ' . count($ids) . ' client(s) and linked records.');
        }
        redirect(admin_url('clients'));
    }

    public function bulkMessage(): void
    {
        Auth::requireAdmin();
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['client_ids'] ?? [])))));
        $subject = trim((string) ($_POST['subject'] ?? ''));
        $message = trim((string) ($_POST['message'] ?? ''));
        if (empty($ids) || $subject === '' || $message === '') {
            flash('error', 'Select at least one client and enter both Subject and Message.');
            redirect(admin_url('clients'));
        }
        $sent = 0;
        $inSql = implode(',', $ids);
        $rows = Database::fetchAll("SELECT id, first_name, last_name, email FROM clients WHERE id IN ({$inSql})");
        foreach ($rows as $c) {
            $body = str_replace(
                ['{$client_name}', '{$first_name}', '{$company_name}'],
                [trim($c['first_name'] . ' ' . $c['last_name']), (string) $c['first_name'], Settings::get('company_name', 'Booston Billing')],
                $message
            );
            if (MailerService::send((int) $c['id'], (string) $c['email'], $subject, nl2br(e($body)))) {
                $sent++;
            }
        }
        flash('success', "Mass message sent to {$sent} of " . count($rows) . ' selected client(s).');
        redirect(admin_url('clients'));
    }

    public function showAdd(): void
    {
        $admin = Auth::requireAdmin();
        $currencies = Database::fetchAll('SELECT id, code FROM currencies ORDER BY is_default DESC, id ASC');
        $groups = Database::fetchAll('SELECT id, name FROM client_groups ORDER BY name ASC');

        view('admin/clients/add', [
            'pageTitle'   => 'Add New Client',
            'admin'       => $admin,
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'version'     => Settings::get('version', '1.0.0'),
            'cacheDriver' => Cache::driver(),
            'currencies'  => $currencies,
            'groups'      => $groups,
            'error'       => flash('error'),
        ]);
    }

    public function store(): void
    {
        $admin = Auth::requireAdmin();
        $firstName   = trim((string) ($_POST['first_name'] ?? ''));
        $lastName    = trim((string) ($_POST['last_name'] ?? ''));
        $companyName = trim((string) ($_POST['company_name'] ?? ''));
        $email       = trim((string) ($_POST['email'] ?? ''));
        $password    = (string) ($_POST['password'] ?? '');
        $address1    = trim((string) ($_POST['address1'] ?? ''));
        $address2    = trim((string) ($_POST['address2'] ?? ''));
        $city        = trim((string) ($_POST['city'] ?? ''));
        $state       = trim((string) ($_POST['state'] ?? ''));
        $postcode    = trim((string) ($_POST['postcode'] ?? ''));
        $country     = strtoupper(substr(trim((string) ($_POST['country'] ?? 'BD')), 0, 2));
        $phone       = trim((string) ($_POST['phone'] ?? ''));
        $currencyId  = max(1, (int) ($_POST['currency_id'] ?? 1));
        $status      = in_array($_POST['status'] ?? 'Active', ['Active', 'Inactive', 'Closed'], true) ? (string) $_POST['status'] : 'Active';

        if ($firstName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('error', 'First name and valid email address are required.');
            redirect(admin_url('clients/add'));
        }
        if (strlen($password) < 6) {
            $password = bin2hex(random_bytes(8));
        }

        if (Database::fetchColumn('SELECT id FROM clients WHERE email = :e LIMIT 1', ['e' => $email])) {
            flash('error', 'A client with this email address already exists.');
            redirect(admin_url('clients/add'));
        }

        Database::execute(
            'INSERT INTO clients (first_name, last_name, company_name, email, password_hash, address1, address2, city, state, postcode, country, phone, currency_id, status, created_at)
             VALUES (:fn, :ln, :co, :em, :pw, :a1, :a2, :ci, :st, :pc, :ct, :ph, :cu, :status, NOW())',
            [
                'fn'     => $firstName,
                'ln'     => $lastName,
                'co'     => $companyName,
                'em'     => $email,
                'pw'     => Auth::hashPassword($password),
                'a1'     => $address1,
                'a2'     => $address2,
                'ci'     => $city,
                'st'     => $state,
                'pc'     => $postcode,
                'ct'     => $country !== '' ? $country : 'BD',
                'ph'     => $phone,
                'cu'     => $currencyId,
                'status' => $status,
            ]
        );

        $clientId = (int) Database::lastInsertId();
        Database::execute(
            'INSERT INTO activity_logs (admin_id, client_id, description, ip_address, created_at) VALUES (:aid, :cid, :desc, :ip, NOW())',
            ['aid' => $admin['id'], 'cid' => $clientId, 'desc' => "Created Client #{$clientId} ({$firstName} {$lastName})", 'ip' => client_ip()]
        );
        Cache::forget('admin:dashboard:stats');
        HookEngine::run('ClientAdd', ['client_id' => $clientId, 'email' => $email]);

        flash('success', "Client #{$clientId} created successfully.");
        redirect(admin_url("clients/{$clientId}"));
    }

    public function show(array $params): void
    {
        $admin = Auth::requireAdmin();
        $clientId = (int) ($params['id'] ?? 0);
        $tab = (string) ($_GET['tab'] ?? 'summary');
        if (!array_key_exists($tab, self::PROFILE_TABS)) {
            $tab = 'summary';
        }

        $client = Database::fetchOne(
            'SELECT c.*, cg.name AS group_name, cur.code AS currency_code
             FROM clients c
             LEFT JOIN client_groups cg ON cg.id = c.group_id
             LEFT JOIN currencies cur ON cur.id = c.currency_id
             WHERE c.id = :id LIMIT 1',
            ['id' => $clientId]
        );
        if (!$client) {
            flash('error', 'Client not found.');
            redirect(admin_url('clients'));
        }

        $allClients = Database::fetchAll('SELECT id, first_name, last_name, company_name FROM clients ORDER BY id DESC LIMIT 200');
        $currencies = Database::fetchAll('SELECT id, code FROM currencies ORDER BY is_default DESC, id ASC');
        $groups     = Database::fetchAll('SELECT id, name FROM client_groups ORDER BY name ASC');
        $emailTpls  = Database::fetchAll('SELECT id, name, type, subject FROM email_templates WHERE disabled = 0 ORDER BY name ASC');

        $invByStatus = Database::fetchAll(
            'SELECT status, COUNT(*) AS cnt, COALESCE(SUM(total), 0) AS amt FROM invoices WHERE client_id = :cid GROUP BY status',
            ['cid' => $clientId]
        );
        $invMap = [];
        foreach ($invByStatus as $row) {
            $invMap[(string) $row['status']] = ['cnt' => (int) $row['cnt'], 'amt' => (float) $row['amt']];
        }

        $svcByType = Database::fetchAll(
            'SELECT COALESCE(p.type, "other") AS ptype, COUNT(*) AS total_cnt, SUM(CASE WHEN hs.status = "Active" THEN 1 ELSE 0 END) AS active_cnt
             FROM hosting_services hs LEFT JOIN products p ON p.id = hs.product_id
             WHERE hs.client_id = :cid GROUP BY ptype',
            ['cid' => $clientId]
        );
        $svcTypeMap = [];
        foreach ($svcByType as $row) {
            $svcTypeMap[(string) $row['ptype']] = ['active' => (int) $row['active_cnt'], 'total' => (int) $row['total_cnt']];
        }

        $affRow = Database::fetchOne('SELECT * FROM affiliates WHERE client_id = :cid LIMIT 1', ['cid' => $clientId]);

        $summaryStats = [
            'paid_invoices'       => $invMap['Paid']['cnt'] ?? 0,
            'paid_amount'         => $invMap['Paid']['amt'] ?? 0.0,
            'draft_invoices'      => $invMap['Draft']['cnt'] ?? 0,
            'draft_amount'        => $invMap['Draft']['amt'] ?? 0.0,
            'unpaid_invoices'     => ($invMap['Unpaid']['cnt'] ?? 0) + ($invMap['Overdue']['cnt'] ?? 0),
            'unpaid_amount'       => ($invMap['Unpaid']['amt'] ?? 0.0) + ($invMap['Overdue']['amt'] ?? 0.0),
            'cancelled_invoices'  => $invMap['Cancelled']['cnt'] ?? 0,
            'cancelled_amount'    => $invMap['Cancelled']['amt'] ?? 0.0,
            'refunded_invoices'   => $invMap['Refunded']['cnt'] ?? 0,
            'refunded_amount'     => $invMap['Refunded']['amt'] ?? 0.0,
            'collections_invoices'=> $invMap['Collections']['cnt'] ?? 0,
            'collections_amount'  => $invMap['Collections']['amt'] ?? 0.0,
            'svc_hosting'         => $svcTypeMap['hostingaccount'] ?? ['active' => 0, 'total' => 0],
            'svc_reseller'        => $svcTypeMap['reselleraccount'] ?? ['active' => 0, 'total' => 0],
            'svc_server'          => $svcTypeMap['server'] ?? ['active' => 0, 'total' => 0],
            'svc_other'           => $svcTypeMap['other'] ?? ['active' => 0, 'total' => 0],
            'active_services'     => (int) Database::fetchColumn("SELECT COUNT(*) FROM hosting_services WHERE client_id = :cid AND status = 'Active'", ['cid' => $clientId]),
            'total_services'      => (int) Database::fetchColumn('SELECT COUNT(*) FROM hosting_services WHERE client_id = :cid', ['cid' => $clientId]),
            'domains_active'      => (int) Database::fetchColumn("SELECT COUNT(*) FROM domains WHERE client_id = :cid AND status = 'Active'", ['cid' => $clientId]),
            'domains_count'       => (int) Database::fetchColumn('SELECT COUNT(*) FROM domains WHERE client_id = :cid', ['cid' => $clientId]),
            'accepted_quotes'     => (int) Database::fetchColumn("SELECT COUNT(*) FROM quotes WHERE client_id = :cid AND stage = 'Accepted'", ['cid' => $clientId]),
            'quotes_count'        => (int) Database::fetchColumn('SELECT COUNT(*) FROM quotes WHERE client_id = :cid', ['cid' => $clientId]),
            'open_tickets'        => (int) Database::fetchColumn("SELECT COUNT(*) FROM tickets WHERE client_id = :cid AND status != 'Closed'", ['cid' => $clientId]),
            'total_tickets'       => (int) Database::fetchColumn('SELECT COUNT(*) FROM tickets WHERE client_id = :cid', ['cid' => $clientId]),
            'total_paid'          => (float) Database::fetchColumn('SELECT COALESCE(SUM(amount_in), 0) FROM transactions WHERE client_id = :cid', ['cid' => $clientId]),
            'total_fees'          => (float) Database::fetchColumn('SELECT COALESCE(SUM(fees), 0) FROM transactions WHERE client_id = :cid', ['cid' => $clientId]),
            'total_out'           => (float) Database::fetchColumn('SELECT COALESCE(SUM(amount_out), 0) FROM transactions WHERE client_id = :cid', ['cid' => $clientId]),
            'is_affiliate'        => (bool) $affRow,
            'affiliate_signups'   => (int) ($affRow['signups'] ?? 0),
        ];

        $tabData = [];
        switch ($tab) {
            case 'users':
                $tabData['users'] = [$client];
                break;
            case 'contacts':
                $tabData['contacts'] = Database::fetchAll('SELECT * FROM client_contacts WHERE client_id = :cid ORDER BY id DESC', ['cid' => $clientId]);
                break;
            case 'services':
                $services = Database::fetchAll(
                    'SELECT hs.*, p.name AS product_name, p.server_module, s.name AS server_name, s.hostname AS server_hostname, s.active_accounts AS srv_active, s.max_accounts AS srv_max, o.order_num, o.payment_method AS order_pm, o.promo_code AS order_promo
                     FROM hosting_services hs
                     LEFT JOIN products p ON p.id = hs.product_id
                     LEFT JOIN servers s ON s.id = hs.server_id
                     LEFT JOIN orders o ON o.id = hs.order_id
                     WHERE hs.client_id = :cid ORDER BY hs.id DESC',
                    ['cid' => $clientId]
                );
                $selId = (int) ($_GET['service_id'] ?? 0);
                $selected = null;
                foreach ($services as $sv) {
                    if ((int) $sv['id'] === $selId) {
                        $selected = $sv;
                        break;
                    }
                }
                if (!$selected && !empty($services)) {
                    $selected = $services[0];
                }
                if ($selected) {
                    $decPw = '';
                    $encPw = (string) ($selected['password_enc'] ?? '');
                    if ($encPw !== '' && defined('APP_KEY') && APP_KEY !== '') {
                        try {
                            $decPw = Crypto::decrypt($encPw, APP_KEY);
                        } catch (\Throwable) {
                            $decPw = $encPw;
                        }
                    }
                    $selected['decrypted_password'] = $decPw;
                }
                $tabData['services']        = $services;
                $tabData['selectedService'] = $selected;
                $tabData['serviceConfigOpts'] = $selected ? ConfigOptionsService::getProductOptions((int) $selected['product_id']) : [];
                $tabData['serviceConfigRows'] = $selected ? ConfigOptionsService::getServiceConfigDetails((int) $selected['id'])['rows'] : [];
                $tabData['products']        = Database::fetchAll('SELECT id, name, server_module FROM products ORDER BY id ASC');
                $tabData['servers']         = Database::fetchAll('SELECT id, name, module, hostname, active_accounts, max_accounts FROM servers WHERE disabled = 0 ORDER BY id ASC');
                $tabData['gateways']        = ModuleLoader::listGatewayModules();
                $tabData['promotions']      = Database::fetchAll('SELECT code FROM promotions ORDER BY id DESC');
                break;
            case 'domains':
                $domains = Database::fetchAll('SELECT * FROM domains WHERE client_id = :cid ORDER BY id DESC', ['cid' => $clientId]);
                $selDomId = (int) ($_GET['domain_id'] ?? 0);
                $selDomain = null;
                foreach ($domains as $dm) {
                    if ((int) $dm['id'] === $selDomId) {
                        $selDomain = $dm;
                        break;
                    }
                }
                if (!$selDomain && !empty($domains)) {
                    $selDomain = $domains[0];
                }
                $epp = null;
                $nsLive = false;
                $nsError = '';
                $domCaps = [];
                $defaultNs = [];
                $dnsRecords = [];
                if ($selDomain) {
                    $regSlug = preg_replace('/[^a-z0-9_]/i', '', (string) ($selDomain['registrar'] ?? 'manual')) ?: 'manual';
                    $domCaps = ModuleLoader::registrarCapabilities($regSlug);
                    $defaultNs = array_values(array_filter([
                        trim(Settings::get('default_ns1', '')),
                        trim(Settings::get('default_ns2', '')),
                        trim(Settings::get('default_ns3', '')),
                        trim(Settings::get('default_ns4', '')),
                    ]));
                    if ($regSlug === 'namecheap' && empty($defaultNs)) {
                        $defaultNs = ['dns1.registrar-servers.com', 'dns2.registrar-servers.com'];
                    }
                    if (!in_array($regSlug, ['manual', 'email'], true)) {
                        $nsRes = ModuleLoader::runRegistrarAction($selDomain, 'GetNameservers');
                        if (!empty($nsRes['ok']) && is_array($nsRes['data'])) {
                            $changed = false;
                            for ($ni = 1; $ni <= 5; $ni++) {
                                $nk = "ns{$ni}";
                                $val = trim((string) ($nsRes['data'][$nk] ?? ''));
                                if ($val !== '') {
                                    $selDomain[$nk] = $val;
                                    $nsLive = true;
                                    if ($ni <= 4) {
                                        $changed = true;
                                    }
                                }
                            }
                            if ($changed) {
                                Database::execute(
                                    'UPDATE domains SET ns1=:n1, ns2=:n2, ns3=:n3, ns4=:n4 WHERE id=:id',
                                    [
                                        'n1' => (string) ($selDomain['ns1'] ?? ''),
                                        'n2' => (string) ($selDomain['ns2'] ?? ''),
                                        'n3' => (string) ($selDomain['ns3'] ?? ''),
                                        'n4' => (string) ($selDomain['ns4'] ?? ''),
                                        'id' => (int) $selDomain['id'],
                                    ]
                                );
                            }
                        } elseif (!empty($nsRes['error'])) {
                            $nsError = (string) $nsRes['error'];
                        }
                        $lockRes = ModuleLoader::runRegistrarAction($selDomain, 'GetRegistrarLock');
                        if (!empty($lockRes['ok']) && isset($lockRes['data']['locked'])) {
                            $selDomain['registrar_lock'] = $lockRes['data']['locked'] ? 1 : 0;
                        }
                        if (isset($_GET['dns']) && !empty($domCaps['DNSManagement'])) {
                            $dnsRes = ModuleLoader::runRegistrarAction($selDomain, 'GetDNS');
                            if (!empty($dnsRes['ok']) && is_array($dnsRes['data'])) {
                                $dnsRecords = array_values(array_filter($dnsRes['data'], 'is_array'));
                            } elseif (!empty($dnsRes['error'])) {
                                $nsError = $nsError ?: (string) $dnsRes['error'];
                            }
                        }
                    }
                    if (isset($_GET['epp'])) {
                        $eppRes = ModuleLoader::runRegistrarAction($selDomain, 'GetEPPCode');
                        $epp = $eppRes['data']['eppcode'] ?? ($eppRes['error'] ?? null);
                    }
                }
                $tabData['domains']        = $domains;
                $tabData['selectedDomain'] = $selDomain;
                $tabData['registrars']     = ModuleLoader::listRegistrarModules();
                $tabData['eppCode']        = $epp;
                $tabData['nsLive']         = $nsLive;
                $tabData['nsError']        = $nsError;
                $tabData['caps']           = $domCaps;
                $tabData['defaultNs']      = $defaultNs;
                $tabData['dnsRecords']     = $dnsRecords;
                break;
            case 'billable':
                $tabData['billable'] = Database::fetchAll('SELECT * FROM billable_items WHERE client_id = :cid ORDER BY id DESC', ['cid' => $clientId]);
                break;
            case 'invoices':
                $invStatus = trim((string) ($_GET['status'] ?? ''));
                $tabData['statusFilter'] = $invStatus;
                $tabData['invoices'] = ($invStatus !== '')
                    ? Database::fetchAll('SELECT * FROM invoices WHERE client_id = :cid AND status = :st ORDER BY id DESC', ['cid' => $clientId, 'st' => $invStatus])
                    : Database::fetchAll('SELECT * FROM invoices WHERE client_id = :cid ORDER BY id DESC', ['cid' => $clientId]);
                break;
            case 'quotes':
                $tabData['quotes'] = Database::fetchAll('SELECT * FROM quotes WHERE client_id = :cid ORDER BY id DESC', ['cid' => $clientId]);
                break;
            case 'transactions':
                $tabData['transactions'] = Database::fetchAll('SELECT * FROM transactions WHERE client_id = :cid ORDER BY id DESC', ['cid' => $clientId]);
                $tabData['gateways']     = ModuleLoader::listGatewayModules();
                break;
            case 'tickets':
                $tabData['tickets'] = Database::fetchAll(
                    'SELECT t.*, td.name AS department_name
                     FROM tickets t
                     LEFT JOIN ticket_departments td ON td.id = t.department_id
                     WHERE t.client_id = :cid ORDER BY t.id DESC',
                    ['cid' => $clientId]
                );
                $tabData['this_month'] = (int) Database::fetchColumn("SELECT COUNT(*) FROM tickets WHERE client_id = :cid AND created_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')", ['cid' => $clientId]);
                $tabData['this_year']  = (int) Database::fetchColumn("SELECT COUNT(*) FROM tickets WHERE client_id = :cid AND YEAR(created_at) = YEAR(CURDATE())", ['cid' => $clientId]);
                break;
            case 'emails':
                $tabData['emails'] = Database::fetchAll('SELECT * FROM email_logs WHERE client_id = :cid ORDER BY id DESC LIMIT 100', ['cid' => $clientId]);
                break;
            case 'log':
                $qLog = trim((string) ($_GET['q'] ?? ''));
                $tabData['logSearch'] = $qLog;
                $tabData['logs'] = ($qLog !== '')
                    ? Database::fetchAll('SELECT * FROM activity_logs WHERE client_id = :cid AND description LIKE :q ORDER BY id DESC LIMIT 100', ['cid' => $clientId, 'q' => '%' . $qLog . '%'])
                    : Database::fetchAll('SELECT * FROM activity_logs WHERE client_id = :cid ORDER BY id DESC LIMIT 100', ['cid' => $clientId]);
                break;
            default:
                $tabData['contacts']      = Database::fetchAll('SELECT * FROM client_contacts WHERE client_id = :cid ORDER BY id DESC LIMIT 5', ['cid' => $clientId]);
                $tabData['services']      = Database::fetchAll('SELECT hs.*, p.name AS product_name, s.name AS server_name FROM hosting_services hs LEFT JOIN products p ON p.id = hs.product_id LEFT JOIN servers s ON s.id = hs.server_id WHERE hs.client_id = :cid ORDER BY hs.id DESC LIMIT 25', ['cid' => $clientId]);
                $tabData['domains']       = Database::fetchAll('SELECT * FROM domains WHERE client_id = :cid ORDER BY id DESC LIMIT 25', ['cid' => $clientId]);
                $tabData['quotes']        = Database::fetchAll('SELECT * FROM quotes WHERE client_id = :cid ORDER BY id DESC LIMIT 10', ['cid' => $clientId]);
                $tabData['recent_emails'] = Database::fetchAll('SELECT * FROM email_logs WHERE client_id = :cid ORDER BY id DESC LIMIT 4', ['cid' => $clientId]);
                break;
        }

        view('admin/clients/view', [
            'pageTitle'      => "Client Profile — {$client['first_name']} {$client['last_name']} (#{$clientId})",
            'admin'          => $admin,
            'companyName'    => Settings::get('company_name', 'Booston Billing'),
            'version'        => Settings::get('version', '1.0.0'),
            'cacheDriver'    => Cache::driver(),
            'client'         => $client,
            'allClients'     => $allClients,
            'currencies'     => $currencies,
            'groups'         => $groups,
            'emailTemplates' => $emailTpls,
            'tabs'           => self::PROFILE_TABS,
            'activeTab'      => $tab,
            'summaryStats'   => $summaryStats,
            'tabData'        => $tabData,
            'success'        => flash('success'),
            'error'          => flash('error'),
        ]);
    }

    public function updateProfile(array $params): void
    {
        $admin = Auth::requireAdmin();
        $clientId = (int) ($params['id'] ?? 0);

        $firstName   = trim((string) ($_POST['first_name'] ?? ''));
        $lastName    = trim((string) ($_POST['last_name'] ?? ''));
        $companyName = trim((string) ($_POST['company_name'] ?? ''));
        $email       = trim((string) ($_POST['email'] ?? ''));
        $phone       = trim((string) ($_POST['phone'] ?? ''));
        $address1    = trim((string) ($_POST['address1'] ?? ''));
        $address2    = trim((string) ($_POST['address2'] ?? ''));
        $city        = trim((string) ($_POST['city'] ?? ''));
        $state       = trim((string) ($_POST['state'] ?? ''));
        $postcode    = trim((string) ($_POST['postcode'] ?? ''));
        $country     = strtoupper(substr(trim((string) ($_POST['country'] ?? 'BD')), 0, 2));
        $status      = in_array($_POST['status'] ?? 'Active', ['Active', 'Inactive', 'Closed'], true) ? (string) $_POST['status'] : 'Active';
        $credit      = (float) ($_POST['credit'] ?? 0);
        $currencyId  = max(1, (int) ($_POST['currency_id'] ?? 1));
        $groupId     = (int) ($_POST['group_id'] ?? 0);
        $taxExempt   = isset($_POST['tax_exempt']) ? 1 : 0;
        $disCc       = isset($_POST['disable_cc_processing']) ? 1 : 0;
        $overdue     = isset($_POST['overdue_notices']) ? 1 : 0;
        $lateFeeOv   = isset($_POST['late_fee_override']) ? 1 : 0;
        $sepInv      = isset($_POST['separate_invoices']) ? 1 : 0;
        $notes       = (string) ($_POST['notes'] ?? '');
        $newPassword = (string) ($_POST['new_password'] ?? '');

        if ($firstName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('error', 'First name and valid email are required.');
            redirect(admin_url("clients/{$clientId}?tab=profile"));
        }

        if ($newPassword !== '' && strlen($newPassword) < 6) {
            flash('error', 'New password must be at least 6 characters.');
            redirect(admin_url("clients/{$clientId}?tab=profile"));
        }

        Database::execute(
            'UPDATE clients SET first_name=:fn, last_name=:ln, company_name=:co, email=:em, phone=:ph, address1=:a1, address2=:a2, city=:ci, state=:st, postcode=:pc, country=:ct, currency_id=:cu, group_id=:gid, status=:status, credit=:cr, tax_exempt=:tx, disable_cc_processing=:cc, overdue_notices=:od, late_fee_override=:lf, separate_invoices=:si, notes=:nt WHERE id=:id',
            [
                'fn' => $firstName, 'ln' => $lastName, 'co' => $companyName, 'em' => $email,
                'ph' => $phone, 'a1' => $address1, 'a2' => $address2, 'ci' => $city,
                'st' => $state, 'pc' => $postcode, 'ct' => $country ?: 'BD',
                'cu' => $currencyId, 'gid' => $groupId > 0 ? $groupId : null,
                'status' => $status, 'cr' => $credit, 'tx' => $taxExempt, 'cc' => $disCc,
                'od' => $overdue, 'lf' => $lateFeeOv, 'si' => $sepInv, 'nt' => $notes, 'id' => $clientId,
            ]
        );

        if ($newPassword !== '') {
            Database::execute(
                'UPDATE clients SET password_hash = :pw WHERE id = :id',
                ['pw' => Auth::hashPassword($newPassword), 'id' => $clientId]
            );
        }

        Database::execute(
            'INSERT INTO activity_logs (admin_id, client_id, description, ip_address, created_at) VALUES (:aid, :cid, :desc, :ip, NOW())',
            ['aid' => $admin['id'], 'cid' => $clientId, 'desc' => "Updated Client #{$clientId} profile", 'ip' => client_ip()]
        );
        Cache::forget('admin:dashboard:stats');

        flash('success', 'Client profile updated.');
        redirect(admin_url("clients/{$clientId}?tab=profile"));
    }

    public function updateNotes(array $params): void
    {
        $admin = Auth::requireAdmin();
        $clientId = (int) ($params['id'] ?? 0);
        $notes = (string) ($_POST['notes'] ?? '');
        $returnTab = ($_POST['return_tab'] ?? 'notes') === 'summary' ? 'summary' : 'notes';

        Database::execute('UPDATE clients SET notes = :n WHERE id = :id', ['n' => $notes, 'id' => $clientId]);
        Database::execute(
            'INSERT INTO activity_logs (admin_id, client_id, description, ip_address, created_at) VALUES (:aid, :cid, :desc, :ip, NOW())',
            ['aid' => $admin['id'], 'cid' => $clientId, 'desc' => "Updated notes for Client #{$clientId}", 'ip' => client_ip()]
        );

        flash('success', 'Client notes saved.');
        redirect(admin_url("clients/{$clientId}?tab={$returnTab}"));
    }

    public function addContact(array $params): void
    {
        Auth::requireAdmin();
        $clientId = (int) ($params['id'] ?? 0);
        $firstName = trim((string) ($_POST['first_name'] ?? ''));
        $lastName  = trim((string) ($_POST['last_name'] ?? ''));
        $email     = trim((string) ($_POST['email'] ?? ''));
        $phone     = trim((string) ($_POST['phone'] ?? ''));

        if ($firstName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('error', 'Contact first name and valid email are required.');
            redirect(admin_url("clients/{$clientId}?tab=contacts"));
        }

        Database::execute(
            'INSERT INTO client_contacts (client_id, first_name, last_name, email, phone) VALUES (:cid, :fn, :ln, :em, :ph)',
            ['cid' => $clientId, 'fn' => $firstName, 'ln' => $lastName, 'em' => $email, 'ph' => $phone]
        );
        flash('success', 'Contact added.');
        redirect(admin_url("clients/{$clientId}?tab=contacts"));
    }

    public function quickAction(array $params): void
    {
        $admin = Auth::requireAdmin();
        $clientId = (int) ($params['id'] ?? 0);
        $action = (string) ($_POST['action'] ?? '');

        $client = Database::fetchOne('SELECT * FROM clients WHERE id = :id LIMIT 1', ['id' => $clientId]);
        if (!$client) {
            redirect(admin_url('clients'));
        }

        if ($action === 'toggle_tax') {
            Database::execute('UPDATE clients SET tax_exempt = :v WHERE id = :id', ['v' => (int) !$client['tax_exempt'], 'id' => $clientId]);
            flash('success', 'Tax exempt preference updated.');
        } elseif ($action === 'toggle_cc') {
            Database::execute('UPDATE clients SET disable_cc_processing = :v WHERE id = :id', ['v' => (int) empty($client['disable_cc_processing']), 'id' => $clientId]);
            flash('success', 'Auto CC processing preference updated.');
        } elseif ($action === 'toggle_overdue') {
            Database::execute('UPDATE clients SET overdue_notices = :v WHERE id = :id', ['v' => (int) empty($client['overdue_notices']), 'id' => $clientId]);
            flash('success', 'Overdue reminders preference updated.');
        } elseif ($action === 'toggle_latefee') {
            Database::execute('UPDATE clients SET late_fee_override = :v WHERE id = :id', ['v' => (int) empty($client['late_fee_override']), 'id' => $clientId]);
            flash('success', 'Late fees preference updated.');
        } elseif ($action === 'login_as_client') {
            Auth::loginClientById($clientId);
            redirect(app_url('client'));
        } elseif ($action === 'manage_credit') {
            $type   = ($_POST['credit_type'] ?? 'add') === 'remove' ? 'remove' : 'add';
            $amount = max(0.0, (float) ($_POST['credit_amount'] ?? 0));
            if ($amount > 0) {
                $newBal = $type === 'add' ? ((float) $client['credit'] + $amount) : max(0.0, (float) $client['credit'] - $amount);
                Database::execute('UPDATE clients SET credit = :c WHERE id = :id', ['c' => $newBal, 'id' => $clientId]);
                Database::execute(
                    'INSERT INTO activity_logs (admin_id, client_id, description, ip_address, created_at) VALUES (:aid, :cid, :d, :ip, NOW())',
                    ['aid' => $admin['id'], 'cid' => $clientId, 'd' => ($type === 'add' ? 'Added' : 'Removed') . ' credit ' . format_currency($amount), 'ip' => client_ip()]
                );
                flash('success', 'Client credit balance updated.');
            }
        } elseif ($action === 'add_funds_invoice') {
            $amt = max(1.0, (float) ($_POST['funds_amount'] ?? 10.0));
            $invId = Database::transaction(static function () use ($clientId, $amt): int {
                Database::execute(
                    'INSERT INTO invoices (client_id, date_created, due_date, subtotal, total, payment_method, status) VALUES (:cid, CURDATE(), CURDATE(), :s, :t, "banktransfer", "Unpaid")',
                    ['cid' => $clientId, 's' => $amt, 't' => $amt]
                );
                $iid = (int) Database::lastInsertId();
                $num = 'INV-' . str_pad((string) $iid, 5, '0', STR_PAD_LEFT);
                Database::execute('UPDATE invoices SET invoice_num = :n WHERE id = :id', ['n' => $num, 'id' => $iid]);
                Database::execute('INSERT INTO invoice_items (invoice_id, client_id, rel_type, description, amount) VALUES (:iid, :cid, "AddFunds", "Account Credit Deposit", :a)', ['iid' => $iid, 'cid' => $clientId, 'a' => $amt]);
                return $iid;
            });
            flash('success', "Add Funds Invoice created (#{$invId}).");
            redirect(admin_url("billing/invoices/{$invId}"));
        } elseif ($action === 'generate_due_invoices') {
            $dueServices = Database::fetchAll(
                "SELECT hs.*, p.name AS product_name FROM hosting_services hs LEFT JOIN products p ON p.id = hs.product_id WHERE hs.client_id = :cid AND hs.status = 'Active' AND hs.next_due_date IS NOT NULL AND hs.next_due_date <= DATE_ADD(CURDATE(), INTERVAL 14 DAY) AND hs.amount > 0",
                ['cid' => $clientId]
            );
            $created = 0;
            foreach ($dueServices as $ds) {
                $iid = Database::transaction(static function () use ($clientId, $ds): int {
                    Database::execute(
                        'INSERT INTO invoices (client_id, date_created, due_date, subtotal, total, payment_method, status) VALUES (:cid, CURDATE(), :due, :s, :t, "banktransfer", "Unpaid")',
                        ['cid' => $clientId, 'due' => $ds['next_due_date'], 's' => $ds['amount'], 't' => $ds['amount']]
                    );
                    $id = (int) Database::lastInsertId();
                    $num = 'INV-' . str_pad((string) $id, 5, '0', STR_PAD_LEFT);
                    Database::execute('UPDATE invoices SET invoice_num = :n WHERE id = :id', ['n' => $num, 'id' => $id]);
                    $desc = ($ds['product_name'] ?: 'Hosting') . (!empty($ds['domain']) ? ' - ' . $ds['domain'] : '') . " ({$ds['billing_cycle']})";
                    Database::execute('INSERT INTO invoice_items (invoice_id, client_id, rel_type, rel_id, description, amount) VALUES (:iid, :cid, "Hosting", :sid, :d, :a)', ['iid' => $id, 'cid' => $clientId, 'sid' => (int) $ds['id'], 'd' => $desc, 'a' => $ds['amount']]);
                    return $id;
                });
                if ($iid > 0) {
                    $created++;
                }
            }
            flash('success', $created > 0 ? "Generated {$created} renewal invoice(s)." : 'No services currently due within 14 days.');
        } elseif ($action === 'change_password') {
            $pw = (string) ($_POST['new_password'] ?? '');
            if (strlen($pw) < 6) {
                flash('error', 'Password must be at least 6 characters.');
            } else {
                Database::execute('UPDATE clients SET password_hash = :pw WHERE id = :id', ['pw' => Auth::hashPassword($pw), 'id' => $clientId]);
                Database::execute('INSERT INTO activity_logs (admin_id, client_id, description, ip_address, created_at) VALUES (:aid, :cid, :desc, :ip, NOW())', ['aid' => $admin['id'], 'cid' => $clientId, 'desc' => "Admin changed password for Client #{$clientId}", 'ip' => client_ip()]);
                flash('success', 'Client password updated.');
            }
            redirect(admin_url("clients/{$clientId}?tab=users"));
        } elseif ($action === 'send_password_reset') {
            $rawToken = bin2hex(random_bytes(32));
            Database::execute('UPDATE password_resets SET used = 1 WHERE email = :e AND used = 0', ['e' => $client['email']]);
            Database::execute('INSERT INTO password_resets (email, token_hash, expires_at) VALUES (:e, :h, DATE_ADD(NOW(), INTERVAL 1 HOUR))', ['e' => $client['email'], 'h' => hash('sha256', $rawToken)]);
            MailerService::sendTemplate('Client Password Reset', $clientId, ['reset_url' => app_url("password/reset/{$rawToken}")]);
            flash('success', 'Password reset link emailed to ' . $client['email'] . '.');
            redirect(admin_url("clients/{$clientId}?tab=users"));
        } elseif ($action === 'disable_2fa') {
            Database::execute('UPDATE clients SET two_factor_secret = NULL WHERE id = :id', ['id' => $clientId]);
            flash('success', 'Client 2FA disabled.');
            redirect(admin_url("clients/{$clientId}?tab=users"));
        } elseif ($action === 'mark_email_verified') {
            Database::execute('UPDATE clients SET email_verified = 1, email_verify_token = NULL, email_verified_at = NOW() WHERE id = :id', ['id' => $clientId]);
            flash('success', 'Client email marked as verified.');
        } elseif ($action === 'resend_verification_email') {
            $ok = \App\Controllers\Client\ClientAuthController::issueEmailVerification($clientId);
            flash($ok ? 'success' : 'error', $ok ? 'Verification email sent to ' . $client['email'] . '.' : 'Failed to send verification email.');
        } elseif ($action === 'activate_affiliate') {
            Database::execute('INSERT IGNORE INTO affiliates (client_id) VALUES (:cid)', ['cid' => $clientId]);
            flash('success', 'Client activated as affiliate.');
        } elseif ($action === 'close_account') {
            Database::execute('UPDATE clients SET status = "Closed" WHERE id = :id', ['id' => $clientId]);
            Cache::forget('admin:dashboard:stats');
            flash('success', 'Client account closed.');
        } elseif ($action === 'delete_account') {
            Database::execute('DELETE FROM clients WHERE id = :id', ['id' => $clientId]);
            Cache::forget('admin:dashboard:stats');
            flash('success', "Client #{$clientId} deleted permanently.");
            redirect(admin_url('clients'));
        } elseif ($action === 'export_data') {
            $payload = [
                'client'   => $client,
                'services' => Database::fetchAll('SELECT id, product_id, server_id, domain, username, billing_cycle, amount, next_due_date, status, created_at FROM hosting_services WHERE client_id = :cid', ['cid' => $clientId]),
                'domains'  => Database::fetchAll('SELECT * FROM domains WHERE client_id = :cid', ['cid' => $clientId]),
                'invoices' => Database::fetchAll('SELECT * FROM invoices WHERE client_id = :cid', ['cid' => $clientId]),
                'tickets'  => Database::fetchAll('SELECT * FROM tickets WHERE client_id = :cid', ['cid' => $clientId]),
            ];
            header('Content-Type: application/json; charset=UTF-8');
            header("Content-Disposition: attachment; filename=\"client-{$clientId}-export.json\"");
            echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
            exit;
        } elseif ($action === 'send_email') {
            $tplName = trim((string) ($_POST['email_template'] ?? ''));
            if ($tplName !== '' && $tplName !== '__custom__') {
                $ok = MailerService::sendTemplate($tplName, $clientId);
                flash($ok ? 'success' : 'error', $ok ? "Template '{$tplName}' sent to {$client['email']}." : (MailerService::lastError() ?: 'Failed to send email.'));
            } else {
                $subject = trim((string) ($_POST['email_subject'] ?? 'Message from ' . Settings::get('company_name', 'Booston Billing')));
                $body    = trim((string) ($_POST['email_body'] ?? ''));
                if ($body !== '') {
                    $ok = MailerService::send($clientId, (string) $client['email'], $subject, nl2br(e($body)));
                    flash($ok ? 'success' : 'error', $ok ? 'Email sent to ' . $client['email'] . '.' : (MailerService::lastError() ?: 'Failed to send email.'));
                }
            }
        } elseif ($action === 'bulk_summary_services') {
            $ids = array_map('intval', is_array($_POST['svc_ids'] ?? null) ? $_POST['svc_ids'] : []);
            $bulkAct = (string) ($_POST['bulk_action'] ?? '');
            if (!empty($ids) && $bulkAct !== '') {
                foreach ($ids as $sid) {
                    if ($bulkAct === 'delete') {
                        Database::execute('DELETE FROM hosting_services WHERE id = :id AND client_id = :cid', ['id' => $sid, 'cid' => $clientId]);
                    } elseif (in_array($bulkAct, ['Active', 'Suspended', 'Cancelled', 'Terminated'], true)) {
                        Database::execute('UPDATE hosting_services SET status = :st WHERE id = :id AND client_id = :cid', ['st' => $bulkAct, 'id' => $sid, 'cid' => $clientId]);
                    }
                }
                flash('success', 'Selected services updated (' . count($ids) . ').');
            }
        } elseif ($action === 'delete_contact') {
            $ctId = (int) ($_POST['contact_id'] ?? 0);
            Database::execute('DELETE FROM client_contacts WHERE id = :id AND client_id = :cid', ['id' => $ctId, 'cid' => $clientId]);
            flash('success', 'Contact removed.');
            redirect(admin_url("clients/{$clientId}?tab=contacts"));
        } elseif ($action === 'save_service') {
            $sid     = (int) ($_POST['service_id'] ?? 0);
            $prodId  = (int) ($_POST['product_id'] ?? 0);
            $srvId   = (int) ($_POST['server_id'] ?? 0);
            $dom     = trim((string) ($_POST['domain'] ?? ''));
            $ip      = trim((string) ($_POST['dedicated_ip'] ?? ''));
            $user    = trim((string) ($_POST['username'] ?? ''));
            $cycle   = trim((string) ($_POST['billing_cycle'] ?? 'Monthly'));
            $amt     = (float) ($_POST['amount'] ?? 0);
            $due     = trim((string) ($_POST['next_due_date'] ?? '')) ?: null;
            $st      = in_array($_POST['status'] ?? 'Active', ['Pending', 'Active', 'Suspended', 'Terminated', 'Cancelled', 'Fraud'], true) ? (string) $_POST['status'] : 'Active';
            $reason  = trim((string) ($_POST['suspend_reason'] ?? ''));
            $notes   = (string) ($_POST['notes'] ?? '');
            $newPw   = (string) ($_POST['service_password'] ?? '');
            $firstAmt = (float) ($_POST['first_payment_amount'] ?? $amt);
            $pm       = trim((string) ($_POST['payment_method'] ?? ''));
            $pCode    = trim((string) ($_POST['promo_code'] ?? ''));
            $subId    = trim((string) ($_POST['subscription_id'] ?? ''));
            $ovrSusp  = !empty($_POST['override_autosuspend']) ? 1 : 0;
            $ovrUntil = trim((string) ($_POST['override_suspend_until'] ?? '')) ?: null;
            $autoTerm = !empty($_POST['auto_terminate_end']) ? 1 : 0;

            Database::execute(
                'UPDATE hosting_services SET product_id=:pid, server_id=:srv, domain=:dom, dedicated_ip=:ip, username=:u, billing_cycle=:cyc, amount=:amt, first_payment_amount=:fpa, payment_method=:pm, promo_code=:pc, subscription_id=:sub, override_autosuspend=:oa, override_suspend_until=:ou, auto_terminate_end=:at, next_due_date=:due, status=:st, suspend_reason=:sr, notes=:nt WHERE id=:id AND client_id=:cid',
                ['pid' => $prodId, 'srv' => $srvId > 0 ? $srvId : null, 'dom' => $dom, 'ip' => $ip, 'u' => $user, 'cyc' => $cycle, 'amt' => $amt, 'fpa' => $firstAmt, 'pm' => $pm, 'pc' => $pCode, 'sub' => $subId, 'oa' => $ovrSusp, 'ou' => $ovrUntil, 'at' => $autoTerm, 'due' => $due, 'st' => $st, 'sr' => $reason, 'nt' => $notes, 'id' => $sid, 'cid' => $clientId]
            );
            if ($newPw !== '' && defined('APP_KEY') && APP_KEY !== '') {
                Database::execute('UPDATE hosting_services SET password_enc = :p WHERE id = :id AND client_id = :cid', ['p' => Crypto::encrypt($newPw, APP_KEY), 'id' => $sid, 'cid' => $clientId]);
            }
            if (isset($_POST['config_opt']) && is_array($_POST['config_opt'])) {
                ConfigOptionsService::saveServiceConfigOptions($sid, $_POST['config_opt'], $prodId);
            }
            if ($srvId > 0) {
                ProvisioningService::syncServerAccountCount($srvId);
            }
            flash('success', "Service #{$sid} updated.");
            redirect(admin_url("clients/{$clientId}?tab=services&service_id={$sid}"));
        } elseif ($action === 'service_module') {
            $sid = (int) ($_POST['service_id'] ?? 0);
            $cmd = (string) ($_POST['module_cmd'] ?? '');
            if ($sid > 0 && in_array($cmd, ['CreateAccount', 'SuspendAccount', 'UnsuspendAccount', 'TerminateAccount', 'ChangePackage'], true)) {
                $res = ProvisioningService::runAction($sid, $cmd, (int) $admin['id']);
                flash($res['ok'] ? 'success' : 'error', (string) $res['message']);
            }
            redirect(admin_url("clients/{$clientId}?tab=services&service_id={$sid}"));
        } elseif ($action === 'service_sso') {
            $sid = (int) ($_POST['service_id'] ?? 0);
            $sso = ModuleLoader::runServerClientAction($sid, 'ClientAreaLogin');
            if (!empty($sso['ok']) && !empty($sso['data']['url'])) {
                redirect((string) $sso['data']['url']);
            }
            flash('error', (string) ($sso['error'] ?? 'SSO failed.'));
            redirect(admin_url("clients/{$clientId}?tab=services&service_id={$sid}"));
        } elseif ($action === 'delete_service') {
            $sid = (int) ($_POST['service_id'] ?? 0);
            Database::execute('DELETE FROM hosting_services WHERE id = :id AND client_id = :cid', ['id' => $sid, 'cid' => $clientId]);
            flash('success', "Service #{$sid} deleted.");
            redirect(admin_url("clients/{$clientId}?tab=services"));
        } elseif ($action === 'add_domain') {
            $dom = strtolower(trim((string) ($_POST['domain'] ?? '')));
            $reg = preg_replace('/[^a-z0-9_]/i', '', (string) ($_POST['registrar'] ?? 'manual')) ?: 'manual';
            if ($dom !== '') {
                Database::execute(
                    'INSERT INTO domains (client_id, domain, registrar, registration_period, recurring_amount, registration_date, expiry_date, next_due_date, status)
                     VALUES (:cid, :dom, :reg, :per, :amt, CURDATE(), DATE_ADD(CURDATE(), INTERVAL :per2 YEAR), DATE_ADD(CURDATE(), INTERVAL :per3 YEAR), "Active")',
                    ['cid' => $clientId, 'dom' => $dom, 'reg' => $reg, 'per' => max(1, (int) ($_POST['period'] ?? 1)), 'per2' => max(1, (int) ($_POST['period'] ?? 1)), 'per3' => max(1, (int) ($_POST['period'] ?? 1)), 'amt' => (float) ($_POST['amount'] ?? 12.99)]
                );
                flash('success', 'Domain added.');
            }
            redirect(admin_url("clients/{$clientId}?tab=domains"));
        } elseif ($action === 'save_domain') {
            $did = (int) ($_POST['domain_id'] ?? 0);
            $st  = in_array($_POST['status'] ?? 'Active', ['Pending', 'Active', 'Expired', 'Transferred Away', 'Cancelled', 'Fraud'], true) ? (string) $_POST['status'] : 'Active';
            $domName = strtolower(trim((string) ($_POST['domain'] ?? '')));
            $regSlug = preg_replace('/[^a-z0-9_]/i', '', (string) ($_POST['registrar'] ?? 'manual')) ?: 'manual';
            $ns1 = trim((string) ($_POST['ns1'] ?? ''));
            $ns2 = trim((string) ($_POST['ns2'] ?? ''));
            $ns3 = trim((string) ($_POST['ns3'] ?? ''));
            $ns4 = trim((string) ($_POST['ns4'] ?? ''));
            $lk  = isset($_POST['registrar_lock']) ? 1 : 0;
            $hasDns = isset($_POST['dns_management']) ? 1 : 0;
            $hasEm  = isset($_POST['email_forwarding']) ? 1 : 0;
            $hasIdp = isset($_POST['id_protection']) ? 1 : 0;

            Database::execute(
                'UPDATE domains SET domain=:dom, registrar=:reg, registration_period=:per, recurring_amount=:amt, registration_date=:rd, expiry_date=:ed, next_due_date=:nd, status=:st, ns1=:n1, ns2=:n2, ns3=:n3, ns4=:n4, registrar_lock=:lk, do_not_renew=:dnr, dns_management=:dns, email_forwarding=:em, id_protection=:idp WHERE id=:id AND client_id=:cid',
                [
                    'dom' => $domName,
                    'reg' => $regSlug,
                    'per' => max(1, (int) ($_POST['registration_period'] ?? 1)),
                    'amt' => (float) ($_POST['recurring_amount'] ?? 0),
                    'rd'  => trim((string) ($_POST['registration_date'] ?? '')) ?: null,
                    'ed'  => trim((string) ($_POST['expiry_date'] ?? '')) ?: null,
                    'nd'  => trim((string) ($_POST['next_due_date'] ?? '')) ?: null,
                    'st'  => $st,
                    'n1'  => $ns1,
                    'n2'  => $ns2,
                    'n3'  => $ns3,
                    'n4'  => $ns4,
                    'lk'  => $lk,
                    'dnr' => isset($_POST['do_not_renew']) ? 1 : 0,
                    'dns' => $hasDns,
                    'em'  => $hasEm,
                    'idp' => $hasIdp,
                    'id'  => $did,
                    'cid' => $clientId,
                ]
            );
            $msg = "Domain #{$did} saved.";
            if (!empty($_POST['sync_to_registrar']) && !in_array($regSlug, ['manual', 'email'], true) && $ns1 !== '' && $ns2 !== '') {
                $domRow = Database::fetchOne('SELECT * FROM domains WHERE id = :id LIMIT 1', ['id' => $did]);
                if ($domRow) {
                    $nsPush = ModuleLoader::runRegistrarAction($domRow, 'SaveNameservers', ['ns1' => $ns1, 'ns2' => $ns2, 'ns3' => $ns3, 'ns4' => $ns4]);
                    $lkPush = ModuleLoader::runRegistrarAction($domRow, 'SaveRegistrarLock', ['lock' => (bool) $lk]);
                    if (!empty($nsPush['ok']) && !empty($lkPush['ok'])) {
                        $msg .= ' Pushed Nameservers & Lock to ' . ucfirst($regSlug) . '.';
                    } else {
                        $errTxt = $nsPush['error'] ?: ($lkPush['error'] ?: '');
                        if ($errTxt !== '') {
                            flash('error', ucfirst($regSlug) . ' API note: ' . $errTxt);
                        }
                    }
                }
            }
            flash('success', $msg);
            redirect(admin_url("clients/{$clientId}?tab=domains&domain_id={$did}"));
        } elseif ($action === 'domain_cmd') {
            $did = (int) ($_POST['domain_id'] ?? 0);
            $cmd = (string) ($_POST['cmd'] ?? '');
            $domRow = Database::fetchOne('SELECT * FROM domains WHERE id = :id AND client_id = :cid LIMIT 1', ['id' => $did, 'cid' => $clientId]);
            if ($domRow && in_array($cmd, ['RegisterDomain', 'TransferDomain', 'RenewDomain', 'Sync', 'IDProtectToggle'], true)) {
                $extra = [];
                if ($cmd === 'IDProtectToggle') {
                    $newIdp = !empty($domRow['id_protection']) ? 0 : 1;
                    $extra['protectenable'] = (bool) $newIdp;
                    $domRow['id_protection'] = $newIdp;
                }
                if ($cmd === 'TransferDomain') {
                    $extra['transfersecret'] = trim((string) ($_POST['epp_secret'] ?? ''));
                    $extra['eppcode']        = $extra['transfersecret'];
                }
                $res = ModuleLoader::runRegistrarAction($domRow, $cmd, $extra);
                if (!empty($res['ok'])) {
                    if ($cmd === 'Sync' && is_array($res['data']) && !empty($res['data']['expirydate'])) {
                        Database::execute('UPDATE domains SET expiry_date = :ed WHERE id = :id', ['ed' => $res['data']['expirydate'], 'id' => $did]);
                    }
                    if ($cmd === 'RegisterDomain') {
                        Database::execute('UPDATE domains SET status = "Active" WHERE id = :id', ['id' => $did]);
                    } elseif ($cmd === 'IDProtectToggle') {
                        Database::execute('UPDATE domains SET id_protection = :p WHERE id = :id', ['p' => (int) $domRow['id_protection'], 'id' => $did]);
                    }
                    flash('success', "{$cmd} executed cleanly for {$domRow['domain']}.");
                } else {
                    flash('error', "{$cmd} error: " . ($res['error'] ?: 'Unknown registrar error.'));
                }
            }
            redirect(admin_url("clients/{$clientId}?tab=domains&domain_id={$did}"));
        } elseif ($action === 'domain_glue') {
            $did = (int) ($_POST['domain_id'] ?? 0);
            $sub = (string) ($_POST['glue_action'] ?? '');
            $domRow = Database::fetchOne('SELECT * FROM domains WHERE id = :id AND client_id = :cid LIMIT 1', ['id' => $did, 'cid' => $clientId]);
            if ($domRow) {
                $host = strtolower(trim((string) ($_POST['ns_host'] ?? '')));
                $fqdn = str_contains($host, '.') ? $host : ($host . '.' . $domRow['domain']);
                if ($sub === 'register') {
                    $res = ModuleLoader::runRegistrarAction($domRow, 'RegisterNameserver', ['nameserver' => $fqdn, 'ipaddress' => trim((string) ($_POST['ns_ip'] ?? ''))]);
                } elseif ($sub === 'modify') {
                    $res = ModuleLoader::runRegistrarAction($domRow, 'ModifyNameserver', ['nameserver' => $fqdn, 'currentipaddress' => trim((string) ($_POST['current_ip'] ?? '')), 'newipaddress' => trim((string) ($_POST['new_ip'] ?? ''))]);
                } elseif ($sub === 'delete') {
                    $res = ModuleLoader::runRegistrarAction($domRow, 'DeleteNameserver', ['nameserver' => $fqdn]);
                } else {
                    $res = ['ok' => false, 'error' => 'Invalid action.'];
                }
                flash(!empty($res['ok']) ? 'success' : 'error', !empty($res['ok']) ? "Private nameserver {$fqdn} updated." : ($res['error'] ?: 'Private nameserver action failed.'));
            }
            redirect(admin_url("clients/{$clientId}?tab=domains&domain_id={$did}"));
        } elseif ($action === 'delete_domain') {
            $did = (int) ($_POST['domain_id'] ?? 0);
            Database::execute('DELETE FROM domains WHERE id = :id AND client_id = :cid', ['id' => $did, 'cid' => $clientId]);
            flash('success', 'Domain deleted.');
            redirect(admin_url("clients/{$clientId}?tab=domains"));
        } elseif ($action === 'add_billable') {
            $desc = trim((string) ($_POST['description'] ?? ''));
            $amt  = (float) ($_POST['amount'] ?? 0);
            $rec  = trim((string) ($_POST['recur'] ?? 'One Time'));
            $act  = in_array($_POST['invoice_action'] ?? 'no_invoice', ['no_invoice', 'next_cron', 'invoiced'], true) ? (string) $_POST['invoice_action'] : 'no_invoice';
            if ($desc !== '' && $amt > 0) {
                Database::execute(
                    'INSERT INTO billable_items (client_id, description, amount, recur, invoice_action) VALUES (:cid, :d, :a, :r, :ia)',
                    ['cid' => $clientId, 'd' => $desc, 'a' => $amt, 'r' => $rec, 'ia' => $act]
                );
                flash('success', 'Billable item added.');
            }
            redirect(admin_url("clients/{$clientId}?tab=billable"));
        } elseif ($action === 'invoice_billable') {
            $ids = array_map('intval', is_array($_POST['bi_ids'] ?? null) ? $_POST['bi_ids'] : []);
            if (!empty($ids)) {
                $placeholders = implode(',', array_fill(0, count($ids), '?'));
                $rows = Database::fetchAll("SELECT * FROM billable_items WHERE client_id = ? AND id IN ({$placeholders})", array_merge([$clientId], $ids));
                if (!empty($rows)) {
                    $total = array_sum(array_column($rows, 'amount'));
                    $iid = Database::transaction(static function () use ($clientId, $rows, $total): int {
                        Database::execute('INSERT INTO invoices (client_id, date_created, due_date, subtotal, total, payment_method, status) VALUES (:cid, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 7 DAY), :s, :t, "banktransfer", "Unpaid")', ['cid' => $clientId, 's' => $total, 't' => $total]);
                        $invId = (int) Database::lastInsertId();
                        $num = 'INV-' . str_pad((string) $invId, 5, '0', STR_PAD_LEFT);
                        Database::execute('UPDATE invoices SET invoice_num = :n WHERE id = :id', ['n' => $num, 'id' => $invId]);
                        foreach ($rows as $r) {
                            Database::execute('INSERT INTO invoice_items (invoice_id, client_id, rel_type, rel_id, description, amount) VALUES (:iid, :cid, "BillableItem", :bid, :d, :a)', ['iid' => $invId, 'cid' => $clientId, 'bid' => (int) $r['id'], 'd' => $r['description'], 'a' => $r['amount']]);
                            Database::execute("UPDATE billable_items SET invoice_action = 'invoiced' WHERE id = :id", ['id' => (int) $r['id']]);
                        }
                        return $invId;
                    });
                    flash('success', "Invoice #{$iid} generated from " . count($rows) . ' billable item(s).');
                    redirect(admin_url("billing/invoices/{$iid}"));
                }
            }
            redirect(admin_url("clients/{$clientId}?tab=billable"));
        } elseif ($action === 'delete_billable') {
            $bid = (int) ($_POST['billable_id'] ?? 0);
            Database::execute('DELETE FROM billable_items WHERE id = :id AND client_id = :cid', ['id' => $bid, 'cid' => $clientId]);
            flash('success', 'Billable item removed.');
            redirect(admin_url("clients/{$clientId}?tab=billable"));
        } elseif ($action === 'bulk_invoices') {
            $ids = array_map('intval', is_array($_POST['inv_ids'] ?? null) ? $_POST['inv_ids'] : []);
            $bulkAct = (string) ($_POST['bulk_action'] ?? '');
            foreach ($ids as $iid) {
                if ($bulkAct === 'delete') {
                    Database::execute('DELETE FROM invoices WHERE id = :id AND client_id = :cid', ['id' => $iid, 'cid' => $clientId]);
                } elseif ($bulkAct === 'Paid') {
                    Database::execute('UPDATE invoices SET status = "Paid", date_paid = NOW() WHERE id = :id AND client_id = :cid', ['id' => $iid, 'cid' => $clientId]);
                    ProvisioningService::provisionPaidInvoice($iid);
                } elseif (in_array($bulkAct, ['Unpaid', 'Cancelled'], true)) {
                    Database::execute('UPDATE invoices SET status = :st WHERE id = :id AND client_id = :cid', ['st' => $bulkAct, 'id' => $iid, 'cid' => $clientId]);
                } elseif ($bulkAct === 'send_reminder') {
                    $inv = Database::fetchOne('SELECT id, invoice_num, total, due_date FROM invoices WHERE id = :id AND client_id = :cid LIMIT 1', ['id' => $iid, 'cid' => $clientId]);
                    if ($inv) {
                        MailerService::sendTemplate('Invoice Payment Reminder', $clientId, ['invoice_num' => $inv['invoice_num'] ?: (string) $inv['id'], 'total' => format_currency($inv['total']), 'due_date' => $inv['due_date'], 'invoice_url' => app_url("client/invoices/{$iid}")]);
                    }
                } elseif ($bulkAct === 'duplicate') {
                    $src = Database::fetchOne('SELECT * FROM invoices WHERE id = :id AND client_id = :cid LIMIT 1', ['id' => $iid, 'cid' => $clientId]);
                    if ($src) {
                        Database::execute('INSERT INTO invoices (client_id, date_created, due_date, subtotal, total, payment_method, status) VALUES (:cid, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 7 DAY), :s, :t, :pm, "Unpaid")', ['cid' => $clientId, 's' => $src['subtotal'], 't' => $src['total'], 'pm' => $src['payment_method']]);
                        $nid = (int) Database::lastInsertId();
                        Database::execute('UPDATE invoices SET invoice_num = :n WHERE id = :id', ['n' => 'INV-' . str_pad((string) $nid, 5, '0', STR_PAD_LEFT), 'id' => $nid]);
                        foreach (Database::fetchAll('SELECT * FROM invoice_items WHERE invoice_id = :iid', ['iid' => $iid]) as $it) {
                            Database::execute('INSERT INTO invoice_items (invoice_id, client_id, rel_type, rel_id, description, amount, taxed) VALUES (:iid, :cid, :rt, :rid, :d, :a, :tx)', ['iid' => $nid, 'cid' => $clientId, 'rt' => $it['rel_type'], 'rid' => $it['rel_id'], 'd' => $it['description'], 'a' => $it['amount'], 'tx' => $it['taxed']]);
                        }
                    }
                }
            }
            if (!empty($ids)) {
                flash('success', 'Updated ' . count($ids) . ' invoice(s).');
            }
            redirect(admin_url("clients/{$clientId}?tab=invoices"));
        } elseif ($action === 'delete_email_log') {
            $eid = (int) ($_POST['email_id'] ?? 0);
            Database::execute('DELETE FROM email_logs WHERE id = :id AND client_id = :cid', ['id' => $eid, 'cid' => $clientId]);
            flash('success', 'Email log deleted.');
            redirect(admin_url("clients/{$clientId}?tab=emails"));
        } elseif ($action === 'resend_email_log') {
            $eid = (int) ($_POST['email_id'] ?? 0);
            $em = Database::fetchOne('SELECT to_email, subject FROM email_logs WHERE id = :id AND client_id = :cid LIMIT 1', ['id' => $eid, 'cid' => $clientId]);
            if ($em && MailerService::send($clientId, (string) $em['to_email'], (string) $em['subject'], '<p>Resent notification: <strong>' . e($em['subject']) . '</strong></p><p>Please check your <a href="' . e(app_url('client')) . '">Client Area</a> for full details.</p>')) {
                flash('success', 'Email resent.');
            } else {
                flash('error', 'Failed to resend email.');
            }
            redirect(admin_url("clients/{$clientId}?tab=emails"));
        } elseif ($action === 'convert_quote') {
            $qid = (int) ($_POST['quote_id'] ?? 0);
            $q = Database::fetchOne('SELECT * FROM quotes WHERE id = :id AND client_id = :cid LIMIT 1', ['id' => $qid, 'cid' => $clientId]);
            if ($q) {
                $iid = Database::transaction(static function () use ($clientId, $q, $qid): int {
                    Database::execute('INSERT INTO invoices (client_id, date_created, due_date, subtotal, total, payment_method, status) VALUES (:cid, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 7 DAY), :s, :t, "banktransfer", "Unpaid")', ['cid' => $clientId, 's' => $q['total'], 't' => $q['total']]);
                    $invId = (int) Database::lastInsertId();
                    $num = 'INV-' . str_pad((string) $invId, 5, '0', STR_PAD_LEFT);
                    Database::execute('UPDATE invoices SET invoice_num = :n WHERE id = :id', ['n' => $num, 'id' => $invId]);
                    Database::execute('INSERT INTO invoice_items (invoice_id, client_id, rel_type, rel_id, description, amount) VALUES (:iid, :cid, "Quote", :qid, :d, :a)', ['iid' => $invId, 'cid' => $clientId, 'qid' => $qid, 'd' => $q['subject'], 'a' => $q['total']]);
                    Database::execute("UPDATE quotes SET stage = 'Accepted' WHERE id = :id", ['id' => $qid]);
                    return $invId;
                });
                flash('success', "Converted Quote #{$qid} to Invoice #{$iid}.");
                redirect(admin_url("billing/invoices/{$iid}"));
            }
            redirect(admin_url("clients/{$clientId}?tab=quotes"));
        } elseif ($action === 'add_transaction') {
            $gw   = preg_replace('/[^a-z0-9_]/i', '', (string) ($_POST['gateway'] ?? 'banktransfer')) ?: 'banktransfer';
            $txId = trim((string) ($_POST['trans_id'] ?? '')) ?: ('TXN-' . strtoupper(bin2hex(random_bytes(4))));
            $desc = trim((string) ($_POST['description'] ?? 'Manual Transaction'));
            $in   = max(0.0, (float) ($_POST['amount_in'] ?? 0));
            $out  = max(0.0, (float) ($_POST['amount_out'] ?? 0));
            if ($in > 0 || $out > 0) {
                Database::execute(
                    'INSERT INTO transactions (client_id, gateway, trans_id, description, amount_in, amount_out, date) VALUES (:cid, :gw, :tid, :d, :in, :out, NOW())',
                    ['cid' => $clientId, 'gw' => $gw, 'tid' => $txId, 'd' => $desc, 'in' => $in, 'out' => $out]
                );
                flash('success', 'Transaction added.');
            }
            redirect(admin_url("clients/{$clientId}?tab=transactions"));
        } elseif ($action === 'delete_transaction') {
            $tid = (int) ($_POST['transaction_id'] ?? 0);
            Database::execute('DELETE FROM transactions WHERE id = :id AND client_id = :cid', ['id' => $tid, 'cid' => $clientId]);
            flash('success', 'Transaction deleted.');
            redirect(admin_url("clients/{$clientId}?tab=transactions"));
        }

        redirect(admin_url("clients/{$clientId}"));
    }
}
