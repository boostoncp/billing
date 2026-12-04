<?php
ob_start();
$byGroup = [];
foreach (($groups ?? []) as $g) {
    $byGroup[(int) $g['id']] = ['group' => $g, 'items' => []];
}
foreach (($products ?? []) as $p) {
    $gid = (int) ($p['group_id'] ?? 0);
    if (!isset($byGroup[$gid])) {
        $byGroup[$gid] = ['group' => ['id' => $gid, 'name' => $p['group_name'] ?? 'Other', 'hidden' => 0], 'items' => []];
    }
    $byGroup[$gid]['items'][] = $p;
}
$typeLabels = [
    'hostingaccount'  => 'Shared Hosting',
    'reselleraccount' => 'Reseller Hosting',
    'server'          => 'Server/VPS',
    'other'           => 'Other',
];
$setupLabels = [
    'on_payment' => 'After First Payment',
    'on_order'   => 'When Order Placed',
    'on_accept'  => 'When Manually Accepted',
    'manual'     => 'Off',
];
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">Products / Services</h1>
    <div class="small text-secondary">Configure product groups, plans, multi-currency pricing, custom fields, configurable options &amp; provisioning modules.</div>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="collapse" data-bs-target="#bb-collapse-group">+ Create a New Group</button>
    <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="collapse" data-bs-target="#bb-collapse-prod">+ Create a New Product</button>
    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#bb-collapse-dup">+ Duplicate a Product</button>
    <a href="<?= e(admin_url('setup')) ?>" class="btn btn-sm btn-outline-secondary">&larr; System Settings</a>
  </div>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<!-- Create Group Collapse -->
<div class="collapse mb-3" id="bb-collapse-group">
  <div class="card">
    <div class="card-header py-2"><h3 class="card-title mb-0">Create New Product Group</h3></div>
    <div class="card-body">
      <form method="post" action="<?= e(admin_url('setup/products/group')) ?>" class="row g-2 align-items-end">
        <?= \App\Core\Csrf::field() ?>
        <div class="col-md-5"><label class="form-label small">Group Name *</label><input type="text" name="name" class="form-control form-control-sm" placeholder="Shared Hosting" required></div>
        <div class="col-md-5"><label class="form-label small">Headline</label><input type="text" name="headline" class="form-control form-control-sm" placeholder="Fast NVMe Hosting"></div>
        <div class="col-md-2"><button type="submit" class="btn btn-primary btn-sm w-100">Create Group</button></div>
      </form>
    </div>
  </div>
</div>

