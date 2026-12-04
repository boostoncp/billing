<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Cache;
use App\Core\Database;
use App\Core\Settings;
use PDO;

/**
 * 1-Click Read-Only WHMCS Database Migrator (Clients, Products, Services, Invoices).
 */
final class MigratorController
{
    public function index(): void
    {
        $admin = Auth::requireAdmin();
        view('admin/utilities/migrator', [
            'pageTitle'   => '1-Click WHMCS Migrator',
            'admin'       => $admin,
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'version'     => Settings::get('version', '1.0.0'),
            'cacheDriver' => Cache::driver(),
            'success'     => flash('success'),
            'error'       => flash('error'),
        ]);
    }

    public function run(): void
    {
        Auth::requireAdmin();
        $host = trim((string) ($_POST['host'] ?? '127.0.0.1'));
        $port = (int) ($_POST['port'] ?? 3306);
        $db   = trim((string) ($_POST['database'] ?? ''));
        $user = trim((string) ($_POST['username'] ?? ''));
        $pass = (string) ($_POST['password'] ?? '');

        if ($db === '' || $user === '') {
            flash('error', 'Source WHMCS database name and username are required.');
            redirect(admin_url('utilities/whmcs-migrator'));
        }

        try {
            $src = new PDO(
                sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $host, $port, $db),
                $user,
                $pass,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
            );

            $counts = ['clients' => 0, 'groups' => 0, 'products' => 0, 'services' => 0, 'invoices' => 0];
            $clientMap = [];
            $groupMap  = [];
            $prodMap   = [];

            // 1. Import Clients
            $srcClients = $src->query('SELECT id, firstname, lastname, companyname, email, address1, city, state, postcode, country, phonenumber, credit, status FROM tblclients ORDER BY id ASC LIMIT 2000')->fetchAll();
            foreach ($srcClients as $sc) {
                $existingId = Database::fetchColumn('SELECT id FROM clients WHERE email = :e LIMIT 1', ['e' => $sc['email']]);
                if ($existingId) {
                    $clientMap[(int) $sc['id']] = (int) $existingId;
                    continue;
                }
                $st = in_array($sc['status'], ['Active', 'Inactive', 'Closed'], true) ? $sc['status'] : 'Active';
                Database::execute(
                    'INSERT INTO clients (first_name, last_name, company_name, email, password_hash, address1, city, state, postcode, country, phone, credit, status)
                     VALUES (:fn, :ln, :co, :em, :pw, :a1, :ci, :st, :pc, :ct, :ph, :cr, :status)',
                    [
                        'fn' => (string) $sc['firstname'],
                        'ln' => (string) $sc['lastname'],
                        'co' => (string) $sc['companyname'],
                        'em' => (string) $sc['email'],
                        'pw' => Auth::hashPassword(bin2hex(random_bytes(8))),
                        'a1' => (string) $sc['address1'],
                        'ci' => (string) $sc['city'],
                        'st' => (string) $sc['state'],
                        'pc' => (string) $sc['postcode'],
                        'ct' => substr((string) ($sc['country'] ?: 'BD'), 0, 2),
                        'ph' => (string) $sc['phonenumber'],
                        'cr' => (float) $sc['credit'],
                        'status' => $st,
                    ]
                );
                $clientMap[(int) $sc['id']] = (int) Database::lastInsertId();
                $counts['clients']++;
            }

            // 2. Import Product Groups & Products
            $srcGroups = $src->query('SELECT id, name, headline FROM tblproductgroups ORDER BY id ASC')->fetchAll();
            foreach ($srcGroups as $sg) {
                $slug = strtolower(trim((string) preg_replace('/[^a-z0-9]+/i', '-', $sg['name']), '-')) ?: ('grp-' . $sg['id']);
                $ex = Database::fetchColumn('SELECT id FROM product_groups WHERE slug = :s LIMIT 1', ['s' => $slug]);
                if ($ex) {
                    $groupMap[(int) $sg['id']] = (int) $ex;
                } else {
                    Database::execute('INSERT INTO product_groups (name, slug, headline) VALUES (:n, :s, :h)', ['n' => $sg['name'], 's' => $slug, 'h' => (string) $sg['headline']]);
                    $groupMap[(int) $sg['id']] = (int) Database::lastInsertId();
                    $counts['groups']++;
                }
            }

            $srcProds = $src->query('SELECT id, gid, type, name, description, servertype FROM tblproducts ORDER BY id ASC')->fetchAll();
            foreach ($srcProds as $sp) {
                $gid = $groupMap[(int) $sp['gid']] ?? null;
                if (!$gid) {
                    continue;
                }
                $type = in_array($sp['type'], ['hostingaccount', 'reselleraccount', 'server', 'other'], true) ? $sp['type'] : 'hostingaccount';
                Database::execute(
                    'INSERT INTO products (group_id, type, name, description, server_module) VALUES (:gid, :t, :n, :d, :m)',
                    ['gid' => $gid, 't' => $type, 'n' => (string) $sp['name'], 'd' => (string) $sp['description'], 'm' => (string) ($sp['servertype'] ?: 'boostoncp')]
                );
                $pid = (int) Database::lastInsertId();
                Database::execute('INSERT INTO product_pricing (product_id, currency_id, monthly) VALUES (:pid, 1, 0.00)', ['pid' => $pid]);
                $prodMap[(int) $sp['id']] = $pid;
                $counts['products']++;
            }

            // 3. Import Services
            $srcSvc = $src->query('SELECT userid, packageid, domain, username, billingcycle, amount, nextduedate, domainstatus FROM tblhosting ORDER BY id ASC LIMIT 3000')->fetchAll();
            foreach ($srcSvc as $ss) {
                $cid = $clientMap[(int) $ss['userid']] ?? 0;
                $pid = $prodMap[(int) $ss['packageid']] ?? 0;
                if ($cid === 0 || $pid === 0) {
                    continue;
                }
                $st = in_array($ss['domainstatus'], ['Pending', 'Active', 'Suspended', 'Terminated', 'Cancelled', 'Fraud'], true) ? $ss['domainstatus'] : 'Pending';
                Database::execute(
                    'INSERT INTO hosting_services (client_id, product_id, domain, username, billing_cycle, amount, next_due_date, status)
                     VALUES (:cid, :pid, :dom, :u, :cyc, :amt, :due, :st)',
                    ['cid' => $cid, 'pid' => $pid, 'dom' => (string) $ss['domain'], 'u' => (string) $ss['username'], 'cyc' => (string) $ss['billingcycle'], 'amt' => (float) $ss['amount'], 'due' => $ss['nextduedate'] ?: null, 'st' => $st]
                );
                $counts['services']++;
            }

            // 4. Import Invoices
            $srcInv = $src->query('SELECT invoicenum, userid, date, duedate, subtotal, total, paymentmethod, status FROM tblinvoices ORDER BY id DESC LIMIT 3000')->fetchAll();
            foreach ($srcInv as $si) {
                $cid = $clientMap[(int) $si['userid']] ?? 0;
                if ($cid === 0) {
                    continue;
                }
                $st = in_array($si['status'], ['Draft', 'Unpaid', 'Paid', 'Overdue', 'Cancelled', 'Refunded', 'Collections'], true) ? $si['status'] : 'Unpaid';
                Database::execute(
                    'INSERT INTO invoices (invoice_num, client_id, date_created, due_date, subtotal, total, payment_method, status)
                     VALUES (:num, :cid, :dc, :dd, :sub, :tot, :pm, :st)',
                    ['num' => (string) $si['invoicenum'], 'cid' => $cid, 'dc' => $si['date'], 'dd' => $si['duedate'], 'sub' => (float) $si['subtotal'], 'tot' => (float) $si['total'], 'pm' => (string) $si['paymentmethod'], 'st' => $st]
                );
                $counts['invoices']++;
            }

            Cache::forget('admin:dashboard:stats');
            flash('success', sprintf(
                'Migration complete: %d clients, %d groups, %d products, %d services, %d invoices imported.',
                $counts['clients'],
                $counts['groups'],
                $counts['products'],
                $counts['services'],
                $counts['invoices']
            ));
        } catch (\Throwable $ex) {
            flash('error', 'Migration failed: ' . $ex->getMessage());
        }

        redirect(admin_url('utilities/whmcs-migrator'));
    }
}
