<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Cache;
use App\Core\Database;
use App\Core\Settings;

final class SearchController
{
    public function index(): void
    {
        $admin = Auth::requireAdmin();
        $q = trim((string) ($_GET['q'] ?? ''));
        $category = (string) ($_GET['category'] ?? 'all');

        $results = [
            'clients'  => [],
            'orders'   => [],
            'services' => [],
            'invoices' => [],
        ];

        if ($q !== '') {
            $like = '%' . $q . '%';
            if ($category === 'all' || $category === 'clients') {
                $results['clients'] = Database::fetchAll(
                    'SELECT id, first_name, last_name, company_name, email, status FROM clients
                     WHERE first_name LIKE :q1 OR last_name LIKE :q2 OR company_name LIKE :q3 OR email LIKE :q4 OR id = :id
                     ORDER BY id DESC LIMIT 20',
                    ['q1' => $like, 'q2' => $like, 'q3' => $like, 'q4' => $like, 'id' => (int) $q]
                );
            }
            if ($category === 'all' || $category === 'orders') {
                $results['orders'] = Database::fetchAll(
                    'SELECT id, order_num, client_id, amount, status FROM orders WHERE order_num LIKE :q OR id = :id ORDER BY id DESC LIMIT 20',
                    ['q' => $like, 'id' => (int) $q]
                );
            }
            if ($category === 'all' || $category === 'services') {
                $results['services'] = Database::fetchAll(
                    'SELECT id, client_id, domain, username, status FROM hosting_services WHERE domain LIKE :q1 OR username LIKE :q2 OR id = :id ORDER BY id DESC LIMIT 20',
                    ['q1' => $like, 'q2' => $like, 'id' => (int) $q]
                );
            }
            if ($category === 'all' || $category === 'invoices') {
                $results['invoices'] = Database::fetchAll(
                    'SELECT id, invoice_num, client_id, total, status FROM invoices WHERE invoice_num LIKE :q OR id = :id ORDER BY id DESC LIMIT 20',
                    ['q' => $like, 'id' => (int) $q]
                );
            }
        }

        view('admin/search/index', [
            'pageTitle'   => 'Search Results',
            'admin'       => $admin,
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'version'     => Settings::get('version', '1.0.0'),
            'cacheDriver' => Cache::driver(),
            'q'           => $q,
            'category'    => $category,
            'results'     => $results,
        ]);
    }
}
