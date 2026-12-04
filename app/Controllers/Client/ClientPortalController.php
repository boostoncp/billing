<?php
declare(strict_types=1);

namespace App\Controllers\Client;

use App\Core\Auth;
use App\Core\Cache;
use App\Core\Database;
use App\Core\Settings;

final class ClientPortalController
{
    public function home(): void
    {
        if (Auth::checkClient()) {
            redirect(app_url('client'));
        }
        $groups = Database::fetchAll('SELECT * FROM product_groups WHERE hidden = 0 ORDER BY sort_order ASC, id ASC LIMIT 6');
        $announcements = Database::fetchAll('SELECT * FROM announcements WHERE published = 1 ORDER BY id DESC LIMIT 3');
        view('client/home', [
            'pageTitle'     => 'Welcome',
            'companyName'   => Settings::get('company_name', 'Booston Billing'),
            'groups'        => $groups,
            'announcements' => $announcements,
        ]);
    }

    public function dashboard(): void
    {
        $c = Auth::requireClient();
        $cid = (int) $c['id'];
        $stats = [
            'services' => (int) Database::fetchColumn("SELECT COUNT(*) FROM hosting_services WHERE client_id = :id AND status = 'Active'", ['id' => $cid]),
            'domains'  => (int) Database::fetchColumn("SELECT COUNT(*) FROM domains WHERE client_id = :id AND status = 'Active'", ['id' => $cid]),
            'invoices' => (int) Database::fetchColumn("SELECT COUNT(*) FROM invoices WHERE client_id = :id AND status IN ('Unpaid','Overdue')", ['id' => $cid]),
            'tickets'  => (int) Database::fetchColumn("SELECT COUNT(*) FROM tickets WHERE client_id = :id AND status != 'Closed'", ['id' => $cid]),
        ];
        $recentServices = Database::fetchAll(
            'SELECT hs.*, p.name AS product_name FROM hosting_services hs LEFT JOIN products p ON p.id = hs.product_id WHERE hs.client_id = :id ORDER BY hs.id DESC LIMIT 5',
            ['id' => $cid]
        );
        $recentInvoices = Database::fetchAll('SELECT * FROM invoices WHERE client_id = :id ORDER BY id DESC LIMIT 5', ['id' => $cid]);
        $announcements  = Database::fetchAll('SELECT * FROM announcements WHERE published = 1 ORDER BY id DESC LIMIT 3');

        view('client/dashboard', [
            'pageTitle'      => 'Client Area',
            'companyName'    => Settings::get('company_name', 'Booston Billing'),
            'client'         => $c,
            'stats'          => $stats,
            'recentServices' => $recentServices,
            'recentInvoices' => $recentInvoices,
            'announcements'  => $announcements,
        ]);
    }

    public function services(): void
    {
        $c = Auth::requireClient();
        $services = Database::fetchAll(
            'SELECT hs.*, p.name AS product_name FROM hosting_services hs LEFT JOIN products p ON p.id = hs.product_id WHERE hs.client_id = :id ORDER BY hs.id DESC',
            ['id' => (int) $c['id']]
        );
        view('client/services', [
            'pageTitle'   => 'My Services',
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'services'    => $services,
            'success'     => flash('success'),
        ]);
    }

    public function showService(array $params): void
    {
        $c = Auth::requireClient();
        $id = (int) ($params['id'] ?? 0);
        $service = Database::fetchOne(
            'SELECT hs.*, p.name AS product_name, s.hostname, s.nameserver1, s.nameserver2
             FROM hosting_services hs
             LEFT JOIN products p ON p.id = hs.product_id
             LEFT JOIN servers s ON s.id = hs.server_id
             WHERE hs.id = :id AND hs.client_id = :cid LIMIT 1',
            ['id' => $id, 'cid' => (int) $c['id']]
        );
        if (!$service) {
            redirect(app_url('client/services'));
        }
        view('client/service_view', [
            'pageTitle'   => $service['product_name'] ?? 'Service Details',
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'service'     => $service,
            'success'     => flash('success'),
        ]);
    }

    public function requestCancellation(array $params): void
    {
        $c = Auth::requireClient();
        $id = (int) ($params['id'] ?? 0);
        $service = Database::fetchOne('SELECT id FROM hosting_services WHERE id = :id AND client_id = :cid LIMIT 1', ['id' => $id, 'cid' => (int) $c['id']]);
        if ($service) {
            $type = ($_POST['type'] ?? '') === 'Immediate' ? 'Immediate' : 'End of Billing Period';
            Database::execute(
                'INSERT INTO cancellation_requests (client_id, service_id, type, reason) VALUES (:cid, :sid, :t, :r)',
                ['cid' => (int) $c['id'], 'sid' => $id, 't' => $type, 'r' => trim((string) ($_POST['reason'] ?? ''))]
            );
            flash('success', 'Cancellation request submitted.');
        }
        redirect(app_url("client/services/{$id}"));
    }

