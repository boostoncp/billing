<?php
ob_start();
$pid = (int) $product['id'];
$tabs = [
    'details' => 'Details',
    'pricing' => 'Pricing',
    'module'  => 'Module Settings',
    'links'   => 'Links',
];
$activeTab = array_key_exists($activeTab ?? 'details', $tabs) ? $activeTab : 'details';
$orderUrl = app_url("cart/configure/{$pid}");
$groupUrl = app_url('cart?group=' . (int) $product['group_id']);
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">Edit Product: <?= e($product['name']) ?> (#<?= $pid ?>)</h1>
    <div class="small text-secondary">WHMCS-style product configuration, multi-currency cycle matrix, and server provisioning settings.</div>
  </div>
  <div class="d-flex gap-2">
    <a href="<?= e($orderUrl) ?>" target="_blank" class="btn btn-sm btn-outline-primary">Preview Order Form &nearr;</a>
    <a href="<?= e(admin_url('setup/products')) ?>" class="btn btn-sm btn-outline-secondary">&larr; All Products</a>
  </div>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<form method="post" action="<?= e(admin_url("setup/products/{$pid}")) ?>">
  <?= \App\Core\Csrf::field() ?>
  <input type="hidden" name="_active_tab" id="bb-prod-tab-in" value="<?= e($activeTab) ?>">

  <div class="bb-tabs-wrap">
    <ul class="nav nav-tabs" id="bbProdTabs" role="tablist">
      <?php foreach ($tabs as $tk => $tl): ?>
        <li class="nav-item" role="presentation">
          <a href="#ppane-<?= e($tk) ?>"
             class="nav-link <?= $activeTab === $tk ? 'active fw-medium' : '' ?>"
             data-bs-toggle="tab"
             data-bs-target="#ppane-<?= e($tk) ?>"
             data-tab-key="<?= e($tk) ?>"
             role="tab">
            <?= e($tl) ?>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>
    <div class="dropdown bb-tabs-more d-none pb-1">
      <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-label="More Product Tabs"></button>
      <ul class="dropdown-menu dropdown-menu-end bb-tabs-more-menu"></ul>
    </div>
  </div>

  <div class="card">
    <div class="card-body">
      <div class="tab-content">
        <!-- 1. DETAILS -->
        <div class="tab-pane fade <?= $activeTab === 'details' ? 'show active' : '' ?>" id="ppane-details" role="tabpanel">
          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label">Product Type</label>
              <select name="type" class="form-select">
                <?php foreach (['hostingaccount' => 'Shared Hosting Account', 'reselleraccount' => 'Reseller Account', 'server' => 'VPS / Dedicated Server', 'other' => 'Other Product/Service'] as $pk => $pl): ?>
                  <option value="<?= e($pk) ?>" <?= $product['type'] === $pk ? 'selected' : '' ?>><?= e($pl) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">Product Group</label>
              <select name="group_id" class="form-select">
                <?php foreach ($groups as $g): ?>
                  <option value="<?= (int) $g['id'] ?>" <?= (int) $product['group_id'] === (int) $g['id'] ? 'selected' : '' ?>><?= e($g['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">Product Name *</label>
              <input type="text" name="name" class="form-control" value="<?= e($product['name']) ?>" required>
            </div>
            <div class="col-12">
              <label class="form-label">Product Description</label>
              <textarea name="description" rows="4" class="form-control"><?= e((string) ($product['description'] ?? '')) ?></textarea>
            </div>
            <div class="col-md-6">
              <label class="form-label">Welcome Email</label>
              <select name="welcome_email" class="form-select">
                <option value="">Default (New Account Information)</option>
                <?php foreach (($emailTpls ?? []) as $et): ?>
                  <option value="<?= e($et['name']) ?>" <?= ($modCfg['welcome_email'] ?? '') === $et['name'] ? 'selected' : '' ?>><?= e($et['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label">Stock Quantity</label>
              <input type="number" min="0" name="qty" class="form-control" value="<?= (int) $product['qty'] ?>">
            </div>
            <div class="col-md-3">
              <label class="form-label">Sort Order</label>
              <input type="number" name="sort_order" class="form-control" value="<?= (int) $product['sort_order'] ?>">
            </div>
            <div class="col-md-4">
              <label class="form-check form-switch">
                <input type="checkbox" name="stock_control" value="1" class="form-check-input" <?= !empty($product['stock_control']) ? 'checked' : '' ?>>
                <span class="form-check-label">Enable Stock Control</span>
              </label>
            </div>
            <div class="col-md-4">
              <label class="form-check form-switch">
                <input type="checkbox" name="hidden" value="1" class="form-check-input" <?= !empty($product['hidden']) ? 'checked' : '' ?>>
                <span class="form-check-label">Hidden from Order Form</span>
              </label>
            </div>
          </div>
        </div>

        <!-- 2. PRICING -->
        <div class="tab-pane fade <?= $activeTab === 'pricing' ? 'show active' : '' ?>" id="ppane-pricing" role="tabpanel">
          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label class="form-label">Payment Type</label>
              <select name="pay_type" class="form-select">
                <option value="recurring" <?= $product['pay_type'] === 'recurring' ? 'selected' : '' ?>>Recurring</option>
                <option value="onetime" <?= $product['pay_type'] === 'onetime' ? 'selected' : '' ?>>One Time</option>
                <option value="free" <?= $product['pay_type'] === 'free' ? 'selected' : '' ?>>Free</option>
              </select>
              <div class="form-text">Set any billing cycle to <code>-1.00</code> to disable that cycle.</div>
            </div>
          </div>
          <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
              <thead>
                <tr>
                  <th>Currency</th>
                  <th>Setup Fee</th>
                  <th>Monthly</th>
                  <th>Quarterly</th>
                  <th>Semi-Annually</th>
                  <th>Annually</th>
                  <th>Biennially</th>
                  <th>Triennially</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($currencies as $cur): $cid = (int) $cur['id']; $pr = $pricingByCur[$cid] ?? []; ?>
                  <tr>
                    <td class="fw-semibold"><?= e($cur['code']) ?></td>
                    <?php foreach (['setup_fee' => '0.00', 'monthly' => '-1.00', 'quarterly' => '-1.00', 'semiannually' => '-1.00', 'annually' => '-1.00', 'biennially' => '-1.00', 'triennially' => '-1.00'] as $col => $def): ?>
                      <td>
                        <input type="number" step="0.01" name="pricing[<?= $cid ?>][<?= $col ?>]" class="form-control form-control-sm" style="min-width:95px;" value="<?= e((string) ($pr[$col] ?? $def)) ?>">
                      </td>
                    <?php endforeach; ?>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

        <!-- 3. MODULE SETTINGS -->
        <div class="tab-pane fade <?= $activeTab === 'module' ? 'show active' : '' ?>" id="ppane-module" role="tabpanel">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Module Name</label>
              <select name="server_module" id="bb-edit-mod" class="form-select">
                <option value="">None</option>
                <?php foreach ($serverModules as $mod): ?>
                  <option value="<?= e($mod) ?>" <?= $product['server_module'] === $mod ? 'selected' : '' ?>><?= e(ucfirst($mod)) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Server Group</label>
              <select name="server_group_id" class="form-select">
                <option value="0">None (Use Default Matching Server)</option>
                <?php foreach ($serverGroups as $sg): ?>
                  <option value="<?= (int) $sg['id'] ?>" <?= (int) ($product['server_group_id'] ?? 0) === (int) $sg['id'] ? 'selected' : '' ?>><?= e($sg['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label d-flex justify-content-between">
                <span>WHM / Server Package Name</span>
                <a href="#" id="bb-edit-fetch-pkgs" class="small text-decoration-none">Fetch Remote Packages</a>
              </label>
              <input type="text" name="package_name" id="bb-edit-pkg" class="form-control" list="bb-edit-pkg-list" value="<?= e((string) ($modCfg['package'] ?? 'default')) ?>">
              <datalist id="bb-edit-pkg-list"></datalist>
            </div>
            <div class="col-md-6">
              <label class="form-label">Automatic Setup</label>
              <select name="auto_setup" class="form-select">
                <option value="on_payment" <?= $product['auto_setup'] === 'on_payment' ? 'selected' : '' ?>>Automatically setup the product as soon as the first payment is received</option>
                <option value="on_order" <?= $product['auto_setup'] === 'on_order' ? 'selected' : '' ?>>Automatically setup the product as soon as an order is placed</option>
                <option value="on_accept" <?= $product['auto_setup'] === 'on_accept' ? 'selected' : '' ?>>Automatically setup the product when you manually accept a pending order</option>
                <option value="manual" <?= $product['auto_setup'] === 'manual' ? 'selected' : '' ?>>Do not automatically setup this product</option>
              </select>
            </div>
          </div>
        </div>

        <!-- 4. LINKS -->
        <div class="tab-pane fade <?= $activeTab === 'links' ? 'show active' : '' ?>" id="ppane-links" role="tabpanel">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Direct Shopping Cart Link</label>
              <input type="text" class="form-control" value="<?= e($orderUrl) ?>" readonly onclick="this.select();">
            </div>
            <div class="col-md-6">
              <label class="form-label">Product Group Cart Link</label>
              <input type="text" class="form-control" value="<?= e($groupUrl) ?>" readonly onclick="this.select();">
            </div>
          </div>
        </div>
      </div>
    </div>
    <div class="card-footer d-flex justify-content-between align-items-center">
      <button type="submit" form="bb-del-prod-form" class="btn btn-outline-danger btn-sm" onclick="return confirm('Delete product #<?= $pid ?>?')">Delete Product</button>
      <button type="submit" class="btn btn-primary px-4">Save Changes</button>
    </div>
  </div>
</form>

<form method="post" action="<?= e(admin_url("setup/products/{$pid}/delete")) ?>" id="bb-del-prod-form" class="d-none">
  <?= \App\Core\Csrf::field() ?>
</form>

<script>
document.addEventListener('shown.bs.tab', function (ev) {
  const k = ev.target && ev.target.getAttribute ? ev.target.getAttribute('data-tab-key') : '';
  const hid = document.getElementById('bb-prod-tab-in');
  if (k && hid) hid.value = k;
});
document.getElementById('bb-edit-fetch-pkgs')?.addEventListener('click', function (e) {
  e.preventDefault();
  const mod = document.getElementById('bb-edit-mod')?.value || 'boostoncp';
  this.textContent = 'Loading...';
  fetch('<?= e(admin_url('setup/products/remote-packages')) ?>?module=' + encodeURIComponent(mod))
    .then(r => r.json())
    .then(d => {
      const dl = document.getElementById('bb-edit-pkg-list');
      if (d.ok && Array.isArray(d.packages) && dl) {
        dl.innerHTML = '';
        d.packages.forEach(pk => {
          const opt = document.createElement('option');
          opt.value = pk.id;
          opt.label = pk.name;
          dl.appendChild(opt);
        });
        if (d.packages[0]) document.getElementById('bb-edit-pkg').value = d.packages[0].id;
      } else {
        alert(d.message || 'No packages found.');
      }
    })
    .finally(() => { this.textContent = 'Fetch Remote Packages'; });
});
</script>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
