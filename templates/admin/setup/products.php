<?php
ob_start();
?>
<div class="d-flex align-items-center justify-content-between mb-3">
  <h1 class="h5 fw-semibold mb-0">Products / Services</h1>
  <a href="<?= e(admin_url('setup')) ?>" class="btn btn-sm btn-outline-secondary">&larr; System Settings</a>
</div>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<div class="row g-3 mb-4">
  <div class="col-lg-5">
    <div class="card h-100">
      <div class="card-header"><h3 class="card-title">Create New Group</h3></div>
      <div class="card-body">
        <form method="post" action="<?= e(admin_url('setup/products/group')) ?>">
          <?= \App\Core\Csrf::field() ?>
          <div class="mb-2"><label class="form-label">Group Name *</label><input type="text" name="name" class="form-control" placeholder="Shared Hosting" required></div>
          <div class="mb-3"><label class="form-label">Headline</label><input type="text" name="headline" class="form-control" placeholder="Fast NVMe Hosting"></div>
          <button type="submit" class="btn btn-primary btn-sm">Create Group</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-7">
    <div class="card h-100">
      <div class="card-header"><h3 class="card-title">Create New Product</h3></div>
      <div class="card-body">
        <form method="post" action="<?= e(admin_url('setup/products/create')) ?>">
          <?= \App\Core\Csrf::field() ?>
          <div class="row g-2">
            <div class="col-md-6">
              <label class="form-label">Product Group *</label>
              <select name="group_id" class="form-select" required>
                <option value="">Select Group...</option>
                <?php foreach (($groups ?? []) as $g): ?>
                  <option value="<?= (int) $g['id'] ?>"><?= e($g['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6"><label class="form-label">Product Name *</label><input type="text" name="name" class="form-control" placeholder="Starter NVMe" required></div>
            <div class="col-md-4">
              <label class="form-label">Type</label>
              <select name="type" class="form-select">
                <option value="hostingaccount">Hosting Account</option>
                <option value="reselleraccount">Reseller Account</option>
                <option value="server">VPS / Server</option>
                <option value="other">Other</option>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">Server Module</label>
              <select name="server_module" id="bb-prod-module" class="form-select">
                <?php foreach (($serverModules ?? ['boostoncp', 'cpanel']) as $mod): ?>
                  <option value="<?= e($mod) ?>"><?= e(ucfirst($mod)) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label d-flex justify-content-between">
                <span>Package Name / ID</span>
                <a href="#" id="bb-fetch-pkgs" class="small text-decoration-none">Fetch Packages</a>
              </label>
              <input type="text" name="package_name" id="bb-prod-pkg" class="form-control" value="default" list="bb-pkg-list">
              <datalist id="bb-pkg-list"></datalist>
            </div>
            <div class="col-md-6"><label class="form-label">Monthly Price ($)</label><input type="number" step="0.01" name="monthly" class="form-control" value="2.99"></div>
            <div class="col-md-6"><label class="form-label">Annual Price ($)</label><input type="number" step="0.01" name="annually" class="form-control" value="29.99"></div>
          </div>
          <div class="mt-3"><button type="submit" class="btn btn-primary btn-sm">Create Product</button></div>
        </form>
        <script>
        document.getElementById('bb-fetch-pkgs')?.addEventListener('click', function (e) {
          e.preventDefault();
          const mod = document.getElementById('bb-prod-module')?.value || 'boostoncp';
          this.textContent = 'Loading...';
          fetch('<?= e(admin_url('setup/products/remote-packages')) ?>?module=' + encodeURIComponent(mod))
            .then(r => r.json())
            .then(d => {
              const dl = document.getElementById('bb-pkg-list');
              if (d.ok && Array.isArray(d.packages) && dl) {
                dl.innerHTML = '';
                d.packages.forEach(pk => {
                  const opt = document.createElement('option');
                  opt.value = pk.id;
                  opt.label = pk.name;
                  dl.appendChild(opt);
                });
                if (d.packages[0]) document.getElementById('bb-prod-pkg').value = d.packages[0].id;
              } else {
                alert(d.message || 'No packages found.');
              }
            })
            .finally(() => { this.textContent = 'Fetch Packages'; });
        });
        </script>
      </div>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header"><h3 class="card-title">Configured Products</h3></div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead><tr><th>ID</th><th>Group</th><th>Product Name</th><th>Type</th><th>Module</th><th>Monthly</th><th>Annually</th><th class="text-end">Actions</th></tr></thead>
      <tbody>
        <?php foreach (($products ?? []) as $p): ?>
          <tr>
            <td>#<?= (int) $p['id'] ?></td>
            <td><?= e($p['group_name'] ?? '') ?></td>
            <td class="fw-medium"><a href="<?= e(admin_url('setup/products/' . $p['id'])) ?>" class="text-decoration-none"><?= e($p['name']) ?></a></td>
            <td><?= e($p['type']) ?></td>
            <td><span class="badge text-bg-secondary-subtle text-body border"><?= e($p['server_module']) ?></span></td>
            <td><?= e(format_currency($p['monthly'] ?? 0)) ?></td>
            <td><?= (float) ($p['annually'] ?? -1) >= 0 ? e(format_currency($p['annually'])) : '-' ?></td>
            <td class="text-end text-nowrap">
              <a href="<?= e(admin_url('setup/products/' . $p['id'])) ?>" class="btn btn-sm btn-outline-primary">Edit</a>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($products)): ?><tr><td colspan="8" class="text-center text-secondary py-4">No products configured yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
