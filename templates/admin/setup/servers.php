<?php
ob_start();
$es = $editServer ?? null;
$isEdit = !empty($es);
$actionUrl = $isEdit ? admin_url('setup/servers/' . (int) $es['id'] . '/update') : admin_url('setup/servers');
$curMod = $es['module'] ?? 'boostoncp';
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">Servers</h1>
    <div class="small text-secondary">Configure servers &amp; server groups for automatic provisioning rotation and load balancing.</div>
  </div>
  <div class="d-flex gap-2">
    <a href="<?= e(admin_url('setup/servers?action=newgroup')) ?>" class="btn btn-sm btn-outline-primary">+ Create New Group</a>
    <a href="<?= e(admin_url('setup')) ?>" class="btn btn-sm btn-outline-secondary">&larr; System Settings</a>
  </div>
</div>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<?php if (($groupAction ?? '') === 'newgroup' || (($groupAction ?? '') === 'managegroup' && !empty($editGroup))):
  $eg = $editGroup ?? null;
  $egId = (int) ($eg['id'] ?? 0);
  $egFill = (string) ($eg['fill_type'] ?? 'least_used');
?>
  <div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
      <h3 class="card-title mb-0"><?= $eg ? 'Edit Server Group: ' . e($eg['name']) : 'Create New Server Group' ?></h3>
      <a href="<?= e(admin_url('setup/servers')) ?>" class="btn btn-sm btn-outline-secondary">Cancel</a>
    </div>
    <div class="card-body">
      <form method="post" action="<?= e(admin_url('setup/servers/groups')) ?>" id="bb-srv-group-form">
        <?= \App\Core\Csrf::field() ?>
        <input type="hidden" name="group_id" value="<?= $egId ?>">
        <div class="row g-3">
          <div class="col-md-3"><label class="form-label small fw-medium">Name *</label></div>
          <div class="col-md-9"><input type="text" name="name" class="form-control form-control-sm" value="<?= e($eg['name'] ?? '') ?>" required placeholder="BoostonCP Cluster"></div>

          <div class="col-md-3"><label class="form-label small fw-medium">Fill Type</label></div>
          <div class="col-md-9 small">
            <label class="form-check mb-1"><input type="radio" name="fill_type" value="least_used" class="form-check-input" <?= $egFill === 'least_used' ? 'checked' : '' ?>> Add to the least full server</label>
            <label class="form-check"><input type="radio" name="fill_type" value="fill_until_full" class="form-check-input" <?= $egFill === 'fill_until_full' ? 'checked' : '' ?>> Fill active server until full then switch to next least used</label>
          </div>

          <div class="col-md-3"><label class="form-label small fw-medium">Selected Servers</label></div>
          <div class="col-md-9">
            <div class="row g-2 align-items-center">
              <div class="col-md-5">
                <div class="small text-secondary mb-1">Available Servers</div>
                <select id="bb-avail-servers" multiple class="form-select form-select-sm" size="6">
                  <?php foreach (($servers ?? []) as $sv): if ($egId > 0 && (int) $sv['group_id'] === $egId) continue; ?>
                    <option value="<?= (int) $sv['id'] ?>"><?= e($sv['name']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-2 d-flex flex-column gap-2 align-items-center">
                <button type="button" id="bb-srv-add" class="btn btn-outline-secondary btn-sm w-100">Add &raquo;</button>
                <button type="button" id="bb-srv-rem" class="btn btn-outline-secondary btn-sm w-100">&laquo; Remove</button>
              </div>
              <div class="col-md-5">
                <div class="small text-secondary mb-1">Assigned to Group</div>
                <select name="server_ids[]" id="bb-sel-servers" multiple class="form-select form-select-sm" size="6">
                  <?php foreach (($servers ?? []) as $sv): if ($egId > 0 && (int) $sv['group_id'] === $egId): ?>
                    <option value="<?= (int) $sv['id'] ?>"><?= e($sv['name']) ?></option>
                  <?php endif; endforeach; ?>
                </select>
              </div>
            </div>
          </div>
        </div>
        <div class="mt-3 pt-2 border-top d-flex gap-2">
          <button type="submit" class="btn btn-primary btn-sm">Save Changes</button>
          <a href="<?= e(admin_url('setup/servers')) ?>" class="btn btn-outline-secondary btn-sm">Cancel Changes</a>
        </div>
      </form>
    </div>
  </div>
  <script>
  (function(){
    const av = document.getElementById('bb-avail-servers');
    const sel = document.getElementById('bb-sel-servers');
    document.getElementById('bb-srv-add')?.addEventListener('click', () => {
      Array.from(av.selectedOptions).forEach(o => sel.appendChild(o));
    });
    document.getElementById('bb-srv-rem')?.addEventListener('click', () => {
      Array.from(sel.selectedOptions).forEach(o => av.appendChild(o));
    });
    document.getElementById('bb-srv-group-form')?.addEventListener('submit', () => {
      Array.from(sel.options).forEach(o => o.selected = true);
    });
  })();
  </script>
<?php endif; ?>

<div class="card mb-4">
  <div class="card-header d-flex justify-content-between align-items-center">
    <h3 class="card-title mb-0"><?= $isEdit ? 'Edit Server #' . (int) $es['id'] . ' (' . e($es['name']) . ')' : 'Add New Server' ?></h3>
    <?php if ($isEdit): ?>
      <a href="<?= e(admin_url('setup/servers')) ?>" class="btn btn-sm btn-outline-secondary">Cancel Edit</a>
    <?php endif; ?>
  </div>
  <div class="card-body">
    <form method="post" action="<?= e($actionUrl) ?>" id="bb-server-form">
      <?= \App\Core\Csrf::field() ?>
      <?php if ($isEdit): ?>
        <input type="hidden" name="server_id" value="<?= (int) $es['id'] ?>">
      <?php endif; ?>
      <div class="row g-3">
        <div class="col-md-4"><label class="form-label">Server Name *</label><input type="text" name="name" class="form-control" value="<?= e($es['name'] ?? '') ?>" placeholder="Booston Node 1" required></div>
        <div class="col-md-4"><label class="form-label">Hostname *</label><input type="text" name="hostname" class="form-control" value="<?= e($es['hostname'] ?? '') ?>" placeholder="server.boostonserver.com" required></div>
        <div class="col-md-4"><label class="form-label">IP Address</label><input type="text" name="ip_address" class="form-control" value="<?= e($es['ip_address'] ?? '') ?>" placeholder="103.240.4.33"></div>
        <div class="col-md-3">
          <label class="form-label">Module</label>
          <select name="module" id="bb-server-module" class="form-select">
            <?php foreach (($serverModules ?? ['boostoncp', 'cpanel', 'directadmin', 'virtualizor']) as $mod): ?>
              <option value="<?= e($mod) ?>" <?= $curMod === $mod ? 'selected' : '' ?>><?= e($mod === 'boostoncp' ? 'BoostonCP (Native)' : ucfirst($mod)) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-2"><label class="form-label">Port</label><input type="number" name="port" id="bb-server-port" class="form-control" value="<?= (int) ($es['port'] ?? 2087) ?>"></div>
        <div class="col-md-2"><label class="form-label">Username / Key</label><input type="text" name="username" class="form-control" value="<?= e($es['username'] ?? 'admin') ?>"></div>
        <div class="col-md-3"><label class="form-label">API Token (AES-256 Encrypted)</label><input type="password" name="api_token" class="form-control" placeholder="<?= ($isEdit && !empty($es['api_token_enc'])) ? 'Saved (leave blank to keep)' : 'Enter API Key / Token' ?>"></div>
        <div class="col-md-2 d-flex align-items-end">
          <label class="form-check mb-2"><input class="form-check-input" type="checkbox" name="use_ssl" <?= ($es === null || !empty($es['use_ssl'])) ? 'checked' : '' ?>><span class="form-check-label">Use SSL</span></label>
        </div>
        <div class="col-md-6"><label class="form-label">Primary Nameserver</label><input type="text" name="ns1" class="form-control" value="<?= e($es['nameserver1'] ?? '') ?>" placeholder="ns1.yourdomain.com"></div>
        <div class="col-md-6"><label class="form-label">Secondary Nameserver</label><input type="text" name="ns2" class="form-control" value="<?= e($es['nameserver2'] ?? '') ?>" placeholder="ns2.yourdomain.com"></div>
      </div>

      <div id="bb-server-test-result" class="alert py-2 small mt-3 d-none"></div>

      <div class="mt-3 d-flex flex-wrap gap-2">
        <button type="submit" class="btn btn-primary btn-sm"><?= $isEdit ? 'Save Server Changes' : 'Add Server' ?></button>
        <button type="button" id="bb-test-draft-btn" class="btn btn-outline-primary btn-sm"><i class="bi bi-plug me-1"></i>Test Connection</button>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-header"><h3 class="card-title">Configured Servers</h3></div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead><tr><th>Server Name &amp; Remote Usage Stats</th><th>IP Address</th><th>Billing Usage</th><th>Module / Port</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach (($servers ?? []) as $s):
          $sid = (int) $s['id'];
          $meta = ($remoteStats[$sid] ?? null);
        ?>
          <tr>
            <td>
              <div class="d-flex align-items-center gap-2">
                <span class="fw-semibold"><?= e($s['name']) ?></span>
                <span class="small text-secondary">(<?= e($s['hostname']) ?>)</span>
                <form method="post" action="<?= e(admin_url("setup/servers/{$sid}/refresh-stats")) ?>" class="m-0">
                  <?= \App\Core\Csrf::field() ?>
                  <button type="submit" class="btn btn-sm btn-outline-secondary py-0 px-1" title="Refresh Remote Stats"><i class="bi bi-arrow-clockwise"></i></button>
                </form>
              </div>
              <?php if (!empty($meta['success'])): ?>
                <div class="small text-secondary mt-1">
                  <strong>Remote Accounts:</strong> <?= (int) $meta['accounts'] ?>
                  (Active: <?= (int) $meta['active_accounts'] ?> | Suspended: <?= (int) $meta['suspended_accounts'] ?>)
                  <?php if (($meta['load_1'] ?? '') !== ''): ?> &bull; Load: <?= e($meta['load_1']) ?><?php endif; ?>
                  <?php if (!empty($meta['panel_version'])): ?> &bull; BoostonCP v<?= e($meta['panel_version']) ?><?php endif; ?>
                </div>
              <?php else: ?>
                <div class="small text-secondary mt-1">Click <i class="bi bi-arrow-clockwise"></i> to load live server stats</div>
              <?php endif; ?>
            </td>
            <td><code><?= e($s['ip_address'] ?: '—') ?></code></td>
            <td><?= (int) $s['active_accounts'] ?> / <?= (int) $s['max_accounts'] ?></td>
            <td><span class="badge text-bg-light border"><?= e($s['module']) ?> :<?= (int) $s['port'] ?></span></td>
            <td><span class="badge <?= $s['disabled'] ? 'bg-secondary-subtle text-secondary' : 'bg-success-lt' ?>"><?= $s['disabled'] ? 'Disabled' : 'Active' ?></span></td>
            <td>
              <div class="d-flex flex-wrap gap-1">
                <form method="post" action="<?= e(admin_url("setup/servers/{$sid}/test")) ?>" class="m-0">
                  <?= \App\Core\Csrf::field() ?>
                  <button type="submit" class="btn btn-sm btn-outline-primary">Test</button>
                </form>
                <?php if ($s['module'] === 'boostoncp'): ?>
                  <a href="<?= e(admin_url("setup/servers/{$sid}/sso")) ?>" target="_blank" class="btn btn-sm btn-outline-success">Login Panel</a>
                  <a href="<?= e(admin_url("setup/servers/{$sid}/sync")) ?>" class="btn btn-sm btn-primary">Sync Accounts</a>
                <?php endif; ?>
                <a href="<?= e(admin_url("setup/servers?edit={$sid}")) ?>" class="btn btn-sm btn-outline-secondary">Edit</a>
                <form method="post" action="<?= e(admin_url("setup/servers/{$sid}/delete")) ?>" class="m-0" onsubmit="return confirm('Delete this server?')">
                  <?= \App\Core\Csrf::field() ?>
                  <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($servers)): ?><tr><td colspan="6" class="text-center text-secondary py-4">No servers added yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- WHMCS Server Groups -->
