<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Cache;
use App\Core\Database;
use App\Core\HookEngine;
use App\Core\Settings;

final class ClientsController
{
    private const PROFILE_TABS = [
        'summary'   => 'Summary',
        'profile'   => 'Profile',
        'users'     => 'Users',
        'contacts'  => 'Contacts',
        'services'  => 'Products/Services',
        'domains'   => 'Domains',
        'billable'  => 'Billable Items',
        'invoices'  => 'Invoices',
        'quotes'    => 'Quotes',
        'transactions' => 'Transactions',
        'tickets'   => 'Tickets',
        'emails'    => 'Emails',
        'notes'     => 'Notes',
        'log'       => 'Log',
    ];

    public function index(): void
    {
        $admin = Auth::requireAdmin();
        $q = trim((string) ($_GET['q'] ?? ''));
        $status = trim((string) ($_GET['status'] ?? ''));
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 25;
        $offset = ($page - 1) * $perPage;

        $where = [];
        $params = [];
        if ($status !== '' && in_array($status, ['Active', 'Inactive', 'Closed'], true)) {
            $where[] = 'c.status = :status';
            $params['status'] = $status;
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

        $clients = Database::fetchAll(
            "SELECT c.*,
                    (SELECT COUNT(*) FROM hosting_services hs WHERE hs.client_id = c.id AND hs.status = 'Active') AS active_services
             FROM clients c
             {$whereSql}
             ORDER BY c.id DESC
             LIMIT {$perPage} OFFSET {$offset}",
            $params
        );

        view('admin/clients/index', [
            'pageTitle'   => 'Clients',
            'admin'       => $admin,
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'version'     => Settings::get('version', '1.0.0'),
            'cacheDriver' => Cache::driver(),
            'clients'     => $clients,
            'total'       => $total,
            'page'        => $page,
            'perPage'     => $perPage,
            'q'           => $q,
            'status'      => $status,
            'success'     => flash('success'),
            'error'       => flash('error'),
        ]);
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
        $phone       = trim((string) ($_POST['phone'] ?? ''));
        $address1    = trim((string) ($_POST['address1'] ?? ''));
        $address2    = trim((string) ($_POST['address2'] ?? ''));
        $city        = trim((string) ($_POST['city'] ?? ''));
        $state       = trim((string) ($_POST['state'] ?? ''));
        $postcode    = trim((string) ($_POST['postcode'] ?? ''));
        $country     = strtoupper(substr(trim((string) ($_POST['country'] ?? 'BD')), 0, 2));
        $currencyId  = max(1, (int) ($_POST['currency_id'] ?? 1));
        $status      = in_array($_POST['status'] ?? 'Active', ['Active', 'Inactive', 'Closed'], true) ? (string) $_POST['status'] : 'Active';

        if ($firstName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('error', 'First name and a valid email address are required.');
            redirect(admin_url('clients/add'));
        }

        $exists = Database::fetchColumn('SELECT id FROM clients WHERE email = :email LIMIT 1', ['email' => $email]);
        if ($exists) {
            flash('error', 'A client with this email address already exists.');
            redirect(admin_url('clients/add'));
        }

        if ($password === '') {
            $password = bin2hex(random_bytes(8));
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

        $client = Database::fetchOne('SELECT * FROM clients WHERE id = :id LIMIT 1', ['id' => $clientId]);
        if (!$client) {
            flash('error', 'Client not found.');
            redirect(admin_url('clients'));
        }

        $allClients = Database::fetchAll('SELECT id, first_name, last_name, company_name FROM clients ORDER BY id DESC LIMIT 100');
        $currencies = Database::fetchAll('SELECT id, code FROM currencies ORDER BY is_default DESC, id ASC');

        $summaryStats = [
            'paid_invoices'   => (int) Database::fetchColumn("SELECT COUNT(*) FROM invoices WHERE client_id = :cid AND status = 'Paid'", ['cid' => $clientId]),
            'unpaid_invoices' => (int) Database::fetchColumn("SELECT COUNT(*) FROM invoices WHERE client_id = :cid AND status IN ('Unpaid','Overdue')", ['cid' => $clientId]),
            'active_services' => (int) Database::fetchColumn("SELECT COUNT(*) FROM hosting_services WHERE client_id = :cid AND status = 'Active'", ['cid' => $clientId]),
            'open_tickets'    => (int) Database::fetchColumn("SELECT COUNT(*) FROM tickets WHERE client_id = :cid AND status != 'Closed'", ['cid' => $clientId]),
            'total_paid'      => (float) Database::fetchColumn('SELECT COALESCE(SUM(amount_in - amount_out), 0) FROM transactions WHERE client_id = :cid', ['cid' => $clientId]),
        ];

        $tabData = [];
        switch ($tab) {
            case 'contacts':
                $tabData['contacts'] = Database::fetchAll('SELECT * FROM client_contacts WHERE client_id = :cid ORDER BY id DESC', ['cid' => $clientId]);
                break;
            case 'services':
                $tabData['services'] = Database::fetchAll(
                    'SELECT hs.*, p.name AS product_name, s.name AS server_name
                     FROM hosting_services hs
                     LEFT JOIN products p ON p.id = hs.product_id
                     LEFT JOIN servers s ON s.id = hs.server_id
                     WHERE hs.client_id = :cid ORDER BY hs.id DESC',
                    ['cid' => $clientId]
                );
                break;
            case 'domains':
                $tabData['domains'] = Database::fetchAll('SELECT * FROM domains WHERE client_id = :cid ORDER BY id DESC', ['cid' => $clientId]);
                break;
            case 'invoices':
                $tabData['invoices'] = Database::fetchAll('SELECT * FROM invoices WHERE client_id = :cid ORDER BY id DESC', ['cid' => $clientId]);
                break;
            case 'transactions':
                $tabData['transactions'] = Database::fetchAll('SELECT * FROM transactions WHERE client_id = :cid ORDER BY id DESC', ['cid' => $clientId]);
                break;
            case 'tickets':
                $tabData['tickets'] = Database::fetchAll(
                    'SELECT t.*, td.name AS department_name
                     FROM tickets t
                     LEFT JOIN ticket_departments td ON td.id = t.department_id
                     WHERE t.client_id = :cid ORDER BY t.id DESC',
                    ['cid' => $clientId]
                );
                break;
            case 'emails':
                $tabData['emails'] = Database::fetchAll('SELECT * FROM email_logs WHERE client_id = :cid ORDER BY id DESC LIMIT 50', ['cid' => $clientId]);
                break;
            case 'log':
                $tabData['logs'] = Database::fetchAll('SELECT * FROM activity_logs WHERE client_id = :cid ORDER BY id DESC LIMIT 50', ['cid' => $clientId]);
                break;
            default:
                $tabData['recent_invoices'] = Database::fetchAll('SELECT * FROM invoices WHERE client_id = :cid ORDER BY id DESC LIMIT 5', ['cid' => $clientId]);
                $tabData['recent_services'] = Database::fetchAll(
                    'SELECT hs.*, p.name AS product_name FROM hosting_services hs LEFT JOIN products p ON p.id = hs.product_id WHERE hs.client_id = :cid ORDER BY hs.id DESC LIMIT 5',
                    ['cid' => $clientId]
                );
                break;
        }

        view('admin/clients/view', [
            'pageTitle'    => "Client Profile — {$client['first_name']} {$client['last_name']} (#{$clientId})",
            'admin'        => $admin,
            'companyName'  => Settings::get('company_name', 'Booston Billing'),
            'version'      => Settings::get('version', '1.0.0'),
            'cacheDriver'  => Cache::driver(),
            'client'       => $client,
            'allClients'   => $allClients,
            'currencies'   => $currencies,
            'tabs'         => self::PROFILE_TABS,
            'activeTab'    => $tab,
            'summaryStats' => $summaryStats,
            'tabData'      => $tabData,
            'success'      => flash('success'),
            'error'        => flash('error'),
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

        if ($firstName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('error', 'First name and valid email are required.');
            redirect(admin_url("clients/{$clientId}?tab=profile"));
        }

        Database::execute(
            'UPDATE clients SET first_name=:fn, last_name=:ln, company_name=:co, email=:em, phone=:ph, address1=:a1, address2=:a2, city=:ci, state=:st, postcode=:pc, country=:ct, status=:status, credit=:cr WHERE id=:id',
            [
                'fn' => $firstName, 'ln' => $lastName, 'co' => $companyName, 'em' => $email,
                'ph' => $phone, 'a1' => $address1, 'a2' => $address2, 'ci' => $city,
                'st' => $state, 'pc' => $postcode, 'ct' => $country ?: 'BD',
                'status' => $status, 'cr' => $credit, 'id' => $clientId,
            ]
        );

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

        Database::execute('UPDATE clients SET notes = :n WHERE id = :id', ['n' => $notes, 'id' => $clientId]);
        Database::execute(
            'INSERT INTO activity_logs (admin_id, client_id, description, ip_address, created_at) VALUES (:aid, :cid, :desc, :ip, NOW())',
            ['aid' => $admin['id'], 'cid' => $clientId, 'desc' => "Updated notes for Client #{$clientId}", 'ip' => client_ip()]
        );

        flash('success', 'Client notes saved.');
        redirect(admin_url("clients/{$clientId}?tab=notes"));
    }

    public function addContact(array $params): void
    {
        $admin = Auth::requireAdmin();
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
}
