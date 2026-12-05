<?php
ob_start();
$pid = (int) $product['id'];
$tabs = [
    'details'      => 'Details',
    'pricing'      => 'Pricing',
    'module'       => 'Module Settings',
    'customfields' => 'Custom Fields',
    'configopts'   => 'Configurable Options',
    'upgrades'     => 'Upgrades',
    'freedomain'   => 'Free Domain',
    'crosssells'   => 'Cross-sells',
    'other'        => 'Other',
    'links'        => 'Links',
];
$activeTab = array_key_exists($activeTab ?? 'details', $tabs) ? $activeTab : 'details';
$orderUrl = app_url("cart/configure/{$pid}");
$groupUrl = app_url('cart?group=' . (int) $product['group_id']);
$assignedCogs = array_map('intval', (array) ($modCfg['config_option_groups'] ?? []));
$upgradeProds = array_map('intval', (array) ($modCfg['upgrade_products'] ?? []));
$crossSells   = array_map('intval', (array) ($modCfg['cross_sells'] ?? []));
$freeTerms    = (array) ($modCfg['free_domain_terms'] ?? []);
$freeTlds     = (array) ($modCfg['free_domain_tlds'] ?? []);
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">Edit Product: <?= e($product['name']) ?> (#<?= $pid ?>)</h1>
    <div class="small text-secondary">Full WHMCS-parity 10-tab product configuration, pricing matrix, custom fields, free domain &amp; module controls.</div>
  </div>
  <div class="d-flex gap-2">
    <a href="<?= e($orderUrl) ?>" target="_blank" class="btn btn-sm btn-outline-primary">Preview Order Form &nearr;</a>
    <a href="<?= e(admin_url('setup/products')) ?>" class="btn btn-sm btn-outline-secondary">&larr; All Products</a>
  </div>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<form method="post" action="<?= e(admin_url("setup/products/{$pid}")) ?>" id="bb-product-edit-form">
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
          <div class="row g-3 small">
            <div class="col-md-4">
              <label class="form-label">Product Type</label>
              <select name="type" class="form-select form-select-sm">
                <?php foreach (['hostingaccount' => 'Shared Hosting Account', 'reselleraccount' => 'Reseller Account', 'server' => 'VPS / Dedicated Server', 'other' => 'Other Product/Service'] as $pk => $pl): ?>
                  <option value="<?= e($pk) ?>" <?= $product['type'] === $pk ? 'selected' : '' ?>><?= e($pl) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">Product Group</label>
              <select name="group_id" class="form-select form-select-sm">
                <?php foreach ($groups as $g): ?>
                  <option value="<?= (int) $g['id'] ?>" <?= (int) $product['group_id'] === (int) $g['id'] ? 'selected' : '' ?>><?= e($g['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">Product Name *</label>
              <input type="text" name="name" class="form-control form-control-sm" value="<?= e($product['name']) ?>" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Product Tagline</label>
              <input type="text" name="tagline" class="form-control form-control-sm" value="<?= e((string) ($modCfg['tagline'] ?? '')) ?>" placeholder="Short promotional tagline for cross-selling">
            </div>
            <div class="col-md-4">
              <label class="form-label">Direct URL Slug</label>
              <input type="text" name="slug" class="form-control form-control-sm" value="<?= e((string) ($modCfg['slug'] ?? '')) ?>" placeholder="starter-nvme">
            </div>
            <div class="col-md-2">
              <label class="form-label">Product Color</label>
              <input type="color" name="product_color" class="form-control form-control-sm form-control-color w-100" value="<?= e((string) ($modCfg['color'] ?? '#2563eb')) ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Product Short Description</label>
              <textarea name="short_description" rows="3" class="form-control form-control-sm" placeholder="Limited ~50 words shown in product cards"><?= e((string) ($modCfg['short_description'] ?? '')) ?></textarea>
            </div>
            <div class="col-md-6">
              <label class="form-label">Product Description (HTML allowed)</label>
              <textarea name="description" rows="3" class="form-control form-control-sm"><?= e((string) ($product['description'] ?? '')) ?></textarea>
            </div>
            <div class="col-md-5">
              <label class="form-label">Welcome Email</label>
              <select name="welcome_email" class="form-select form-select-sm">
                <option value="">Default (Auto-select by Product Type)</option>
                <?php foreach (($emailTpls ?? []) as $et): ?>
                  <option value="<?= e($et['name']) ?>" <?= ($modCfg['welcome_email'] ?? '') === $et['name'] ? 'selected' : '' ?>><?= e($et['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label">Stock Quantity</label>
              <input type="number" min="0" name="qty" class="form-control form-control-sm" value="<?= (int) $product['qty'] ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label">Sort Order</label>
              <input type="number" name="sort_order" class="form-control form-control-sm" value="<?= (int) $product['sort_order'] ?>">
            </div>

            <div class="col-md-4">
              <label class="form-check"><input type="checkbox" name="require_domain" value="1" class="form-check-input" <?= !array_key_exists('require_domain', $modCfg) || !empty($modCfg['require_domain']) ? 'checked' : '' ?>> Require Domain (Show domain registration options)</label>
            </div>
            <div class="col-md-4">
              <label class="form-check"><input type="checkbox" name="stock_control" value="1" class="form-check-input" <?= !empty($product['stock_control']) ? 'checked' : '' ?>> Enable Stock Control</label>
            </div>
            <div class="col-md-4">
              <label class="form-check"><input type="checkbox" name="apply_tax" value="1" class="form-check-input" <?= !array_key_exists('apply_tax', $modCfg) || !empty($modCfg['apply_tax']) ? 'checked' : '' ?>> Apply Tax to this product</label>
            </div>
            <div class="col-md-4">
              <label class="form-check"><input type="checkbox" name="featured" value="1" class="form-check-input" <?= !empty($modCfg['featured']) ? 'checked' : '' ?>> Featured (Highlight prominently on order form)</label>
            </div>
            <div class="col-md-4">
              <label class="form-check"><input type="checkbox" name="hidden" value="1" class="form-check-input" <?= !empty($product['hidden']) ? 'checked' : '' ?>> Hidden (Hide from public order form)</label>
            </div>
            <div class="col-md-4">
              <label class="form-check"><input type="checkbox" name="retired" value="1" class="form-check-input" <?= !empty($modCfg['retired']) ? 'checked' : '' ?>> Retired (Hide from admin new order dropdowns)</label>
            </div>
          </div>
        </div>

        <!-- 2. PRICING -->
        <div class="tab-pane fade <?= $activeTab === 'pricing' ? 'show active' : '' ?>" id="ppane-pricing" role="tabpanel">
          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label class="form-label small">Payment Type</label>
              <select name="pay_type" class="form-select form-select-sm">
                <option value="recurring" <?= $product['pay_type'] === 'recurring' ? 'selected' : '' ?>>Recurring</option>
                <option value="onetime" <?= $product['pay_type'] === 'onetime' ? 'selected' : '' ?>>One Time</option>
                <option value="free" <?= $product['pay_type'] === 'free' ? 'selected' : '' ?>>Free</option>
              </select>
              <div class="form-text">Check <strong>Enable</strong> on any billing cycle to offer it at checkout (unchecked cycles are saved as <code>-1.00</code>).</div>
            </div>
          </div>
          <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
              <thead><tr><th>Currency</th><th>Setup Fee</th><th>Monthly</th><th>Quarterly</th><th>Semi-Annually</th><th>Annually</th><th>Biennially</th><th>Triennially</th></tr></thead>
              <tbody>
                <?php foreach ($currencies as $cur): $cid = (int) $cur['id']; $pr = $pricingByCur[$cid] ?? []; ?>
                  <tr>
                    <td class="fw-semibold"><?= e($cur['code']) ?></td>
                    <td>
                      <input type="number" step="0.01" min="0" name="pricing[<?= $cid ?>][setup_fee]" class="form-control form-control-sm" style="min-width:90px;" value="<?= e(number_format(max(0, (float) ($pr['setup_fee'] ?? 0)), 2, '.', '')) ?>">
                    </td>
                    <?php foreach (['monthly' => '-1.00', 'quarterly' => '-1.00', 'semiannually' => '-1.00', 'annually' => '-1.00', 'biennially' => '-1.00', 'triennially' => '-1.00'] as $col => $def):
                      $rawVal = (float) ($pr[$col] ?? $def);
                      $isEnabled = $rawVal >= 0;
                      $dispVal = $isEnabled ? number_format($rawVal, 2, '.', '') : '0.00';
                      $hiddenVal = $isEnabled ? $dispVal : '-1.00';
                    ?>
                      <td>
                        <div class="bb-pr-cell">
                          <input type="hidden" name="pricing[<?= $cid ?>][<?= $col ?>]" value="<?= e($hiddenVal) ?>" class="bb-pr-hidden">
                          <input type="number" step="0.01" min="0" class="form-control form-control-sm bb-pr-visible" style="min-width:90px;" value="<?= e($dispVal) ?>" <?= $isEnabled ? '' : 'disabled' ?>>
                          <label class="form-check form-check-inline small mt-1 mb-0 user-select-none" style="cursor:pointer;">
                            <input type="checkbox" class="form-check-input bb-pr-enable" <?= $isEnabled ? 'checked' : '' ?>>
                            <span class="form-check-label text-muted">Enable</span>
                          </label>
                        </div>
                      </td>
                    <?php endforeach; ?>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <script>
            document.querySelectorAll('.bb-pr-cell').forEach(function(cell) {
              var cb = cell.querySelector('.bb-pr-enable');
              var vis = cell.querySelector('.bb-pr-visible');
              var hid = cell.querySelector('.bb-pr-hidden');
              function sync() {
                if (cb.checked) {
                  vis.disabled = false;
                  var v = parseFloat(vis.value);
                  hid.value = (!isNaN(v) && v >= 0) ? v.toFixed(2) : '0.00';
                } else {
                  vis.disabled = true;
                  hid.value = '-1.00';
                }
              }
              cb.addEventListener('change', sync);
              vis.addEventListener('input', sync);
            });
          </script>
        </div>

        <!-- 3. MODULE SETTINGS -->
        <div class="tab-pane fade <?= $activeTab === 'module' ? 'show active' : '' ?>" id="ppane-module" role="tabpanel">
          <div class="row g-3 small">
            <div class="col-md-6">
              <label class="form-label">Module Name</label>
              <select name="server_module" id="bb-edit-mod" class="form-select form-select-sm">
                <option value="">None</option>
                <?php foreach ($serverModules as $mod): ?>
                  <option value="<?= e($mod) ?>" <?= $product['server_module'] === $mod ? 'selected' : '' ?>><?= e(ucfirst($mod)) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Server Group</label>
              <select name="server_group_id" id="bb-edit-srv-group" class="form-select form-select-sm">
                <option value="0">None (Use Default Matching Server)</option>
                <?php foreach ($serverGroups as $sg): ?>
                  <option value="<?= (int) $sg['id'] ?>" <?= (int) ($product['server_group_id'] ?? 0) === (int) $sg['id'] ? 'selected' : '' ?>><?= e($sg['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label d-flex justify-content-between">
                <span>WHM / Server Package Name</span>
                <a href="#" id="bb-edit-fetch-pkgs" class="text-decoration-none">Fetch Remote Packages</a>
              </label>
              <select id="bb-edit-pkg-select" class="form-select form-select-sm d-none"></select>
              <input type="text" name="package_name" id="bb-edit-pkg" class="form-control form-control-sm" value="<?= e((string) ($modCfg['package'] ?? 'default')) ?>">
              <div id="bb-edit-pkg-status" class="form-text"></div>
            </div>
            <div class="col-md-6">
              <label class="form-label">Automatic Setup</label>
              <select name="auto_setup" class="form-select form-select-sm">
                <option value="on_payment" <?= $product['auto_setup'] === 'on_payment' ? 'selected' : '' ?>>Automatically setup as soon as the first payment is received</option>
                <option value="on_order" <?= $product['auto_setup'] === 'on_order' ? 'selected' : '' ?>>Automatically setup as soon as an order is placed</option>
                <option value="on_accept" <?= $product['auto_setup'] === 'on_accept' ? 'selected' : '' ?>>Automatically setup when you manually accept a pending order</option>
                <option value="manual" <?= $product['auto_setup'] === 'manual' ? 'selected' : '' ?>>Do not automatically setup this product</option>
              </select>
            </div>
          </div>
        </div>

        <!-- 4. CUSTOM FIELDS -->
        <div class="tab-pane fade <?= $activeTab === 'customfields' ? 'show active' : '' ?>" id="ppane-customfields" role="tabpanel">
          <div class="table-responsive mb-3">
            <table class="table table-sm align-middle mb-0 small">
              <thead><tr><th>Field Name</th><th>Type</th><th>Options</th><th>Flags</th><th>Order</th><th class="text-end">Del</th></tr></thead>
              <tbody>
                <?php foreach (($customFields ?? []) as $cf): ?>
                  <tr>
                    <td class="fw-medium"><?= e($cf['field_name']) ?><div class="text-secondary" style="font-size:11px;"><?= e($cf['description']) ?></div></td>
                    <td><code><?= e($cf['field_type']) ?></code></td>
                    <td class="text-secondary"><?= e($cf['field_options'] ?: '-') ?></td>
                    <td>
                      <?= !empty($cf['required']) ? '<span class="badge text-bg-danger-subtle text-danger border">Required</span> ' : '' ?>
                      <?= !empty($cf['admin_only']) ? '<span class="badge text-bg-warning-subtle text-warning border">Admin Only</span> ' : '' ?>
                      <?= !empty($cf['show_order']) ? '<span class="badge text-bg-light border">Order Form</span>' : '' ?>
                    </td>
                    <td><?= (int) $cf['sort_order'] ?></td>
                    <td class="text-end">
                      <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 bb-del-cf" data-cfid="<?= (int) $cf['id'] ?>">&times;</button>
                    </td>
                  </tr>
                <?php endforeach; ?>
                <?php if (empty($customFields)): ?><tr><td colspan="6" class="text-center text-secondary py-3">No product custom fields configured yet.</td></tr><?php endif; ?>
              </tbody>
            </table>
          </div>
          <div class="border rounded p-3 bg-body-tertiary small">
            <div class="fw-semibold mb-2">Add New Custom Field</div>
            <div class="row g-2">
              <div class="col-md-4"><label class="form-label">Field Name *</label><input type="text" name="new_cf_name" class="form-control form-control-sm" placeholder="e.g. Server Hostname"></div>
              <div class="col-md-3">
                <label class="form-label">Field Type</label>
                <select name="new_cf_type" class="form-select form-select-sm">
                  <option value="text">Text Box</option>
                  <option value="dropdown">Drop Down</option>
                  <option value="tickbox">Tick Box</option>
                  <option value="textarea">Text Area</option>
                  <option value="password">Password</option>
                </select>
              </div>
              <div class="col-md-3"><label class="form-label">Select Options (comma-separated)</label><input type="text" name="new_cf_options" class="form-control form-control-sm" placeholder="Ubuntu 22.04,Debian 12"></div>
              <div class="col-md-2"><label class="form-label">Sort Order</label><input type="number" name="new_cf_sort" class="form-control form-control-sm" value="0"></div>
              <div class="col-md-6"><label class="form-label">Description</label><input type="text" name="new_cf_desc" class="form-control form-control-sm"></div>
              <div class="col-md-6"><label class="form-label">Validation Regex (optional)</label><input type="text" name="new_cf_regex" class="form-control form-control-sm"></div>
              <div class="col-12 d-flex flex-wrap gap-3 mt-2">
                <label class="form-check"><input type="checkbox" name="new_cf_required" value="1" class="form-check-input"> Required Field</label>
                <label class="form-check"><input type="checkbox" name="new_cf_show_order" value="1" class="form-check-input" checked> Show on Order Form</label>
                <label class="form-check"><input type="checkbox" name="new_cf_show_invoice" value="1" class="form-check-input"> Show on Invoice</label>
                <label class="form-check"><input type="checkbox" name="new_cf_admin_only" value="1" class="form-check-input"> Admin Only</label>
                <button type="submit" name="_sub_action" value="add_custom_field" class="btn btn-sm btn-outline-primary ms-auto">+ Add Custom Field</button>
              </div>
            </div>
          </div>
        </div>

        <!-- 5. CONFIGURABLE OPTIONS -->
        <div class="tab-pane fade <?= $activeTab === 'configopts' ? 'show active' : '' ?>" id="ppane-configopts" role="tabpanel">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <div class="small text-secondary">Select Configurable Option Groups to offer on this product's order form:</div>
            <a href="<?= e(admin_url('setup/configurable-options')) ?>" class="btn btn-sm btn-outline-secondary">Manage Option Groups &rarr;</a>
          </div>
          <div class="row g-2 small">
            <?php foreach (($configGroups ?? []) as $cg): $cgId = (int) $cg['id']; ?>
              <div class="col-md-4">
                <label class="border rounded p-2 d-flex align-items-center gap-2 bg-body-tertiary">
                  <input type="checkbox" name="config_option_groups[]" value="<?= $cgId ?>" class="form-check-input mt-0" <?= in_array($cgId, $assignedCogs, true) ? 'checked' : '' ?>>
                  <span><strong class="d-block"><?= e($cg['name']) ?></strong><span class="text-secondary"><?= e($cg['description']) ?></span></span>
                </label>
              </div>
            <?php endforeach; ?>
            <?php if (empty($configGroups)): ?><div class="col-12 text-secondary py-3">No Configurable Option Groups created yet.</div><?php endif; ?>
          </div>
        </div>

        <!-- 6. UPGRADES -->
        <div class="tab-pane fade <?= $activeTab === 'upgrades' ? 'show active' : '' ?>" id="ppane-upgrades" role="tabpanel">
          <div class="mb-2 small text-secondary">Select target packages clients may upgrade/downgrade to from this product:</div>
          <select name="upgrade_products[]" multiple class="form-select form-select-sm mb-3" style="height:200px;">
            <?php foreach (($allProducts ?? []) as $ap): ?>
              <option value="<?= (int) $ap['id'] ?>" <?= in_array((int) $ap['id'], $upgradeProds, true) ? 'selected' : '' ?>><?= e(($ap['group_name'] ?? '') . ' - ' . $ap['name']) ?></option>
            <?php endforeach; ?>
          </select>
          <label class="form-check small"><input type="checkbox" name="upgrade_config_opts" value="1" class="form-check-input" <?= !empty($modCfg['upgrade_config_opts']) ? 'checked' : '' ?>> Allow clients to upgrade Configurable Options</label>
        </div>

        <!-- 7. FREE DOMAIN -->
        <div class="tab-pane fade <?= $activeTab === 'freedomain' ? 'show active' : '' ?>" id="ppane-freedomain" role="tabpanel">
          <?php $fdType = $modCfg['free_domain_type'] ?? 'none'; ?>
          <div class="row g-3 small">
            <div class="col-12">
              <label class="form-label fw-semibold">Free Domain Offer</label>
              <label class="form-check"><input type="radio" name="free_domain_type" value="none" class="form-check-input" <?= $fdType === 'none' ? 'checked' : '' ?>> None</label>
              <label class="form-check"><input type="radio" name="free_domain_type" value="once" class="form-check-input" <?= $fdType === 'once' ? 'checked' : '' ?>> Offer a free domain registration/transfer only (renew as normal)</label>
              <label class="form-check"><input type="radio" name="free_domain_type" value="recurring" class="form-check-input" <?= $fdType === 'recurring' ? 'checked' : '' ?>> Offer a free domain registration/transfer and free renewal (if product renewed)</label>
            </div>
            <div class="col-md-6">
              <label class="form-label">Free Domain Payment Terms</label>
              <select name="free_domain_terms[]" multiple class="form-select form-select-sm" style="height:150px;">
                <?php foreach (['Monthly', 'Quarterly', 'Semi-Annually', 'Annually', 'Biennially', 'Triennially', 'One Time'] as $tm): ?>
                  <option value="<?= e($tm) ?>" <?= in_array($tm, $freeTerms, true) ? 'selected' : '' ?>><?= e($tm) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Free Domain TLDs</label>
              <select name="free_domain_tlds[]" multiple class="form-select form-select-sm" style="height:150px;">
                <?php foreach (($tlds ?? []) as $tl): ?>
                  <option value="<?= e($tl['tld']) ?>" <?= in_array($tl['tld'], $freeTlds, true) ? 'selected' : '' ?>><?= e($tl['tld']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
        </div>

        <!-- 8. CROSS-SELLS -->
        <div class="tab-pane fade <?= $activeTab === 'crosssells' ? 'show active' : '' ?>" id="ppane-crosssells" role="tabpanel">
          <div class="small text-secondary mb-2">Recommended cross-sell products displayed during shopping cart checkout:</div>
          <select name="cross_sells[]" multiple class="form-select form-select-sm" style="height:220px;">
            <?php foreach (($allProducts ?? []) as $ap): ?>
              <option value="<?= (int) $ap['id'] ?>" <?= in_array((int) $ap['id'], $crossSells, true) ? 'selected' : '' ?>><?= e(($ap['group_name'] ?? '') . ' - ' . $ap['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <!-- 9. OTHER -->
        <div class="tab-pane fade <?= $activeTab === 'other' ? 'show active' : '' ?>" id="ppane-other" role="tabpanel">
          <div class="row g-3 small">
            <div class="col-md-4">
              <label class="form-label">Affiliate Commission Mode</label>
              <select name="affiliate_mode" class="form-select form-select-sm">
                <?php $afMode = $modCfg['affiliate_mode'] ?? 'default'; ?>
                <option value="default" <?= $afMode === 'default' ? 'selected' : '' ?>>Use Default Global Commission</option>
                <option value="percentage" <?= $afMode === 'percentage' ? 'selected' : '' ?>>Percentage</option>
                <option value="fixed" <?= $afMode === 'fixed' ? 'selected' : '' ?>>Fixed Amount</option>
                <option value="none" <?= $afMode === 'none' ? 'selected' : '' ?>>No Commission</option>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">Affiliate Commission Value</label>
              <input type="number" step="0.01" min="0" name="affiliate_amount" class="form-control form-control-sm" value="<?= e((string) ($modCfg['affiliate_amount'] ?? '0')) ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label">Auto-Terminate Fixed Term (Days, 0=Off)</label>
              <input type="number" min="0" name="auto_terminate_days" class="form-control form-control-sm" value="<?= (int) ($modCfg['auto_terminate_days'] ?? 0) ?>">
            </div>
          </div>
        </div>

        <!-- 10. LINKS -->
        <div class="tab-pane fade <?= $activeTab === 'links' ? 'show active' : '' ?>" id="ppane-links" role="tabpanel">
          <div class="row g-3 small">
            <div class="col-md-6">
              <label class="form-label">Direct Shopping Cart Link</label>
              <input type="text" class="form-control form-control-sm" value="<?= e($orderUrl) ?>" readonly onclick="this.select();">
            </div>
            <div class="col-md-6">
              <label class="form-label">Product Group Cart Link</label>
              <input type="text" class="form-control form-control-sm" value="<?= e($groupUrl) ?>" readonly onclick="this.select();">
            </div>
          </div>
        </div>
      </div>
    </div>
    <div class="card-footer d-flex justify-content-between align-items-center">
      <button type="submit" form="bb-del-prod-form" class="btn btn-outline-danger btn-sm" onclick="return confirm('Delete product #<?= $pid ?>?')">Delete Product</button>
      <button type="submit" class="btn btn-primary btn-sm px-4">Save Changes</button>
    </div>
  </div>
</form>

<form method="post" action="<?= e(admin_url("setup/products/{$pid}/delete")) ?>" id="bb-del-prod-form" class="d-none">
  <?= \App\Core\Csrf::field() ?>
</form>
<form method="post" action="<?= e(admin_url("setup/products/{$pid}")) ?>" id="bb-del-cf-form" class="d-none">
  <?= \App\Core\Csrf::field() ?>
  <input type="hidden" name="_sub_action" value="delete_custom_field">
  <input type="hidden" name="delete_cf_id" id="bb-del-cf-id" value="">
</form>

<script>
document.addEventListener('shown.bs.tab', function (ev) {
  const k = ev.target && ev.target.getAttribute ? ev.target.getAttribute('data-tab-key') : '';
  const hid = document.getElementById('bb-prod-tab-in');
  if (k && hid) hid.value = k;
});
document.querySelectorAll('.bb-del-cf').forEach(btn => {
  btn.addEventListener('click', function () {
    if (!confirm('Remove this custom field?')) return;
    document.getElementById('bb-del-cf-id').value = this.dataset.cfid || '';
    document.getElementById('bb-del-cf-form').submit();
  });
});
function loadRemotePackages(isAuto) {
  const link = document.getElementById('bb-edit-fetch-pkgs');
  const mod = document.getElementById('bb-edit-mod')?.value || '';
  const gid = document.getElementById('bb-edit-srv-group')?.value || '0';
  const sel = document.getElementById('bb-edit-pkg-select');
  const inp = document.getElementById('bb-edit-pkg');
  const st  = document.getElementById('bb-edit-pkg-status');
  if (!mod || !sel || !inp) return;
  if (link) link.textContent = 'Loading...';
  fetch('<?= e(admin_url('setup/products/remote-packages')) ?>?module=' + encodeURIComponent(mod) + '&group_id=' + encodeURIComponent(gid))
    .then(r => r.json())
    .then(d => {
      if (d.ok && Array.isArray(d.packages) && d.packages.length > 0) {
        const curVal = String(inp.value || '');
        sel.innerHTML = '';
        let matched = false;
        d.packages.forEach(pk => {
          const opt = document.createElement('option');
          const idStr = String(pk.id ?? pk.name ?? '');
          const labelStr = String(pk.name ?? pk.id ?? '');
          opt.value = idStr;
          opt.textContent = labelStr + (idStr !== labelStr ? ' (ID: ' + idStr + ')' : '');
          if (idStr === curVal || labelStr === curVal) {
            opt.selected = true;
            matched = true;
          }
          sel.appendChild(opt);
        });
        if (!matched && curVal !== '') {
          const curOpt = document.createElement('option');
          curOpt.value = curVal;
          curOpt.textContent = curVal + ' (Saved)';
          curOpt.selected = true;
          sel.prepend(curOpt);
        }
        inp.value = sel.value;
        sel.classList.remove('d-none');
        inp.classList.add('d-none');
        if (st) st.textContent = 'Loaded ' + d.packages.length + ' package(s) from server.';
      } else {
        sel.classList.add('d-none');
        inp.classList.remove('d-none');
        if (st) st.textContent = d.message || '';
        if (!isAuto && d.message) alert(d.message);
      }
    })
    .catch(err => {
      sel.classList.add('d-none');
      inp.classList.remove('d-none');
      if (st) st.textContent = 'Fetch failed: ' + (err && err.message ? err.message : 'Check server connection.');
    })
    .finally(() => { if (link) link.textContent = 'Fetch Remote Packages'; });
}
document.getElementById('bb-edit-pkg-select')?.addEventListener('change', function () {
  document.getElementById('bb-edit-pkg').value = this.value;
});
document.getElementById('bb-edit-fetch-pkgs')?.addEventListener('click', function (e) {
  e.preventDefault();
  loadRemotePackages(false);
});
document.getElementById('bb-edit-mod')?.addEventListener('change', () => loadRemotePackages(true));
document.getElementById('bb-edit-srv-group')?.addEventListener('change', () => loadRemotePackages(true));
if (document.getElementById('bb-edit-mod')?.value) loadRemotePackages(true);
</script>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