<div class="card mt-4">
  <div class="card-header d-flex justify-content-between align-items-center">
    <div>
      <h3 class="card-title mb-0">Groups</h3>
      <div class="small text-secondary">Server groups allow you to assign sets of servers to products and rotate or fill new orders automatically.</div>
    </div>
    <a href="<?= e(admin_url('setup/servers?action=newgroup')) ?>" class="btn btn-sm btn-outline-primary">+ Create New Group</a>
  </div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead><tr><th>Group Name</th><th>Fill Type</th><th>Servers</th><th class="text-end">Actions</th></tr></thead>
      <tbody>
        <?php foreach (($groups ?? []) as $gr): ?>
          <tr>
            <td class="fw-semibold"><?= e($gr['name']) ?></td>
            <td class="small"><?= $gr['fill_type'] === 'fill_until_full' ? 'Fill active server until full then switch to next least used' : 'Add to the least full server' ?></td>
            <td class="small"><?= e($gr['server_names'] ?: '—') ?></td>
            <td class="text-end text-nowrap">
              <a href="<?= e(admin_url('setup/servers?action=managegroup&group_id=' . (int) $gr['id'])) ?>" class="btn btn-outline-primary btn-sm py-0 px-2">Edit</a>
              <form method="post" action="<?= e(admin_url('setup/servers/groups/' . (int) $gr['id'] . '/delete')) ?>" class="d-inline" onsubmit="return confirm('Delete group <?= e($gr['name']) ?>?')">
                <?= \App\Core\Csrf::field() ?>
                <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2">&times;</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($groups)): ?><tr><td colspan="4" class="text-center text-secondary py-4">No server groups created yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
