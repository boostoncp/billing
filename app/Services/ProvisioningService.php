<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Cache;
use App\Core\Crypto;
use App\Core\Database;
use App\Core\HookEngine;
use App\Core\Settings;
use App\Core\WhmcsBridge;

/**
 * Executes WHMCS-style server provisioning lifecycle actions.
 */
final class ProvisioningService
{
    public static function pickDefaultServer(string $module = 'boostoncp', int $groupId = 0): ?array
    {
        if ($groupId > 0) {
            $fillType = (string) Database::fetchColumn('SELECT fill_type FROM server_groups WHERE id = :gid LIMIT 1', ['gid' => $groupId]);
            if ($fillType === 'fill_until_full') {
                $srv = Database::fetchOne(
                    'SELECT * FROM servers WHERE group_id = :gid AND disabled = 0 AND active_accounts < max_accounts ORDER BY id ASC LIMIT 1',
                    ['gid' => $groupId]
                );
                if ($srv) {
                    return $srv;
                }
            }
            $srv = Database::fetchOne(
                'SELECT * FROM servers WHERE group_id = :gid AND disabled = 0 ORDER BY active_accounts ASC, id ASC LIMIT 1',
                ['gid' => $groupId]
            );
            if ($srv) {
                return $srv;
            }
        }
        $srv = Database::fetchOne(
            'SELECT * FROM servers WHERE module = :m AND disabled = 0 ORDER BY active_accounts ASC, id ASC LIMIT 1',
            ['m' => $module ?: 'boostoncp']
        );
        return $srv ?: Database::fetchOne('SELECT * FROM servers WHERE disabled = 0 ORDER BY active_accounts ASC, id ASC LIMIT 1');
    }

    public static function syncServerAccountCount(int $serverId): void
    {
        if ($serverId <= 0) {
            return;
        }
        $cnt = (int) Database::fetchColumn(
            "SELECT COUNT(*) FROM hosting_services WHERE server_id = :sid AND status = 'Active'",
            ['sid' => $serverId]
        );
        Database::execute('UPDATE servers SET active_accounts = :c WHERE id = :sid', ['c' => $cnt, 'sid' => $serverId]);
    }

