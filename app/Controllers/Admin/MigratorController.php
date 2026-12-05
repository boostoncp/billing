<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Cache;
use App\Core\Crypto;
use App\Core\Database;
use App\Core\Settings;
use App\Services\GatewayConfig;
use App\Services\ModuleLoader;
use App\Services\WhmcsCrypto;
use PDO;

/**
 * V2 Ultra-Safe Guided WHMCS -> Booston Billing Migration Engine.
 * Features keyset cursor micro-batching, hard 7.5s per-request PHP time budget (zero 502/504 timeouts),
 * granular status & individual client/server/product filters, live credential decryption, and ID mapping.
 */
final class MigratorController
{
    private const SESSION_CFG_KEY = '_booston_migrator_cfg';
    private const TIME_BUDGET_SEC = 7.5;

    public function index(): void
    {
        $admin = Auth::requireAdmin();
        $savedCfg = $_SESSION[self::SESSION_CFG_KEY] ?? [];
        view('admin/utilities/migrator', [
            'pageTitle'   => 'WHMCS Migration Wizard',
            'admin'       => $admin,
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'version'     => Settings::get('version', '1.0.0'),
            'cacheDriver' => Cache::driver(),
            'savedCfg'    => is_array($savedCfg) ? $savedCfg : [],
            'success'     => flash('success'),
            'error'       => flash('error'),
        ]);
    }

    public function run(): void
    {
        Auth::requireAdmin();
        redirect(admin_url('utilities/whmcs-migrator'));
    }

    public function testAndScan(): void
    {
        Auth::requireAdmin();
        $cfg = [
            'host'           => trim((string) ($_POST['host'] ?? '127.0.0.1')),
            'port'           => max(1, (int) ($_POST['port'] ?? 3306)),
            'database'       => trim((string) ($_POST['database'] ?? '')),
            'username'       => trim((string) ($_POST['username'] ?? '')),
            'password'       => (string) ($_POST['password'] ?? ''),
            'cc_hash'        => trim((string) ($_POST['cc_hash'] ?? '')),
            'api_url'        => rtrim(trim((string) ($_POST['api_url'] ?? '')), '/'),
            'api_identifier' => trim((string) ($_POST['api_identifier'] ?? '')),
            'api_secret'     => trim((string) ($_POST['api_secret'] ?? '')),
        ];

        if ($cfg['database'] === '' || $cfg['username'] === '') {
            json_response(['ok' => false, 'message' => 'WHMCS Database Name and Username are required.']);
        }

        try {
            $src = $this->connectSource($cfg);
            $_SESSION[self::SESSION_CFG_KEY] = $cfg;

            $count = static function (string $sql) use ($src): int {
                try {
                    return (int) $src->query($sql)->fetchColumn();
                } catch (\Throwable) {
                    return 0;
                }
            };
            $groupCounts = static function (string $sql) use ($src): array {
                $out = [];
                try {
                    foreach ($src->query($sql) as $r) {
                        $k = trim((string) ($r['k'] ?? ''));
                        if ($k !== '') {
                            $out[$k] = ($out[$k] ?? 0) + (int) ($r['c'] ?? 0);
                        }
                    }
                } catch (\Throwable) {
                }
                return $out;
            };

            $hasUsersTbl   = $count("SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tblusers'") > 0;
            $hasCustomVals = $count("SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tblcustomfieldsvalues'") > 0;

            $clientBk  = $groupCounts('SELECT status AS k, COUNT(*) AS c FROM tblclients GROUP BY status');
            $serviceBk = $groupCounts('SELECT domainstatus AS k, COUNT(*) AS c FROM tblhosting GROUP BY domainstatus');
            $domainBk  = $groupCounts('SELECT status AS k, COUNT(*) AS c FROM tbldomains GROUP BY status');
            $invoiceBk = $groupCounts('SELECT status AS k, COUNT(*) AS c FROM tblinvoices GROUP BY status');
            $ticketBk  = $groupCounts('SELECT status AS k, COUNT(*) AS c FROM tbltickets GROUP BY status');

            $serversList = [];
            try {
                foreach ($src->query('SELECT id, name, hostname, ipaddress, type, disabled FROM tblservers ORDER BY id ASC') as $sv) {
                    $serversList[] = [
                        'id'       => (int) $sv['id'],
                        'name'     => (string) $sv['name'],
                        'host'     => (string) ($sv['hostname'] ?: $sv['ipaddress']),
                        'type'     => (string) $sv['type'],
                        'disabled' => !empty($sv['disabled']),
                    ];
                }
            } catch (\Throwable) {
            }

            $pgList = [];
            try {
                foreach ($src->query('SELECT pg.id, pg.name, (SELECT COUNT(*) FROM tblproducts p WHERE p.gid = pg.id) AS cnt FROM tblproductgroups pg ORDER BY pg.`order` ASC, pg.id ASC') as $pg) {
                    $pgList[] = [
                        'id'    => (int) $pg['id'],
                        'name'  => (string) $pg['name'],
                        'count' => (int) $pg['cnt'],
                    ];
                }
            } catch (\Throwable) {
            }

            $gwCount = 0;
            try {
                $gwCount = (int) $src->query("SELECT COUNT(DISTINCT gateway) FROM tblpaymentgateways WHERE gateway != ''")->fetchColumn();
            } catch (\Throwable) {
            }
            $regCount = 0;
            try {
                $regCount = (int) $src->query("SELECT COUNT(DISTINCT registrar) FROM tblregistrars WHERE registrar != ''")->fetchColumn();
            } catch (\Throwable) {
            }

            $modules = [
                [
                    'key'     => 'configuration_gateways',
                    'label'   => 'General Configuration, Payment Gateways & Registrars',
                    'desc'    => 'tblconfiguration, tblpaymentgateways, tblregistrars (decrypted credentials)',
                    'total'   => $count('SELECT COUNT(*) FROM tblconfiguration') + $gwCount + $regCount,
                    'chunked' => false,
                ],
                [
                    'key'     => 'currencies_tax',
                    'label'   => 'Currencies & Tax Rules',
                    'desc'    => 'tblcurrencies, tbltax',
                    'total'   => $count('SELECT COUNT(*) FROM tblcurrencies') + $count('SELECT COUNT(*) FROM tbltax'),
                    'chunked' => false,
                ],
                [
                    'key'     => 'client_groups_fields',
                    'label'   => 'Client Groups & Custom Client Fields',
                    'desc'    => 'tblclientgroups, tblcustomfields (client)',
                    'total'   => $count('SELECT COUNT(*) FROM tblclientgroups') + $count("SELECT COUNT(*) FROM tblcustomfields WHERE type = 'client'"),
                    'chunked' => false,
                ],
                [
                    'key'     => 'clients',
                    'label'   => 'Clients, Users Login Passwords & Contacts',
                    'desc'    => ($hasUsersTbl ? 'tblclients + tblusers (bcrypt)' : 'tblclients') . ' + tblcontacts [Filterable by Status/IDs]',
                    'total'   => $count('SELECT COUNT(*) FROM tblclients'),
                    'chunked' => true,
                ],
                [
                    'key'     => 'servers',
                    'label'   => 'Server Groups & Servers (Decrypted Credentials)',
                    'desc'    => 'tblservergroups, tblservers, tblservergroupsrel',
                    'total'   => $count('SELECT COUNT(*) FROM tblservergroups') + $count('SELECT COUNT(*) FROM tblservers'),
                    'chunked' => false,
                ],
                [
                    'key'     => 'products',
                    'label'   => 'Product Groups, Products, Custom Fields & 6-Cycle Pricing',
                    'desc'    => 'tblproductgroups, tblproducts, tblpricing, tblcustomfields (product)',
                    'total'   => $count('SELECT COUNT(*) FROM tblproducts') + $count("SELECT COUNT(*) FROM tblcustomfields WHERE type = 'product'"),
                    'chunked' => false,
                ],
                [
                    'key'     => 'config_options',
                    'label'   => 'Configurable Option Groups, Options & Sub-Options',
                    'desc'    => 'tblproductconfiggroups, tblproductconfigoptions, sub & pricing',
                    'total'   => $count('SELECT COUNT(*) FROM tblproductconfiggroups') + $count('SELECT COUNT(*) FROM tblproductconfigoptions'),
                    'chunked' => false,
                ],
                [
                    'key'     => 'addons_promos_tlds',
                    'label'   => 'Product Addons, Promotions & Domain TLD Pricing',
                    'desc'    => 'tbladdons, tblpromotions, tbldomainpricing',
                    'total'   => $count('SELECT COUNT(*) FROM tbladdons') + $count('SELECT COUNT(*) FROM tblpromotions') + $count('SELECT COUNT(*) FROM tbldomainpricing'),
                    'chunked' => false,
                ],
                [
                    'key'     => 'orders',
                    'label'   => 'Orders History',
                    'desc'    => 'tblorders (mapped to imported clients)',
                    'total'   => $count('SELECT COUNT(*) FROM tblorders'),
                    'chunked' => true,
                ],
                [
                    'key'     => 'services',
                    'label'   => 'Hosting Services (Decrypted Passwords), Configs & Addons',
                    'desc'    => 'tblhosting, tblhostingconfigoptions, tblhostingaddons [Filterable by Status]',
                    'total'   => $count('SELECT COUNT(*) FROM tblhosting'),
                    'chunked' => true,
                ],
                [
                    'key'     => 'domains',
                    'label'   => 'Domain Registrations',
                    'desc'    => 'tbldomains [Filterable by Status]',
                    'total'   => $count('SELECT COUNT(*) FROM tbldomains'),
                    'chunked' => true,
                ],
                [
                    'key'     => 'invoices_tx',
                    'label'   => 'Invoices, Line Items, Transactions & Billable Items',
                    'desc'    => 'tblinvoices, tblinvoiceitems, tblaccounts, tblbillableitems [Filterable by Status]',
                    'total'   => $count('SELECT COUNT(*) FROM tblinvoices'),
                    'chunked' => true,
                ],
                [
                    'key'     => 'quotes_affiliates',
                    'label'   => 'Quotes, Affiliates & Cancellation Requests',
                    'desc'    => 'tblquotes, tblaffiliates, tblcancelrequests',
                    'total'   => $count('SELECT COUNT(*) FROM tblquotes') + $count('SELECT COUNT(*) FROM tblaffiliates') + $count('SELECT COUNT(*) FROM tblcancelrequests'),
                    'chunked' => false,
                ],
                [
                    'key'     => 'custom_field_values',
                    'label'   => 'Custom Field Values (Client & Service Fields)',
                    'desc'    => 'tblcustomfieldsvalues',
                    'total'   => $hasCustomVals ? $count('SELECT COUNT(*) FROM tblcustomfieldsvalues') : 0,
                    'chunked' => true,
                ],
                [
                    'key'     => 'support',
                    'label'   => 'Support Departments, Escalations, Spam, Tickets & Replies',
                    'desc'    => 'tblticketdepartments, tblticketescalations, tbltickets, tblticketreplies [Filterable]',
                    'total'   => $count('SELECT COUNT(*) FROM tbltickets'),
                    'chunked' => true,
                ],
                [
                    'key'     => 'content_templates',
                    'label'   => 'Email Templates, KB, Announcements, Replies, Downloads & To-Do',
                    'desc'    => 'tblemailtemplates, tblknowledgebasecats, tblknowledgebase, tblannouncements, tblticketpredefinedreplies, tbldownloads, tbltodolist',
                    'total'   => $count('SELECT COUNT(*) FROM tblemailtemplates') + $count('SELECT COUNT(*) FROM tblknowledgebase') + $count('SELECT COUNT(*) FROM tblannouncements') + $count('SELECT COUNT(*) FROM tblticketpredefinedreplies') + $count('SELECT COUNT(*) FROM tbldownloads') + $count('SELECT COUNT(*) FROM tbltodolist'),
                    'chunked' => false,
                ],
            ];

            // Verify decryption capability on 1 real cipher row
            $cryptoStatus = 'No Live API or cc_encryption_hash provided — service/server passwords will need manual reset.';
            $cryptoFast = true;
            $sampleCipher = '';
            try {
                $sampleCipher = (string) ($src->query("SELECT password FROM tblhosting WHERE password != '' LIMIT 1")->fetchColumn() ?: '');
                if ($sampleCipher === '') {
                    $sampleCipher = (string) ($src->query("SELECT password FROM tblservers WHERE password != '' LIMIT 1")->fetchColumn() ?: '');
                }
            } catch (\Throwable) {
            }

            if ($sampleCipher !== '') {
                if ($cfg['api_url'] !== '' && $cfg['api_identifier'] !== '' && $cfg['api_secret'] !== '') {
                    $apiDec = WhmcsCrypto::decryptViaApi($cfg['api_url'], $cfg['api_identifier'], $cfg['api_secret'], $sampleCipher);
                    if ($apiDec !== null && $apiDec !== '') {
                        $cryptoStatus = 'Live WHMCS DecryptPassword API verified! Micro-batching enabled (7.5s time budget) to prevent 504 timeouts.';
                        $cryptoFast = false;
                    } else {
                        $cryptoStatus = 'Live WHMCS API failed on sample cipher — check API URL/credentials/IP whitelist.';
                    }
                } elseif ($cfg['cc_hash'] !== '') {
                    $offDec = WhmcsCrypto::decryptOffline($sampleCipher, $cfg['cc_hash']);
                    if ($offDec !== null && $offDec !== '') {
                        $cryptoStatus = 'Offline cc_encryption_hash verified! Fast local decryption ready.';
                        $cryptoFast = true;
                    } else {
                        $cryptoStatus = 'Offline cc_encryption_hash could not decode WHMCS 8.x cipher; Live WHMCS DecryptPassword API is recommended.';
                    }
                }
            } else {
                $cryptoStatus = 'Source database connected cleanly.';
            }

            $whmcsVer = (string) ($src->query("SELECT value FROM tblconfiguration WHERE setting = 'Version' LIMIT 1")->fetchColumn() ?: 'Unknown');

            json_response([
                'ok'             => true,
                'whmcs_version'  => $whmcsVer,
                'has_tblusers'   => $hasUsersTbl,
                'crypto_status'  => $cryptoStatus,
                'crypto_fast'    => $cryptoFast,
                'breakdowns'     => [
                    'clients'        => $clientBk,
                    'services'       => $serviceBk,
                    'domains'        => $domainBk,
                    'invoices'       => $invoiceBk,
                    'tickets'        => $ticketBk,
                    'servers'        => $serversList,
                    'product_groups' => $pgList,
                ],
                'modules'        => $modules,
            ]);
        } catch (\Throwable $ex) {
            json_response(['ok' => false, 'message' => 'Connection failed: ' . $ex->getMessage()]);
        }
    }

