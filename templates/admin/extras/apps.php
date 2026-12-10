<?php
ob_start();
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">Apps &amp; Integrations</h1>
    <div class="small text-secondary">Live inventory of configured provisioning servers, active payment gateways, registrars, addons, and cache engine.</div>
  </div>
</div>

<div class="row g-3 mb-3">
  <div class="col-sm-6 col-lg-3">
    <div class="card h-100"><div class="card-body">
      <div class="small text-secondary">Configured Servers</div>
      <div class="fs-4 fw-semibold"><?= count($servers ?? []) ?></div>
      <a href="<?= e(admin_url('setup/servers')) ?>" class="small text-decoration-none">Manage Servers &rarr;</a>
    </div></div>
  </div>
  <div class="col-sm-6 col-lg-3">
    <div class="card h-100"><div class="card-body">
      <div class="small text-secondary">Active Gateways</div>
      <div class="fs-4 fw-semibold text-success"><?= count($activeGateways ?? []) ?> / <?= count($allGateways ?? []) ?></div>
      <a href="<?= e(admin_url('setup/gateways')) ?>" class="small text-decoration-none">Configure Gateways &rarr;</a>
    </div></div>
  </div>
  <div class="col-sm-6 col-lg-3">
    <div class="card h-100"><div class="card-body">
      <div class="small text-secondary">Domain Registrars</div>
      <div class="fs-4 fw-semibold"><?= count($activeRegs ?? []) ?> configured / <?= count($allRegs ?? []) ?></div>
      <a href="<?= e(admin_url('setup/registrars')) ?>" class="small text-decoration-none">Configure Registrars &rarr;</a>
    </div></div>
  </div>
  <div class="col-sm-6 col-lg-3">
    <div class="card h-100"><div class="card-body">
      <div class="small text-secondary">Addon Modules &amp; Cache</div>
      <div class="fs-4 fw-semibold"><?= count($activeAddons ?? []) ?> / <?= count($allAddons ?? []) ?></div>
      <span class="badge text-bg-light border">Cache: <?= e($cacheDriver ?? 'FILE') ?></span>
      <a href="<?= e(admin_url('addons')) ?>" class="small text-decoration-none ms-2">Manage &rarr;</a>
    </div></div>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title mb-0">Servers &amp; Control Panels</h3>
        <a href="<?= e(admin_url('setup/servers')) ?>" class="btn btn-sm btn-outline-primary py-0 px-2">Configure</a>
      </div>
      <div class="table-responsive">
        <table class="table table-sm mb-0 small">
          <thead><tr><th>Name</th><th>Module</th><th>Accounts</th><th>Status</th></tr></thead>
          <tbody>
            <?php foreach (($servers ?? []) as $s): ?>
              <tr>
                <td class="fw-medium"><?= e($s['name']) ?><div class="text-secondary" style="font-size:.75rem;"><?= e($s['hostname']) ?></div></td>
                <td><code><?= e($s['module']) ?></code></td>
                <td><?= (int) $s['active_accounts'] ?></td>
                <td><span class="badge <?= empty($s['disabled']) ? 'bg-success' : 'bg-secondary' ?>"><?= empty($s['disabled']) ? 'Enabled' : 'Disabled' ?></span></td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($servers)): ?><tr><td colspan="4" class="text-center text-secondary py-3">No servers added yet.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title mb-0">Active Payment Gateways &amp; Registrars</h3>
        <a href="<?= e(admin_url('setup/gateways')) ?>" class="btn btn-sm btn-outline-primary py-0 px-2">Manage</a>
      </div>
      <div class="card-body small">
        <div class="fw-semibold mb-2">Active Gateways</div>
        <div class="d-flex flex-wrap gap-1 mb-3">
          <?php foreach (($activeGateways ?? []) as $gw): ?>
            <span class="badge bg-success"><?= e(ucfirst($gw)) ?></span>
          <?php endforeach; ?>
          <?php if (empty($activeGateways)): ?><span class="text-secondary">No active payment gateways.</span><?php endif; ?>
        </div>
        <div class="fw-semibold mb-2">Available Registrar Modules</div>
        <div class="d-flex flex-wrap gap-1 mb-3">
          <?php foreach (($allRegs ?? []) as $rg): ?>
            <span class="badge <?= in_array($rg, $activeRegs ?? [], true) ? 'bg-primary' : 'text-bg-light border' ?>"><?= e(ucfirst($rg)) ?></span>
          <?php endforeach; ?>
        </div>
        <div class="fw-semibold mb-2">Active Addons</div>
        <div class="d-flex flex-wrap gap-1">
          <?php foreach (($activeAddons ?? []) as $ad): ?>
            <a href="<?= e(admin_url('addons/' . $ad)) ?>" class="badge bg-info text-dark text-decoration-none"><?= e($ad) ?></a>
          <?php endforeach; ?>
          <?php if (empty($activeAddons)): ?><span class="text-secondary">No active addon modules.</span><?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
