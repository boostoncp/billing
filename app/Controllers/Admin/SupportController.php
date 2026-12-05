<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Cache;
use App\Core\Database;
use App\Core\Settings;
use App\Services\MailerService;

final class SupportController
{
    public function overview(): void
    {
        $admin = Auth::requireAdmin();
        $counts = [
            'open'           => (int) Database::fetchColumn("SELECT COUNT(*) FROM tickets WHERE status = 'Open'"),
            'customer_reply' => (int) Database::fetchColumn("SELECT COUNT(*) FROM tickets WHERE status = 'Customer-Reply'"),
            'answered'       => (int) Database::fetchColumn("SELECT COUNT(*) FROM tickets WHERE status = 'Answered'"),
            'closed'         => (int) Database::fetchColumn("SELECT COUNT(*) FROM tickets WHERE status = 'Closed'"),
        ];
        $recentTickets = Database::fetchAll(
            'SELECT t.*, td.name AS dept_name FROM tickets t LEFT JOIN ticket_departments td ON td.id = t.department_id ORDER BY t.last_reply_at DESC LIMIT 10'
        );

        view('admin/support/overview', [
            'pageTitle'     => 'Support Overview',
            'admin'         => $admin,
            'companyName'   => Settings::get('company_name', 'Booston Billing'),
            'version'       => Settings::get('version', '1.0.0'),
            'cacheDriver'   => Cache::driver(),
            'counts'        => $counts,
            'recentTickets' => $recentTickets,
        ]);
    }

    public function tickets(): void
    {
        $admin = Auth::requireAdmin();
        $status = trim((string) ($_GET['status'] ?? ''));

        $whereSql = '';
        $params = [];
        if ($status !== '' && in_array($status, ['Open', 'Answered', 'Customer-Reply', 'On Hold', 'In Progress', 'Closed'], true)) {
            $whereSql = 'WHERE t.status = :st';
            $params['st'] = $status;
        }

        $tickets = Database::fetchAll(
            "SELECT t.*, td.name AS dept_name, c.first_name, c.last_name
             FROM tickets t
             LEFT JOIN ticket_departments td ON td.id = t.department_id
             LEFT JOIN clients c ON c.id = t.client_id
             {$whereSql}
             ORDER BY t.last_reply_at DESC LIMIT 100",
            $params
        );

        view('admin/support/tickets', [
            'pageTitle'   => 'Support Tickets',
            'admin'       => $admin,
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'version'     => Settings::get('version', '1.0.0'),
            'cacheDriver' => Cache::driver(),
            'tickets'     => $tickets,
            'status'      => $status,
            'success'     => flash('success'),
            'error'       => flash('error'),
        ]);
    }

