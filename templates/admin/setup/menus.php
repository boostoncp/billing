<?php
ob_start();
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">Header &amp; Menu Manager</h1>
    <div class="small text-secondary">Customize frontend &amp; client portal header links, dropdowns, logo, and announcement top bar.</div>
  </div>
  <div class="d-flex gap-2">
    <a href="<?= e(app_url()) ?>" target="_blank" class="btn btn-sm btn-outline-primary">Preview Site</a>
    <a href="<?= e(admin_url('setup')) ?>" class="btn btn-sm btn-outline-secondary">&larr; System Settings</a>
  </div>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<form method="post" action="<?= e(admin_url('setup/menus')) ?>" id="bb-menu-form">
  <?= \App\Core\Csrf::field() ?>

  <div class="card mb-3">
    <div class="card-header">
      <h3 class="card-title mb-0">Header Branding &amp; Top Announcement Bar</h3>
    </div>
    <div class="card-body">
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label small">Custom Header Logo URL (optional)</label>
          <input type="text" name="header_logo_url" class="form-control form-control-sm" value="<?= e($logoUrl ?? '') ?>" placeholder="https://example.com/logo.png (leave blank for default)">
          <div class="form-text">Supports SVG/PNG URLs or relative paths like <code>/public/assets/img/brand/logo-white.svg</code>.</div>
        </div>
        <div class="col-md-6 d-flex align-items-end">
          <label class="form-check mb-2">
            <input type="checkbox" name="header_announcement_enabled" value="1" class="form-check-input" <?= !empty($annEnabled) ? 'checked' : '' ?>>
            <span class="form-check-label small fw-medium">Enable Top Announcement / Promo Bar above header</span>
          </label>
        </div>
        <div class="col-md-6">
          <label class="form-label small">Announcement Text</label>
          <input type="text" name="header_announcement_text" class="form-control form-control-sm" value="<?= e($annText ?? '') ?>" placeholder="e.g. 20% OFF NVMe Hosting — Use code BOOST20!">
        </div>
        <div class="col-md-6">
          <label class="form-label small">Announcement Link URL (optional)</label>
          <input type="text" name="header_announcement_url" class="form-control form-control-sm" value="<?= e($annUrl ?? '') ?>" placeholder="e.g. cart or https://...">
        </div>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
      <div>
        <h3 class="card-title mb-0">Navigation Menu Items</h3>
        <div class="small text-secondary">Use relative paths (<code>cart</code>, <code>cart/domains</code>, <code>kb</code>) or full URLs (<code>https://...</code>). Add dropdown sub-links as <code>Label | URL</code> per line.</div>
      </div>
      <div class="d-flex gap-2">
        <button type="button" id="bb-add-menu-row" class="btn btn-sm btn-outline-primary">+ Add Menu Item</button>
      </div>
    </div>
    <div class="table-responsive">
      <table class="table table-sm align-middle mb-0" id="bb-menu-table">
        <thead>
          <tr>
            <th style="width:76px;">Order</th>
            <th>Label *</th>
            <th>URL / Path *</th>
            <th style="width:140px;">Visibility</th>
            <th>Dropdown Sub-Items (optional)</th>
            <th style="width:90px;">New Tab</th>
            <th style="width:80px;">Active</th>
            <th style="width:60px;" class="text-end">Del</th>
          </tr>
        </thead>
        <tbody id="bb-menu-tbody">
          <?php foreach (($menuItems ?? []) as $idx => $it):
            $subText = '';
            foreach (($it['children'] ?? []) as $ch) {
                $subText .= ($ch['label'] ?? '') . ' | ' . ($ch['url'] ?? '#') . "\n";
            }
          ?>
            <tr class="bb-menu-row">
              <td>
                <div class="btn-group btn-group-sm">
                  <button type="button" class="btn btn-outline-secondary bb-move-up" title="Move Up">&uarr;</button>
                  <button type="button" class="btn btn-outline-secondary bb-move-down" title="Move Down">&darr;</button>
                </div>
              </td>
              <td><input type="text" name="item_label[]" class="form-control form-control-sm" value="<?= e($it['label']) ?>" required></td>
              <td><input type="text" name="item_url[]" class="form-control form-control-sm" value="<?= e($it['url']) ?>" placeholder="cart or https://..."></td>
              <td>
                <select name="item_visibility[]" class="form-select form-select-sm">
                  <option value="all" <?= ($it['visibility'] ?? 'all') === 'all' ? 'selected' : '' ?>>Everyone</option>
                  <option value="guest" <?= ($it['visibility'] ?? 'all') === 'guest' ? 'selected' : '' ?>>Guests Only</option>
                  <option value="client" <?= ($it['visibility'] ?? 'all') === 'client' ? 'selected' : '' ?>>Clients Only</option>
                </select>
              </td>
              <td>
                <textarea name="item_children[]" rows="1" class="form-control form-control-sm" placeholder="Sub-Label | url (one per line)"><?= e(trim($subText)) ?></textarea>
              </td>
              <td class="text-center">
                <input type="checkbox" class="form-check-input bb-chk-newtab" <?= !empty($it['new_tab']) ? 'checked' : '' ?>>
                <input type="hidden" name="item_new_tab[]" class="bb-val-newtab" value="<?= !empty($it['new_tab']) ? '1' : '0' ?>">
              </td>
              <td class="text-center">
                <input type="checkbox" class="form-check-input bb-chk-enabled" <?= !empty($it['enabled']) ? 'checked' : '' ?>>
                <input type="hidden" name="item_enabled[]" class="bb-val-enabled" value="<?= !empty($it['enabled']) ? '1' : '0' ?>">
              </td>
              <td class="text-end">
                <button type="button" class="btn btn-sm btn-outline-danger bb-del-row">&times;</button>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
      <button type="submit" name="action" value="reset" class="btn btn-sm btn-outline-danger" onclick="return confirm('Reset header menu items back to default?')">Reset to Default</button>
      <button type="submit" name="action" value="save" class="btn btn-sm btn-primary">Save Header &amp; Menu</button>
    </div>
  </div>
</form>

<script>
(function () {
  const tbody = document.getElementById('bb-menu-tbody');
  const addBtn = document.getElementById('bb-add-menu-row');

  function syncCheckboxes(row) {
    const chkTab = row.querySelector('.bb-chk-newtab');
    const valTab = row.querySelector('.bb-val-newtab');
    const chkEn  = row.querySelector('.bb-chk-enabled');
    const valEn  = row.querySelector('.bb-val-enabled');
    if (chkTab && valTab) valTab.value = chkTab.checked ? '1' : '0';
    if (chkEn && valEn)   valEn.value  = chkEn.checked ? '1' : '0';
  }

  tbody?.addEventListener('change', function (e) {
    const row = e.target.closest('.bb-menu-row');
    if (row) syncCheckboxes(row);
  });

  tbody?.addEventListener('click', function (e) {
    const row = e.target.closest('.bb-menu-row');
    if (!row) return;
    if (e.target.closest('.bb-del-row')) {
      row.remove();
    } else if (e.target.closest('.bb-move-up') && row.previousElementSibling) {
      tbody.insertBefore(row, row.previousElementSibling);
    } else if (e.target.closest('.bb-move-down') && row.nextElementSibling) {
      tbody.insertBefore(row.nextElementSibling, row);
    }
  });

  addBtn?.addEventListener('click', function () {
    const tr = document.createElement('tr');
    tr.className = 'bb-menu-row';
    tr.innerHTML = `
      <td>
        <div class="btn-group btn-group-sm">
          <button type="button" class="btn btn-outline-secondary bb-move-up" title="Move Up">&uarr;</button>
          <button type="button" class="btn btn-outline-secondary bb-move-down" title="Move Down">&darr;</button>
        </div>
      </td>
      <td><input type="text" name="item_label[]" class="form-control form-control-sm" placeholder="Menu Label" required></td>
      <td><input type="text" name="item_url[]" class="form-control form-control-sm" value="cart" placeholder="cart or https://..."></td>
      <td>
        <select name="item_visibility[]" class="form-select form-select-sm">
          <option value="all" selected>Everyone</option>
          <option value="guest">Guests Only</option>
          <option value="client">Clients Only</option>
        </select>
      </td>
      <td><textarea name="item_children[]" rows="1" class="form-control form-control-sm" placeholder="Sub-Label | url (one per line)"></textarea></td>
      <td class="text-center">
        <input type="checkbox" class="form-check-input bb-chk-newtab">
        <input type="hidden" name="item_new_tab[]" class="bb-val-newtab" value="0">
      </td>
      <td class="text-center">
        <input type="checkbox" class="form-check-input bb-chk-enabled" checked>
        <input type="hidden" name="item_enabled[]" class="bb-val-enabled" value="1">
      </td>
      <td class="text-end"><button type="button" class="btn btn-sm btn-outline-danger bb-del-row">&times;</button></td>
    `;
    tbody.appendChild(tr);
  });

  document.getElementById('bb-menu-form')?.addEventListener('submit', function () {
    document.querySelectorAll('.bb-menu-row').forEach(syncCheckboxes);
  });
})();
</script>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
