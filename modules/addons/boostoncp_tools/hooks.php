<?php
declare(strict_types=1);

add_hook('AfterModuleCreateAccount', 10, static function (array $vars): void {
    $cfg = \App\Services\ModuleLoader::getAddonSettings('boostoncp_tools');
    if (($cfg['enable_hook_logging'] ?? '0') !== '1') {
        return;
    }
    \App\Core\Database::execute(
        'INSERT INTO activity_logs (description, ip_address, created_at) VALUES (:d, :ip, NOW())',
        ['d' => '[Addon: boostoncp_tools] Provisioned Service #' . (int) ($vars['service_id'] ?? 0), 'ip' => client_ip()]
    );
});
