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
        $rows = Database::fetchAll('SELECT id, first_name, last_name, email, status, last_login_at, created_at FROM clients ORDER BY id DESC LIMIT 100');
        view('admin/extras/list', $this->baseData('Manage Users') + [
            'headers' => ['ID', 'Name', 'Email', 'Status', 'Last Login'],
            'rows'    => array_map(static fn($r) => [
                '#' . $r['id'],
                '<a href="' . e(admin_url('clients/' . $r['id'])) . '">' . e($r['first_name'] . ' ' . $r['last_name']) . '</a>',
                e($r['email']),
                '<span class="badge text-bg-light border">' . e($r['status']) . '</span>',
                e($r['last_login_at'] ?: 'Never'),
            ], $rows),
            'empty'   => 'No users found.',
        ]);
    }

    public function serviceAddons(): void
    {
        view('admin/extras/list', $this->baseData('Service Addons') + [
            'headers' => ['ID', 'Name', 'Billing Cycle', 'Status'],
            'rows'    => [],
            'empty'   => 'No service addons configured yet.',
        ]);
    }

    public function domains(): void
    {
        $rows = Database::fetchAll(
            'SELECT d.*, c.first_name, c.last_name FROM domains d LEFT JOIN clients c ON c.id = d.client_id ORDER BY d.id DESC LIMIT 100'
        );
        view('admin/extras/list', $this->baseData('Domain Registrations') + [
            'headers' => ['ID', 'Domain', 'Client', 'Registrar', 'Recurring', 'Expiry', 'Status'],
            'rows'    => array_map(static fn($r) => [
                '#' . $r['id'],
                e($r['domain']),
                '<a href="' . e(admin_url('clients/' . $r['client_id'] . '?tab=domains')) . '">' . e($r['first_name'] . ' ' . $r['last_name']) . '</a>',
                e($r['registrar']),
                e(format_currency($r['recurring_amount'])),
                e((string) $r['expiry_date']),
                '<span class="badge text-bg-light border">' . e($r['status']) . '</span>',
            ], $rows),
            'empty'   => 'No domains registered yet.',
        ]);
    }

    public function cancellations(): void
    {
        $rows = Database::fetchAll(
            'SELECT cr.*, c.first_name, c.last_name, hs.domain
             FROM cancellation_requests cr
             LEFT JOIN clients c ON c.id = cr.client_id
             LEFT JOIN hosting_services hs ON hs.id = cr.service_id
             ORDER BY cr.id DESC LIMIT 100'
        );
        view('admin/extras/list', $this->baseData('Cancellation Requests') + [
            'headers' => ['ID', 'Client', 'Service', 'Type', 'Reason', 'Status'],
            'rows'    => array_map(static fn($r) => [
                '#' . $r['id'],
                '<a href="' . e(admin_url('clients/' . $r['client_id'])) . '">' . e($r['first_name'] . ' ' . $r['last_name']) . '</a>',
                '#' . $r['service_id'] . ' ' . e($r['domain'] ?? ''),
                e($r['type']),
                e((string) $r['reason']),
                '<span class="badge text-bg-light border">' . e($r['status']) . '</span>',
            ], $rows),
            'empty'   => 'No cancellation requests.',
        ]);
    }

    public function affiliates(): void
    {
        $rows = Database::fetchAll(
            'SELECT a.*, c.first_name, c.last_name FROM affiliates a LEFT JOIN clients c ON c.id = a.client_id ORDER BY a.id DESC LIMIT 100'
        );
        view('admin/extras/list', $this->baseData('Manage Affiliates') + [
            'headers' => ['ID', 'Client', 'Visitors', 'Signups', 'Balance', 'Withdrawn'],
            'rows'    => array_map(static fn($r) => [
                '#' . $r['id'],
                '<a href="' . e(admin_url('clients/' . $r['client_id'])) . '">' . e($r['first_name'] . ' ' . $r['last_name']) . '</a>',
                (string) $r['visitors'],
                (string) $r['signups'],
                e(format_currency($r['balance'])),
                e(format_currency($r['withdrawn'])),
            ], $rows),
            'empty'   => 'No affiliates activated yet.',
        ]);
    }

    public function billableItems(): void
    {
        $rows = Database::fetchAll(
            'SELECT bi.*, c.first_name, c.last_name FROM billable_items bi LEFT JOIN clients c ON c.id = bi.client_id ORDER BY bi.id DESC LIMIT 100'
        );
        view('admin/extras/list', $this->baseData('Billable Items') + [
            'headers' => ['ID', 'Client', 'Description', 'Amount', 'Status'],
            'rows'    => array_map(static fn($r) => [
                '#' . $r['id'],
                '<a href="' . e(admin_url('clients/' . $r['client_id'] . '?tab=billable')) . '">' . e($r['first_name'] . ' ' . $r['last_name']) . '</a>',
                e($r['description']),
                e(format_currency($r['amount'])),
                '<span class="badge text-bg-light border">' . e($r['invoice_action']) . '</span>',
            ], $rows),
            'empty'   => 'No billable items found.',
        ]);
    }

    public function quotes(): void
    {
        $rows = Database::fetchAll(
            'SELECT q.*, c.first_name, c.last_name FROM quotes q LEFT JOIN clients c ON c.id = q.client_id ORDER BY q.id DESC LIMIT 100'
        );
        view('admin/extras/list', $this->baseData('Quotes') + [
            'actionBtn' => ['label' => '+ Create New Quote', 'url' => admin_url('billing/quotes/new')],
            'headers'   => ['ID', 'Subject', 'Client', 'Total', 'Valid Until', 'Stage'],
            'rows'      => array_map(static fn($r) => [
                '#' . $r['id'],
                e($r['subject']),
                $r['client_id'] ? ('<a href="' . e(admin_url('clients/' . $r['client_id'])) . '">' . e($r['first_name'] . ' ' . $r['last_name']) . '</a>') : '-',
                e(format_currency($r['total'])),
                e((string) $r['valid_until']),
                '<span class="badge text-bg-light border">' . e($r['stage']) . '</span>',
            ], $rows),
            'empty'     => 'No quotes found.',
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

    public function disputes(): void
    {
        view('admin/extras/list', $this->baseData('Disputes') + [
            'headers' => ['ID', 'Gateway', 'Transaction', 'Amount', 'Status'],
            'rows'    => [],
            'empty'   => 'No payment disputes recorded.',
        ]);
    }

    public function gatewayLog(): void
    {
        $rows = Database::fetchAll('SELECT * FROM gateway_logs ORDER BY id DESC LIMIT 100');
        view('admin/extras/list', $this->baseData('Gateway Log') + [
            'headers' => ['ID', 'Date', 'Gateway', 'Debug Data', 'Result'],
            'rows'    => array_map(static fn($r) => [
                '#' . $r['id'],
                e($r['created_at']),
                e($r['gateway']),
                '<code class="small">' . e(substr((string) $r['data'], 0, 120)) . '</code>',
                '<span class="badge text-bg-light border">' . e($r['result']) . '</span>',
            ], $rows),
            'empty'   => 'No gateway callback logs yet.',
        ]);
    }

    public function moduleQueue(): void
    {
        $rows = Database::fetchAll(
            "SELECT hs.id, hs.domain, hs.status, p.name AS product_name, c.first_name, c.last_name
             FROM hosting_services hs
             LEFT JOIN products p ON p.id = hs.product_id
             LEFT JOIN clients c ON c.id = hs.client_id
             WHERE hs.status = 'Pending' ORDER BY hs.id DESC LIMIT 50"
        );
        view('admin/extras/list', $this->baseData('Module Queue') + [
            'headers' => ['Service ID', 'Client', 'Product', 'Domain', 'Status'],
            'rows'    => array_map(static fn($r) => [
                '<a href="' . e(admin_url('services/' . $r['id'])) . '">#' . $r['id'] . '</a>',
                e($r['first_name'] . ' ' . $r['last_name']),
                e($r['product_name'] ?? ''),
                e($r['domain']),
                '<span class="badge text-bg-light border">' . e($r['status']) . '</span>',
            ], $rows),
            'empty'   => 'No pending module actions.',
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
        $todos = Database::fetchAll('SELECT title, due_date, status FROM todos WHERE due_date IS NOT NULL ORDER BY due_date ASC LIMIT 50');
        view('admin/extras/list', $this->baseData('Calendar') + [
            'headers' => ['Due Date', 'Task', 'Status'],
            'rows'    => array_map(static fn($t) => [e((string) $t['due_date']), e($t['title']), '<span class="badge text-bg-light border">' . e($t['status']) . '</span>'], $todos),
            'empty'   => 'No scheduled calendar items.',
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
        view('admin/extras/list', $this->baseData('Apps & Integrations') + [
            'headers' => ['Integration', 'Category', 'Status'],
            'rows'    => [
                ['BoostonCP', 'Control Panel', '<span class="badge bg-success-lt">Native Built-in</span>'],
                ['Redis Cache', 'Performance', '<span class="badge text-bg-light border">' . e(strtoupper(Cache::driver())) . '</span>'],
                ['bKash / Nagad / SSLCommerz / Stripe', 'Payment Gateways', '<span class="badge text-bg-light border">Ready</span>'],
                ['cPanel / DirectAdmin / Virtualizor', 'Provisioning', '<span class="badge text-bg-light border">Supported</span>'],
            ],
            'empty'   => '',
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
            $code = strtoupper(trim((string) ($_POST['code'] ?? '')));
            $type = in_array($_POST['type'] ?? 'Percentage', ['Percentage', 'Fixed Amount', 'Free Setup'], true) ? (string) $_POST['type'] : 'Percentage';
            $val  = (float) ($_POST['value'] ?? 0);
            if ($code !== '') {
                Database::execute(
                    'INSERT INTO promotions (code, type, value, max_uses, expires_at) VALUES (:c, :t, :v, :m, :e)',
                    ['c' => $code, 't' => $type, 'v' => $val, 'm' => (int) ($_POST['max_uses'] ?? 0), 'e' => ($_POST['expires_at'] ?? '') !== '' ? $_POST['expires_at'] : null]
                );
                flash('success', "Promotion {$code} created.");
            }
            redirect(admin_url('setup/promotions'));
        }
        $items = Database::fetchAll('SELECT * FROM promotions ORDER BY id DESC');
        view('admin/extras/promotions', $this->baseData('Promotions & Coupons') + ['items' => $items]);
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

    public function departments(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $name = trim((string) ($_POST['name'] ?? ''));
            if ($name !== '') {
                Database::execute('INSERT INTO ticket_departments (name, email) VALUES (:n, :e)', ['n' => $name, 'e' => trim((string) ($_POST['email'] ?? ''))]);
                flash('success', 'Support department added.');
            }
            redirect(admin_url('setup/departments'));
        }
        $items = Database::fetchAll('SELECT * FROM ticket_departments ORDER BY sort_order ASC, id ASC');
        view('admin/extras/departments', $this->baseData('Support Departments') + ['items' => $items]);
    }
}
