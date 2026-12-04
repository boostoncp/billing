<?php
declare(strict_types=1);

namespace App\Services;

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
        if (Settings::get('sequential_paid_numbering', '0') === '1') {
            $seq = max(1, (int) Settings::get('sequential_paid_next', '1'));
            $fmt = trim(Settings::get('sequential_paid_format', 'INV-{NUMBER}')) ?: 'INV-{NUMBER}';
            $paidNum = str_replace('{NUMBER}', str_pad((string) $seq, 5, '0', STR_PAD_LEFT), $fmt);
            Database::execute('UPDATE invoices SET invoice_num = :num WHERE id = :id', ['num' => $paidNum, 'id' => $invoiceId]);
            Settings::set('sequential_paid_next', (string) ($seq + 1));
        }

        $items = Database::fetchAll(
            "SELECT ii.rel_id, hs.status AS svc_status, hs.order_id, p.auto_setup
             FROM invoice_items ii
             INNER JOIN hosting_services hs ON hs.id = ii.rel_id
             LEFT JOIN products p ON p.id = hs.product_id
             WHERE ii.invoice_id = :iid AND ii.rel_type = 'Hosting' AND ii.rel_id > 0",
            ['iid' => $invoiceId]
        );
        foreach ($items as $it) {
            if (($it['svc_status'] ?? '') === 'Pending' && in_array($it['auto_setup'] ?? 'on_payment', ['on_payment', 'on_order'], true)) {
                $res = self::runAction((int) $it['rel_id'], 'CreateAccount');
                if (!empty($res['ok']) && !empty($it['order_id'])) {
                    Database::execute("UPDATE orders SET status = 'Active' WHERE id = :oid", ['oid' => (int) $it['order_id']]);
                }
            }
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
                }
            } elseif (Settings::get('auto_renew_on_payment', '1') === '1' && ($dRow['status'] ?? '') === 'Active') {
                ModuleLoader::runRegistrarAction($dRow, 'RenewDomain');
            }
        }
    }

    public static function runAction(int $serviceId, string $action, ?int $adminId = null): array
    {
        $service = Database::fetchOne(
            'SELECT hs.*, p.name AS product_name, p.server_module, p.server_group_id, p.module_config, s.hostname, s.ip_address AS server_ip, s.port, s.use_ssl, s.username AS server_user, s.password_enc AS server_pass_enc, s.api_token_enc, c.email AS client_email, c.first_name AS client_first, c.last_name AS client_last, c.phone AS client_phone, c.address1 AS client_addr1, c.city AS client_city, c.country AS client_country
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
            HookEngine::run('AfterModule' . $action, ['service_id' => $serviceId]);
            if ($action === 'CreateAccount') {
                MailerService::sendTemplate('Hosting Account Welcome Email', (int) $service['client_id'], [
                    'product_name'    => (string) ($service['product_name'] ?: 'Hosting Service'),
                    'domain'          => (string) ($service['domain'] ?: '—'),
                    'username'        => (string) ($service['username'] ?: '—'),
                    'server_hostname' => (string) ($service['hostname'] ?: '—'),
                ]);
            }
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