    public static function provisionPaidInvoice(int $invoiceId): void
    {
        if (Settings::get('enable_email_verification', '1') === '1' && Settings::get('require_email_verify_provision', '0') === '1') {
            $invCl = Database::fetchOne(
                'SELECT c.id, c.email_verified FROM invoices i INNER JOIN clients c ON c.id = i.client_id WHERE i.id = :iid LIMIT 1',
                ['iid' => $invoiceId]
            );
            if ($invCl && isset($invCl['email_verified']) && (int) $invCl['email_verified'] === 0) {
                Database::execute(
                    'INSERT INTO activity_logs (client_id, description, ip_address, created_at) VALUES (:cid, :d, "127.0.0.1", NOW())',
                    ['cid' => (int) $invCl['id'], 'd' => "Provisioning held for Invoice #{$invoiceId} until client email is verified."]
                );
                return;
            }
        }

        if (Settings::get('sequential_paid_numbering', '0') === '1') {
            $seq = max(1, (int) Settings::get('sequential_paid_next', '1'));
            $fmt = trim(Settings::get('sequential_paid_format', 'INV-{NUMBER}')) ?: 'INV-{NUMBER}';
            $paidNum = str_replace('{NUMBER}', str_pad((string) $seq, 5, '0', STR_PAD_LEFT), $fmt);
            Database::execute('UPDATE invoices SET invoice_num = :num WHERE id = :id', ['num' => $paidNum, 'id' => $invoiceId]);
            Settings::set('sequential_paid_next', (string) ($seq + 1));
        }

        // Apply any paid Upgrade items (upgrade_orders table + legacy [pid:X] fallback)
        $upgOrders = Database::fetchAll("SELECT * FROM upgrade_orders WHERE invoice_id = :iid AND status = 'Pending'", ['iid' => $invoiceId]);
        $handledSvcUpg = [];
        foreach ($upgOrders as $uo) {
            $svcId = (int) $uo['service_id'];
            $svc = Database::fetchOne('SELECT id, client_id, product_id, status FROM hosting_services WHERE id = :id LIMIT 1', ['id' => $svcId]);
            if (!$svc) {
                continue;
            }
            $handledSvcUpg[$svcId] = true;
            if (($uo['upgrade_type'] ?? 'package') === 'configoptions') {
                $newCfg = json_decode((string) ($uo['new_config_json'] ?? '[]'), true);
                if (is_array($newCfg)) {
                    ConfigOptionsService::saveServiceConfigOptions($svcId, $newCfg, (int) $svc['product_id']);
                }
                Database::execute('UPDATE hosting_services SET amount = :amt WHERE id = :id', ['amt' => max(0.0, (float) $uo['new_amount']), 'id' => $svcId]);
                Database::execute('INSERT INTO activity_logs (client_id, description, ip_address, created_at) VALUES (:cid, :d, "127.0.0.1", NOW())', ['cid' => (int) $svc['client_id'], 'd' => "Service #{$svcId} configurable options upgraded via Invoice #{$invoiceId}"]);
            } else {
                $newPid = (int) $uo['new_product_id'];
                if ($newPid > 0) {
                    Database::execute('UPDATE hosting_services SET product_id = :pid, amount = :amt WHERE id = :id', ['pid' => $newPid, 'amt' => max(0.0, (float) $uo['new_amount']), 'id' => $svcId]);
                    Database::execute('INSERT INTO activity_logs (client_id, description, ip_address, created_at) VALUES (:cid, :d, "127.0.0.1", NOW())', ['cid' => (int) $svc['client_id'], 'd' => "Service #{$svcId} upgraded to product #{$newPid} via Invoice #{$invoiceId}"]);
                }
            }
            Database::execute("UPDATE upgrade_orders SET status = 'Completed' WHERE id = :id", ['id' => (int) $uo['id']]);
            if (($svc['status'] ?? '') === 'Active') {
                self::runAction($svcId, 'ChangePackage');
            }
        }

        $upgItems = Database::fetchAll("SELECT rel_id, description, client_id FROM invoice_items WHERE invoice_id = :iid AND rel_type = 'Upgrade' AND rel_id > 0", ['iid' => $invoiceId]);
        foreach ($upgItems as $ui) {
            if (!empty($handledSvcUpg[(int) $ui['rel_id']])) {
                continue;
            }
            if (preg_match('/\[pid:(\d+)\]/', (string) $ui['description'], $m)) {
                $newPid = (int) $m[1];
                $svc = Database::fetchOne('SELECT id, billing_cycle, status FROM hosting_services WHERE id = :id LIMIT 1', ['id' => (int) $ui['rel_id']]);
                if ($svc && $newPid > 0) {
                    $cycleCol = ConfigOptionsService::cycleColumn((string) $svc['billing_cycle'])['col'];
                    $newPrice = (float) Database::fetchColumn("SELECT {$cycleCol} FROM product_pricing WHERE product_id = :pid AND currency_id = 1 LIMIT 1", ['pid' => $newPid]);
                    $cfgTotal = ConfigOptionsService::calculateServiceConfigTotal((int) $svc['id'], (string) $svc['billing_cycle']);
                    Database::execute('UPDATE hosting_services SET product_id = :pid, amount = :amt WHERE id = :id', ['pid' => $newPid, 'amt' => max(0.0, $newPrice) + $cfgTotal, 'id' => (int) $svc['id']]);
                    Database::execute('INSERT INTO activity_logs (client_id, description, ip_address, created_at) VALUES (:cid, :d, "127.0.0.1", NOW())', ['cid' => (int) $ui['client_id'], 'd' => "Service #{$svc['id']} upgraded to product #{$newPid} via Invoice #{$invoiceId}"]);
                    if (($svc['status'] ?? '') === 'Active') {
                        self::runAction((int) $svc['id'], 'ChangePackage');
                    }
                }
            }
        }

        // Activate pending service addons or advance next_due_date on renewal payment
        $addonItems = Database::fetchAll("SELECT rel_id, description FROM invoice_items WHERE invoice_id = :iid AND rel_type = 'Addon'", ['iid' => $invoiceId]);
        foreach ($addonItems as $ai) {
            if (preg_match('/\[ha:(\d+)\]/', (string) $ai['description'], $am)) {
                $haId = (int) $am[1];
                $ha = Database::fetchOne('SELECT id, billing_cycle, next_due_date, status FROM hosting_addons WHERE id = :id LIMIT 1', ['id' => $haId]);
                if (!$ha) {
                    continue;
                }
                if (($ha['status'] ?? '') === 'Pending') {
                    Database::execute("UPDATE hosting_addons SET status = 'Active' WHERE id = :id", ['id' => $haId]);
                } elseif (in_array($ha['status'] ?? '', ['Active', 'Suspended'], true)) {
                    $step = ConfigOptionsService::cycleDateOffset((string) ($ha['billing_cycle'] ?? 'Monthly'));
                    $isRen = stripos((string) ($ai['description'] ?? ''), 'renewal') !== false
                        || (!empty($ha['next_due_date']) && $ha['next_due_date'] <= date('Y-m-d'));
                    if ($step !== null && $isRen) {
                        $baseDue = (!empty($ha['next_due_date']) && $ha['next_due_date'] > date('Y-m-d'))
                            ? (string) $ha['next_due_date']
                            : date('Y-m-d');
                        $newDue = date('Y-m-d', strtotime($baseDue . ' ' . $step));
                        Database::execute("UPDATE hosting_addons SET status = 'Active', next_due_date = :due WHERE id = :id", ['due' => $newDue, 'id' => $haId]);
                    } elseif (($ha['status'] ?? '') === 'Suspended') {
                        Database::execute("UPDATE hosting_addons SET status = 'Active' WHERE id = :id", ['id' => $haId]);
                    }
                }
            }
        }

        AffiliateService::recordPaidInvoiceCommission($invoiceId);

        $items = Database::fetchAll(
            "SELECT ii.rel_id, ii.description, hs.status AS svc_status, hs.order_id, hs.billing_cycle, hs.next_due_date, p.auto_setup
             FROM invoice_items ii
             INNER JOIN hosting_services hs ON hs.id = ii.rel_id
             LEFT JOIN products p ON p.id = hs.product_id
             WHERE ii.invoice_id = :iid AND ii.rel_type = 'Hosting' AND ii.rel_id > 0",
            ['iid' => $invoiceId]
        );
        $cycleMap = [
            'Monthly'       => '+1 month',
            'Quarterly'     => '+3 months',
            'Semi-Annually' => '+6 months',
            'Annually'      => '+1 year',
            'Biennially'    => '+2 years',
            'Triennially'   => '+3 years',
        ];
        foreach ($items as $it) {
            $svcId = (int) $it['rel_id'];
            $svcStatus = (string) ($it['svc_status'] ?? '');
            if ($svcStatus === 'Pending' && in_array($it['auto_setup'] ?? 'on_payment', ['on_payment', 'on_order'], true)) {
                $res = self::runAction($svcId, 'CreateAccount');
                if (!empty($res['ok']) && !empty($it['order_id'])) {
                    Database::execute("UPDATE orders SET status = 'Active' WHERE id = :oid", ['oid' => (int) $it['order_id']]);
                }
            } elseif ($svcStatus === 'Suspended' || $svcStatus === 'Active') {
                if ($svcStatus === 'Suspended' && Settings::get('cron_auto_unsuspend', '1') === '1') {
                    self::runAction($svcId, 'UnsuspendAccount');
                }
                // Advance next_due_date on renewal payment
                $step = $cycleMap[(string) ($it['billing_cycle'] ?? 'Monthly')] ?? null;
                $isRenewal = stripos((string) ($it['description'] ?? ''), 'renewal') !== false
                    || (!empty($it['next_due_date']) && $it['next_due_date'] <= date('Y-m-d'));
                if ($step !== null && $isRenewal) {
                    $baseDue = (!empty($it['next_due_date']) && $it['next_due_date'] > date('Y-m-d'))
                        ? (string) $it['next_due_date']
                        : date('Y-m-d');
                    $newDue = date('Y-m-d', strtotime($baseDue . ' ' . $step));
                    Database::execute('UPDATE hosting_services SET next_due_date = :due WHERE id = :id', ['due' => $newDue, 'id' => $svcId]);
                }
            }
        }

        // Credit client wallet for paid AddFunds deposit invoices
        $addFundsItems = Database::fetchAll(
            "SELECT client_id, amount FROM invoice_items WHERE invoice_id = :iid AND rel_type = 'AddFunds' AND amount > 0",
            ['iid' => $invoiceId]
        );
        foreach ($addFundsItems as $af) {
            Database::execute(
                'UPDATE clients SET credit = credit + :amt WHERE id = :cid',
                ['amt' => (float) $af['amount'], 'cid' => (int) $af['client_id']]
            );
        }

        // Auto-provision Pending Domains (Registration / Transfer)
        $pendingDomains = Database::fetchAll(
            "SELECT ii.description, d.*
             FROM invoice_items ii
             INNER JOIN domains d ON d.id = ii.rel_id
             WHERE ii.invoice_id = :iid AND ii.rel_type = 'Domain' AND ii.rel_id > 0",
            ['iid' => $invoiceId]
        );
        foreach ($pendingDomains as $dRow) {
            if (($dRow['status'] ?? '') === 'Pending') {
                $isTransfer = stripos((string) ($dRow['description'] ?? ''), 'transfer') !== false;
                $cmd = $isTransfer ? 'TransferDomain' : 'RegisterDomain';
                $extra = [];
                if ($isTransfer && !empty($dRow['order_id'])) {
                    $ord = Database::fetchOne('SELECT notes FROM orders WHERE id = :oid LIMIT 1', ['oid' => (int) $dRow['order_id']]);
                    if ($ord && preg_match('/EPP:([^\s|]+)/', (string) ($ord['notes'] ?? ''), $em)) {
                        $extra['transfersecret'] = $em[1];
                        $extra['eppcode']        = $em[1];
                    }
                }
                $dRes = ModuleLoader::runRegistrarAction($dRow, $cmd, $extra);
                if (!empty($dRes['ok'])) {
                    Database::execute("UPDATE domains SET status = 'Active' WHERE id = :id", ['id' => (int) $dRow['id']]);
                    if (!empty($dRow['order_id'])) {
                        Database::execute("UPDATE orders SET status = 'Active' WHERE id = :oid", ['oid' => (int) $dRow['order_id']]);
                    }
                    MailerService::sendTemplate(
                        $isTransfer ? 'Domain Transfer Initiated' : 'Domain Registration Confirmation',
                        (int) $dRow['client_id'],
                        [
                            'domain'     => (string) $dRow['domain'],
                            'reg_period' => (string) ($dRow['registration_period'] ?? 1),
                        ]
                    );
                }
            } elseif (Settings::get('auto_renew_on_payment', '1') === '1' && in_array($dRow['status'] ?? '', ['Active', 'Expired'], true)) {
                $yrs = max(1, (int) ($dRow['registration_period'] ?? 1));
                if (preg_match('/(\d+)\s*Year/i', (string) ($dRow['description'] ?? ''), $ym)) {
                    $yrs = max(1, min(10, (int) $ym[1]));
                }
                $dRes = ModuleLoader::runRegistrarAction(array_merge($dRow, ['registration_period' => $yrs]), 'RenewDomain');
                if (!empty($dRes['ok'])) {
                    $baseExp = (!empty($dRow['expiry_date']) && $dRow['expiry_date'] > date('Y-m-d')) ? (string) $dRow['expiry_date'] : date('Y-m-d');
                    $newExp = date('Y-m-d', strtotime($baseExp . " +{$yrs} year"));
                    Database::execute(
                        "UPDATE domains SET expiry_date = :exp, next_due_date = :due, status = 'Active' WHERE id = :id",
                        ['exp' => $newExp, 'due' => $newExp, 'id' => (int) $dRow['id']]
                    );
                    MailerService::sendTemplate('Domain Renewal Confirmation', (int) $dRow['client_id'], [
                        'domain'      => (string) $dRow['domain'],
                        'expiry_date' => $newExp,
                    ]);
                } else {
                    MailerService::sendAdminTemplate('Admin: Domain Renewal Failed', [
                        'domain'        => (string) $dRow['domain'],
                        'error_message' => (string) ($dRes['error'] ?? 'Registrar renewal failed'),
                    ]);
                }
            }
        }
    }

