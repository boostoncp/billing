<?php
ob_start();
?>
<div class="d-flex align-items-center justify-content-between mb-3">
  <h1 class="h5 fw-semibold mb-0">Servers</h1>
  <a href="<?= e(admin_url('setup')) ?>" class="btn btn-sm btn-outline-secondary">&larr; System Settings</a>
</div>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<div class="card mb-4">
  <div class="card-header"><h3 class="card-title">Add New Server</h3></div>
  <div class="card-body">
    <form method="post" action="<?= e(admin_url('setup/servers')) ?>">
      <?= \App\Core\Csrf::field() ?>
      <div class="row g-3">
        <div class="col-md-4"><label class="form-label">Server Name *</label><input type="text" name="name" class="form-control" placeholder="Booston Node 1" required></div>
        <div class="col-md-4"><label class="form-label">Hostname *</label><input type="text" name="hostname" class="form-control" placeholder="node1.boostonserver.com" required></div>
        <div class="col-md-4"><label class="form-label">IP Address</label><input type="text" name="ip_address" class="form-control" placeholder="192.0.2.1"></div>
        <div class="col-md-3">
          <label class="form-label">Module</label>
          <select name="module" class="form-select">
            <option value="boostoncp">BoostonCP (Native)</option>
            <option value="cpanel">cPanel / WHM</option>
            <option value="directadmin">DirectAdmin</option>
            <option value="virtualizor">Virtualizor</option>
          </select>
        </div>
        <div class="col-md-2"><label class="form-label">Port</label><input type="number" name="port" class="form-control" value="8443"></div>
        <div class="col-md-2"><label class="form-label">Username / Key</label><input type="text" name="username" class="form-control" value="root"></div>
        <div class="col-md-3"><label class="form-label">API Token (AES-256 Encrypted)</label><input type="password" name="api_token" class="form-control"></div>
        <div class="col-md-2 d-flex align-items-end">
          <label class="form-check mb-2"><input class="form-check-input" type="checkbox" name="use_ssl" checked><span class="form-check-label">Use SSL</span></label>
        </div>
        <div class="col-md-6"><label class="form-label">Primary Nameserver</label><input type="text" name="ns1" class="form-control" placeholder="ns1.yourdomain.com"></div>
        <div class="col-md-6"><label class="form-label">Secondary Nameserver</label><input type="text" name="ns2" class="form-control" placeholder="ns2.yourdomain.com"></div>
      </div>
      <div class="mt-3"><button type="submit" class="btn btn-primary btn-sm">Add Server</button></div>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-header"><h3 class="card-title">Configured Servers</h3></div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead><tr><th>ID</th><th>Name</th><th>Hostname</th><th>Module</th><th>Port</th><th>Accounts</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach (($servers ?? []) as $s): ?>
          <tr>
            <td>#<?= (int) $s['id'] ?></td>
            <td class="fw-medium"><?= e($s['name']) ?></td>
            <td><?= e($s['hostname']) ?></td>
            <td><span class="badge text-bg-light border"><?= e($s['module']) ?></span></td>
            <td><?= (int) $s['port'] ?></td>
            <td><?= (int) $s['active_accounts'] ?> / <?= (int) $s['max_accounts'] ?></td>
            <td><span class="badge <?= $s['disabled'] ? 'bg-secondary-subtle text-secondary' : 'bg-success-lt' ?>"><?= $s['disabled'] ? 'Disabled' : 'Active' ?></span></td>
            <td class="d-flex gap-1">
              <form method="post" action="<?= e(admin_url('setup/servers/' . $s['id'] . '/test')) ?>" class="m-0">
                <?= \App\Core\Csrf::field() ?>
                <button type="submit" class="btn btn-sm btn-outline-primary">Test Connection</button>
              </form>
              <form method="post" action="<?= e(admin_url('setup/servers/' . $s['id'] . '/delete')) ?>" class="m-0" onsubmit="return confirm('Delete this server?')">
                <?= \App\Core\Csrf::field() ?>
                <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($servers)): ?><tr><td colspan="8" class="text-center text-secondary py-4">No servers added yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
