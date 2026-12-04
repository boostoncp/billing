<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Crypto;
use App\Core\Database;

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

    public static function runServerClientAction(int $serviceId, string $action, array $extra = []): array
    {
        $svc = Database::fetchOne(
            'SELECT hs.*, p.server_module, p.module_config, s.hostname, s.port, s.use_ssl, s.username AS server_user, s.api_token_enc, c.email AS client_email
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
        if (!is_file($file)) {
            return ['ok' => false, 'error' => "Server module '{$module}' missing."];
        }
        require_once $file;
        $fn = $module . '_' . $action;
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
        $modCfg = json_decode((string) ($svc['module_config'] ?? '{}'), true) ?: [];

        $params = array_merge([
            'service_id'      => $serviceId,
            'domain'          => (string) $svc['domain'],
            'username'        => (string) $svc['username'],
            'client_email'    => (string) ($svc['client_email'] ?? ''),
            'package'         => (string) ($modCfg['package'] ?? 'default'),
            'server_hostname' => (string) ($svc['hostname'] ?? ''),
            'server_port'     => (int) ($svc['port'] ?? 8443),
            'server_ssl'      => (bool) ($svc['use_ssl'] ?? true),
            'server_user'     => (string) ($svc['server_user'] ?? 'root'),
            'server_token'    => $tok,
        ], $extra);

        $res = $fn($params);
        if (is_array($res)) {
            return ['ok' => empty($res['error']), 'data' => $res, 'error' => $res['error'] ?? ''];
        }
        return ['ok' => $res === 'success', 'data' => $res, 'error' => $res === 'success' ? '' : (string) $res];
    }

    public static function runRegistrarAction(array $domainRow, string $action, array $extra = []): array
    {
        $reg = preg_replace('/[^a-z0-9_]/i', '', (string) ($domainRow['registrar'] ?: 'manual'));
        $file = base_path("modules/registrars/{$reg}/{$reg}.php");
        if (!is_file($file)) {
            $file = base_path('modules/registrars/manual/manual.php');
            $reg  = 'manual';
        }
        if (!is_file($file)) {
            return ['ok' => false, 'error' => 'Registrar module not found.'];
        }
        require_once $file;
        $fn = $reg . '_' . $action;
        if (!function_exists($fn)) {
            return ['ok' => false, 'error' => "Action '{$action}' not supported by registrar {$reg}."];
        }
        $params = array_merge([
            'domain_id' => (int) $domainRow['id'],
            'domain'    => (string) $domainRow['domain'],
            'ns1'       => (string) ($domainRow['ns1'] ?? ''),
            'ns2'       => (string) ($domainRow['ns2'] ?? ''),
            'ns3'       => (string) ($domainRow['ns3'] ?? ''),
            'ns4'       => (string) ($domainRow['ns4'] ?? ''),
            'lock'      => !empty($domainRow['registrar_lock']),
        ], $extra);

        $res = $fn($params);
        return is_array($res)
            ? ['ok' => empty($res['error']), 'data' => $res, 'error' => (string) ($res['error'] ?? '')]
            : ['ok' => $res === 'success', 'data' => $res, 'error' => $res === 'success' ? '' : (string) $res];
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