    public function domains(): void
    {
        $c = Auth::requireClient();
        $domains = Database::fetchAll('SELECT * FROM domains WHERE client_id = :id ORDER BY id DESC', ['id' => (int) $c['id']]);
        view('client/domains', [
            'pageTitle'   => 'My Domains',
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'domains'     => $domains,
        ]);
    }

    public function invoices(): void
    {
        $c = Auth::requireClient();
        $invoices = Database::fetchAll('SELECT * FROM invoices WHERE client_id = :id ORDER BY id DESC', ['id' => (int) $c['id']]);
        view('client/invoices', [
            'pageTitle'   => 'My Invoices',
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'invoices'    => $invoices,
        ]);
    }

    public function showInvoice(array $params): void
    {
        $c = Auth::requireClient();
        $id = (int) ($params['id'] ?? 0);
        $invoice = Database::fetchOne('SELECT * FROM invoices WHERE id = :id AND client_id = :cid LIMIT 1', ['id' => $id, 'cid' => (int) $c['id']]);
        if (!$invoice) {
            redirect(app_url('client/invoices'));
        }
        $items = Database::fetchAll('SELECT * FROM invoice_items WHERE invoice_id = :id ORDER BY id ASC', ['id' => $id]);
        $activeGateways = Database::fetchAll("SELECT module_name FROM module_configs WHERE module_type = 'gateway' AND setting_key = 'active' AND setting_value = '1'");
        if (empty($activeGateways)) {
            $activeGateways = [['module_name' => 'banktransfer'], ['module_name' => 'bkash'], ['module_name' => 'nagad'], ['module_name' => 'sslcommerz'], ['module_name' => 'stripe']];
        }

        view('client/invoice_view', [
            'pageTitle'   => 'Invoice #' . ($invoice['invoice_num'] ?: $id),
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'invoice'     => $invoice,
            'items'       => $items,
            'gateways'    => $activeGateways,
            'success'     => flash('success'),
        ]);
    }

    public function tickets(): void
    {
        $c = Auth::requireClient();
        $tickets = Database::fetchAll(
            'SELECT t.*, td.name AS dept_name FROM tickets t LEFT JOIN ticket_departments td ON td.id = t.department_id WHERE t.client_id = :id ORDER BY t.last_reply_at DESC',
            ['id' => (int) $c['id']]
        );
        view('client/tickets', [
            'pageTitle'   => 'Support Tickets',
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'tickets'     => $tickets,
            'success'     => flash('success'),
        ]);
    }

    public function showOpenTicket(): void
    {
        Auth::requireClient();
        $depts = Database::fetchAll('SELECT id, name FROM ticket_departments WHERE hidden = 0 ORDER BY sort_order ASC, id ASC');
        view('client/ticket_open', [
            'pageTitle'   => 'Open Support Ticket',
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'depts'       => $depts,
            'error'       => flash('error'),
        ]);
    }

    public function storeTicket(): void
    {
        $c = Auth::requireClient();
        $deptId   = max(1, (int) ($_POST['department_id'] ?? 1));
        $subject  = trim((string) ($_POST['subject'] ?? ''));
        $priority = in_array($_POST['priority'] ?? 'Medium', ['Low', 'Medium', 'High'], true) ? (string) $_POST['priority'] : 'Medium';
        $message  = trim((string) ($_POST['message'] ?? ''));

        if ($subject === '' || $message === '') {
            flash('error', 'Subject and message are required.');
            redirect(app_url('client/tickets/open'));
        }

        $tid = strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
        $ticketId = Database::transaction(static function () use ($tid, $deptId, $c, $subject, $priority, $message): int {
            Database::execute(
                'INSERT INTO tickets (tid, department_id, client_id, name, email, subject, priority, status, last_reply_at)
                 VALUES (:tid, :did, :cid, :name, :email, :sub, :pri, "Open", NOW())',
                ['tid' => $tid, 'did' => $deptId, 'cid' => (int) $c['id'], 'name' => $c['first_name'] . ' ' . $c['last_name'], 'email' => $c['email'], 'sub' => $subject, 'pri' => $priority]
            );
            $id = (int) Database::lastInsertId();
            Database::execute('INSERT INTO ticket_replies (ticket_id, client_id, message) VALUES (:tid, :cid, :msg)', ['tid' => $id, 'cid' => (int) $c['id'], 'msg' => $message]);
            return $id;
        });

        Cache::forget('admin:dashboard:stats');
        flash('success', "Ticket #{$tid} opened.");
        redirect(app_url("client/tickets/{$ticketId}"));
    }