    public function previewClients(): void
    {
        Auth::requireAdmin();
        $cfg = $_SESSION[self::SESSION_CFG_KEY] ?? null;
        if (!is_array($cfg) || empty($cfg['database'])) {
            json_response(['ok' => false, 'message' => 'Session expired. Please test connection again in Step 1.']);
        }

        $page     = max(1, (int) ($_POST['page'] ?? 1));
        $limit    = 25;
        $offset   = ($page - 1) * $limit;
        $q        = trim((string) ($_POST['q'] ?? ''));
        $rawSt    = array_filter(array_map('trim', explode(',', (string) ($_POST['statuses'] ?? 'Active,Inactive,Closed'))));
        $statuses = array_values(array_intersect($rawSt, ['Active', 'Inactive', 'Closed']));

        try {
            $src = $this->connectSource($cfg);
            $where = [];
            $params = [];
            if (!empty($statuses)) {
                $where[] = $this->buildInClause('c.status', $statuses, $params, 'st');
            } else {
                $where[] = '1 = 0';
            }
            if ($q !== '') {
                $where[] = "(CONCAT_WS(' ', c.firstname, c.lastname) LIKE :q OR c.email LIKE :q OR c.companyname LIKE :q OR CAST(c.id AS CHAR) = :qexact)";
                $params['q'] = '%' . $q . '%';
                $params['qexact'] = $q;
            }
            $whereSql = implode(' AND ', $where);

            $cntStmt = $src->prepare("SELECT COUNT(*) FROM tblclients c WHERE {$whereSql}");
            $cntStmt->execute($params);
            $total = (int) $cntStmt->fetchColumn();

            $sql = "SELECT c.id, c.firstname, c.lastname, c.companyname, c.email, c.status,
                           (SELECT COUNT(*) FROM tblhosting h WHERE h.userid = c.id AND h.domainstatus = 'Active') AS active_services,
                           (SELECT COUNT(*) FROM tblinvoices i WHERE i.userid = c.id) AS total_invoices
                    FROM tblclients c
                    WHERE {$whereSql}
                    ORDER BY c.id DESC
                    LIMIT {$limit} OFFSET {$offset}";
            $stmt = $src->prepare($sql);
            $stmt->execute($params);
            $items = [];
            foreach ($stmt->fetchAll() as $r) {
                $items[] = [
                    'id'              => (int) $r['id'],
                    'name'            => trim($r['firstname'] . ' ' . $r['lastname']),
                    'company'         => (string) $r['companyname'],
                    'email'           => (string) $r['email'],
                    'status'          => (string) $r['status'],
                    'active_services' => (int) $r['active_services'],
                    'total_invoices'  => (int) $r['total_invoices'],
                ];
            }

            json_response([
                'ok'    => true,
                'items' => $items,
                'total' => $total,
                'page'  => $page,
                'pages' => max(1, (int) ceil($total / $limit)),
            ]);
        } catch (\Throwable $ex) {
            json_response(['ok' => false, 'message' => $ex->getMessage()]);
        }
    }

    public function runBatch(): void
    {
        Auth::requireAdmin();
        $cfg = $_SESSION[self::SESSION_CFG_KEY] ?? null;
        if (!is_array($cfg) || empty($cfg['database'])) {
            json_response(['ok' => false, 'message' => 'Migration session expired. Please re-test your MySQL connection in Step 1.']);
        }

        $step    = trim((string) ($_POST['step'] ?? ''));
        $offset  = max(0, (int) ($_POST['offset'] ?? 0));
        $cursor  = max(0, (int) ($_POST['cursor'] ?? 0));
        $limit   = max(5, min(100, (int) ($_POST['limit'] ?? 15)));
        $dupMode = ($_POST['dup_mode'] ?? 'skip') === 'update' ? 'update' : 'skip';
        $filters = $this->parseFilters((string) ($_POST['filters'] ?? '{}'));

        $startedAt = microtime(true);

        try {
            $src = $this->connectSource($cfg);
            @set_time_limit(45);

            $res = match ($step) {
                'configuration_gateways' => $this->stepConfigurationGateways($src, $cfg, $dupMode),
                'currencies_tax'         => $this->stepCurrenciesTax($src),
                'client_groups_fields'   => $this->stepClientGroupsFields($src),
                'clients'                => $this->stepClients($src, $cursor, $limit, $dupMode, $filters, $startedAt),
                'servers'                => $this->stepServers($src, $cfg, $filters),
                'products'               => $this->stepProducts($src, $filters),
                'config_options'         => $this->stepConfigOptions($src),
                'addons_promos_tlds'     => $this->stepAddonsPromosTlds($src),
                'orders'                 => $this->stepOrders($src, $cursor, $limit, $startedAt),
                'services'               => $this->stepServices($src, $cfg, $cursor, $limit, $dupMode, $filters, $startedAt),
                'domains'                => $this->stepDomains($src, $cursor, $limit, $dupMode, $filters, $startedAt),
                'invoices_tx'            => $this->stepInvoicesTx($src, $cursor, $limit, $filters, $startedAt),
                'quotes_affiliates'      => $this->stepQuotesAffiliates($src),
                'custom_field_values'    => $this->stepCustomFieldValues($src, $cursor, $limit, $startedAt),
                'support'                => $this->stepSupport($src, $cfg, $cursor, $limit, $filters, $startedAt),
                'content_templates'      => $this->stepContentTemplates($src),
                default                  => ['done' => true, 'processed' => 0, 'inserted' => 0, 'updated' => 0, 'skipped' => 0, 'decrypted' => 0, 'nextCursor' => $cursor, 'currentItem' => '', 'logs' => ['Unknown step skipped.']],
            };

            $advanced = (int) ($res['processed'] ?? 0);
            if (!isset($res['nextOffset'])) {
                $res['nextOffset'] = $offset + $advanced;
            }
            if (!isset($res['nextCursor'])) {
                $res['nextCursor'] = $cursor;
            }
            if (!isset($res['currentItem'])) {
                $res['currentItem'] = '';
            }

            Cache::forget('admin:dashboard:stats');
            Cache::forget('admin:dashboard:charts');
            Cache::forget('system:currencies:all');

            json_response(array_merge(['ok' => true, 'step' => $step], $res));
        } catch (\Throwable $ex) {
            json_response(['ok' => false, 'step' => $step, 'message' => $ex->getMessage()]);
        }
    }

