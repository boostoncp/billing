<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Crypto;
use App\Core\Database;
use App\Core\WhmcsBridge;

/**
 * Dynamic discovery and execution for Server & Registrar modules.
 */
final class ModuleLoader
{
    public static function listServerModules(): array
    {
        return self::scanModules('modules/servers');
    }

    public static function listRegistrarModules(): array
    {
        return self::scanModules('modules/registrars');
    }

    public static function listGatewayModules(): array
    {
        $dir = base_path('modules/gateways');
        if (!is_dir($dir)) {
            return [];
        }
        $out = [];
        foreach (glob($dir . DIRECTORY_SEPARATOR . '*.php') ?: [] as $f) {
            $out[] = basename($f, '.php');
        }
        sort($out);
        return $out;
    }

    public static function listAddonModules(): array
    {
        return self::scanModules('modules/addons');
    }

    public static function getAddonMeta(string $slug): array
    {
        $slug = preg_replace('/[^a-z0-9_]/i', '', $slug);
        $file = base_path("modules/addons/{$slug}/{$slug}.php");
        $meta = ['name' => ucwords(str_replace('_', ' ', $slug)), 'description' => '', 'version' => '1.0', 'author' => '', 'fields' => []];
        if (!WhmcsBridge::includeModule($file)) {
            return $meta;
        }
        $fn = $slug . '_config';
        if (function_exists($fn)) {
            $res = (array) $fn();
            $meta = array_merge($meta, $res);
        }
        return $meta;
    }

    public static function getGatewaySchema(string $slug): array
    {
        $slug = preg_replace('/[^a-z0-9_]/i', '', $slug);
        $file = base_path("modules/gateways/{$slug}.php");
        $meta = ['name' => ucfirst($slug), 'fields' => []];
        if (!WhmcsBridge::includeModule($file)) {
            return $meta;
        }
        $nativeFn = $slug . '_config_fields';
        if (function_exists($nativeFn)) {
            $meta['fields'] = (array) $nativeFn();
            return $meta;
        }
        $whmcsFn = $slug . '_config';
        if (function_exists($whmcsFn)) {
            $raw = (array) $whmcsFn();
            foreach ($raw as $key => $def) {
                if (!is_array($def)) {
                    continue;
                }
                if ($key === 'FriendlyName') {
                    $meta['name'] = (string) ($def['Value'] ?? $meta['name']);
                    continue;
                }
                $type = strtolower((string) ($def['Type'] ?? 'text'));
                if ($type === 'system') {
                    continue;
                }
                $meta['fields'][] = [
                    'key'     => (string) $key,
                    'label'   => (string) ($def['FriendlyName'] ?? $key),
                    'type'    => match ($type) {
                        'password' => 'password',
                        'yesno'    => 'yesno',
                        'textarea' => 'textarea',
                        'dropdown' => 'dropdown',
                        default    => 'text',
                    },
                    'default' => (string) ($def['Default'] ?? $def['Value'] ?? ''),
                    'options' => $def['Options'] ?? [],
                    'desc'    => (string) ($def['Description'] ?? ''),
                ];
            }
        }
        return $meta;
    }

    public static function getRegistrarSchema(string $slug): array
    {
        $slug = preg_replace('/[^a-z0-9_]/i', '', $slug);
        $file = base_path("modules/registrars/{$slug}/{$slug}.php");
        $meta = ['name' => ucfirst($slug), 'fields' => []];
        if (!WhmcsBridge::includeModule($file)) {
            return $meta;
        }
        $metaFn = $slug . '_MetaData';
        if (function_exists($metaFn)) {
            $m = (array) $metaFn();
            if (!empty($m['DisplayName'])) {
                $meta['name'] = (string) $m['DisplayName'];
            }
        }
        $cfgFn = $slug . '_getConfigArray';
        if (function_exists($cfgFn)) {
            $raw = (array) $cfgFn();
            foreach ($raw as $key => $def) {
                if (!is_array($def) || strtolower((string) ($def['Type'] ?? '')) === 'system') {
                    continue;
                }
                if ($key === 'FriendlyName') {
                    $meta['name'] = (string) ($def['Value'] ?? $meta['name']);
                    continue;
                }
                $type = strtolower((string) ($def['Type'] ?? 'text'));
                $meta['fields'][] = [
                    'key'     => (string) $key,
                    'label'   => (string) ($def['FriendlyName'] ?? $key),
                    'type'    => $type === 'password' ? 'password' : ($type === 'yesno' ? 'yesno' : 'text'),
                    'default' => (string) ($def['Default'] ?? $def['Value'] ?? ''),
                    'desc'    => (string) ($def['Description'] ?? ''),
                ];
            }
        }
        return $meta;
    }

