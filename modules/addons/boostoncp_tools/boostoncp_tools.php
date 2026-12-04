<?php
declare(strict_types=1);

/**
 * Built-in Example Addon Module: BoostonCP Sync & Tools
 * Drop any custom WHMCS-compatible addon folder under modules/addons/<slug>/<slug>.php
 */

function boostoncp_tools_config(): array
{
    return [
        'name'        => 'BoostonCP Sync & Diagnostics',
        'description' => 'Sync server packages, inspect BoostonCP provisioning health, and log lifecycle hooks.',
        'version'     => '1.0.0',
        'author'      => 'BoostonCP',
        'fields'      => [
            'enable_hook_logging' => [
                'FriendlyName' => 'Log Lifecycle Hooks',
                'Type'         => 'yesno',
                'Description'  => 'Record AfterModuleCreateAccount events into activity_logs',
            ],
            'panel_label' => [
                'FriendlyName' => 'Panel Button Label',
                'Type'         => 'text',
                'Default'      => 'BoostonCP Control Panel',
            ],
        ],
    ];
}

function boostoncp_tools_activate(): array
{
    return ['status' => 'success', 'description' => 'BoostonCP Sync & Diagnostics activated.'];
}

function boostoncp_tools_deactivate(): array
{
    return ['status' => 'success', 'description' => 'BoostonCP Sync & Diagnostics deactivated.'];
}

function boostoncp_tools_output(array $vars): void
{
    $servers = \App\Core\Database::fetchAll('SELECT id, name, hostname, type, disabled FROM servers ORDER BY id ASC');
    $servicesCount = (int) \App\Core\Database::fetchColumn("SELECT COUNT(*) FROM hosting_services WHERE status = 'Active'");
    ?>
    <div class="row g-3 mb-3">
      <div class="col-md-4"><div class="card"><div class="card-body"><div class="fs-4 fw-semibold"><?= count($servers) ?></div><div class="small text-secondary">Configured Servers</div></div></div></div>
      <div class="col-md-4"><div class="card"><div class="card-body"><div class="fs-4 fw-semibold"><?= $servicesCount ?></div><div class="small text-secondary">Active Hosting Services</div></div></div></div>
      <div class="col-md-4"><div class="card"><div class="card-body"><div class="fs-6 fw-semibold"><?= e(($vars['enable_hook_logging'] ?? '0') === '1' ? 'Enabled' : 'Disabled') ?></div><div class="small text-secondary">Hook Lifecycle Logging</div></div></div></div>
    </div>
    <div class="card">
      <div class="card-header"><h3 class="card-title">Connected Server Nodes</h3></div>
      <div class="table-responsive">
        <table class="table table-sm mb-0">
          <thead><tr><th>Name</th><th>Hostname</th><th>Module</th><th>Status</th></tr></thead>
          <tbody>
            <?php foreach ($servers as $s): ?>
              <tr>
                <td class="fw-medium"><?= e($s['name']) ?></td>
                <td><code><?= e($s['hostname']) ?></code></td>
                <td><?= e($s['type']) ?></td>
                <td><?= empty($s['disabled']) ? '<span class="badge bg-success-lt">Enabled</span>' : '<span class="badge bg-secondary">Disabled</span>' ?></td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($servers)): ?><tr><td colspan="4" class="text-center text-secondary py-3">No servers added yet.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php
}