    public static function runAction(int $serviceId, string $action, ?int $adminId = null): array
    {
        $service = Database::fetchOne(
            'SELECT hs.*, p.name AS product_name, p.type AS product_type, p.server_module, p.server_group_id, p.module_config, s.hostname, s.ip_address AS server_ip, s.port, s.use_ssl, s.username AS server_user, s.password_enc AS server_pass_enc, s.api_token_enc, c.email AS client_email, c.first_name AS client_first, c.last_name AS client_last, c.phone AS client_phone, c.address1 AS client_addr1, c.city AS client_city, c.country AS client_country
             FROM hosting_services hs
             LEFT JOIN products p ON p.id = hs.product_id
             LEFT JOIN servers s ON s.id = hs.server_id
             LEFT JOIN clients c ON c.id = hs.client_id
             WHERE hs.id = :id LIMIT 1',
            ['id' => $serviceId]
        );

        if (!$service) {
            return ['ok' => false, 'message' => 'Service not found.'];
        }

        $module = preg_replace('/[^a-z0-9_]/i', '', (string) ($service['server_module'] ?: 'boostoncp'));
        if (empty($service['server_id']) || empty($service['hostname'])) {
            $fallbackSrv = self::pickDefaultServer($module, (int) ($service['server_group_id'] ?? 0));
            if ($fallbackSrv) {
                Database::execute('UPDATE hosting_services SET server_id = :sid WHERE id = :id', ['sid' => (int) $fallbackSrv['id'], 'id' => $serviceId]);
                $service['server_id']    = (int) $fallbackSrv['id'];
                $service['hostname']     = $fallbackSrv['hostname'];
                $service['server_ip']    = $fallbackSrv['ip_address'];
                $service['port']         = $fallbackSrv['port'];
                $service['use_ssl']      = $fallbackSrv['use_ssl'];
                $service['server_user']  = $fallbackSrv['username'];
                $service['api_token_enc'] = $fallbackSrv['api_token_enc'];
            }
        }
        $moduleFile = base_path("modules/servers/{$module}/{$module}.php");
        if (!is_file($moduleFile) || !WhmcsBridge::includeModule($moduleFile)) {
            return ['ok' => false, 'message' => "Server module '{$module}' not found."];
        }
        $fn = $module . '_' . $action;
        if (!function_exists($fn)) {
            return ['ok' => false, 'message' => "Action '{$action}' is not supported by module '{$module}'."];
        }

        $servicePass = '';
        if (!empty($service['password_enc']) && defined('APP_KEY') && APP_KEY !== '') {
            try {
                $servicePass = Crypto::decrypt((string) $service['password_enc'], APP_KEY);
            } catch (\Throwable) {
                $servicePass = '';
            }
        }
        if ($action === 'CreateAccount') {
            if ($servicePass === '') {
                $servicePass = bin2hex(random_bytes(6));
                if (defined('APP_KEY') && APP_KEY !== '') {
                    Database::execute(
                        'UPDATE hosting_services SET password_enc = :p WHERE id = :id',
                        ['p' => Crypto::encrypt($servicePass, APP_KEY), 'id' => $serviceId]
                    );
                }
            }
            if (trim((string) ($service['username'] ?? '')) === '') {
                $genUser = 'u' . (int) $service['client_id'] . substr(bin2hex(random_bytes(3)), 0, 5);
                $service['username'] = $genUser;
                Database::execute('UPDATE hosting_services SET username = :u WHERE id = :id', ['u' => $genUser, 'id' => $serviceId]);
            }
        }

        $serverToken = '';
        if (!empty($service['api_token_enc']) && defined('APP_KEY') && APP_KEY !== '') {
            try {
                $serverToken = Crypto::decrypt((string) $service['api_token_enc'], APP_KEY);
            } catch (\Throwable) {
                $serverToken = '';
            }
        }

        $serverPass = '';
        if (!empty($service['server_pass_enc']) && defined('APP_KEY') && APP_KEY !== '') {
            try {
                $serverPass = Crypto::decrypt((string) $service['server_pass_enc'], APP_KEY);
            } catch (\Throwable) {
            }
        }

        $modCfg = json_decode((string) ($service['module_config'] ?? '{}'), true) ?: [];
        $useSsl = (bool) ($service['use_ssl'] ?? true);
        $pkg = (string) ($modCfg['package'] ?? 'default');
        $cfgDetails = ConfigOptionsService::getServiceConfigDetails($serviceId);
        $cfRows = Database::fetchAll(
            'SELECT pcf.field_name, cfv.value FROM product_custom_fields pcf LEFT JOIN custom_field_values cfv ON cfv.field_id = pcf.id AND cfv.rel_id = :sid WHERE pcf.product_id = :pid',
            ['sid' => $serviceId, 'pid' => (int) ($service['product_id'] ?? 0)]
        );
        $customFieldsMap = [];
        foreach ($cfRows as $cfr) {
            $customFieldsMap[(string) $cfr['field_name']] = (string) ($cfr['value'] ?? '');
        }

        $params = [
            // Booston Billing Native Params
            'service_id'      => $serviceId,
            'domain'          => (string) $service['domain'],
            'username'        => (string) $service['username'],
            'password'        => $servicePass,
            'client_email'    => (string) ($service['client_email'] ?? ''),
            'package'         => $pkg,
            'suspend_reason'  => (string) ($service['suspend_reason'] ?? ''),
            'server_hostname' => (string) ($service['hostname'] ?? ''),
            'server_ip'       => (string) ($service['server_ip'] ?? ''),
            'server_port'     => (int) ($service['port'] ?? 2087),
            'server_ssl'      => $useSsl,
            'server_user'     => (string) ($service['server_user'] ?? 'root'),
            'server_token'    => $serverToken,
            // WHMCS Compatibility Params
            'serviceid'       => $serviceId,
            'userid'          => (int) $service['client_id'],
            'packageid'       => (int) $service['product_id'],
            'server'          => true,
            'serverhostname'  => (string) ($service['hostname'] ?? ''),
            'serverip'        => (string) ($service['server_ip'] ?? ''),
            'serverport'      => (string) ($service['port'] ?? '2087'),
            'serversecure'    => $useSsl ? 'on' : '',
            'serverusername'  => (string) ($service['server_user'] ?? 'root'),
            'serverpassword'  => $serverPass,
            'serveraccesshash'=> $serverToken,
            'configoption1'   => $pkg,
            'configoptions'   => $cfgDetails['params'],
            'customfields'    => $customFieldsMap,
            'suspendreason'   => (string) ($service['suspend_reason'] ?? ''),
            'clientsdetails'  => [
                'userid'      => (int) $service['client_id'],
                'firstname'   => (string) ($service['client_first'] ?? ''),
                'lastname'    => (string) ($service['client_last'] ?? ''),
                'email'       => (string) ($service['client_email'] ?? ''),
                'phonenumber' => (string) ($service['client_phone'] ?? ''),
                'address1'    => (string) ($service['client_addr1'] ?? ''),
                'city'        => (string) ($service['client_city'] ?? ''),
                'country'     => (string) ($service['client_country'] ?? 'BD'),
            ],
        ];

        $result = (string) $fn($params);
        $ok = ($result === 'success');

        if ($ok) {
            $newStatus = match ($action) {
                'CreateAccount', 'UnsuspendAccount' => 'Active',
                'SuspendAccount' => 'Suspended',
                'TerminateAccount' => 'Terminated',
                default => (string) $service['status'],
            };
            Database::execute('UPDATE hosting_services SET status = :st WHERE id = :id', ['st' => $newStatus, 'id' => $serviceId]);
            if ($action === 'CreateAccount' && empty($service['dedicated_ip']) && !empty($service['server_ip'])) {
                Database::execute('UPDATE hosting_services SET dedicated_ip = :ip WHERE id = :id', ['ip' => $service['server_ip'], 'id' => $serviceId]);
            }
            if (!empty($service['server_id'])) {
                self::syncServerAccountCount((int) $service['server_id']);
            }
            if ($action === 'TerminateAccount') {
                Database::execute(
                    "UPDATE cancellation_requests SET status = 'Completed' WHERE service_id = :sid AND status = 'Pending'",
                    ['sid' => $serviceId]
                );
                Cache::forget('admin:dashboard:stats');
            }
            HookEngine::run('AfterModule' . $action, ['service_id' => $serviceId]);
            if ($action === 'CreateAccount') {
                $customTpl = trim((string) ($modCfg['welcome_email'] ?? ''));
                $defaultTplByType = match ((string) ($service['product_type'] ?? 'hostingaccount')) {
                    'server'          => 'Dedicated/VPS Server Welcome Email',
                    'reselleraccount' => 'Reseller Account Welcome Email',
                    'other'           => 'Other Product/Service Welcome Email',
                    default           => 'Hosting Account Welcome Email',
                };
                $tplToSend = $customTpl !== '' ? $customTpl : $defaultTplByType;
                MailerService::sendTemplate($tplToSend, (int) $service['client_id'], [
                    'product_name'    => (string) ($service['product_name'] ?: 'Hosting Service'),
                    'domain'          => (string) ($service['domain'] ?: '—'),
                    'username'        => (string) ($service['username'] ?: '—'),
                    'server_hostname' => (string) ($service['hostname'] ?: '—'),
                ]);
            } elseif ($action === 'SuspendAccount' && Settings::get('cron_send_suspend_email', '1') === '1') {
                MailerService::sendTemplate('Service Suspension Notification', (int) $service['client_id'], [
                    'product_name'   => (string) ($service['product_name'] ?: 'Hosting Service'),
                    'domain'         => (string) ($service['domain'] ?: '—'),
                    'suspend_reason' => (string) ($service['suspend_reason'] ?: 'Overdue on Payment'),
                ]);
            } elseif ($action === 'UnsuspendAccount' && Settings::get('cron_send_unsuspend_email', '1') === '1') {
                MailerService::sendTemplate('Service Unsuspension Notification', (int) $service['client_id'], [
                    'product_name' => (string) ($service['product_name'] ?: 'Hosting Service'),
                    'domain'       => (string) ($service['domain'] ?: '—'),
                ]);
            }
        } elseif ($action === 'CreateAccount') {
            MailerService::sendAdminTemplate('Admin: Automatic Setup Failed', [
                'service_id'    => (string) $serviceId,
                'product_name'  => (string) ($service['product_name'] ?: 'Hosting Service'),
                'domain'        => (string) ($service['domain'] ?: '—'),
                'error_message' => $result,
            ]);
        }

        Database::execute(
            'INSERT INTO activity_logs (admin_id, client_id, description, ip_address, created_at) VALUES (:aid, :cid, :desc, :ip, NOW())',
            [
                'aid'  => $adminId,
                'cid'  => (int) $service['client_id'],
                'desc' => "Module {$action} on Service #{$serviceId}: " . ($ok ? 'Success' : $result),
                'ip'   => client_ip(),
            ]
        );

        return ['ok' => $ok, 'message' => $ok ? "{$action} completed successfully." : $result];
    }
}