<!-- Create Product Collapse -->
<div class="collapse mb-3" id="bb-collapse-prod">
  <div class="card">
    <div class="card-header py-2"><h3 class="card-title mb-0">Create a New Product</h3></div>
    <div class="card-body">
      <form method="post" action="<?= e(admin_url('setup/products/create')) ?>">
        <?= \App\Core\Csrf::field() ?>
        <div class="row g-2">
          <div class="col-md-3">
            <label class="form-label small">Product Type</label>
            <select name="type" class="form-select form-select-sm">
              <option value="hostingaccount">Shared Hosting Account</option>
              <option value="reselleraccount">Reseller Account</option>
              <option value="server">Server / VPS</option>
              <option value="other">Other Product/Service</option>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label small">Product Group *</label>
            <select name="group_id" class="form-select form-select-sm" required>
              <option value="">Select Group...</option>
              <?php foreach (($groups ?? []) as $g): ?>
                <option value="<?= (int) $g['id'] ?>"><?= e($g['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3"><label class="form-label small">Product Name *</label><input type="text" name="name" class="form-control form-control-sm" placeholder="Starter NVMe" required></div>
          <div class="col-md-3">
            <label class="form-label small">Server Module</label>
            <select name="server_module" id="bb-prod-module" class="form-select form-select-sm">
              <?php foreach (($serverModules ?? ['boostoncp', 'cpanel']) as $mod): ?>
                <option value="<?= e($mod) ?>"><?= e(ucfirst($mod)) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label small d-flex justify-content-between">
              <span>Package Name</span>
              <a href="#" id="bb-fetch-pkgs" class="text-decoration-none">Fetch Packages</a>
            </label>
            <input type="text" name="package_name" id="bb-prod-pkg" class="form-control form-control-sm" value="default" list="bb-pkg-list">
            <datalist id="bb-pkg-list"></datalist>
          </div>
          <div class="col-md-3"><label class="form-label small">Monthly Price</label><input type="number" step="0.01" name="monthly" class="form-control form-control-sm" value="2.99"></div>
          <div class="col-md-3"><label class="form-label small">Annual Price</label><input type="number" step="0.01" name="annually" class="form-control form-control-sm" value="29.99"></div>
          <div class="col-md-2 d-flex align-items-end"><button type="submit" class="btn btn-primary btn-sm w-100">Create Product</button></div>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Duplicate Product Collapse -->
<div class="collapse mb-3" id="bb-collapse-dup">
  <div class="card">
    <div class="card-header py-2"><h3 class="card-title mb-0">Duplicate a Product</h3></div>
    <div class="card-body">
      <form method="post" action="<?= e(admin_url('setup/products/duplicate')) ?>" class="row g-2 align-items-end">
        <?= \App\Core\Csrf::field() ?>
        <div class="col-md-5">
          <label class="form-label small">Existing Product *</label>
          <select name="source_product_id" class="form-select form-select-sm" required>
            <?php foreach (($products ?? []) as $pr): ?>
              <option value="<?= (int) $pr['id'] ?>"><?= e(($pr['group_name'] ?? '') . ' - ' . $pr['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-5"><label class="form-label small">New Product Name (optional)</label><input type="text" name="new_name" class="form-control form-control-sm" placeholder="Leave blank for (Copy)"></div>
        <div class="col-md-2"><button type="submit" class="btn btn-primary btn-sm w-100">Duplicate</button></div>
      </form>
    </div>
  </div>
</div>

<!-- WHMCS-Style Group-Wise Product Table -->
<div class="card">
  <div class="table-responsive">
    <table class="table table-sm table-hover align-middle mb-0">
      <thead>
        <tr>
          <th>Product Name</th>
          <th>Type</th>
          <th>Pay Type</th>
          <th>Stock</th>
          <th>Auto Setup</th>
          <th class="text-end" style="width:140px;">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($byGroup)): ?>
          <tr><td colspan="6" class="text-center text-secondary py-4 small">No product groups or products configured yet.</td></tr>
        <?php else: foreach ($byGroup as $blk): $g = $blk['group']; ?>
          <tr class="table-secondary">
            <td colspan="6" class="fw-semibold small py-2">
              Group Name: <?= e($g['name']) ?>
              <?php if (!empty($g['hidden'])): ?><span class="badge text-bg-warning-subtle text-warning border ms-1">Hidden</span><?php endif; ?>
            </td>
          </tr>
          <?php if (empty($blk['items'])): ?>
            <tr><td colspan="6" class="text-secondary small ps-4 py-2">No products in this group yet.</td></tr>
          <?php else: foreach ($blk['items'] as $p): ?>
            <tr>
              <td class="ps-3">
                <a href="<?= e(admin_url('setup/products/' . $p['id'])) ?>" class="fw-medium text-decoration-none">
                  <?= e($p['name']) ?>
                </a>
                <?php if (!empty($p['hidden'])): ?><span class="text-secondary small">(Hidden)</span><?php endif; ?>
              </td>
              <td class="small"><?= e($typeLabels[$p['type']] ?? ucfirst($p['type'])) ?> <?= !empty($p['server_module']) ? '(' . e(ucfirst($p['server_module'])) . ')' : '' ?></td>
              <td class="small text-capitalize"><?= e($p['pay_type'] ?? 'recurring') ?></td>
              <td class="small"><?= !empty($p['stock_control']) ? (int) $p['qty'] : '-' ?></td>
              <td class="small"><?= e($setupLabels[$p['auto_setup'] ?? 'on_payment'] ?? $p['auto_setup']) ?></td>
              <td class="text-end text-nowrap">
                <a href="<?= e(admin_url('setup/products/' . $p['id'])) ?>" class="btn btn-sm btn-outline-primary py-0 px-2" title="Edit Product"><i class="bi bi-pencil-square"></i></a>
                <form method="post" action="<?= e(admin_url('setup/products/' . $p['id'] . '/delete')) ?>" class="d-inline m-0">
                  <?= \App\Core\Csrf::field() ?>
                  <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="return confirm('Delete product <?= e($p['name']) ?>?')" title="Delete"><i class="bi bi-trash"></i></button>
                </form>
              </td>
            </tr>
          <?php endforeach; endif; ?>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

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
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