    public static function getRegistrarSettings(string $slug): array
    {
        $rows = Database::fetchAll(
            "SELECT setting_key, setting_value, is_encrypted FROM module_configs WHERE module_type = 'registrar' AND module_name = :m",
            ['m' => $slug]
        );
        $out = [];
        foreach ($rows as $r) {
            $val = (string) ($r['setting_value'] ?? '');
            if (!empty($r['is_encrypted']) && $val !== '' && defined('APP_KEY') && APP_KEY !== '') {
                try {
                    $val = Crypto::decrypt($val, APP_KEY);
                } catch (\Throwable) {
                }
            }
            $out[(string) $r['setting_key']] = $val;
        }
        return $out;
    }

    public static function saveRegistrarSettings(string $slug, array $posted): void
    {
        $schema = self::getRegistrarSchema($slug);
        foreach ($schema['fields'] as $f) {
            $key = $f['key'];
            $val = $f['type'] === 'yesno' ? (!empty($posted[$key]) ? 'on' : '') : trim((string) ($posted[$key] ?? ''));
            $enc = ($f['type'] === 'password' || str_contains(strtolower($key), 'key') || str_contains(strtolower($key), 'secret') || str_contains(strtolower($key), 'pass')) ? 1 : 0;
            if ($enc && $val === '') {
                continue;
            }
            $storeVal = ($enc && $val !== '' && defined('APP_KEY') && APP_KEY !== '') ? Crypto::encrypt($val, APP_KEY) : $val;
            Database::execute(
                "INSERT INTO module_configs (module_type, module_name, setting_key, setting_value, is_encrypted)
                 VALUES ('registrar', :m, :k, :v, :e)
                 ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), is_encrypted = VALUES(is_encrypted)",
                ['m' => $slug, 'k' => $key, 'v' => $storeVal, 'e' => $enc]
            );
        }
    }

    public static function isAddonActive(string $slug): bool
    {
        $val = Database::fetchColumn(
            "SELECT setting_value FROM module_configs WHERE module_type = 'addon' AND module_name = :m AND setting_key = 'active' LIMIT 1",
            ['m' => $slug]
        );
        return $val === '1';
    }

    public static function activeAddonModules(): array
    {
        try {
            $rows = Database::fetchAll("SELECT module_name FROM module_configs WHERE module_type = 'addon' AND setting_key = 'active' AND setting_value = '1'");
            return array_column($rows, 'module_name');
        } catch (\Throwable) {
            return [];
        }
    }

    public static function getAddonSettings(string $slug): array
    {
        $rows = Database::fetchAll(
            "SELECT setting_key, setting_value, is_encrypted FROM module_configs WHERE module_type = 'addon' AND module_name = :m",
            ['m' => $slug]
        );
        $out = [];
        foreach ($rows as $r) {
            $val = (string) ($r['setting_value'] ?? '');
            if (!empty($r['is_encrypted']) && $val !== '' && defined('APP_KEY') && APP_KEY !== '') {
                try {
                    $val = Crypto::decrypt($val, APP_KEY);
                } catch (\Throwable) {
                }
            }
            $out[(string) $r['setting_key']] = $val;
        }
        return $out;
    }

    public static function toggleAddon(string $slug, bool $activate): array
    {
        $slug = preg_replace('/[^a-z0-9_]/i', '', $slug);
        $file = base_path("modules/addons/{$slug}/{$slug}.php");
        if (!is_file($file)) {
            return ['status' => 'error', 'description' => 'Addon module not found.'];
        }
        require_once $file;
        $fn = $slug . ($activate ? '_activate' : '_deactivate');
        if (function_exists($fn)) {
            $res = $fn();
            if (is_array($res) && ($res['status'] ?? '') === 'error') {
                return $res;
            }
        }
        Database::execute(
            "INSERT INTO module_configs (module_type, module_name, setting_key, setting_value, is_encrypted)
             VALUES ('addon', :m, 'active', :v, 0)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)",
            ['m' => $slug, 'v' => $activate ? '1' : '0']
        );
        return ['status' => 'success', 'description' => $activate ? 'Addon activated.' : 'Addon deactivated.'];
    }

    public static function saveAddonSettings(string $slug, array $posted): void
    {
        $meta = self::getAddonMeta($slug);
        foreach (($meta['fields'] ?? []) as $key => $def) {
            $type = $def['Type'] ?? 'text';
            if ($type === 'yesno') {
                $val = !empty($posted[$key]) ? '1' : '0';
            } else {
                $val = trim((string) ($posted[$key] ?? ''));
            }
            $isEnc = ($type === 'password') ? 1 : 0;
            if ($isEnc && $val === '') {
                continue;
            }
            $storeVal = ($isEnc && defined('APP_KEY') && APP_KEY !== '') ? Crypto::encrypt($val, APP_KEY) : $val;
            Database::execute(
                "INSERT INTO module_configs (module_type, module_name, setting_key, setting_value, is_encrypted)
                 VALUES ('addon', :m, :k, :v, :e)
                 ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), is_encrypted = VALUES(is_encrypted)",
                ['m' => $slug, 'k' => (string) $key, 'v' => $storeVal, 'e' => $isEnc]
            );
        }
    }

    public static function renderAddonOutput(string $slug): string
    {
        $slug = preg_replace('/[^a-z0-9_]/i', '', $slug);
        $file = base_path("modules/addons/{$slug}/{$slug}.php");
        if (!is_file($file)) {
            return '<div class="alert alert-danger">Addon module file missing.</div>';
        }
        require_once $file;
        $fn = $slug . '_output';
        if (!function_exists($fn)) {
            return '<div class="alert alert-info">This addon does not define an admin output page (<code>' . e($fn) . '()</code>).</div>';
        }
        $vars = self::getAddonSettings($slug);
        $vars['modulelink'] = admin_url("addons/{$slug}");
        ob_start();
        $fn($vars);
        return (string) ob_get_clean();
    }

    public static function runServerClientAction(int $serviceId, string $action, array $extra = []): array
    {
        $svc = Database::fetchOne(
            'SELECT hs.*, p.server_module, p.module_config, s.hostname, s.ip_address AS server_ip, s.port, s.use_ssl, s.username AS server_user, s.password_enc AS server_pass_enc, s.api_token_enc, c.email AS client_email
             FROM hosting_services hs
             LEFT JOIN products p ON p.id = hs.product_id
             LEFT JOIN servers s ON s.id = hs.server_id
             LEFT JOIN clients c ON c.id = hs.client_id
             WHERE hs.id = :id LIMIT 1',
            ['id' => $serviceId]
        );
        if (!$svc) {
            return ['ok' => false, 'error' => 'Service not found.'];
        }
        $module = preg_replace('/[^a-z0-9_]/i', '', (string) ($svc['server_module'] ?: 'boostoncp'));
        $file = base_path("modules/servers/{$module}/{$module}.php");
        if (!WhmcsBridge::includeModule($file)) {
            return ['ok' => false, 'error' => "Server module '{$module}' missing."];
        }
        $fn = $module . '_' . $action;
        if (!function_exists($fn) && $action === 'ClientAreaLogin' && function_exists($module . '_ServiceSingleSignOn')) {
            $fn = $module . '_ServiceSingleSignOn';
        }
        if (!function_exists($fn)) {
            return ['ok' => false, 'unsupported' => true, 'error' => "Action '{$action}' not supported by {$module}."];
        }

        $tok = '';
        if (!empty($svc['api_token_enc']) && defined('APP_KEY') && APP_KEY !== '') {
            try {
                $tok = Crypto::decrypt((string) $svc['api_token_enc'], APP_KEY);
            } catch (\Throwable) {
            }
        }
        $serverPass = '';
        if (!empty($svc['server_pass_enc']) && defined('APP_KEY') && APP_KEY !== '') {
            try {
                $serverPass = Crypto::decrypt((string) $svc['server_pass_enc'], APP_KEY);
            } catch (\Throwable) {
            }
        }
        $modCfg = json_decode((string) ($svc['module_config'] ?? '{}'), true) ?: [];
        $useSsl = (bool) ($svc['use_ssl'] ?? true);
        $pkg = (string) ($modCfg['package'] ?? 'default');
        $svcPass = '';
        if (!empty($svc['password_enc']) && defined('APP_KEY') && APP_KEY !== '') {
            try {
                $svcPass = Crypto::decrypt((string) $svc['password_enc'], APP_KEY);
            } catch (\Throwable) {
            }
        }
        $cfgDetails = ConfigOptionsService::getServiceConfigDetails($serviceId);
        $cfRows = Database::fetchAll(
            'SELECT pcf.field_name, cfv.value FROM product_custom_fields pcf LEFT JOIN custom_field_values cfv ON cfv.field_id = pcf.id AND cfv.rel_id = :sid WHERE pcf.product_id = :pid',
            ['sid' => $serviceId, 'pid' => (int) ($svc['product_id'] ?? 0)]
        );
        $customFieldsMap = [];
        foreach ($cfRows as $cfr) {
            $customFieldsMap[(string) $cfr['field_name']] = (string) ($cfr['value'] ?? '');
        }
        if (str_starts_with($module, 'virtualizor')) {
            if (empty($_SESSION['tkval'])) {
                $_SESSION['tkval'] = bin2hex(random_bytes(8));
            }
            $_GET['vtoken'] = md5((string) $_SESSION['tkval']);
        }

        $params = array_merge([
            'service_id'      => $serviceId,
            'serviceid'       => $serviceId,
            'pid'             => (int) ($svc['product_id'] ?? 0),
            'packageid'       => (int) ($svc['product_id'] ?? 0),
            'status'          => (string) ($svc['status'] ?? 'Active'),
            'domain'          => (string) $svc['domain'],
            'username'        => (string) $svc['username'],
            'password'        => $svcPass,
            'client_email'    => (string) ($svc['client_email'] ?? ''),
            'package'         => $pkg,
            'configoption1'   => $pkg,
            'configoptions'   => $cfgDetails['params'],
            'customfields'    => $customFieldsMap,
            'server_hostname' => (string) ($svc['hostname'] ?? ''),
            'serverhostname'  => (string) ($svc['hostname'] ?? ''),
            'server_ip'       => (string) ($svc['server_ip'] ?? ''),
            'serverip'        => (string) ($svc['server_ip'] ?? ''),
            'server_port'     => (int) ($svc['port'] ?? 2087),
            'serverport'      => (string) ($svc['port'] ?? '2087'),
            'server_ssl'      => $useSsl,
            'serversecure'    => $useSsl ? 'on' : '',
            'server_user'     => (string) ($svc['server_user'] ?? 'root'),
            'serverusername'  => (string) ($svc['server_user'] ?? 'root'),
            'serverpassword'  => $serverPass,
            'server_token'    => $tok,
            'serveraccesshash'=> $tok,
        ], $extra);

        $res = $fn($params);
        if (is_array($res)) {
            if (!empty($res['redirectTo']) && empty($res['url'])) {
                $res['url'] = $res['redirectTo'];
            }
            return ['ok' => empty($res['error']) && empty($res['errorMsg']), 'data' => $res, 'error' => (string) ($res['error'] ?? $res['errorMsg'] ?? '')];
        }
        return ['ok' => $res === 'success', 'data' => $res, 'error' => $res === 'success' ? '' : (string) $res];
    }

    public static function getServerClientButtons(int $serviceId): array
    {
        $moduleRaw = (string) Database::fetchColumn(
            'SELECT p.server_module FROM hosting_services hs LEFT JOIN products p ON p.id = hs.product_id WHERE hs.id = :id LIMIT 1',
            ['id' => $serviceId]
        );
        $module = preg_replace('/[^a-z0-9_]/i', '', $moduleRaw ?: 'boostoncp');
        $file = base_path("modules/servers/{$module}/{$module}.php");
        if (!WhmcsBridge::includeModule($file)) {
            return [];
        }
        $fn = $module . '_ClientAreaCustomButtonArray';
        if (!function_exists($fn)) {
            return [];
        }
        $svc = Database::fetchOne('SELECT hs.*, p.module_config FROM hosting_services hs LEFT JOIN products p ON p.id = hs.product_id WHERE hs.id = :id LIMIT 1', ['id' => $serviceId]) ?: [];
        try {
            $btns = $fn(['serviceid' => $serviceId, 'status' => $svc['status'] ?? 'Active']);
            return is_array($btns) ? $btns : [];
        } catch (\Throwable) {
            return [];
        }
    }

    public static function getServerResourceSummary(int $serviceId): ?array
    {
        $svc = Database::fetchOne(
            'SELECT hs.*, p.server_module, p.module_config, s.hostname, s.ip_address AS server_ip, s.port, s.use_ssl, s.username AS server_user, s.password_enc AS server_pass_enc, s.api_token_enc
             FROM hosting_services hs
             LEFT JOIN products p ON p.id = hs.product_id
             LEFT JOIN servers s ON s.id = hs.server_id
             WHERE hs.id = :id LIMIT 1',
            ['id' => $serviceId]
        );
        if (!$svc || ($svc['status'] ?? '') !== 'Active') {
            return null;
        }
        $module = preg_replace('/[^a-z0-9_]/i', '', (string) ($svc['server_module'] ?? ''));
        if ($module === 'virtualizor' && !empty($svc['server_ip']) && !empty($svc['api_token_enc'])) {
            $file = base_path("modules/servers/{$module}/{$module}.php");
            if (WhmcsBridge::includeModule($file) && class_exists('Virtualizor_Curl') && function_exists('virtualizor_getvpsid')) {
                try {
                    $tok = defined('APP_KEY') && APP_KEY !== '' ? Crypto::decrypt((string) $svc['api_token_enc'], APP_KEY) : '';
                    $pass = (!empty($svc['server_pass_enc']) && defined('APP_KEY') && APP_KEY !== '') ? Crypto::decrypt((string) $svc['server_pass_enc'], APP_KEY) : '';
                    $params = [
                        'serviceid' => $serviceId,
                        'serverip' => (string) $svc['server_ip'],
                        'serverhostname' => (string) ($svc['hostname'] ?: $svc['server_ip']),
                        'serverport' => (string) ($svc['port'] ?: '4085'),
                        'serversecure' => !empty($svc['use_ssl']) ? 'on' : '',
                        'serverusername' => (string) ($svc['server_user'] ?? 'root'),
                        'serverpassword' => $pass,
                        'serveraccesshash' => $tok,
                    ];
                    $vpsid = \virtualizor_getvpsid($serviceId);
                    if (!empty($vpsid)) {
                        $params['customfields'] = ['vpsid' => $vpsid];
                        $info = \Virtualizor_Curl::action($params, 'act=vpsmanage');
                        if (is_array($info) && !empty($info['info']['vps'])) {
                            $vps = $info['info']['vps'];
                            return [
                                'status'    => !empty($info['info']['status']) ? 'Online' : 'Offline',
                                'vpsid'     => $vps['vpsid'] ?? $vpsid,
                                'hostname'  => $vps['hostname'] ?? $svc['domain'],
                                'ram_mb'    => (int) ($vps['ram'] ?? 0),
                                'disk_gb'   => (int) ($vps['space'] ?? 0),
                                'cores'     => (int) ($vps['cores'] ?? 0),
                                'bw_used'   => round(((float) ($vps['used_bandwidth'] ?? 0)), 2),
                                'bw_limit'  => round(((float) ($vps['bandwidth'] ?? 0)), 2),
                                'ips'       => is_array($vps['ips'] ?? null) ? implode(', ', $vps['ips']) : ($svc['dedicated_ip'] ?: ''),
                            ];
                        }
                    }
                } catch (\Throwable) {
                }
            }
        }
        return null;
    }

    public static function runRegistrarAction(array $domainRow, string $action, array $extra = []): array
    {
        $reg = preg_replace('/[^a-z0-9_]/i', '', (string) ($domainRow['registrar'] ?: 'manual'));
        $file = base_path("modules/registrars/{$reg}/{$reg}.php");
        if (!is_file($file)) {
            $file = base_path('modules/registrars/manual/manual.php');
            $reg  = 'manual';
        }
        if (!WhmcsBridge::includeModule($file)) {
            return ['ok' => false, 'error' => 'Registrar module not found.'];
        }
        $fn = $reg . '_' . $action;
        if (!function_exists($fn)) {
            return ['ok' => false, 'error' => "Action '{$action}' not supported by registrar {$reg}."];
        }
        $dom = (string) $domainRow['domain'];
        [$sld, $tld] = str_contains($dom, '.') ? explode('.', $dom, 2) : [$dom, ''];
        $regSettings = self::getRegistrarSettings($reg);
        $locked = !empty($domainRow['registrar_lock']);
        $client = !empty($domainRow['client_id'])
            ? (Database::fetchOne('SELECT * FROM clients WHERE id = :id LIMIT 1', ['id' => (int) $domainRow['client_id']]) ?: [])
            : [];
        $contact = [
            'firstname'   => (string) ($client['first_name'] ?? ''),
            'lastname'    => (string) ($client['last_name'] ?? ''),
            'companyname' => (string) ($client['company_name'] ?? ''),
            'email'       => (string) ($client['email'] ?? ''),
            'address1'    => (string) ($client['address1'] ?? ''),
            'address2'    => (string) ($client['address2'] ?? ''),
            'city'        => (string) ($client['city'] ?? ''),
            'state'       => (string) ($client['state'] ?? ''),
            'postcode'    => (string) ($client['postcode'] ?? ''),
            'country'     => (string) ($client['country'] ?? 'US'),
            'phonenumber' => (string) ($client['phone'] ?? ''),
        ];
        $adminContact = [];
        foreach ($contact as $ck => $cv) {
            $adminContact['admin' . $ck] = $cv;
        }

        $params = array_merge($regSettings, $contact, $adminContact, [
            'domain_id'    => (int) $domainRow['id'],
            'domainid'     => (int) $domainRow['id'],
            'userid'       => (int) ($domainRow['client_id'] ?? 0),
            'domain'       => $dom,
            'domainname'   => $dom,
            'sld'          => $sld,
            'tld'          => $tld,
            'regperiod'    => (int) ($domainRow['registration_period'] ?? 1),
            'ns1'          => (string) ($domainRow['ns1'] ?? ''),
            'ns2'          => (string) ($domainRow['ns2'] ?? ''),
            'ns3'          => (string) ($domainRow['ns3'] ?? ''),
            'ns4'          => (string) ($domainRow['ns4'] ?? ''),
            'ns5'          => (string) ($domainRow['ns5'] ?? ''),
            'lock'         => $locked,
            'lockenabled'  => $locked ? 'locked' : '',
            'idprotection' => !empty($domainRow['id_protection']),
        ], $extra);
        $params['lockenabled'] = !empty($params['lock']) ? 'locked' : '';

        $res = $fn($params);
        if ($action === 'GetRegistrarLock' && is_string($res)) {
            return ['ok' => true, 'data' => ['locked' => ($res === 'locked')], 'error' => ''];
        }
        return is_array($res)
            ? ['ok' => empty($res['error']), 'data' => $res, 'error' => (string) ($res['error'] ?? '')]
            : ['ok' => $res === 'success' || $res === '', 'data' => $res, 'error' => (string) $res];
    }

    public static function registrarCapabilities(string $slug): array
    {
        $slug = preg_replace('/[^a-z0-9_]/i', '', $slug) ?: 'manual';
        $file = base_path("modules/registrars/{$slug}/{$slug}.php");
        WhmcsBridge::includeModule($file);
        return [
            'RegisterDomain'      => function_exists($slug . '_RegisterDomain'),
            'TransferDomain'      => function_exists($slug . '_TransferDomain'),
            'RenewDomain'         => function_exists($slug . '_RenewDomain'),
            'GetNameservers'      => function_exists($slug . '_GetNameservers'),
            'SaveNameservers'     => function_exists($slug . '_SaveNameservers'),
            'GetRegistrarLock'    => function_exists($slug . '_GetRegistrarLock'),
            'SaveRegistrarLock'   => function_exists($slug . '_SaveRegistrarLock'),
            'GetEPPCode'          => function_exists($slug . '_GetEPPCode') || function_exists($slug . '_GetEppCode'),
            'PrivateNameservers'  => function_exists($slug . '_RegisterNameserver'),
            'ModifyNameserver'    => function_exists($slug . '_ModifyNameserver'),
            'DeleteNameserver'    => function_exists($slug . '_DeleteNameserver'),
            'DNSManagement'       => function_exists($slug . '_GetDNS'),
            'EmailForwarding'     => function_exists($slug . '_GetEmailForwarding'),
            'IDProtectToggle'     => function_exists($slug . '_IDProtectToggle'),
            'ContactDetails'      => function_exists($slug . '_GetContactDetails'),
            'Sync'                => function_exists($slug . '_Sync'),
        ];
    }

    public static function testRegistrarConnection(string $slug, array $overridePosted = []): array
    {
        $slug = preg_replace('/[^a-z0-9_]/i', '', $slug);
        if ($slug === '' || in_array($slug, ['manual', 'email'], true)) {
            return ['ok' => true, 'message' => ucfirst($slug ?: 'manual') . ' is a built-in module and requires no API credentials.'];
        }
        $file = base_path("modules/registrars/{$slug}/{$slug}.php");
        if (!WhmcsBridge::includeModule($file)) {
            return ['ok' => false, 'message' => "Registrar module '{$slug}' not found."];
        }
        if (!empty($overridePosted)) {
            self::saveRegistrarSettings($slug, $overridePosted);
        }
        $cfg = self::getRegistrarSettings($slug);

        try {
            if ($slug === 'porkbun') {
                if (empty($cfg['apikey']) || empty($cfg['secretapikey'])) {
                    return ['ok' => false, 'message' => 'Porkbun API Key and Secret API Key are required.'];
                }
                if (!function_exists('porkbun_apiCall')) {
                    return ['ok' => false, 'message' => 'porkbun_apiCall() not found.'];
                }
                $res = porkbun_apiCall($cfg, 'ping');
                if (($res['status'] ?? '') === 'SUCCESS') {
                    return ['ok' => true, 'message' => 'Connected to Porkbun API! Server IP: ' . ($res['yourIp'] ?? 'Verified')];
                }
                return ['ok' => false, 'message' => (string) ($res['message'] ?? 'Porkbun connection failed.')];
            }

            if ($slug === 'namecheap') {
                $apiFile = base_path('modules/registrars/namecheap/namecheapapi.php');
                if (is_file($apiFile)) {
                    require_once $apiFile;
                }
                $testMode = !empty($cfg['TestMode']);
                $user = $testMode ? (string) ($cfg['SandboxUsername'] ?? '') : (string) ($cfg['Username'] ?? '');
                $key  = $testMode ? (string) ($cfg['SandboxPassword'] ?? '') : (string) ($cfg['Password'] ?? '');
                if ($user === '' || $key === '') {
                    return ['ok' => false, 'message' => $testMode ? 'Namecheap Sandbox Username & Sandbox API Key are required.' : 'Namecheap Username & API Key are required.'];
                }
                if (!class_exists('NamecheapRegistrarApi')) {
                    return ['ok' => false, 'message' => 'NamecheapRegistrarApi class not loaded.'];
                }
                $api = new \NamecheapRegistrarApi($user, $key, $testMode, !empty($cfg['DebugMode']));
                $raw = $api->request('namecheap.users.getBalances', []);
                $parsed = $api->parseResponse($raw);
                $bal = $parsed['UserGetBalancesResult']['@attributes'] ?? [];
                $cur = (string) ($bal['Currency'] ?? 'USD');
                $avail = (string) ($bal['AvailableBalance'] ?? $bal['AccountBalance'] ?? '0.00');
                return ['ok' => true, 'message' => ($testMode ? '[Sandbox] ' : '') . "Connected to Namecheap API! Available Balance: {$avail} {$cur}"];
            }

            if ($slug === 'namesilo') {
                $testMode = !empty($cfg['Test_Mode']);
                $key = $testMode ? (string) ($cfg['Sandbox_API_Key'] ?? '') : (string) ($cfg['Live_API_Key'] ?? '');
                if ($key === '') {
                    return ['ok' => false, 'message' => $testMode ? 'NameSilo Sandbox API Key is required.' : 'NameSilo Live API Key is required.'];
                }
                $base = $testMode ? 'https://sandbox.namesilo.com' : 'https://www.namesilo.com';
                $url  = $base . '/api/getAccountBalance?version=1&type=xml&key=' . urlencode($key);
                $ch = curl_init($url);
                curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15]);
                $raw = curl_exec($ch);
                $err = curl_error($ch);
                if (!is_string($raw) || $raw === '') {
                    return ['ok' => false, 'message' => 'NameSilo connection failed: ' . ($err ?: 'Empty response')];
                }
                $xml = @simplexml_load_string($raw);
                $code = (string) ($xml->reply->code ?? '');
                if ($code === '300') {
                    return ['ok' => true, 'message' => 'Connected to NameSilo API! Balance: $' . (string) ($xml->reply->balance ?? '0.00')];
                }
                return ['ok' => false, 'message' => 'NameSilo API error: ' . (string) ($xml->reply->detail ?? 'Invalid response')];
            }

            if ($slug === 'resellerclub') {
                if (empty($cfg['reseller_id']) || empty($cfg['api_key'])) {
                    return ['ok' => false, 'message' => 'ResellerClub Reseller ID and API Key are required.'];
                }
                $res = resellerclub_call($cfg, '/api/resellers/details.json', []);
                return !empty($res['success'])
                    ? ['ok' => true, 'message' => 'Connected to ResellerClub API!']
                    : ['ok' => false, 'message' => (string) ($res['error'] ?? 'ResellerClub API failed.')];
            }
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }

        return ['ok' => true, 'message' => ucfirst($slug) . ' settings saved cleanly.'];
    }

    private static function scanModules(string $relDir): array
    {
        $dir = base_path($relDir);
        if (!is_dir($dir)) {
            return [];
        }
        $modules = [];
        foreach (scandir($dir) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $modFile = $dir . DIRECTORY_SEPARATOR . $entry . DIRECTORY_SEPARATOR . $entry . '.php';
            if (is_file($modFile)) {
                $modules[] = $entry;
            }
        }
        sort($modules);
        return $modules;
    }
}
