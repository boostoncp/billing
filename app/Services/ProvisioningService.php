<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Crypto;
use App\Core\Database;
use App\Core\HookEngine;

/**
 * Executes WHMCS-style server provisioning lifecycle actions.
 */
final class ProvisioningService
{
    public static function runAction(int $serviceId, string $action, ?int $adminId = null): array
    {
        $service = Database::fetchOne(
            'SELECT hs.*, p.name AS product_name, p.server_module, p.module_config, s.hostname, s.ip_address AS server_ip, s.port, s.use_ssl, s.username AS server_user, s.password_enc AS server_pass_enc, s.api_token_enc, c.email AS client_email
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
        $moduleFile = base_path("modules/servers/{$module}/{$module}.php");
        if (!is_file($moduleFile)) {
            return ['ok' => false, 'message' => "Server module '{$module}' not found."];
        }

        require_once $moduleFile;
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

        $modCfg = json_decode((string) ($service['module_config'] ?? '{}'), true) ?: [];

        $params = [
            'service_id'      => $serviceId,
            'domain'          => (string) $service['domain'],
            'username'        => (string) $service['username'],
            'password'        => $servicePass,
            'client_email'    => (string) ($service['client_email'] ?? ''),
            'package'         => (string) ($modCfg['package'] ?? 'default'),
            'suspend_reason'  => (string) ($service['suspend_reason'] ?? ''),
            'server_hostname' => (string) ($service['hostname'] ?? ''),
            'server_ip'       => (string) ($service['server_ip'] ?? ''),
            'server_port'     => (int) ($service['port'] ?? 2087),
            'server_ssl'      => (bool) ($service['use_ssl'] ?? true),
            'server_user'     => (string) ($service['server_user'] ?? 'root'),
            'server_token'    => $serverToken,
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