    public function bulkTickets(): void
    {
        Auth::requireAdmin();
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['ticket_ids'] ?? [])))));
        $act = (string) ($_POST['bulk_action'] ?? '');
        if (empty($ids)) {
            flash('error', 'Select at least one ticket.');
            redirect(admin_url('support/tickets'));
        }
        $inSql = implode(',', $ids);
        if ($act === 'close') {
            Database::execute("UPDATE tickets SET status = 'Closed' WHERE id IN ({$inSql})");
        } elseif ($act === 'answered') {
            Database::execute("UPDATE tickets SET status = 'Answered' WHERE id IN ({$inSql})");
        } elseif ($act === 'on_hold') {
            Database::execute("UPDATE tickets SET status = 'On Hold' WHERE id IN ({$inSql})");
        } elseif ($act === 'high_priority') {
            Database::execute("UPDATE tickets SET priority = 'High' WHERE id IN ({$inSql})");
        } elseif ($act === 'delete') {
            if (($_POST['_danger_verified'] ?? '') !== '1') {
                flash('error', 'Security verification required before deleting tickets.');
                redirect(admin_url('support/tickets'));
            }
            Database::execute("DELETE FROM ticket_replies WHERE ticket_id IN ({$inSql})");
            Database::execute("DELETE FROM tickets WHERE id IN ({$inSql})");
        }
        Cache::forget('admin:dashboard:stats');
        flash('success', 'Applied bulk action to ' . count($ids) . ' ticket(s).');
        redirect(admin_url('support/tickets'));
    }
            'tickets'     => $tickets,
            'status'      => $status,
            'success'     => flash('success'),
            'error'       => flash('error'),
        ]);
    }

    public function showOpen(): void
    {
        $admin = Auth::requireAdmin();
        $clients    = Database::fetchAll('SELECT id, first_name, last_name, email FROM clients ORDER BY id DESC LIMIT 200');
        $depts      = Database::fetchAll('SELECT id, name FROM ticket_departments ORDER BY sort_order ASC, id ASC');
        $predefined = Database::fetchAll('SELECT id, title, reply FROM predefined_replies ORDER BY id DESC');
        $kbArticles = Database::fetchAll('SELECT id, title FROM knowledgebase_articles ORDER BY id DESC LIMIT 50');

        view('admin/support/open', [
            'pageTitle'   => 'Open New Ticket',
            'admin'       => $admin,
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'version'     => Settings::get('version', '1.0.0'),
            'cacheDriver' => Cache::driver(),
            'clients'     => $clients,
            'depts'       => $depts,
            'predefined'  => $predefined,
            'kbArticles'  => $kbArticles,
            'error'       => flash('error'),
        ]);
    }

    public function storeTicket(): void
    {
        $admin = Auth::requireAdmin();
        $clientId = (int) ($_POST['client_id'] ?? 0);
        $deptId   = max(1, (int) ($_POST['department_id'] ?? 1));
        $subject  = trim((string) ($_POST['subject'] ?? ''));
        $priority = in_array($_POST['priority'] ?? 'Medium', ['Low', 'Medium', 'High'], true) ? (string) $_POST['priority'] : 'Medium';
        $message  = trim((string) ($_POST['message'] ?? ''));

        if ($subject === '' || $message === '') {
            flash('error', 'Subject and message are required.');
            redirect(admin_url('support/tickets/open'));
        }

        $client = $clientId > 0 ? Database::fetchOne('SELECT id, first_name, last_name, email FROM clients WHERE id = :id LIMIT 1', ['id' => $clientId]) : null;
        $tid = strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));

        $ticketId = Database::transaction(static function () use ($tid, $deptId, $client, $admin, $subject, $priority, $message): int {
            Database::execute(
                'INSERT INTO tickets (tid, department_id, client_id, admin_id, name, email, subject, priority, status, last_reply_at)
                 VALUES (:tid, :did, :cid, :aid, :name, :email, :sub, :pri, "Answered", NOW())',
                [
                    'tid'   => $tid,
                    'did'   => $deptId,
                    'cid'   => $client ? (int) $client['id'] : null,
                    'aid'   => (int) $admin['id'],
                    'name'  => $client ? ($client['first_name'] . ' ' . $client['last_name']) : ($admin['first_name'] ?? 'Admin'),
                    'email' => $client['email'] ?? ($admin['email'] ?? ''),
                    'sub'   => $subject,
                    'pri'   => $priority,
                ]
            );
            $id = (int) Database::lastInsertId();
            Database::execute(
                'INSERT INTO ticket_replies (ticket_id, admin_id, message) VALUES (:tid, :aid, :msg)',
                ['tid' => $id, 'aid' => (int) $admin['id'], 'msg' => $message]
            );
            return $id;
        });

        if ($client && !empty($client['email'])) {
            MailerService::sendTemplate('Support Ticket Opened by Admin', (int) $client['id'], [
                'tid'        => $tid,
                'subject'    => $subject,
                'message'    => $message,
                'ticket_url' => app_url("client/tickets/{$ticketId}"),
            ]);
        }

        Cache::forget('admin:dashboard:stats');
        flash('success', "Ticket #{$tid} opened.");
        redirect(admin_url("support/tickets/{$ticketId}"));
    }

    public function showTicket(array $params): void
    {
        $admin = Auth::requireAdmin();
        $id = (int) ($params['id'] ?? 0);

        $ticket = Database::fetchOne(
            'SELECT t.*, td.name AS dept_name FROM tickets t LEFT JOIN ticket_departments td ON td.id = t.department_id WHERE t.id = :id LIMIT 1',
            ['id' => $id]
        );
        if (!$ticket) {
            flash('error', 'Ticket not found.');
            redirect(admin_url('support/tickets'));
        }

        $replies = Database::fetchAll(
            'SELECT tr.*, a.username AS admin_user, c.first_name AS client_first, c.last_name AS client_last
             FROM ticket_replies tr
             LEFT JOIN admins a ON a.id = tr.admin_id
             LEFT JOIN clients c ON c.id = tr.client_id
             WHERE tr.ticket_id = :id ORDER BY tr.id ASC',
            ['id' => $id]
        );
        $predefined = Database::fetchAll('SELECT id, title, reply FROM predefined_replies ORDER BY id DESC');
        $kbArticles = Database::fetchAll('SELECT id, title FROM knowledgebase_articles ORDER BY id DESC LIMIT 50');
        $notes      = Database::fetchAll(
            'SELECT tn.*, a.username AS admin_user FROM ticket_notes tn LEFT JOIN admins a ON a.id = tn.admin_id WHERE tn.ticket_id = :id ORDER BY tn.id DESC',
            ['id' => $id]
        );
        $depts      = Database::fetchAll('SELECT id, name FROM ticket_departments ORDER BY sort_order ASC, id ASC');

        view('admin/support/ticket_view', [
            'pageTitle'   => "Ticket #{$ticket['tid']}",
            'admin'       => $admin,
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'version'     => Settings::get('version', '1.0.0'),
            'cacheDriver' => Cache::driver(),
            'ticket'      => $ticket,
            'replies'     => $replies,
            'notes'       => $notes,
            'depts'       => $depts,
            'predefined'  => $predefined,
            'kbArticles'  => $kbArticles,
            'success'     => flash('success'),
            'error'       => flash('error'),
        ]);
    }

    public function addNote(array $params): void
    {
        $admin = Auth::requireAdmin();
        $id = (int) ($params['id'] ?? 0);
        $msg = trim((string) ($_POST['note_message'] ?? ''));
        if ($msg !== '') {
            Database::execute(
                'INSERT INTO ticket_notes (ticket_id, admin_id, message) VALUES (:tid, :aid, :msg)',
                ['tid' => $id, 'aid' => (int) $admin['id'], 'msg' => $msg]
            );
            flash('success', 'Internal ticket note added.');
        }
        redirect(admin_url("support/tickets/{$id}"));
    }

    public function updateOptions(array $params): void
    {
        Auth::requireAdmin();
        $id = (int) ($params['id'] ?? 0);
        $deptId   = max(1, (int) ($_POST['department_id'] ?? 1));
        $priority = in_array($_POST['priority'] ?? 'Medium', ['Low', 'Medium', 'High'], true) ? (string) $_POST['priority'] : 'Medium';
        $status   = in_array($_POST['status'] ?? 'Open', ['Open', 'Answered', 'Customer-Reply', 'On Hold', 'In Progress', 'Closed'], true) ? (string) $_POST['status'] : 'Open';
        $subject  = trim((string) ($_POST['subject'] ?? ''));

        if ($subject !== '') {
            Database::execute(
                'UPDATE tickets SET department_id = :d, priority = :p, status = :s, subject = :sub WHERE id = :id',
                ['d' => $deptId, 'p' => $priority, 's' => $status, 'sub' => $subject, 'id' => $id]
            );
            Cache::forget('admin:dashboard:stats');
            flash('success', 'Ticket options updated.');
        }
        redirect(admin_url("support/tickets/{$id}"));
    }

    public function kb(): void
    {
        $admin = Auth::requireAdmin();
        $categories = Database::fetchAll('SELECT * FROM knowledgebase_categories ORDER BY id ASC');
        $articles   = Database::fetchAll(
            'SELECT ka.*, kc.name AS category_name FROM knowledgebase_articles ka LEFT JOIN knowledgebase_categories kc ON kc.id = ka.category_id ORDER BY ka.id DESC'
        );
        view('admin/support/kb', [
            'pageTitle'   => 'Knowledgebase',
            'admin'       => $admin,
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'version'     => Settings::get('version', '1.0.0'),
            'cacheDriver' => Cache::driver(),
            'categories'  => $categories,
            'articles'    => $articles,
            'success'     => flash('success'),
        ]);
    }

    public function storeKbCategory(): void
    {
        Auth::requireAdmin();
        $name = trim((string) ($_POST['name'] ?? ''));
        if ($name !== '') {
            Database::execute(
                'INSERT INTO knowledgebase_categories (name, description) VALUES (:n, :d)',
                ['n' => $name, 'd' => trim((string) ($_POST['description'] ?? ''))]
            );
            flash('success', 'Knowledgebase category added.');
        }
        redirect(admin_url('support/kb'));
    }

    public function storeKbArticle(): void
    {
        Auth::requireAdmin();
        $catId   = (int) ($_POST['category_id'] ?? 0);
        $title   = trim((string) ($_POST['title'] ?? ''));
        $article = trim((string) ($_POST['article'] ?? ''));
        if ($catId > 0 && $title !== '' && $article !== '') {
            Database::execute(
                'INSERT INTO knowledgebase_articles (category_id, title, article) VALUES (:c, :t, :a)',
                ['c' => $catId, 't' => $title, 'a' => $article]
            );
            flash('success', 'Knowledgebase article published.');
        }
        redirect(admin_url('support/kb'));
    }

    public function downloads(): void
    {
        $admin = Auth::requireAdmin();
        $items = Database::fetchAll('SELECT * FROM downloads ORDER BY id DESC');
        view('admin/support/downloads', [
            'pageTitle'   => 'Downloads',
            'admin'       => $admin,
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'version'     => Settings::get('version', '1.0.0'),
            'cacheDriver' => Cache::driver(),
            'items'       => $items,
            'success'     => flash('success'),
        ]);
    }

    public function storeDownload(): void
    {
        Auth::requireAdmin();
        $title = trim((string) ($_POST['title'] ?? ''));
        $url   = trim((string) ($_POST['file_url'] ?? ''));
        if ($title !== '' && $url !== '') {
            Database::execute(
                'INSERT INTO downloads (title, category, file_url, description) VALUES (:t, :c, :u, :d)',
                ['t' => $title, 'c' => trim((string) ($_POST['category'] ?? 'General')), 'u' => $url, 'd' => trim((string) ($_POST['description'] ?? ''))]
            );
            flash('success', 'Download item added.');
        }
        redirect(admin_url('support/downloads'));
    }

    public function replyTicket(array $params): void
    {
        $admin = Auth::requireAdmin();
        $id = (int) ($params['id'] ?? 0);
        $message = trim((string) ($_POST['message'] ?? ''));
        $status  = in_array($_POST['status'] ?? 'Answered', ['Open', 'Answered', 'Customer-Reply', 'On Hold', 'In Progress', 'Closed'], true)
            ? (string) $_POST['status'] : 'Answered';

        $ticket = Database::fetchOne('SELECT * FROM tickets WHERE id = :id LIMIT 1', ['id' => $id]);
        if (!$ticket) {
            redirect(admin_url('support/tickets'));
        }

        if ($message !== '') {
            Database::execute(
                'INSERT INTO ticket_replies (ticket_id, admin_id, message) VALUES (:tid, :aid, :msg)',
                ['tid' => $id, 'aid' => (int) $admin['id'], 'msg' => $message]
            );
            if (!empty($ticket['email'])) {
                $sent = false;
                if (!empty($ticket['client_id'])) {
                    $sent = MailerService::sendTemplate('Support Ticket Reply', (int) $ticket['client_id'], [
                        'tid'        => $ticket['tid'],
                        'subject'    => $ticket['subject'],
                        'message'    => $message,
                        'ticket_url' => app_url("client/tickets/{$id}"),
                    ], (string) $ticket['email']);
                }
                if (!$sent) {
                    MailerService::send($ticket['client_id'] ? (int) $ticket['client_id'] : null, (string) $ticket['email'], "[Ticket #{$ticket['tid']}] {$ticket['subject']}", nl2br(e($message)));
                }
            }
        }

        Database::execute('UPDATE tickets SET status = :st, last_reply_at = NOW() WHERE id = :id', ['st' => $status, 'id' => $id]);
        Cache::forget('admin:dashboard:stats');
        flash('success', 'Ticket updated.');
        redirect(admin_url("support/tickets/{$id}"));
    }

    public function predefinedReplies(): void
    {
        $admin = Auth::requireAdmin();
        $items = Database::fetchAll('SELECT * FROM predefined_replies ORDER BY id DESC');
        view('admin/support/predefined', [
            'pageTitle'   => 'Predefined Replies',
            'admin'       => $admin,
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'version'     => Settings::get('version', '1.0.0'),
            'cacheDriver' => Cache::driver(),
            'items'       => $items,
            'success'     => flash('success'),
        ]);
    }

    public function storePredefinedReply(): void
    {
        Auth::requireAdmin();
        $title = trim((string) ($_POST['title'] ?? ''));
        $reply = trim((string) ($_POST['reply'] ?? ''));
        if ($title !== '' && $reply !== '') {
            Database::execute('INSERT INTO predefined_replies (title, reply) VALUES (:t, :r)', ['t' => $title, 'r' => $reply]);
            flash('success', 'Predefined reply saved.');
        }
        redirect(admin_url('support/predefined-replies'));
    }

    public function announcements(): void
    {
        $admin = Auth::requireAdmin();
        $items = Database::fetchAll('SELECT * FROM announcements ORDER BY id DESC');
        view('admin/support/announcements', [
            'pageTitle'   => 'Announcements',
            'admin'       => $admin,
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'version'     => Settings::get('version', '1.0.0'),
            'cacheDriver' => Cache::driver(),
            'items'       => $items,
            'success'     => flash('success'),
        ]);
    }

    public function storeAnnouncement(): void
    {
        Auth::requireAdmin();
        $title = trim((string) ($_POST['title'] ?? ''));
        $body  = trim((string) ($_POST['body'] ?? ''));
        if ($title !== '' && $body !== '') {
            Database::execute('INSERT INTO announcements (title, body, published) VALUES (:t, :b, 1)', ['t' => $title, 'b' => $body]);
            flash('success', 'Announcement published.');
        }
        redirect(admin_url('support/announcements'));
    }

    public function networkIssues(): void
    {
        $admin = Auth::requireAdmin();
        $items = Database::fetchAll('SELECT * FROM network_issues ORDER BY id DESC');
        view('admin/support/network_issues', [
            'pageTitle'   => 'Network Issues',
            'admin'       => $admin,
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'version'     => Settings::get('version', '1.0.0'),
            'cacheDriver' => Cache::driver(),
            'items'       => $items,
            'success'     => flash('success'),
        ]);
    }

    public function storeNetworkIssue(): void
    {
        Auth::requireAdmin();
        $title    = trim((string) ($_POST['title'] ?? ''));
        $desc     = trim((string) ($_POST['description'] ?? ''));
        $priority = in_array($_POST['priority'] ?? 'Medium', ['Low', 'Medium', 'High', 'Critical'], true) ? (string) $_POST['priority'] : 'Medium';
        $status   = in_array($_POST['status'] ?? 'Investigating', ['Reported', 'Investigating', 'In Progress', 'Outage', 'Scheduled', 'Resolved'], true) ? (string) $_POST['status'] : 'Investigating';

        if ($title !== '' && $desc !== '') {
            Database::execute(
                'INSERT INTO network_issues (title, description, priority, status) VALUES (:t, :d, :p, :s)',
                ['t' => $title, 'd' => $desc, 'p' => $priority, 's' => $status]
            );
            flash('success', 'Network issue added.');
        }
        redirect(admin_url('support/network-issues'));
    }
}