    public function showTicket(array $params): void
    {
        $c = Auth::requireClient();
        $id = (int) ($params['id'] ?? 0);
        $ticket = Database::fetchOne(
            'SELECT t.*, td.name AS dept_name FROM tickets t LEFT JOIN ticket_departments td ON td.id = t.department_id WHERE t.id = :id AND t.client_id = :cid LIMIT 1',
            ['id' => $id, 'cid' => (int) $c['id']]
        );
        if (!$ticket) {
            redirect(app_url('client/tickets'));
        }
        $replies = Database::fetchAll(
            'SELECT tr.*, a.username AS admin_user FROM ticket_replies tr LEFT JOIN admins a ON a.id = tr.admin_id WHERE tr.ticket_id = :id ORDER BY tr.id ASC',
            ['id' => $id]
        );
        view('client/ticket_view', [
            'pageTitle'   => "Ticket #{$ticket['tid']}",
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'ticket'      => $ticket,
            'replies'     => $replies,
            'success'     => flash('success'),
        ]);
    }

    public function replyTicket(array $params): void
    {
        $c = Auth::requireClient();
        $id = (int) ($params['id'] ?? 0);
        $ticket = Database::fetchOne('SELECT id FROM tickets WHERE id = :id AND client_id = :cid LIMIT 1', ['id' => $id, 'cid' => (int) $c['id']]);
        if (!$ticket) {
            redirect(app_url('client/tickets'));
        }
        $msg = trim((string) ($_POST['message'] ?? ''));
        if ($msg !== '') {
            Database::execute('INSERT INTO ticket_replies (ticket_id, client_id, message) VALUES (:tid, :cid, :msg)', ['tid' => $id, 'cid' => (int) $c['id'], 'msg' => $msg]);
            Database::execute('UPDATE tickets SET status = "Customer-Reply", last_reply_at = NOW() WHERE id = :id', ['id' => $id]);
            Cache::forget('admin:dashboard:stats');
            flash('success', 'Reply sent.');
        }
        redirect(app_url("client/tickets/{$id}"));
    }

    public function profile(): void
    {
        $c = Auth::requireClient();
        $client = Database::fetchOne('SELECT * FROM clients WHERE id = :id LIMIT 1', ['id' => (int) $c['id']]);
        view('client/profile', [
            'pageTitle'   => 'Edit Account Details',
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'client'      => $client,
            'success'     => flash('success'),
        ]);
    }

    public function updateProfile(): void
    {
        $c = Auth::requireClient();
        $cid = (int) $c['id'];
        Database::execute(
            'UPDATE clients SET first_name = :fn, last_name = :ln, company_name = :co, phone = :ph, address1 = :a1, city = :ci, postcode = :pc WHERE id = :id',
            [
                'fn' => trim((string) ($_POST['first_name'] ?? '')),
                'ln' => trim((string) ($_POST['last_name'] ?? '')),
                'co' => trim((string) ($_POST['company_name'] ?? '')),
                'ph' => trim((string) ($_POST['phone'] ?? '')),
                'a1' => trim((string) ($_POST['address1'] ?? '')),
                'ci' => trim((string) ($_POST['city'] ?? '')),
                'pc' => trim((string) ($_POST['postcode'] ?? '')),
                'id' => $cid,
            ]
        );
        flash('success', 'Profile updated.');
        redirect(app_url('client/profile'));
    }

    public function announcements(): void
    {
        $items = Database::fetchAll('SELECT * FROM announcements WHERE published = 1 ORDER BY id DESC LIMIT 20');
        view('client/public_info', ['pageTitle' => 'Announcements', 'companyName' => Settings::get('company_name', 'Booston Billing'), 'mode' => 'announcements', 'items' => $items]);
    }

    public function knowledgebase(): void
    {
        $items = Database::fetchAll('SELECT ka.*, kc.name AS cat_name FROM knowledgebase_articles ka LEFT JOIN knowledgebase_categories kc ON kc.id = ka.category_id ORDER BY ka.id DESC LIMIT 50');
        view('client/public_info', ['pageTitle' => 'Knowledgebase', 'companyName' => Settings::get('company_name', 'Booston Billing'), 'mode' => 'kb', 'items' => $items]);
    }

    public function networkIssues(): void
    {
        $items = Database::fetchAll('SELECT * FROM network_issues ORDER BY id DESC LIMIT 20');
        view('client/public_info', ['pageTitle' => 'Network Status', 'companyName' => Settings::get('company_name', 'Booston Billing'), 'mode' => 'network', 'items' => $items]);
    }
}