(function () {
  const modSel = document.getElementById('bb-server-module');
  const portInp = document.getElementById('bb-server-port');
  const isEdit = <?= $isEdit ? 'true' : 'false' ?>;
  const defaultPorts = { boostoncp: 2087, cpanel: 2087, directadmin: 2222, virtualizor: 4085 };
  if (modSel && portInp && !isEdit) {
    modSel.addEventListener('change', function () {
      if (defaultPorts[this.value]) portInp.value = defaultPorts[this.value];
    });
  }

  const testBtn = document.getElementById('bb-test-draft-btn');
  const resBox = document.getElementById('bb-server-test-result');
  const form = document.getElementById('bb-server-form');
  if (testBtn && form && resBox) {
    testBtn.addEventListener('click', function () {
      testBtn.disabled = true;
      testBtn.textContent = 'Testing...';
      resBox.className = 'alert alert-info py-2 small mt-3';
      resBox.textContent = 'Connecting to server...';

      const fd = new FormData(form);
      if (!form.querySelector('input[name="use_ssl"]').checked) {
        fd.set('use_ssl', '0');
      } else {
        fd.set('use_ssl', '1');
      }

      fetch('<?= e(admin_url('setup/servers/test-draft')) ?>', {
        method: 'POST',
        body: fd
      })
      .then(r => r.json())
      .then(d => {
        resBox.className = 'alert py-2 small mt-3 ' + (d.ok ? 'alert-success' : 'alert-danger');
        resBox.textContent = d.message || (d.ok ? 'Connected successfully.' : 'Connection failed.');
      })
      .catch(() => {
        resBox.className = 'alert alert-danger py-2 small mt-3';
        resBox.textContent = 'Request error while testing connection.';
      })
      .finally(() => {
        testBtn.disabled = false;
        testBtn.innerHTML = '<i class="bi bi-plug me-1"></i>Test Connection';
      });
    });
  }
})();
</script>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
