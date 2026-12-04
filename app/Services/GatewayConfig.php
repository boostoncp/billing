<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Crypto;
use App\Core\Database;

/**
 * Loads and stores AES-256-GCM encrypted payment gateway module settings.
 */
final class GatewayConfig
{
    private const SECRET_KEYS = ['app_secret', 'password', 'secret_key', 'store_pass', 'private_key', 'webhook_secret'];

    public static function getAll(string $module): array
    {
        $rows = Database::fetchAll(
            "SELECT setting_key, setting_value, is_encrypted FROM module_configs WHERE module_type = 'gateway' AND module_name = :m",
            ['m' => $module]
        );
        $out = [];
        foreach ($rows as $r) {
            $val = (string) ($r['setting_value'] ?? '');
            if (!empty($r['is_encrypted']) && $val !== '' && defined('APP_KEY') && APP_KEY !== '') {
                try {
                    $val = Crypto::decrypt($val, APP_KEY);
                } catch (\Throwable) {
                    $val = '';
                }
            }
            $out[(string) $r['setting_key']] = $val;
        }
        return $out;
    }

    public static function saveAll(string $module, array $fields): void
    {
        foreach ($fields as $key => $value) {
            $cleanKey = preg_replace('/[^a-z0-9_]/i', '', (string) $key);
            if ($cleanKey === '') {
                continue;
            }
            $val = trim((string) $value);
            $isSecret = in_array($cleanKey, self::SECRET_KEYS, true);
            if ($isSecret && $val === '') {
                continue; // preserve existing secret if left blank
            }
            $enc = 0;
            if ($isSecret && $val !== '' && defined('APP_KEY') && APP_KEY !== '') {
                $val = Crypto::encrypt($val, APP_KEY);
                $enc = 1;
            }
            Database::execute(
                "INSERT INTO module_configs (module_type, module_name, setting_key, setting_value, is_encrypted)
                 VALUES ('gateway', :m, :k, :v, :e)
                 ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), is_encrypted = VALUES(is_encrypted)",
                ['m' => $module, 'k' => $cleanKey, 'v' => $val, 'e' => $enc]
            );
        }
    }
}