    private function connectSource(array $cfg): PDO
    {
        return new PDO(
            sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $cfg['host'], (int) $cfg['port'], $cfg['database']),
            (string) $cfg['username'],
            (string) $cfg['password'],
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_TIMEOUT            => 8,
            ]
        );
    }

    private function parseFilters(string $rawJson): array
    {
        $j = json_decode($rawJson, true);
        if (!is_array($j)) {
            $j = [];
        }
        $cleanIds = static fn($arr): array => is_array($arr)
            ? array_values(array_unique(array_filter(array_map('intval', $arr), static fn($v) => $v > 0)))
            : [];

        $cStatuses = array_values(array_intersect((array) ($j['client_statuses'] ?? ['Active', 'Inactive', 'Closed']), ['Active', 'Inactive', 'Closed']));
        $sStatuses = array_values(array_intersect((array) ($j['service_statuses'] ?? ['Pending', 'Active', 'Suspended', 'Terminated', 'Cancelled', 'Fraud', 'Completed']), ['Pending', 'Active', 'Suspended', 'Terminated', 'Cancelled', 'Fraud', 'Completed']));
        $dStatuses = array_values(array_intersect((array) ($j['domain_statuses'] ?? ['Pending', 'Active', 'Expired', 'Transferred Away', 'Cancelled', 'Fraud', 'Grace', 'Redemption']), ['Pending', 'Active', 'Expired', 'Transferred Away', 'Cancelled', 'Fraud', 'Grace', 'Redemption']));
        $iStatuses = array_values(array_intersect((array) ($j['invoice_statuses'] ?? ['Draft', 'Unpaid', 'Paid', 'Overdue', 'Cancelled', 'Refunded', 'Collections']), ['Draft', 'Unpaid', 'Paid', 'Overdue', 'Cancelled', 'Refunded', 'Collections']));

        return [
            'client_statuses' => $cStatuses,
            'client_mode'     => in_array(($j['client_mode'] ?? 'all'), ['all', 'include', 'exclude'], true) ? $j['client_mode'] : 'all',
            'client_ids'      => $cleanIds($j['client_ids'] ?? []),
            'server_ids'      => $cleanIds($j['server_ids'] ?? []),
            'pg_ids'          => $cleanIds($j['pg_ids'] ?? []),
            'service_statuses'=> $sStatuses,
            'domain_statuses' => $dStatuses,
            'invoice_statuses'=> $iStatuses,
            'ticket_mode'     => ($j['ticket_mode'] ?? 'all') === 'open' ? 'open' : 'all',
        ];
    }

    private function buildInClause(string $col, array $vals, array &$params, string $prefix, bool $isInt = false): string
    {
        if (empty($vals)) {
            return '1 = 0';
        }
        $ph = [];
        foreach (array_values($vals) as $i => $v) {
            $key = $prefix . '_' . $i;
            $ph[] = ':' . $key;
            $params[$key] = $isInt ? (int) $v : (string) $v;
        }
        return $col . ' IN (' . implode(',', $ph) . ')';
    }

    private function budgetExceeded(float $startedAt, int $doneCount): bool
    {
        return $doneCount > 0 && (microtime(true) - $startedAt) >= self::TIME_BUDGET_SEC;
    }

    private function mapId(string $srcTable, int $srcId): int
    {
        if ($srcId <= 0) return 0;
        return (int) (Database::fetchColumn(
            'SELECT target_id FROM migration_id_maps WHERE source_table = :st AND source_id = :sid LIMIT 1',
            ['st' => $srcTable, 'sid' => $srcId]
        ) ?: 0);
    }

    private function saveMap(string $srcTable, int $srcId, string $targetTable, int $targetId): void
    {
        if ($srcId <= 0 || $targetId <= 0) return;
        Database::execute(
            'INSERT INTO migration_id_maps (source_table, source_id, target_table, target_id) VALUES (:st, :sid, :tt, :tid)
             ON DUPLICATE KEY UPDATE target_table = VALUES(target_table), target_id = VALUES(target_id)',
            ['st' => $srcTable, 'sid' => $srcId, 'tt' => $targetTable, 'tid' => $targetId]
        );
    }

    private function cleanDate(?string $val): ?string
    {
        $v = trim((string) $val);
        if ($v === '' || str_starts_with($v, '0000-00-00')) return null;
        return substr($v, 0, 10);
    }

    private function cleanDateTime(?string $val): string
    {
        $v = trim((string) $val);
        if ($v === '' || str_starts_with($v, '0000-00-00')) return date('Y-m-d H:i:s');
        return substr($v, 0, 19);
    }

    private function stepConfigurationGateways(PDO $src, array $cfg, string $dupMode): array
    {
        $ins = 0; $upd = 0; $sk = 0; $decCnt = 0; $logs = [];
        $whmcsCfg = [];
        try {
            foreach ($src->query('SELECT setting, value FROM tblconfiguration') as $row) {
                $whmcsCfg[(string) $row['setting']] = (string) $row['value'];
            }
        } catch (\Throwable) {
        }

        $textMap = [
            'CompanyName'                    => 'company_name',
            'Email'                          => 'system_email',
            'Domain'                         => 'domain',
            'InvoicePayTo'                   => 'pay_to_text',
            'NumRecordstoDisplay'            => 'records_per_page',
            'DefaultCountry'                 => 'default_country',
            'DefaultLanguage'                => 'default_language',
            'DateFormat'                     => 'date_format',
            'ClientDateFormat'               => 'client_date_format',
            'DefaultNameserver1'             => 'default_ns1',
            'DefaultNameserver2'             => 'default_ns2',
            'DefaultNameserver3'             => 'default_ns3',
            'DefaultNameserver4'             => 'default_ns4',
            'Signature'                      => 'mail_signature',
            'TicketMask'                     => 'support_ticket_mask',
            'TicketAllowedFileTypes'         => 'ticket_allowed_extensions',
            'InvoiceDueDays'                 => 'invoice_due_days',
            'CreateInvoiceDaysBefore'        => 'cron_invoice_days',
            'InvoiceStartNum'                => 'invoice_start_number',
            'SequentialInvoiceNumberFormat'  => 'sequential_paid_format',
            'SequentialInvoiceNumberValue'   => 'sequential_paid_next',
            'LateFeeType'                    => 'late_fee_type',
            'LateFeeAmount'                  => 'late_fee_amount',
            'AddLateFeeDays'                 => 'late_fee_days',
            'AffiliateCommissionPercentage'  => 'affiliate_commission_pct',
            'AffiliateBonusDeposit'          => 'affiliate_bonus_deposit',
            'AffiliateMinimumPayment'        => 'affiliate_min_payout',
        ];
        foreach ($textMap as $wKey => $bKey) {
            if (!isset($whmcsCfg[$wKey]) || trim($whmcsCfg[$wKey]) === '') {
                continue;
            }
            $cur = Settings::get($bKey, '');
            if ($dupMode === 'skip' && $cur !== '' && !in_array($cur, ['Booston Billing', 'Address goes here...'], true)) {
                $sk++;
                continue;
            }
            Settings::set($bKey, trim($whmcsCfg[$wKey]));
            $cur === '' ? $ins++ : $upd++;
        }

        $boolMap = [
            'EnableTOSAccept'      => 'enable_tos',
            'TaxEnabled'           => 'enable_invoice_tax',
            'AffiliateEnabled'     => 'affiliate_enabled',
            'ContinuousInvoiceGen' => 'continuous_invoice_gen',
        ];
        foreach ($boolMap as $wKey => $bKey) {
            if (isset($whmcsCfg[$wKey])) {
                Settings::set($bKey, in_array(strtolower($whmcsCfg[$wKey]), ['on', '1', 'true'], true) ? '1' : '0');
                $upd++;
            }
        }
        $logs[] = "Synced core WHMCS configuration settings ({$ins} new, {$upd} updated).";

        try {
            $byGw = [];
            foreach ($src->query("SELECT gateway, setting, value FROM tblpaymentgateways WHERE gateway != '' ORDER BY id ASC") as $pg) {
                $gw = strtolower(preg_replace('/[^a-z0-9_]/i', '', (string) $pg['gateway']));
                if ($gw === '') continue;
                $byGw[$gw][(string) $pg['setting']] = (string) $pg['value'];
            }
            foreach ($byGw as $gw => $fields) {
                $active = (($fields['visible'] ?? '') === 'on' || ($fields['visible'] ?? '') === '1') ? '1' : '0';
                $saveFields = ['active' => $active];
                foreach ($fields as $fk => $fv) {
                    if ($fk === 'visible' || $fk === 'type') continue;
                    $cleanKey = strtolower(preg_replace('/[^a-z0-9_]/i', '_', (string) $fk));
                    if ($cleanKey === 'name') $cleanKey = 'display_name';
                    if ($cleanKey !== '' && $fv !== '') {
                        $saveFields[$cleanKey] = $fv;
                    }
                }
                GatewayConfig::saveAll($gw, $saveFields);
                $ins++;
                $logs[] = "Gateway synced: {$gw} (" . ($active === '1' ? 'Active' : 'Inactive') . ").";
            }
        } catch (\Throwable $e) {
            $logs[] = 'Payment gateway sync warning: ' . $e->getMessage();
        }

        try {
            $byReg = [];
            foreach ($src->query("SELECT registrar, setting, value FROM tblregistrars WHERE registrar != '' ORDER BY id ASC") as $rg) {
                $slug = strtolower(preg_replace('/[^a-z0-9_]/i', '', (string) $rg['registrar']));
                if ($slug === '') continue;
                $rawVal = (string) $rg['value'];
                $decVal = WhmcsCrypto::decrypt($rawVal, $cfg);
                if ($decVal !== '') {
                    $decCnt++;
                    $byReg[$slug][(string) $rg['setting']] = $decVal;
                } else {
                    $byReg[$slug][(string) $rg['setting']] = $rawVal;
                }
            }
            foreach ($byReg as $slug => $regFields) {
                $schema = ModuleLoader::getRegistrarSchema($slug);
                if (!empty($schema['fields'])) {
                    ModuleLoader::saveRegistrarSettings($slug, $regFields);
                } else {
                    foreach ($regFields as $k => $v) {
                        $cleanKey = preg_replace('/[^a-z0-9_]/i', '', (string) $k);
                        if ($cleanKey === '' || $v === '') continue;
                        $isSec = (str_contains(strtolower($cleanKey), 'pass') || str_contains(strtolower($cleanKey), 'key') || str_contains(strtolower($cleanKey), 'secret'));
                        $store = ($isSec && defined('APP_KEY') && APP_KEY !== '') ? Crypto::encrypt($v, APP_KEY) : $v;
                        Database::execute(
                            "INSERT INTO module_configs (module_type, module_name, setting_key, setting_value, is_encrypted)
                             VALUES ('registrar', :m, :k, :v, :e)
                             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), is_encrypted = VALUES(is_encrypted)",
                            ['m' => $slug, 'k' => $cleanKey, 'v' => $store, 'e' => $isSec ? 1 : 0]
                        );
                    }
                }
                $ins++;
                $logs[] = "Registrar synced: {$slug}" . ($decCnt > 0 ? ' [Credentials decrypted]' : '');
            }
        } catch (\Throwable $e) {
            $logs[] = 'Registrar sync warning: ' . $e->getMessage();
        }

        return ['done' => true, 'processed' => $ins + $upd + $sk, 'inserted' => $ins, 'updated' => $upd, 'skipped' => $sk, 'decrypted' => $decCnt, 'currentItem' => 'Config, Gateways & Registrars', 'logs' => $logs];
    }

    private function stepCurrenciesTax(PDO $src): array
    {
        $ins = 0; $sk = 0; $logs = [];
        foreach ($src->query('SELECT * FROM tblcurrencies ORDER BY id ASC') as $c) {
            $code = strtoupper(substr(trim((string) $c['code']), 0, 3));
            if ($code === '') continue;
            $ex = Database::fetchColumn('SELECT id FROM currencies WHERE code = :c LIMIT 1', ['c' => $code]);
            if ($ex) {
                $this->saveMap('tblcurrencies', (int) $c['id'], 'currencies', (int) $ex);
                $sk++;
            } else {
                $isDef = !empty($c['default']) ? 1 : 0;
                Database::execute(
                    'INSERT INTO currencies (code, prefix, suffix, rate, is_default) VALUES (:c, :p, :s, :r, :d)',
                    ['c' => $code, 'p' => substr((string) $c['prefix'], 0, 16), 's' => substr((string) $c['suffix'], 0, 16), 'r' => (float) $c['rate'], 'd' => $isDef]
                );
                $this->saveMap('tblcurrencies', (int) $c['id'], 'currencies', (int) Database::lastInsertId());
                $ins++;
            }
        }
        foreach ($src->query('SELECT * FROM tbltax ORDER BY id ASC') as $t) {
            $ex = Database::fetchColumn('SELECT id FROM tax_rules WHERE name = :n AND country = :c LIMIT 1', ['n' => (string) $t['name'], 'c' => (string) $t['country']]);
            if ($ex) { $sk++; continue; }
            Database::execute(
                'INSERT INTO tax_rules (name, country, rate, level) VALUES (:n, :c, :r, :l)',
                ['n' => substr((string) $t['name'], 0, 120), 'c' => substr((string) $t['country'], 0, 2), 'r' => (float) $t['taxrate'], 'l' => max(1, (int) $t['level'])]
            );
            $ins++;
        }
        $logs[] = "Currencies & Tax synced ({$ins} added, {$sk} mapped).";
        return ['done' => true, 'processed' => $ins + $sk, 'inserted' => $ins, 'updated' => 0, 'skipped' => $sk, 'decrypted' => 0, 'currentItem' => 'Currencies & Tax Rules', 'logs' => $logs];
    }

    private function stepClientGroupsFields(PDO $src): array
    {
        $ins = 0; $sk = 0;
        foreach ($src->query('SELECT * FROM tblclientgroups ORDER BY id ASC') as $g) {
            $ex = Database::fetchColumn('SELECT id FROM client_groups WHERE name = :n LIMIT 1', ['n' => (string) $g['groupname']]);
            if ($ex) {
                $this->saveMap('tblclientgroups', (int) $g['id'], 'client_groups', (int) $ex);
                $sk++;
            } else {
                Database::execute(
                    'INSERT INTO client_groups (name, color, discount_percent, separate_invoices) VALUES (:n, :c, :d, :s)',
                    ['n' => substr((string) $g['groupname'], 0, 100), 'c' => substr((string) ($g['groupcolour'] ?: '#1858a8'), 0, 16), 'd' => (float) $g['discountpercent'], 's' => !empty($g['separateinvoices']) ? 1 : 0]
                );
                $this->saveMap('tblclientgroups', (int) $g['id'], 'client_groups', (int) Database::lastInsertId());
                $ins++;
            }
        }
        foreach ($src->query("SELECT * FROM tblcustomfields WHERE type = 'client' ORDER BY id ASC") as $cf) {
            $ex = Database::fetchColumn('SELECT id FROM custom_client_fields WHERE field_name = :fn LIMIT 1', ['fn' => (string) $cf['fieldname']]);
            if ($ex) {
                $this->saveMap('tblcustomfields', (int) $cf['id'], 'custom_client_fields', (int) $ex);
                $sk++;
            } else {
                $ft = in_array($cf['fieldtype'], ['text', 'dropdown', 'tickbox', 'textarea', 'password'], true) ? $cf['fieldtype'] : 'text';
                Database::execute(
                    'INSERT INTO custom_client_fields (field_name, field_type, description, field_options, reg_expr, admin_only, required, show_order, show_invoice, sort_order)
                     VALUES (:fn, :ft, :d, :fo, :rx, :ao, :rq, :so, :si, :ord)',
                    ['fn' => substr((string) $cf['fieldname'], 0, 120), 'ft' => $ft, 'd' => substr((string) $cf['description'], 0, 255), 'fo' => (string) $cf['fieldoptions'], 'rx' => substr((string) $cf['regexpr'], 0, 255), 'ao' => !empty($cf['adminonly']) ? 1 : 0, 'rq' => !empty($cf['required']) ? 1 : 0, 'so' => !empty($cf['showorder']) ? 1 : 0, 'si' => !empty($cf['showinvoice']) ? 1 : 0, 'ord' => (int) $cf['sortorder']]
                );
                $this->saveMap('tblcustomfields', (int) $cf['id'], 'custom_client_fields', (int) Database::lastInsertId());
                $ins++;
            }
        }
        return ['done' => true, 'processed' => $ins + $sk, 'inserted' => $ins, 'updated' => 0, 'skipped' => $sk, 'decrypted' => 0, 'currentItem' => 'Client Groups & Custom Fields', 'logs' => ["Client groups & custom fields synced ({$ins} added)."]];
    }

    private function stepClients(PDO $src, int $cursor, int $limit, string $dupMode, array $filters, float $startedAt): array
    {
        $hasUsers = (int) $src->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tblusers'")->fetchColumn() > 0;
        $params = ['cur' => $cursor];
        $where = ['id > :cur', $this->buildInClause('status', $filters['client_statuses'], $params, 'cs')];
        if ($filters['client_mode'] === 'include') {
            $where[] = $this->buildInClause('id', $filters['client_ids'], $params, 'ci', true);
        } elseif ($filters['client_mode'] === 'exclude' && !empty($filters['client_ids'])) {
            $where[] = 'NOT (' . $this->buildInClause('id', $filters['client_ids'], $params, 'ce', true) . ')';
        }

        $stmt = $src->prepare('SELECT * FROM tblclients WHERE ' . implode(' AND ', $where) . " ORDER BY id ASC LIMIT {$limit}");
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $ins = 0; $upd = 0; $sk = 0; $adv = 0; $lastId = $cursor; $budgetCut = false;
        $logs = []; $currentItem = '';

        $pwStmt = $hasUsers
            ? $src->prepare("SELECT u.password FROM tblusers_clients uc INNER JOIN tblusers u ON u.id = uc.auth_user_id WHERE uc.client_id = :cid ORDER BY uc.owner DESC, uc.id ASC LIMIT 1")
            : null;
        $ctStmt = $src->prepare('SELECT * FROM tblcontacts WHERE userid = :cid');

        foreach ($rows as $sc) {
            if ($this->budgetExceeded($startedAt, $adv)) {
                $budgetCut = true;
                break;
            }
            $lastId = (int) $sc['id'];
            $adv++;
            try {
                $email = trim((string) $sc['email']);
                if ($email === '') { $sk++; continue; }

                $fullName = trim($sc['firstname'] . ' ' . $sc['lastname']) ?: $email;
                $currentItem = "Client #{$lastId}: {$fullName} ({$email}) [{$sc['status']}]";

                $realHash = '';
                if ($pwStmt) {
                    $pwStmt->execute(['cid' => $lastId]);
                    $realHash = trim((string) ($pwStmt->fetchColumn() ?: ''));
                }
                if ($realHash === '') {
                    $realHash = trim((string) ($sc['password'] ?? ''));
                }
                if ($realHash === '') {
                    $realHash = Auth::hashPassword(bin2hex(random_bytes(8)));
                }

                $curId = $this->mapId('tblcurrencies', (int) $sc['currency']) ?: 1;
                $grpId = $this->mapId('tblclientgroups', (int) $sc['groupid']) ?: null;
                $st = in_array($sc['status'], ['Active', 'Inactive', 'Closed'], true) ? $sc['status'] : 'Active';

                $existingId = Database::fetchColumn('SELECT id FROM clients WHERE email = :e LIMIT 1', ['e' => $email]);
                if ($existingId) {
                    $targetCid = (int) $existingId;
                    $this->saveMap('tblclients', $lastId, 'clients', $targetCid);
                    if ($dupMode === 'update') {
                        Database::execute(
                            'UPDATE clients SET password_hash = :pw, credit = :cr, group_id = :gid, status = :st, notes = :nt WHERE id = :id',
                            ['pw' => $realHash, 'cr' => (float) $sc['credit'], 'gid' => $grpId, 'st' => $st, 'nt' => (string) $sc['notes'], 'id' => $targetCid]
                        );
                        $upd++;
                        if (count($logs) < 12) $logs[] = "~ Updated {$currentItem}";
                    } else {
                        $sk++;
                    }
                    continue;
                }

                Database::execute(
                    'INSERT INTO clients (first_name, last_name, company_name, email, password_hash, address1, address2, city, state, postcode, country, phone, currency_id, group_id, credit, tax_exempt, status, notes, last_login_ip, created_at)
                     VALUES (:fn, :ln, :co, :em, :pw, :a1, :a2, :ci, :st, :pc, :ct, :ph, :cur, :grp, :cr, :tx, :status, :nt, :ip, :ca)',
                    [
                        'fn' => substr((string) $sc['firstname'], 0, 100), 'ln' => substr((string) $sc['lastname'], 0, 100),
                        'co' => substr((string) $sc['companyname'], 0, 150), 'em' => substr($email, 0, 191), 'pw' => $realHash,
                        'a1' => substr((string) $sc['address1'], 0, 191), 'a2' => substr((string) ($sc['address2'] ?? ''), 0, 191),
                        'ci' => substr((string) $sc['city'], 0, 100), 'st' => substr((string) $sc['state'], 0, 100),
                        'pc' => substr((string) $sc['postcode'], 0, 32), 'ct' => substr((string) ($sc['country'] ?: 'BD'), 0, 2),
                        'ph' => substr((string) $sc['phonenumber'], 0, 40), 'cur' => $curId, 'grp' => $grpId,
                        'cr' => (float) $sc['credit'], 'tx' => !empty($sc['taxexempt']) ? 1 : 0,
                        'status' => $st, 'nt' => (string) ($sc['notes'] ?? ''), 'ip' => substr((string) ($sc['ip'] ?? ''), 0, 45),
                        'ca' => $this->cleanDateTime($sc['created_at'] ?? ($sc['datecreated'] ?? null)),
                    ]
                );
                $targetCid = (int) Database::lastInsertId();
                $this->saveMap('tblclients', $lastId, 'clients', $targetCid);
                $ins++;
                if (count($logs) < 12) $logs[] = "+ Imported {$currentItem}";

                $ctStmt->execute(['cid' => $lastId]);
                foreach ($ctStmt->fetchAll() as $ct) {
                    Database::execute(
                        'INSERT INTO client_contacts (client_id, first_name, last_name, email, phone, permissions) VALUES (:cid, :fn, :ln, :em, :ph, :pm)',
                        ['cid' => $targetCid, 'fn' => substr((string) $ct['firstname'], 0, 100), 'ln' => substr((string) $ct['lastname'], 0, 100), 'em' => substr((string) $ct['email'], 0, 191), 'ph' => substr((string) $ct['phonenumber'], 0, 40), 'pm' => (string) ($ct['permissions'] ?? '')]
                    );
                }
            } catch (\Throwable $e) {
                $logs[] = "Client #{$lastId} warning: " . $e->getMessage();
                $sk++;
            }
        }

        $done = !$budgetCut && count($rows) < $limit;
        if ($adv > 0 && $budgetCut) {
            $logs[] = "Paused safely at 7.5s budget (processed {$adv} clients in chunk; continuing next batch).";
        }
        return ['done' => $done, 'processed' => $adv, 'inserted' => $ins, 'updated' => $upd, 'skipped' => $sk, 'decrypted' => 0, 'nextCursor' => $lastId, 'currentItem' => $currentItem, 'logs' => $logs];
    }

    private function stepServers(PDO $src, array $cfg, array $filters): array
    {
        $ins = 0; $decCnt = 0; $sk = 0; $logs = []; $currentItem = '';
        foreach ($src->query('SELECT * FROM tblservergroups ORDER BY id ASC') as $sg) {
            $ex = $this->mapId('tblservergroups', (int) $sg['id']);
            if (!$ex) {
                $ft = ((int) $sg['filltype'] === 2) ? 'fill_until_full' : 'least_used';
                Database::execute('INSERT INTO server_groups (name, fill_type) VALUES (:n, :ft)', ['n' => substr((string) $sg['name'], 0, 100), 'ft' => $ft]);
                $this->saveMap('tblservergroups', (int) $sg['id'], 'server_groups', (int) Database::lastInsertId());
                $ins++;
            } else { $sk++; }
        }
        $relMap = [];
        foreach ($src->query('SELECT groupid, serverid FROM tblservergroupsrel') as $rel) {
            $relMap[(int) $rel['serverid']] = $this->mapId('tblservergroups', (int) $rel['groupid']);
        }
        $allowedSrvs = $filters['server_ids'] ?? [];
        foreach ($src->query('SELECT * FROM tblservers ORDER BY id ASC') as $sv) {
            if (!empty($allowedSrvs) && !in_array((int) $sv['id'], $allowedSrvs, true)) {
                $sk++;
                continue;
            }
            $ex = $this->mapId('tblservers', (int) $sv['id']);
            if ($ex) { $sk++; continue; }
            $decPass = WhmcsCrypto::decrypt((string) ($sv['password'] ?? ''), $cfg);
            $decHash = WhmcsCrypto::decrypt((string) ($sv['accesshash'] ?? ''), $cfg);
            if ($decPass !== '' || $decHash !== '') $decCnt++;
            $encPw  = ($decPass !== '' && defined('APP_KEY') && APP_KEY !== '') ? Crypto::encrypt($decPass, APP_KEY) : '';
            $encTok = ($decHash !== '' && defined('APP_KEY') && APP_KEY !== '') ? Crypto::encrypt($decHash, APP_KEY) : '';
            $gid    = $relMap[(int) $sv['id']] ?? null;
            Database::execute(
                'INSERT INTO servers (group_id, name, hostname, ip_address, module, port, use_ssl, username, password_enc, api_token_enc, max_accounts, nameserver1, nameserver2, disabled)
                 VALUES (:gid, :n, :h, :ip, :m, :p, :ssl, :u, :pw, :tok, :mx, :ns1, :ns2, :dis)',
                [
                    'gid' => $gid ?: null, 'n' => substr((string) $sv['name'], 0, 120), 'h' => substr((string) ($sv['hostname'] ?: $sv['ipaddress']), 0, 191),
                    'ip'  => substr((string) $sv['ipaddress'], 0, 45), 'm' => strtolower(substr((string) ($sv['type'] ?: 'boostoncp'), 0, 64)),
                    'p'   => max(1, (int) ($sv['port'] ?: 2087)), 'ssl' => !empty($sv['secure']) ? 1 : 0, 'u' => substr((string) $sv['username'], 0, 64),
                    'pw'  => $encPw, 'tok' => $encTok, 'mx' => max(1, (int) ($sv['maxaccounts'] ?: 200)),
                    'ns1' => substr((string) ($sv['nameserver1'] ?? ''), 0, 191), 'ns2' => substr((string) ($sv['nameserver2'] ?? ''), 0, 191),
                    'dis' => !empty($sv['disabled']) ? 1 : 0,
                ]
            );
            $this->saveMap('tblservers', (int) $sv['id'], 'servers', (int) Database::lastInsertId());
            $ins++;
            $currentItem = "Server: {$sv['name']}";
            $logs[] = "+ Server imported: {$sv['name']}" . ($decPass !== '' ? ' [Credentials decrypted]' : '');
        }
        return ['done' => true, 'processed' => $ins + $sk, 'inserted' => $ins, 'updated' => 0, 'skipped' => $sk, 'decrypted' => $decCnt, 'currentItem' => $currentItem ?: 'Servers & Groups', 'logs' => $logs ?: ["Servers synced ({$ins} added)."]];
    }

    private function stepProducts(PDO $src, array $filters): array
    {
        $ins = 0; $sk = 0; $logs = []; $currentItem = '';
        $allowedPgs = $filters['pg_ids'] ?? [];
        foreach ($src->query('SELECT * FROM tblproductgroups ORDER BY id ASC') as $pg) {
            if (!empty($allowedPgs) && !in_array((int) $pg['id'], $allowedPgs, true)) {
                continue;
            }
            $ex = $this->mapId('tblproductgroups', (int) $pg['id']);
            if ($ex) { $sk++; continue; }
            $slug = strtolower(trim((string) preg_replace('/[^a-z0-9]+/i', '-', $pg['slug'] ?: $pg['name']), '-')) ?: ('grp-' . $pg['id']);
            $dupSlug = Database::fetchColumn('SELECT id FROM product_groups WHERE slug = :s LIMIT 1', ['s' => $slug]);
            if ($dupSlug) {
                $this->saveMap('tblproductgroups', (int) $pg['id'], 'product_groups', (int) $dupSlug);
                $sk++;
                continue;
            }
            Database::execute(
                'INSERT INTO product_groups (name, slug, headline, tagline, hidden, sort_order) VALUES (:n, :s, :h, :t, :hd, :ord)',
                ['n' => substr((string) $pg['name'], 0, 120), 's' => substr($slug, 0, 120), 'h' => substr((string) $pg['headline'], 0, 191), 't' => substr((string) $pg['tagline'], 0, 255), 'hd' => !empty($pg['hidden']) ? 1 : 0, 'ord' => (int) $pg['order']]
            );
            $this->saveMap('tblproductgroups', (int) $pg['id'], 'product_groups', (int) Database::lastInsertId());
            $ins++;
        }

        $tplNames = [];
        try {
            foreach ($src->query("SELECT id, name FROM tblemailtemplates WHERE language = ''") as $etRow) {
                $tplNames[(int) $etRow['id']] = (string) $etRow['name'];
            }
        } catch (\Throwable) {
        }
        $pricingStmt = $src->prepare("SELECT * FROM tblpricing WHERE type = 'product' AND relid = :pid");
        foreach ($src->query('SELECT * FROM tblproducts ORDER BY id ASC') as $sp) {
            if (!empty($allowedPgs) && !in_array((int) $sp['gid'], $allowedPgs, true)) {
                $sk++;
                continue;
            }
            $ex = $this->mapId('tblproducts', (int) $sp['id']);
            if ($ex) { $sk++; continue; }
            $gid = $this->mapId('tblproductgroups', (int) $sp['gid']) ?: (int) (Database::fetchColumn('SELECT id FROM product_groups ORDER BY id ASC LIMIT 1') ?: 0);
            if ($gid === 0) continue;

            $type = in_array($sp['type'], ['hostingaccount', 'reselleraccount', 'server', 'other'], true) ? $sp['type'] : 'hostingaccount';
            $payType = in_array($sp['paytype'], ['free', 'onetime', 'recurring'], true) ? $sp['paytype'] : 'recurring';
            $autoMap = ['payment' => 'on_payment', 'onpayment' => 'on_payment', 'order' => 'on_order', 'admin' => 'on_accept', '' => 'manual'];
            $autoSetup = $autoMap[strtolower((string) $sp['autosetup'])] ?? 'on_payment';
            $sgId = $this->mapId('tblservergroups', (int) $sp['servergroup']) ?: null;
            $cfgOpts = [];
            for ($ci = 1; $ci <= 10; $ci++) {
                $ck = 'configoption' . $ci;
                if (isset($sp[$ck]) && trim((string) $sp[$ck]) !== '') {
                    $cfgOpts[$ck] = (string) $sp[$ck];
                }
            }
            $freeType = (string) ($sp['freedomain'] ?? 'none');
            if (!in_array($freeType, ['once', 'recurring'], true)) $freeType = 'none';
            $affMode = (string) ($sp['affiliatepaytype'] ?? 'default');
            if (!in_array($affMode, ['percentage', 'fixed', 'none'], true)) $affMode = 'default';
            $modCfg = [
                'package'             => (string) ($sp['configoption1'] ?: 'default'),
                'configoptions'       => $cfgOpts,
                'welcome_email'       => $tplNames[(int) ($sp['welcomeemail'] ?? 0)] ?? '',
                'tagline'             => (string) ($sp['tagline'] ?? ''),
                'short_description'   => (string) ($sp['short_description'] ?? ''),
                'slug'                => strtolower(trim((string) preg_replace('/[^a-z0-9-]+/i', '-', $sp['slug'] ?: $sp['name']), '-')),
                'color'               => (string) (($sp['color'] ?? '') ?: '#2563eb'),
                'require_domain'      => !empty($sp['showdomainoptions']) ? 1 : 0,
                'apply_tax'           => !empty($sp['tax']) ? 1 : 0,
                'featured'            => !empty($sp['is_featured']) ? 1 : 0,
                'retired'             => !empty($sp['retired']) ? 1 : 0,
                'upgrade_config_opts' => !empty($sp['configoptionsupgrade']) ? 1 : 0,
                'auto_terminate_days' => max(0, (int) ($sp['autoterminatedays'] ?? 0)),
                'free_domain_type'    => $freeType,
                'free_domain_terms'   => array_values(array_filter(explode(',', (string) ($sp['freedomainpaymentterms'] ?? '')))),
                'free_domain_tlds'    => array_values(array_filter(explode(',', (string) ($sp['freedomaintlds'] ?? '')))),
                'affiliate_mode'      => $affMode,
                'affiliate_amount'    => (float) ($sp['affiliatepayamount'] ?? 0),
            ];
            Database::execute(
                'INSERT INTO products (group_id, type, name, description, pay_type, server_module, server_group_id, module_config, auto_setup, stock_control, qty, hidden, sort_order)
                 VALUES (:gid, :t, :n, :d, :pt, :sm, :sg, :mc, :as, :sc, :qty, :hd, :ord)',
                [
                    'gid' => $gid, 't' => $type, 'n' => substr((string) $sp['name'], 0, 150), 'd' => (string) $sp['description'],
                    'pt' => $payType, 'sm' => strtolower(substr((string) ($sp['servertype'] ?: 'boostoncp'), 0, 64)), 'sg' => $sgId,
                    'mc' => json_encode($modCfg), 'as' => $autoSetup, 'sc' => !empty($sp['stockcontrol']) ? 1 : 0,
                    'qty' => (int) $sp['qty'], 'hd' => !empty($sp['hidden']) ? 1 : 0, 'ord' => (int) $sp['order'],
                ]
            );
            $pid = (int) Database::lastInsertId();
            $this->saveMap('tblproducts', (int) $sp['id'], 'products', $pid);

            $pricingStmt->execute(['pid' => (int) $sp['id']]);
            $pRows = $pricingStmt->fetchAll();
            if (empty($pRows)) {
                Database::execute('INSERT INTO product_pricing (product_id, currency_id, monthly) VALUES (:pid, 1, 0.00)', ['pid' => $pid]);
            } else {
                foreach ($pRows as $pr) {
                    $curId = $this->mapId('tblcurrencies', (int) $pr['currency']) ?: 1;
                    Database::execute(
                        'INSERT INTO product_pricing (product_id, currency_id, setup_fee, monthly, quarterly, semiannually, annually, biennially, triennially)
                         VALUES (:pid, :cid, :sf, :m, :q, :s, :a, :b, :t)
                         ON DUPLICATE KEY UPDATE setup_fee=VALUES(setup_fee), monthly=VALUES(monthly), quarterly=VALUES(quarterly), semiannually=VALUES(semiannually), annually=VALUES(annually), biennially=VALUES(biennially), triennially=VALUES(triennially)',
                        ['pid' => $pid, 'cid' => $curId, 'sf' => max(0.0, (float) $pr['msetupfee']), 'm' => (float) $pr['monthly'], 'q' => (float) $pr['quarterly'], 's' => (float) $pr['semiannually'], 'a' => (float) $pr['annually'], 'b' => (float) $pr['biennially'], 't' => (float) $pr['triennially']]
                    );
                }
            }
            $ins++;
            $currentItem = "Product: {$sp['name']}";
            if (count($logs) < 12) $logs[] = "+ Product imported: {$sp['name']}";
        }
        foreach ($src->query("SELECT * FROM tblcustomfields WHERE type = 'product' ORDER BY id ASC") as $pcf) {
            if ($this->mapId('tblcustomfields', (int) $pcf['id'])) { $sk++; continue; }
            $mappedPid = $this->mapId('tblproducts', (int) $pcf['relid']);
            if ($mappedPid <= 0) { $sk++; continue; }
            $ft = in_array($pcf['fieldtype'], ['text', 'dropdown', 'tickbox', 'textarea', 'password'], true) ? $pcf['fieldtype'] : 'text';
            Database::execute(
                'INSERT INTO product_custom_fields (product_id, field_name, field_type, description, field_options, reg_expr, admin_only, required, show_order, show_invoice, sort_order)
                 VALUES (:pid, :fn, :ft, :d, :fo, :rx, :ao, :rq, :so, :si, :ord)',
                ['pid' => $mappedPid, 'fn' => substr((string) $pcf['fieldname'], 0, 120), 'ft' => $ft, 'd' => substr((string) $pcf['description'], 0, 255), 'fo' => (string) $pcf['fieldoptions'], 'rx' => substr((string) $pcf['regexpr'], 0, 255), 'ao' => !empty($pcf['adminonly']) ? 1 : 0, 'rq' => !empty($pcf['required']) ? 1 : 0, 'so' => !empty($pcf['showorder']) ? 1 : 0, 'si' => !empty($pcf['showinvoice']) ? 1 : 0, 'ord' => (int) $pcf['sortorder']]
            );
            $this->saveMap('tblcustomfields', (int) $pcf['id'], 'product_custom_fields', (int) Database::lastInsertId());
            $ins++;
        }
        try {
            $upgByPid = [];
            foreach ($src->query('SELECT product_id, upgrade_product_id FROM tblproduct_upgrade_products') as $up) {
                $pFrom = $this->mapId('tblproducts', (int) $up['product_id']);
                $pTo   = $this->mapId('tblproducts', (int) $up['upgrade_product_id']);
                if ($pFrom > 0 && $pTo > 0) $upgByPid[$pFrom][] = $pTo;
            }
            foreach ($upgByPid as $pidKey => $toList) {
                $rawCfg = (string) (Database::fetchColumn('SELECT module_config FROM products WHERE id = :id LIMIT 1', ['id' => $pidKey]) ?: '{}');
                $arrCfg = json_decode($rawCfg, true) ?: [];
                $arrCfg['upgrade_products'] = array_values(array_unique($toList));
                Database::execute('UPDATE products SET module_config = :mc WHERE id = :id', ['mc' => json_encode($arrCfg, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), 'id' => $pidKey]);
            }
        } catch (\Throwable) {
        }
        return ['done' => true, 'processed' => $ins + $sk, 'inserted' => $ins, 'updated' => 0, 'skipped' => $sk, 'decrypted' => 0, 'currentItem' => $currentItem ?: 'Products & Custom Fields', 'logs' => $logs ?: ["Products synced ({$ins} added)."]];
    }

    private function stepConfigOptions(PDO $src): array
    {
        $ins = 0; $sk = 0;
        $linkRows = $src->query('SELECT gid, pid FROM tblproductconfiglinks')->fetchAll();
        $linksByGid = [];
        foreach ($linkRows as $lr) {
            $mappedPid = $this->mapId('tblproducts', (int) $lr['pid']);
            if ($mappedPid > 0) $linksByGid[(int) $lr['gid']][] = $mappedPid;
        }
        $cfgByPid = [];
        foreach ($src->query('SELECT * FROM tblproductconfiggroups ORDER BY id ASC') as $cg) {
            $mappedGid = $this->mapId('tblproductconfiggroups', (int) $cg['id']);
            if ($mappedGid === 0) {
                $ap = array_values(array_unique($linksByGid[(int) $cg['id']] ?? []));
                Database::execute(
                    'INSERT INTO configurable_option_groups (name, description, assigned_products) VALUES (:n, :d, :ap)',
                    ['n' => substr((string) $cg['name'], 0, 120), 'd' => substr((string) $cg['description'], 0, 255), 'ap' => json_encode($ap)]
                );
                $mappedGid = (int) Database::lastInsertId();
                $this->saveMap('tblproductconfiggroups', (int) $cg['id'], 'configurable_option_groups', $mappedGid);
                $ins++;
            } else {
                $sk++;
            }
            foreach (array_unique($linksByGid[(int) $cg['id']] ?? []) as $pidVal) {
                $cfgByPid[$pidVal][] = $mappedGid;
            }
        }
        foreach ($cfgByPid as $pidVal => $gidList) {
            $rawCfg = (string) (Database::fetchColumn('SELECT module_config FROM products WHERE id = :id LIMIT 1', ['id' => $pidVal]) ?: '{}');
            $arrCfg = json_decode($rawCfg, true) ?: [];
            $arrCfg['config_option_groups'] = array_values(array_unique($gidList));
            Database::execute('UPDATE products SET module_config = :mc WHERE id = :id', ['mc' => json_encode($arrCfg, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), 'id' => $pidVal]);
        }

        $subStmt = $src->prepare('SELECT * FROM tblproductconfigoptionssub WHERE configid = :cid ORDER BY sortorder ASC, id ASC');
        $prStmt  = $src->prepare("SELECT * FROM tblpricing WHERE type = 'configoptions' AND relid = :sid AND currency = 1 LIMIT 1");
        foreach ($src->query('SELECT * FROM tblproductconfigoptions ORDER BY id ASC') as $opt) {
            if ($this->mapId('tblproductconfigoptions', (int) $opt['id'])) { $sk++; continue; }
            $gid = $this->mapId('tblproductconfiggroups', (int) $opt['gid']);
            $gName = (string) (Database::fetchColumn('SELECT name FROM configurable_option_groups WHERE id = :id LIMIT 1', ['id' => $gid]) ?: 'Default');
            $typeMap = ['1' => 'dropdown', '2' => 'dropdown', '3' => 'yesno', '4' => 'quantity'];
            $oType = $typeMap[(string) $opt['optiontype']] ?? 'dropdown';

            $subStmt->execute(['cid' => (int) $opt['id']]);
            $subs = []; $firstM = 0.0;
            foreach ($subStmt->fetchAll() as $sub) {
                $prStmt->execute(['sid' => (int) $sub['id']]);
                $pr = $prStmt->fetch() ?: [];
                $m = (float) ($pr['monthly'] ?? 0);
                if (empty($subs)) $firstM = $m;
                $subs[] = [
                    'name'         => (string) $sub['optionname'],
                    'monthly'      => $m, 'quarterly' => (float) ($pr['quarterly'] ?? 0),
                    'semiannually' => (float) ($pr['semiannually'] ?? 0), 'annually' => (float) ($pr['annually'] ?? 0),
                    'biennially'   => (float) ($pr['biennially'] ?? 0), 'triennially' => (float) ($pr['triennially'] ?? 0),
                    'sort_order'   => (int) $sub['sortorder'], 'hidden' => !empty($sub['hidden']) ? 1 : 0,
                ];
            }
            Database::execute(
                'INSERT INTO configurable_options (group_id, group_name, option_name, option_type, monthly_price, sort_order, hidden, sub_options)
                 VALUES (:gid, :gn, :on, :ot, :mp, :so, :hd, :sub)',
                ['gid' => $gid, 'gn' => $gName, 'on' => substr((string) $opt['optionname'], 0, 120), 'ot' => $oType, 'mp' => $firstM, 'so' => (int) $opt['order'], 'hd' => !empty($opt['hidden']) ? 1 : 0, 'sub' => json_encode($subs)]
            );
            $this->saveMap('tblproductconfigoptions', (int) $opt['id'], 'configurable_options', (int) Database::lastInsertId());
            $ins++;
        }
        return ['done' => true, 'processed' => $ins + $sk, 'inserted' => $ins, 'updated' => 0, 'skipped' => $sk, 'decrypted' => 0, 'currentItem' => 'Configurable Options', 'logs' => ["Configurable option groups & sub-options migrated ({$ins} added)."]];
    }

    private function stepAddonsPromosTlds(PDO $src): array
    {
        $ins = 0; $sk = 0;
        $adPr = $src->prepare("SELECT monthly, quarterly, annually FROM tblpricing WHERE type = 'addon' AND relid = :aid AND currency = 1 LIMIT 1");
        foreach ($src->query('SELECT * FROM tbladdons ORDER BY id ASC') as $ad) {
            if ($this->mapId('tbladdons', (int) $ad['id'])) { $sk++; continue; }
            $adPr->execute(['aid' => (int) $ad['id']]);
            $pr = $adPr->fetch() ?: [];
            $price = max(0.0, (float) ($pr['monthly'] ?? ($pr['annually'] ?? 0)));
            Database::execute(
                'INSERT INTO product_addons (name, description, billing_cycle, price, hidden) VALUES (:n, :d, :bc, :p, :h)',
                ['n' => substr((string) $ad['name'], 0, 150), 'd' => (string) $ad['description'], 'bc' => substr((string) ($ad['billingcycle'] ?: 'Monthly'), 0, 32), 'p' => $price, 'h' => !empty($ad['hidden']) ? 1 : 0]
            );
            $this->saveMap('tbladdons', (int) $ad['id'], 'product_addons', (int) Database::lastInsertId());
            $ins++;
        }

        foreach ($src->query('SELECT * FROM tblpromotions ORDER BY id ASC') as $pr) {
            $code = strtoupper(trim((string) $pr['code']));
            if ($code === '') continue;
            if (Database::fetchColumn('SELECT id FROM promotions WHERE code = :c LIMIT 1', ['c' => $code])) { $sk++; continue; }
            $type = in_array($pr['type'], ['Percentage', 'Fixed Amount', 'Free Setup'], true) ? $pr['type'] : 'Percentage';
            Database::execute(
                'INSERT INTO promotions (code, type, value, recurring, recur_for, applies_to, requires, existing_qualify, cycles, start_date, expires_at, max_uses, uses, lifetime, apply_once, new_signups, once_per_client, existing_client, upgrades, notes)
                 VALUES (:c, :t, :v, :r, :rf, :at, :rq, :eq, :cy, :sd, :ed, :mu, :us, :lt, :ao, :ns, :oc, :ec, :up, :nt)',
                [
                    'c'  => substr($code, 0, 64), 't' => $type, 'v' => (float) $pr['value'], 'r' => !empty($pr['recurring']) ? 1 : 0, 'rf' => (int) ($pr['recurfor'] ?? 0),
                    'at' => json_encode(array_values(array_filter(array_map(fn($x) => $this->mapId('tblproducts', (int) $x), explode(',', (string) $pr['appliesto']))))),
                    'rq' => json_encode(array_values(array_filter(array_map(fn($x) => $this->mapId('tblproducts', (int) $x), explode(',', (string) $pr['requires']))))),
                    'eq' => !empty($pr['requiresexisting']) ? 1 : 0, 'cy' => json_encode(array_values(array_filter(explode(',', (string) $pr['cycles'])))),
                    'sd' => $this->cleanDate($pr['startdate'] ?? null), 'ed' => $this->cleanDate($pr['expirationdate'] ?? null),
                    'mu' => (int) $pr['maxuses'], 'us' => (int) $pr['uses'], 'lt' => !empty($pr['lifetimepromo']) ? 1 : 0,
                    'ao' => !empty($pr['applyonce']) ? 1 : 0, 'ns' => !empty($pr['newsignups']) ? 1 : 0, 'oc' => !empty($pr['onceperclient']) ? 1 : 0,
                    'ec' => !empty($pr['existingclient']) ? 1 : 0, 'up' => !empty($pr['upgrades']) ? 1 : 0, 'nt' => (string) ($pr['notes'] ?? ''),
                ]
            );
            $ins++;
        }

        $dpStmt = $src->prepare("SELECT type, msetupfee, annually FROM tblpricing WHERE relid = :did AND currency = 1 AND type IN ('domainregister','domaintransfer','domainrenew')");
        foreach ($src->query('SELECT * FROM tbldomainpricing ORDER BY id ASC') as $dp) {
            $tld = '.' . ltrim(strtolower(trim((string) $dp['extension'])), '.');
            if (strlen($tld) <= 1) continue;
            $dpStmt->execute(['did' => (int) $dp['id']]);
            $regP = 12.99; $trnP = 12.99; $renP = 13.99;
            foreach ($dpStmt->fetchAll() as $pRow) {
                $val = (float) $pRow['msetupfee'] > 0 ? (float) $pRow['msetupfee'] : max(0.0, (float) $pRow['annually']);
                if ($pRow['type'] === 'domainregister') $regP = $val;
                elseif ($pRow['type'] === 'domaintransfer') $trnP = $val;
                elseif ($pRow['type'] === 'domainrenew') $renP = $val;
            }
            Database::execute(
                'INSERT INTO domain_pricing (tld, registrar, register_price, transfer_price, renew_price, sort_order) VALUES (:t, :r, :rp, :tp, :np, :so)
                 ON DUPLICATE KEY UPDATE registrar=VALUES(registrar), register_price=VALUES(register_price), transfer_price=VALUES(transfer_price), renew_price=VALUES(renew_price)',
                ['t' => substr($tld, 0, 32), 'r' => strtolower(substr((string) ($dp['autoreg'] ?: 'manual'), 0, 64)), 'rp' => $regP, 'tp' => $trnP, 'np' => $renP, 'so' => (int) $dp['order']]
            );
            $ins++;
        }
        return ['done' => true, 'processed' => $ins + $sk, 'inserted' => $ins, 'updated' => 0, 'skipped' => $sk, 'decrypted' => 0, 'currentItem' => 'Addons, Promos & TLD Pricing', 'logs' => ["Addons, Promotions & Domain TLD pricing imported ({$ins} records)."]];
    }

    private function stepOrders(PDO $src, int $cursor, int $limit, float $startedAt): array
    {
        $stmt = $src->prepare("SELECT * FROM tblorders WHERE id > :cur ORDER BY id ASC LIMIT {$limit}");
        $stmt->execute(['cur' => $cursor]);
        $rows = $stmt->fetchAll();

        $ins = 0; $sk = 0; $adv = 0; $lastId = $cursor; $budgetCut = false;
        $logs = []; $currentItem = '';

        foreach ($rows as $ord) {
            if ($this->budgetExceeded($startedAt, $adv)) { $budgetCut = true; break; }
            $lastId = (int) $ord['id'];
            $adv++;
            if ($this->mapId('tblorders', $lastId)) { $sk++; continue; }
            $cid = $this->mapId('tblclients', (int) $ord['userid']);
            if ($cid === 0) { $sk++; continue; }
            $oNum = substr((string) ($ord['ordernum'] ?: ('WHM-' . $lastId)), 0, 32);
            $exNum = Database::fetchColumn('SELECT id FROM orders WHERE order_num = :n LIMIT 1', ['n' => $oNum]);
            if ($exNum) { $this->saveMap('tblorders', $lastId, 'orders', (int) $exNum); $sk++; continue; }
            $st = in_array($ord['status'], ['Pending', 'Active', 'Fraud', 'Cancelled'], true) ? $ord['status'] : 'Pending';
            Database::execute(
                'INSERT INTO orders (order_num, client_id, payment_method, amount, promo_code, status, ip_address, notes, created_at)
                 VALUES (:on, :cid, :pm, :amt, :pc, :st, :ip, :nt, :ca)',
                ['on' => $oNum, 'cid' => $cid, 'pm' => substr((string) $ord['paymentmethod'], 0, 64), 'amt' => (float) $ord['amount'], 'pc' => substr((string) $ord['promocode'], 0, 64), 'st' => $st, 'ip' => substr((string) $ord['ipaddress'], 0, 45), 'nt' => (string) $ord['notes'], 'ca' => $this->cleanDateTime($ord['date'] ?? null)]
            );
            $this->saveMap('tblorders', $lastId, 'orders', (int) Database::lastInsertId());
            $ins++;
            $currentItem = "Order #{$oNum} [{$st}]";
            if (count($logs) < 10) $logs[] = "+ {$currentItem}";
        }
        return ['done' => !$budgetCut && count($rows) < $limit, 'processed' => $adv, 'inserted' => $ins, 'updated' => 0, 'skipped' => $sk, 'decrypted' => 0, 'nextCursor' => $lastId, 'currentItem' => $currentItem, 'logs' => $logs];
    }

    private function stepServices(PDO $src, array $cfg, int $cursor, int $limit, string $dupMode, array $filters, float $startedAt): array
    {
        $params = ['cur' => $cursor];
        $where = ['id > :cur', $this->buildInClause('domainstatus', $filters['service_statuses'], $params, 'ss')];
        $stmt = $src->prepare('SELECT * FROM tblhosting WHERE ' . implode(' AND ', $where) . " ORDER BY id ASC LIMIT {$limit}");
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $ins = 0; $upd = 0; $sk = 0; $decCnt = 0; $adv = 0; $lastId = $cursor; $budgetCut = false;
        $logs = []; $currentItem = '';
        $hcoStmt = $src->prepare('SELECT * FROM tblhostingconfigoptions WHERE relid = :hid');
        $hadStmt = $src->prepare('SELECT * FROM tblhostingaddons WHERE hostingid = :hid');

        foreach ($rows as $ss) {
            if ($this->budgetExceeded($startedAt, $adv)) { $budgetCut = true; break; }
            $lastId = (int) $ss['id'];
            $adv++;
            try {
                $ex = $this->mapId('tblhosting', $lastId);
                $cid = $this->mapId('tblclients', (int) $ss['userid']);
                $pid = $this->mapId('tblproducts', (int) $ss['packageid']);
                if ($cid === 0 || $pid === 0) { $sk++; continue; }

                $decPw = WhmcsCrypto::decrypt((string) ($ss['password'] ?? ''), $cfg);
                if ($decPw !== '') $decCnt++;
                $encPw = ($decPw !== '' && defined('APP_KEY') && APP_KEY !== '') ? Crypto::encrypt($decPw, APP_KEY) : '';
                $st = in_array($ss['domainstatus'], ['Pending', 'Active', 'Suspended', 'Terminated', 'Cancelled', 'Fraud'], true)
                    ? $ss['domainstatus'] : ($ss['domainstatus'] === 'Completed' ? 'Active' : 'Pending');
                $srvId = $this->mapId('tblservers', (int) $ss['server']) ?: null;
                $ordId = $this->mapId('tblorders', (int) $ss['orderid']) ?: null;
                $label = ($ss['domain'] ?: "Service #{$lastId}") . " [{$st}]" . ($decPw !== '' ? ' (pw decrypted)' : '');
                $currentItem = $label;

                if ($ex > 0) {
                    if ($dupMode === 'update') {
                        Database::execute(
                            'UPDATE hosting_services SET status=:st, amount=:amt, next_due_date=:nd, server_id=:srv' . ($encPw !== '' ? ', password_enc=:pw' : '') . ' WHERE id=:id',
                            array_merge(['st' => $st, 'amt' => (float) $ss['amount'], 'nd' => $this->cleanDate($ss['nextduedate'] ?? null), 'srv' => $srvId, 'id' => $ex], $encPw !== '' ? ['pw' => $encPw] : [])
                        );
                        $upd++;
                        if (count($logs) < 12) $logs[] = "~ Updated {$label}";
                    } else { $sk++; }
                    continue;
                }

                Database::execute(
                    'INSERT INTO hosting_services (client_id, order_id, product_id, server_id, domain, username, password_enc, billing_cycle, amount, first_payment_amount, payment_method, subscription_id, next_due_date, status, suspend_reason, dedicated_ip, override_autosuspend, override_suspend_until, notes, created_at)
                     VALUES (:cid, :oid, :pid, :sid, :dom, :u, :pw, :cyc, :amt, :fpa, :pm, :sub, :due, :st, :sr, :ip, :oa, :ou, :nt, :ca)',
                    [
                        'cid' => $cid, 'oid' => $ordId, 'pid' => $pid, 'sid' => $srvId,
                        'dom' => substr((string) $ss['domain'], 0, 191), 'u' => substr((string) $ss['username'], 0, 64), 'pw' => $encPw,
                        'cyc' => substr((string) ($ss['billingcycle'] ?: 'Monthly'), 0, 32), 'amt' => (float) $ss['amount'],
                        'fpa' => (float) ($ss['firstpaymentamount'] ?? $ss['amount']), 'pm' => substr((string) ($ss['paymentmethod'] ?? ''), 0, 64),
                        'sub' => substr((string) ($ss['subscriptionid'] ?? ''), 0, 128), 'due' => $this->cleanDate($ss['nextduedate'] ?? null),
                        'st'  => $st, 'sr' => substr((string) ($ss['suspendreason'] ?? ''), 0, 255), 'ip' => substr((string) ($ss['dedicatedip'] ?? ''), 0, 45),
                        'oa'  => !empty($ss['overideautosuspend']) ? 1 : 0, 'ou' => $this->cleanDate($ss['overidesuspenduntil'] ?? null),
                        'nt'  => (string) ($ss['notes'] ?? ''), 'ca' => $this->cleanDateTime($ss['created_at'] ?? ($ss['regdate'] ?? null)),
                    ]
                );
                $newSid = (int) Database::lastInsertId();
                $this->saveMap('tblhosting', $lastId, 'hosting_services', $newSid);
                $ins++;
                if (count($logs) < 12) $logs[] = "+ Imported {$label}";

                $hcoStmt->execute(['hid' => $lastId]);
                foreach ($hcoStmt->fetchAll() as $hco) {
                    Database::execute('INSERT INTO hosting_config_options (service_id, config_id, option_id, qty) VALUES (:s, :c, :o, :q)', ['s' => $newSid, 'c' => $this->mapId('tblproductconfigoptions', (int) $hco['configid']) ?: (int) $hco['configid'], 'o' => (int) $hco['optionid'], 'q' => (int) $hco['qty']]);
                }
                $hadStmt->execute(['hid' => $lastId]);
                foreach ($hadStmt->fetchAll() as $ha) {
                    Database::execute('INSERT INTO hosting_addons (service_id, addon_id, name, billing_cycle, recurring, next_due_date, status) VALUES (:s, :a, :n, :bc, :rc, :nd, :st)', ['s' => $newSid, 'a' => $this->mapId('tbladdons', (int) $ha['addonid']) ?: (int) $ha['addonid'], 'n' => substr((string) $ha['name'], 0, 160), 'bc' => substr((string) $ha['billingcycle'], 0, 32), 'rc' => (float) $ha['recurring'], 'nd' => $this->cleanDate($ha['nextduedate'] ?? null), 'st' => (string) $ha['status']]);
                }
            } catch (\Throwable $e) {
                $logs[] = "Service #{$lastId} warning: " . $e->getMessage();
                $sk++;
            }
        }
        $done = !$budgetCut && count($rows) < $limit;
        if ($adv > 0 && $budgetCut) $logs[] = "Paused safely at 7.5s time budget ({$adv} services processed).";
        return ['done' => $done, 'processed' => $adv, 'inserted' => $ins, 'updated' => $upd, 'skipped' => $sk, 'decrypted' => $decCnt, 'nextCursor' => $lastId, 'currentItem' => $currentItem, 'logs' => $logs];
    }

    private function stepDomains(PDO $src, int $cursor, int $limit, string $dupMode, array $filters, float $startedAt): array
    {
        $params = ['cur' => $cursor];
        $where = ['id > :cur', $this->buildInClause('status', $filters['domain_statuses'], $params, 'ds')];
        $stmt = $src->prepare('SELECT * FROM tbldomains WHERE ' . implode(' AND ', $where) . " ORDER BY id ASC LIMIT {$limit}");
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $ins = 0; $upd = 0; $sk = 0; $adv = 0; $lastId = $cursor; $budgetCut = false;
        $logs = []; $currentItem = '';

        foreach ($rows as $dm) {
            if ($this->budgetExceeded($startedAt, $adv)) { $budgetCut = true; break; }
            $lastId = (int) $dm['id'];
            $adv++;
            $ex = $this->mapId('tbldomains', $lastId);
            $cid = $this->mapId('tblclients', (int) $dm['userid']);
            if ($cid === 0) { $sk++; continue; }
            $stMap = ['Pending' => 'Pending', 'Active' => 'Active', 'Expired' => 'Expired', 'Transferred Away' => 'Transferred Away', 'Cancelled' => 'Cancelled', 'Fraud' => 'Fraud', 'Grace' => 'Expired', 'Redemption' => 'Expired'];
            $st = $stMap[(string) $dm['status']] ?? 'Pending';
            $currentItem = "Domain: {$dm['domain']} [{$st}]";
            if ($ex > 0) {
                if ($dupMode === 'update') {
                    Database::execute('UPDATE domains SET status=:st, expiry_date=:ed, next_due_date=:nd, recurring_amount=:ra WHERE id=:id', ['st' => $st, 'ed' => $this->cleanDate($dm['expirydate']), 'nd' => $this->cleanDate($dm['nextduedate']), 'ra' => (float) $dm['recurringamount'], 'id' => $ex]);
                    $upd++;
                } else { $sk++; }
                continue;
            }
            Database::execute(
                'INSERT INTO domains (client_id, order_id, domain, registrar, registration_period, recurring_amount, registration_date, expiry_date, next_due_date, status, do_not_renew)
                 VALUES (:cid, :oid, :dom, :reg, :per, :amt, :rd, :ed, :nd, :st, :dnr)',
                ['cid' => $cid, 'oid' => $this->mapId('tblorders', (int) $dm['orderid']) ?: null, 'dom' => substr((string) $dm['domain'], 0, 191), 'reg' => strtolower(substr((string) ($dm['registrar'] ?: 'manual'), 0, 64)), 'per' => max(1, (int) $dm['registrationperiod']), 'amt' => (float) $dm['recurringamount'], 'rd' => $this->cleanDate($dm['registrationdate']), 'ed' => $this->cleanDate($dm['expirydate']), 'nd' => $this->cleanDate($dm['nextduedate']), 'st' => $st, 'dnr' => !empty($dm['donotrenew']) ? 1 : 0]
            );
            $this->saveMap('tbldomains', $lastId, 'domains', (int) Database::lastInsertId());
            $ins++;
            if (count($logs) < 12) $logs[] = "+ Imported {$currentItem}";
        }
        return ['done' => !$budgetCut && count($rows) < $limit, 'processed' => $adv, 'inserted' => $ins, 'updated' => $upd, 'skipped' => $sk, 'decrypted' => 0, 'nextCursor' => $lastId, 'currentItem' => $currentItem, 'logs' => $logs];
    }

    private function stepInvoicesTx(PDO $src, int $cursor, int $limit, array $filters, float $startedAt): array
    {
        if ($cursor === 0) {
            try {
                foreach ($src->query('SELECT * FROM tblbillableitems ORDER BY id ASC') as $bi) {
                    if ($this->mapId('tblbillableitems', (int) $bi['id'])) continue;
                    $cid = $this->mapId('tblclients', (int) $bi['userid']);
                    if ($cid === 0) continue;
                    $act = (int) $bi['invoiceaction'] === 4 ? 'invoiced' : ((int) $bi['invoiceaction'] > 0 ? 'next_cron' : 'no_invoice');
                    $rec = (int) $bi['recur'] > 0 ? substr($bi['recur'] . ' ' . (string) $bi['recurcycle'], 0, 32) : 'One Time';
                    Database::execute('INSERT INTO billable_items (client_id, description, amount, recur, invoice_action) VALUES (:cid, :d, :a, :r, :ia)', ['cid' => $cid, 'd' => substr((string) $bi['description'], 0, 255), 'a' => (float) $bi['amount'], 'r' => $rec, 'ia' => $act]);
                    $this->saveMap('tblbillableitems', (int) $bi['id'], 'billable_items', (int) Database::lastInsertId());
                }
            } catch (\Throwable) {
            }
        }

        $params = ['cur' => $cursor];
        $where = ['id > :cur', $this->buildInClause('status', $filters['invoice_statuses'], $params, 'is')];
        $stmt = $src->prepare('SELECT * FROM tblinvoices WHERE ' . implode(' AND ', $where) . " ORDER BY id ASC LIMIT {$limit}");
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $ins = 0; $sk = 0; $adv = 0; $lastId = $cursor; $budgetCut = false;
        $logs = []; $currentItem = '';
        $itStmt = $src->prepare('SELECT * FROM tblinvoiceitems WHERE invoiceid = :iid');
        $txStmt = $src->prepare('SELECT * FROM tblaccounts WHERE invoiceid = :iid');
        $ordStmt = $src->prepare('SELECT id FROM tblorders WHERE invoiceid = :iid');

        foreach ($rows as $si) {
            if ($this->budgetExceeded($startedAt, $adv)) { $budgetCut = true; break; }
            $lastId = (int) $si['id'];
            $adv++;
            $ex = $this->mapId('tblinvoices', $lastId);
            $cid = $this->mapId('tblclients', (int) $si['userid']);
            if ($ex > 0 || $cid === 0) { $sk++; continue; }
            $st = in_array($si['status'], ['Draft', 'Unpaid', 'Paid', 'Overdue', 'Cancelled', 'Refunded', 'Collections'], true) ? $si['status'] : 'Unpaid';
            $rawNum = trim((string) ($si['invoicenum'] ?: $lastId));
            $invNum = substr($rawNum, 0, 32);
            if (Database::fetchColumn('SELECT id FROM invoices WHERE invoice_num = :n LIMIT 1', ['n' => $invNum])) {
                $invNum = substr('WHM-' . $rawNum, 0, 32);
            }
            $currentItem = "Invoice #{$invNum} [{$st}] ({$si['total']})";

            Database::execute(
                'INSERT INTO invoices (invoice_num, client_id, date_created, due_date, date_paid, subtotal, credit, tax, tax_rate, total, payment_method, status, notes)
                 VALUES (:num, :cid, :dc, :dd, :dp, :sub, :cr, :tax, :tr, :tot, :pm, :st, :nt)',
                [
                    'num' => $invNum, 'cid' => $cid, 'dc' => $this->cleanDate($si['date']) ?: date('Y-m-d'),
                    'dd'  => $this->cleanDate($si['duedate']) ?: date('Y-m-d'),
                    'dp'  => ($st === 'Paid' && !empty($si['datepaid']) && !str_starts_with((string) $si['datepaid'], '0000')) ? substr((string) $si['datepaid'], 0, 19) : null,
                    'sub' => (float) $si['subtotal'], 'cr' => (float) ($si['credit'] ?? 0), 'tax' => (float) ($si['tax'] ?? 0), 'tr' => (float) ($si['taxrate'] ?? 0),
                    'tot' => (float) $si['total'], 'pm' => substr((string) $si['paymentmethod'], 0, 64), 'st' => $st, 'nt' => (string) ($si['notes'] ?? ''),
                ]
            );
            $newIid = (int) Database::lastInsertId();
            $this->saveMap('tblinvoices', $lastId, 'invoices', $newIid);
            $ordStmt->execute(['iid' => $lastId]);
            foreach ($ordStmt->fetchAll() as $ordMatch) {
                $mappedOid = $this->mapId('tblorders', (int) $ordMatch['id']);
                if ($mappedOid > 0) {
                    Database::execute('UPDATE orders SET invoice_id = :iid WHERE id = :oid', ['iid' => $newIid, 'oid' => $mappedOid]);
                }
            }
            $ins++;
            if (count($logs) < 12) $logs[] = "+ {$currentItem}";

            $itStmt->execute(['iid' => $lastId]);
            foreach ($itStmt->fetchAll() as $ii) {
                $relId = $ii['type'] === 'Hosting' ? $this->mapId('tblhosting', (int) $ii['relid']) : ($ii['type'] === 'Domain' ? $this->mapId('tbldomains', (int) $ii['relid']) : (int) $ii['relid']);
                Database::execute('INSERT INTO invoice_items (invoice_id, client_id, rel_type, rel_id, description, amount, taxed) VALUES (:iid, :cid, :rt, :rid, :d, :a, :tx)', ['iid' => $newIid, 'cid' => $cid, 'rt' => substr((string) ($ii['type'] ?: 'Item'), 0, 32), 'rid' => $relId, 'd' => (string) $ii['description'], 'a' => (float) $ii['amount'], 'tx' => !empty($ii['taxed']) ? 1 : 0]);
            }
            $txStmt->execute(['iid' => $lastId]);
            foreach ($txStmt->fetchAll() as $tx) {
                Database::execute('INSERT INTO transactions (client_id, invoice_id, gateway, trans_id, description, amount_in, fees, amount_out, date) VALUES (:cid, :iid, :gw, :tid, :d, :in, :f, :out, :dt)', ['cid' => $cid, 'iid' => $newIid, 'gw' => substr((string) ($tx['gateway'] ?: 'banktransfer'), 0, 64), 'tid' => substr((string) ($tx['transid'] ?: ('WHM-' . $tx['id'])), 0, 128), 'd' => substr((string) $tx['description'], 0, 255), 'in' => (float) $tx['amountin'], 'f' => (float) $tx['fees'], 'out' => (float) $tx['amountout'], 'dt' => $this->cleanDateTime($tx['date'] ?? null)]);
            }
        }
        return ['done' => !$budgetCut && count($rows) < $limit, 'processed' => $adv, 'inserted' => $ins, 'updated' => 0, 'skipped' => $sk, 'decrypted' => 0, 'nextCursor' => $lastId, 'currentItem' => $currentItem, 'logs' => $logs];
    }

    private function stepQuotesAffiliates(PDO $src): array
    {
        $ins = 0; $sk = 0;
        foreach ($src->query('SELECT * FROM tblquotes ORDER BY id ASC') as $q) {
            if ($this->mapId('tblquotes', (int) $q['id'])) { $sk++; continue; }
            $cid = $this->mapId('tblclients', (int) $q['userid']) ?: null;
            Database::execute('INSERT INTO quotes (client_id, subject, stage, valid_until, total, proposal) VALUES (:cid, :s, :st, :vu, :t, :p)', ['cid' => $cid, 's' => substr((string) $q['subject'], 0, 200), 'st' => (string) $q['stage'], 'vu' => $this->cleanDate($q['validuntil'] ?? null), 't' => (float) $q['total'], 'p' => (string) $q['proposal']]);
            $this->saveMap('tblquotes', (int) $q['id'], 'quotes', (int) Database::lastInsertId());
            $ins++;
        }
        foreach ($src->query('SELECT * FROM tblaffiliates ORDER BY id ASC') as $af) {
            $cid = $this->mapId('tblclients', (int) $af['clientid']);
            if ($cid === 0 || Database::fetchColumn('SELECT id FROM affiliates WHERE client_id = :c LIMIT 1', ['c' => $cid])) { $sk++; continue; }
            Database::execute('INSERT INTO affiliates (client_id, visitors, balance, withdrawn) VALUES (:cid, :v, :b, :w)', ['cid' => $cid, 'v' => (int) $af['visitors'], 'b' => (float) $af['balance'], 'w' => (float) $af['withdrawn']]);
            $ins++;
        }
        foreach ($src->query('SELECT * FROM tblcancelrequests ORDER BY id ASC') as $cr) {
            if ($this->mapId('tblcancelrequests', (int) $cr['id'])) { $sk++; continue; }
            $sid = $this->mapId('tblhosting', (int) $cr['relid']);
            if ($sid === 0) { $sk++; continue; }
            $cid = (int) Database::fetchColumn('SELECT client_id FROM hosting_services WHERE id = :s LIMIT 1', ['s' => $sid]);
            Database::execute('INSERT INTO cancellation_requests (client_id, service_id, type, reason) VALUES (:cid, :sid, :t, :r)', ['cid' => $cid, 'sid' => $sid, 't' => $cr['type'] === 'Immediate' ? 'Immediate' : 'End of Billing Period', 'r' => (string) $cr['reason']]);
            $this->saveMap('tblcancelrequests', (int) $cr['id'], 'cancellation_requests', (int) Database::lastInsertId());
            $ins++;
        }
        return ['done' => true, 'processed' => $ins + $sk, 'inserted' => $ins, 'updated' => 0, 'skipped' => $sk, 'decrypted' => 0, 'currentItem' => 'Quotes, Affiliates & Cancellations', 'logs' => ["Quotes, Affiliates & Cancellations imported ({$ins} added)."]];
    }

    private function stepCustomFieldValues(PDO $src, int $cursor, int $limit, float $startedAt): array
    {
        $hasCfVals = (int) $src->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tblcustomfieldsvalues'")->fetchColumn() > 0;
        if (!$hasCfVals) {
            return ['done' => true, 'processed' => 0, 'inserted' => 0, 'updated' => 0, 'skipped' => 0, 'decrypted' => 0, 'nextCursor' => $cursor, 'currentItem' => '', 'logs' => ['No tblcustomfieldsvalues table found.']];
        }

        $stmt = $src->prepare("SELECT * FROM tblcustomfieldsvalues WHERE id > :cur ORDER BY id ASC LIMIT {$limit}");
        $stmt->execute(['cur' => $cursor]);
        $rows = $stmt->fetchAll();

        $ins = 0; $sk = 0; $adv = 0; $lastId = $cursor; $budgetCut = false;
        foreach ($rows as $cv) {
            if ($this->budgetExceeded($startedAt, $adv)) { $budgetCut = true; break; }
            $lastId = (int) $cv['id'];
            $adv++;
            if ($this->mapId('tblcustomfieldsvalues', $lastId)) { $sk++; continue; }
            $cfMap = Database::fetchOne("SELECT target_table, target_id FROM migration_id_maps WHERE source_table = 'tblcustomfields' AND source_id = :sid LIMIT 1", ['sid' => (int) $cv['fieldid']]);
            if (!$cfMap) { $sk++; continue; }
            $relId = $cfMap['target_table'] === 'custom_client_fields'
                ? $this->mapId('tblclients', (int) $cv['relid'])
                : $this->mapId('tblhosting', (int) $cv['relid']);
            if ($relId <= 0) { $sk++; continue; }
            Database::execute('INSERT INTO custom_field_values (field_id, rel_id, value) VALUES (:fid, :rid, :v)', ['fid' => (int) $cfMap['target_id'], 'rid' => $relId, 'v' => (string) $cv['value']]);
            $this->saveMap('tblcustomfieldsvalues', $lastId, 'custom_field_values', (int) Database::lastInsertId());
            $ins++;
        }
        return ['done' => !$budgetCut && count($rows) < $limit, 'processed' => $adv, 'inserted' => $ins, 'updated' => 0, 'skipped' => $sk, 'decrypted' => 0, 'nextCursor' => $lastId, 'currentItem' => "Custom Field Values ({$ins} synced)", 'logs' => ["Custom field values batch: {$ins} imported, {$sk} skipped."]];
    }

    private function stepSupport(PDO $src, array $cfg, int $cursor, int $limit, array $filters, float $startedAt): array
    {
        if ($cursor === 0) {
            foreach ($src->query('SELECT * FROM tblticketdepartments ORDER BY id ASC') as $td) {
                if ($this->mapId('tblticketdepartments', (int) $td['id'])) continue;
                $decP = WhmcsCrypto::decrypt((string) ($td['password'] ?? ''), $cfg);
                $mc = json_encode(['provider' => 'POP3/IMAP', 'host' => (string) $td['host'], 'port' => (int) ($td['port'] ?: 110), 'email' => (string) $td['login'], 'pass' => $decP]);
                Database::execute('INSERT INTO ticket_departments (name, description, email, clients_only, pipe_replies_only, no_autoresponder, feedback_request, hidden, sort_order, mail_config) VALUES (:n, :d, :e, :co, :pr, :na, :fr, :h, :ord, :mc)', ['n' => substr((string) $td['name'], 0, 100), 'd' => substr((string) $td['description'], 0, 255), 'e' => substr((string) $td['email'], 0, 191), 'co' => !empty($td['clientsonly']) ? 1 : 0, 'pr' => !empty($td['piperepliesonly']) ? 1 : 0, 'na' => !empty($td['noautoresponder']) ? 1 : 0, 'fr' => !empty($td['feedback_request']) ? 1 : 0, 'h' => !empty($td['hidden']) ? 1 : 0, 'ord' => (int) $td['order'], 'mc' => $mc]);
                $this->saveMap('tblticketdepartments', (int) $td['id'], 'ticket_departments', (int) Database::lastInsertId());
            }
            foreach ($src->query('SELECT * FROM tblticketspamfilters ORDER BY id ASC') as $sf) {
                $t = in_array($sf['type'], ['sender', 'subject', 'phrase'], true) ? $sf['type'] : 'sender';
                if (!Database::fetchColumn('SELECT id FROM ticket_spam_filters WHERE type = :t AND content = :c LIMIT 1', ['t' => $t, 'c' => substr((string) $sf['content'], 0, 255)])) {
                    Database::execute('INSERT INTO ticket_spam_filters (type, content) VALUES (:t, :c)', ['t' => $t, 'c' => substr((string) $sf['content'], 0, 255)]);
                }
            }
            try {
                foreach ($src->query('SELECT * FROM tblticketescalations ORDER BY id ASC') as $te) {
                    if ($this->mapId('tblticketescalations', (int) $te['id'])) continue;
                    $depts = array_filter(explode(',', (string) ($te['departments'] ?? '')));
                    $firstDept = !empty($depts) ? $this->mapId('tblticketdepartments', (int) reset($depts)) : 0;
                    $statuses = array_filter(explode(',', (string) ($te['statuses'] ?? '')));
                    $priorities = array_filter(explode(',', (string) ($te['priorities'] ?? '')));
                    $newDept = (int) ($te['newdepartment'] ?? 0) > 0 ? $this->mapId('tblticketdepartments', (int) $te['newdepartment']) : 0;
                    Database::execute('INSERT INTO ticket_escalation_rules (name, department_id, match_status, match_priority, elapsed_minutes, new_priority, new_department_id, new_status, notify_admins) VALUES (:n, :did, :ms, :mp, :em, :np, :ndid, :ns, :na)', ['n' => substr((string) $te['name'], 0, 120), 'did' => $firstDept, 'ms' => substr((string) reset($statuses), 0, 40), 'mp' => substr((string) reset($priorities), 0, 20), 'em' => max(1, (int) $te['timeelapsed']), 'np' => substr((string) ($te['newpriority'] ?? ''), 0, 20), 'ndid' => $newDept, 'ns' => substr((string) ($te['newstatus'] ?? ''), 0, 40), 'na' => trim((string) ($te['notify'] ?? '')) !== '' ? 1 : 0]);
                    $this->saveMap('tblticketescalations', (int) $te['id'], 'ticket_escalation_rules', (int) Database::lastInsertId());
                }
            } catch (\Throwable) {
            }
        }

        $params = ['cur' => $cursor];
        $where = ['id > :cur'];
        if (($filters['ticket_mode'] ?? 'all') === 'open') {
            $where[] = "status != 'Closed'";
        }
        $stmt = $src->prepare('SELECT * FROM tbltickets WHERE ' . implode(' AND ', $where) . " ORDER BY id ASC LIMIT {$limit}");
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $ins = 0; $sk = 0; $adv = 0; $lastId = $cursor; $budgetCut = false;
        $logs = []; $currentItem = '';
        $repStmt = $src->prepare('SELECT * FROM tblticketreplies WHERE tid = :id ORDER BY id ASC');

        foreach ($rows as $tk) {
            if ($this->budgetExceeded($startedAt, $adv)) { $budgetCut = true; break; }
            $lastId = (int) $tk['id'];
            $adv++;
            if ($this->mapId('tbltickets', $lastId)) { $sk++; continue; }
            $tid = substr((string) ($tk['tid'] ?: ('T' . $lastId)), 0, 16);
            if (Database::fetchColumn('SELECT id FROM tickets WHERE tid = :t LIMIT 1', ['t' => $tid])) {
                $tid = substr($tid . '-' . $lastId, 0, 16);
            }
            $did = $this->mapId('tblticketdepartments', (int) $tk['did']) ?: 1;
            $cid = $this->mapId('tblclients', (int) $tk['userid']) ?: null;
            $pri = in_array($tk['urgency'], ['Low', 'Medium', 'High'], true) ? $tk['urgency'] : 'High';
            $st  = in_array($tk['status'], ['Open', 'Answered', 'Customer-Reply', 'On Hold', 'In Progress', 'Closed'], true) ? $tk['status'] : 'Open';
            Database::execute(
                'INSERT INTO tickets (tid, department_id, client_id, name, email, subject, priority, status, last_reply_at, created_at) VALUES (:tid, :did, :cid, :nm, :em, :sub, :pri, :st, :lr, :ca)',
                ['tid' => $tid, 'did' => $did, 'cid' => $cid, 'nm' => substr((string) $tk['name'], 0, 120), 'em' => substr((string) $tk['email'], 0, 191), 'sub' => substr((string) $tk['title'], 0, 255), 'pri' => $pri, 'st' => $st, 'lr' => $this->cleanDateTime($tk['lastreply'] ?? null), 'ca' => $this->cleanDateTime($tk['date'] ?? null)]
            );
            $newTid = (int) Database::lastInsertId();
            $this->saveMap('tbltickets', $lastId, 'tickets', $newTid);
            if (trim((string) $tk['message']) !== '') {
                Database::execute('INSERT INTO ticket_replies (ticket_id, client_id, message, created_at) VALUES (:tid, :cid, :msg, :ca)', ['tid' => $newTid, 'cid' => $cid, 'msg' => (string) $tk['message'], 'ca' => $this->cleanDateTime($tk['date'] ?? null)]);
            }
            $repStmt->execute(['id' => $lastId]);
            foreach ($repStmt->fetchAll() as $rp) {
                Database::execute('INSERT INTO ticket_replies (ticket_id, client_id, admin_id, message, created_at) VALUES (:tid, :cid, :aid, :msg, :ca)', ['tid' => $newTid, 'cid' => $rp['admin'] === '' ? $cid : null, 'aid' => $rp['admin'] !== '' ? 1 : null, 'msg' => (string) $rp['message'], 'ca' => $this->cleanDateTime($rp['date'] ?? null)]);
            }
            $ins++;
            $currentItem = "Ticket #{$tid}: " . substr((string) $tk['title'], 0, 50) . " [{$st}]";
            if (count($logs) < 12) $logs[] = "+ {$currentItem}";
        }
        return ['done' => !$budgetCut && count($rows) < $limit, 'processed' => $adv, 'inserted' => $ins, 'updated' => 0, 'skipped' => $sk, 'decrypted' => 0, 'nextCursor' => $lastId, 'currentItem' => $currentItem, 'logs' => $logs];
    }

    private function stepContentTemplates(PDO $src): array
    {
        $ins = 0; $sk = 0;
        foreach ($src->query("SELECT * FROM tblemailtemplates WHERE language = '' ORDER BY id ASC") as $et) {
            $name = substr(trim((string) $et['name']), 0, 120);
            if ($name === '') continue;
            if (Database::fetchColumn('SELECT id FROM email_templates WHERE name = :n LIMIT 1', ['n' => $name])) { $sk++; continue; }
            Database::execute(
                'INSERT INTO email_templates (type, name, subject, message, disabled, from_name, from_email, copy_to, plain_text) VALUES (:t, :n, :s, :m, :d, :fn, :fe, :ct, :pt)',
                ['t' => substr((string) ($et['type'] ?: 'general'), 0, 32), 'n' => $name, 's' => substr((string) $et['subject'], 0, 255), 'm' => (string) $et['message'], 'd' => !empty($et['disabled']) ? 1 : 0, 'fn' => substr((string) ($et['fromname'] ?? ''), 0, 120), 'fe' => substr((string) ($et['fromemail'] ?? ''), 0, 191), 'ct' => substr((string) ($et['copyto'] ?? ''), 0, 255), 'pt' => !empty($et['plaintext']) ? 1 : 0]
            );
            $ins++;
        }
        foreach ($src->query('SELECT * FROM tblknowledgebasecats ORDER BY id ASC') as $kc) {
            if ($this->mapId('tblknowledgebasecats', (int) $kc['id'])) { $sk++; continue; }
            Database::execute('INSERT INTO knowledgebase_categories (name, description, hidden) VALUES (:n, :d, :h)', ['n' => substr((string) $kc['name'], 0, 120), 'd' => (string) $kc['description'], 'h' => !empty($kc['hidden']) ? 1 : 0]);
            $this->saveMap('tblknowledgebasecats', (int) $kc['id'], 'knowledgebase_categories', (int) Database::lastInsertId());
            $ins++;
        }
        $kbLinks = [];
        try {
            foreach ($src->query('SELECT categoryid, articleid FROM tblknowledgebaselinks') as $kl) {
                if (!isset($kbLinks[(int) $kl['articleid']])) $kbLinks[(int) $kl['articleid']] = (int) $kl['categoryid'];
            }
        } catch (\Throwable) {
        }
        $defaultKbCat = (int) (Database::fetchColumn('SELECT id FROM knowledgebase_categories ORDER BY id ASC LIMIT 1') ?: 1);
        foreach ($src->query("SELECT * FROM tblknowledgebase WHERE language = '' ORDER BY id ASC") as $ka) {
            if ($this->mapId('tblknowledgebase', (int) $ka['id'])) { $sk++; continue; }
            $srcCatId = $kbLinks[(int) $ka['id']] ?? (int) ($ka['parentid'] ?? 0);
            $catId = $this->mapId('tblknowledgebasecats', $srcCatId) ?: $defaultKbCat;
            Database::execute('INSERT INTO knowledgebase_articles (category_id, title, article, views) VALUES (:cid, :t, :a, :v)', ['cid' => $catId, 't' => substr((string) $ka['title'], 0, 200), 'a' => (string) $ka['article'], 'v' => max(0, (int) $ka['views'])]);
            $this->saveMap('tblknowledgebase', (int) $ka['id'], 'knowledgebase_articles', (int) Database::lastInsertId());
            $ins++;
        }
        foreach ($src->query('SELECT * FROM tblannouncements ORDER BY id ASC') as $an) {
            if ($this->mapId('tblannouncements', (int) $an['id'])) { $sk++; continue; }
            Database::execute('INSERT INTO announcements (title, body, published, published_at) VALUES (:t, :b, :p, :pa)', ['t' => substr((string) $an['title'], 0, 200), 'b' => (string) $an['announcement'], 'p' => !empty($an['published']) ? 1 : 0, 'pa' => $this->cleanDateTime($an['date'] ?? null)]);
            $this->saveMap('tblannouncements', (int) $an['id'], 'announcements', (int) Database::lastInsertId());
            $ins++;
        }
        try {
            $prCats = [];
            try {
                foreach ($src->query('SELECT id, name FROM tblticketpredefinedcats') as $pc) {
                    $prCats[(int) $pc['id']] = (string) $pc['name'];
                }
            } catch (\Throwable) {
            }
            foreach ($src->query('SELECT * FROM tblticketpredefinedreplies ORDER BY id ASC') as $pr) {
                if ($this->mapId('tblticketpredefinedreplies', (int) $pr['id'])) { $sk++; continue; }
                $catName = substr((string) ($prCats[(int) ($pr['catid'] ?? 0)] ?? 'General'), 0, 100) ?: 'General';
                Database::execute('INSERT INTO predefined_replies (category, title, reply) VALUES (:c, :t, :r)', ['c' => $catName, 't' => substr((string) $pr['name'], 0, 150), 'r' => (string) $pr['reply']]);
                $this->saveMap('tblticketpredefinedreplies', (int) $pr['id'], 'predefined_replies', (int) Database::lastInsertId());
                $ins++;
            }
        } catch (\Throwable) {
        }
        try {
            $dlCats = [];
            try {
                foreach ($src->query('SELECT id, name FROM tbldownloadcats') as $dc) {
                    $dlCats[(int) $dc['id']] = (string) $dc['name'];
                }
            } catch (\Throwable) {
            }
            foreach ($src->query('SELECT * FROM tbldownloads ORDER BY id ASC') as $dl) {
                if ($this->mapId('tbldownloads', (int) $dl['id'])) { $sk++; continue; }
                $cat = substr((string) ($dlCats[(int) ($dl['category'] ?? 0)] ?? 'General'), 0, 80) ?: 'General';
                Database::execute(
                    'INSERT INTO downloads (title, category, file_url, description, downloads_count) VALUES (:t, :c, :u, :d, :cnt)',
                    ['t' => substr((string) $dl['title'], 0, 160), 'c' => $cat, 'u' => substr((string) ($dl['location'] ?? ''), 0, 255), 'd' => (string) ($dl['description'] ?? ''), 'cnt' => max(0, (int) ($dl['downloads'] ?? 0))]
                );
                $this->saveMap('tbldownloads', (int) $dl['id'], 'downloads', (int) Database::lastInsertId());
                $ins++;
            }
        } catch (\Throwable) {
        }
        try {
            foreach ($src->query('SELECT * FROM tbltodolist ORDER BY id ASC') as $td) {
                if ($this->mapId('tbltodolist', (int) $td['id'])) { $sk++; continue; }
                $st = in_array($td['status'], ['New', 'Pending', 'In Progress', 'Completed', 'Postponed'], true) ? $td['status'] : 'Pending';
                Database::execute(
                    'INSERT INTO todos (title, description, status, due_date) VALUES (:t, :d, :st, :dd)',
                    ['t' => substr((string) $td['title'], 0, 200), 'd' => (string) ($td['description'] ?? ''), 'st' => $st, 'dd' => $this->cleanDate($td['duedate'] ?? null)]
                );
                $this->saveMap('tbltodolist', (int) $td['id'], 'todos', (int) Database::lastInsertId());
                $ins++;
            }
        } catch (\Throwable) {
        }
        return ['done' => true, 'processed' => $ins + $sk, 'inserted' => $ins, 'updated' => 0, 'skipped' => $sk, 'decrypted' => 0, 'currentItem' => 'Templates, KB, Downloads & To-Do', 'logs' => ["Templates, KB, Announcements, Replies, Downloads & To-Do imported ({$ins} added)."]];
    }
}
