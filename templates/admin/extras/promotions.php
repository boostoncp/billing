<?php
ob_start();
$mode = $mode ?? 'list';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">Promotions / Coupons</h1>
    <div class="small text-secondary">Create percentage, fixed amount, or free setup coupons with recurring, product, and cycle rules.</div>
  </div>
  <div class="d-flex gap-2">
    <?php if ($mode === 'list'): ?>
      <a href="<?= e(admin_url('setup/promotions?action=new')) ?>" class="btn btn-primary btn-sm">+ Create New Promotion</a>
    <?php else: ?>
      <a href="<?= e(admin_url('setup/promotions')) ?>" class="btn btn-outline-secondary btn-sm">&larr; Back to Promotions</a>
    <?php endif; ?>
    <a href="<?= e(admin_url('setup')) ?>" class="btn btn-outline-secondary btn-sm">System Settings</a>
  </div>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>

<?php if ($mode === 'form'):
  $ed = $editing ?? null;
  $applies = json_decode((string) ($ed['applies_to'] ?? '[]'), true) ?: [];
  $requires = json_decode((string) ($ed['requires'] ?? '[]'), true) ?: [];
  $cycles = json_decode((string) ($ed['cycles'] ?? '[]'), true) ?: [];
  $prodCycles = ['One Time', 'Monthly', 'Quarterly', 'Semi-Annually', 'Annually', 'Biennially', 'Triennially'];
  $domCycles  = ['1 Year', '2 Years', '3 Years', '4 Years', '5 Years', '6 Years', '7 Years', '8 Years', '9 Years', '10 Years'];
?>
  <div class="card">
    <div class="card-header"><h3 class="card-title"><?= $ed ? 'Edit Promotion: ' . e($ed['code']) : 'Create New Promotion' ?></h3></div>
    <div class="card-body">
      <form method="post" action="<?= e(admin_url('setup/promotions')) ?>">
        <?= \App\Core\Csrf::field() ?>
        <?php if ($ed): ?><input type="hidden" name="id" value="<?= (int) $ed['id'] ?>"><?php endif; ?>
        <div class="row g-3">
          <div class="col-md-4"><label class="form-label small fw-medium">Promotion Code *</label></div>
          <div class="col-md-8 d-flex gap-2">
            <input type="text" name="code" id="bb-promo-code" class="form-control form-control-sm" value="<?= e($ed['code'] ?? '') ?>" required>
            <button type="button" class="btn btn-success btn-sm text-nowrap" onclick="document.getElementById('bb-promo-code').value=Math.random().toString(36).substring(2,10).toUpperCase();">Auto Generate Code</button>
          </div>

          <div class="col-md-4"><label class="form-label small fw-medium">Type</label></div>
          <div class="col-md-8">
            <select name="type" class="form-select form-select-sm" style="max-width:260px;">
              <?php foreach (['Percentage', 'Fixed Amount', 'Free Setup'] as $pt): ?>
                <option value="<?= e($pt) ?>" <?= ($ed['type'] ?? 'Percentage') === $pt ? 'selected' : '' ?>><?= e($pt) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="col-md-4"><label class="form-label small fw-medium">Recurring</label></div>
          <div class="col-md-8 d-flex flex-wrap align-items-center gap-2 small">
            <label class="form-check mb-0"><input type="checkbox" name="recurring" value="1" class="form-check-input" <?= !empty($ed['recurring']) ? 'checked' : '' ?>> Enable — Recur For</label>
            <input type="number" min="0" name="recur_for" class="form-control form-control-sm" style="width:80px;" value="<?= (int) ($ed['recur_for'] ?? 0) ?>">
            <span class="text-secondary">Times (0 = Unlimited)</span>
          </div>

          <div class="col-md-4"><label class="form-label small fw-medium">Value</label></div>
          <div class="col-md-8"><input type="number" step="0.01" name="value" class="form-control form-control-sm" style="max-width:160px;" value="<?= e((string) ($ed['value'] ?? '0.00')) ?>"></div>

          <div class="col-md-4"><label class="form-label small fw-medium">Applies To</label></div>
          <div class="col-md-8">
            <select name="applies_to[]" multiple class="form-select form-select-sm" size="6">
              <?php foreach (($products ?? []) as $pr): ?>
                <option value="<?= (int) $pr['id'] ?>" <?= in_array((int) $pr['id'], array_map('intval', $applies), true) ? 'selected' : '' ?>><?= e(($pr['group_name'] ? $pr['group_name'] . ' - ' : '') . $pr['name']) ?></option>
              <?php endforeach; ?>
            </select>
            <div class="form-text">Hold Ctrl/Cmd to select multiple products (leave unselected for all).</div>
          </div>

          <div class="col-md-4"><label class="form-label small fw-medium">Requires</label></div>
          <div class="col-md-8">
            <select name="requires[]" multiple class="form-select form-select-sm" size="5">
              <?php foreach (($products ?? []) as $pr): ?>
                <option value="<?= (int) $pr['id'] ?>" <?= in_array((int) $pr['id'], array_map('intval', $requires), true) ? 'selected' : '' ?>><?= e(($pr['group_name'] ? $pr['group_name'] . ' - ' : '') . $pr['name']) ?></option>
              <?php endforeach; ?>
            </select>
            <label class="form-check small mt-1"><input type="checkbox" name="existing_qualify" value="1" class="form-check-input" <?= !empty($ed['existing_qualify']) ? 'checked' : '' ?>> Also allow existing products in account to qualify for promotion</label>
          </div>

          <div class="col-md-4"><label class="form-label small fw-medium">Billing Cycles<br><span class="text-secondary fw-normal">(No selection = any)</span></label></div>
          <div class="col-md-8 small">
            <div class="fw-semibold mb-1">Products/Services</div>
            <div class="d-flex flex-wrap gap-3 mb-2">
              <?php foreach ($prodCycles as $pc): ?>
                <label class="form-check mb-0"><input type="checkbox" name="cycles[]" value="<?= e($pc) ?>" class="form-check-input" <?= in_array($pc, $cycles, true) ? 'checked' : '' ?>> <?= e($pc) ?></label>
              <?php endforeach; ?>
            </div>
            <div class="fw-semibold mb-1">Domains</div>
            <div class="d-flex flex-wrap gap-3">
              <?php foreach ($domCycles as $dc): ?>
                <label class="form-check mb-0"><input type="checkbox" name="cycles[]" value="<?= e($dc) ?>" class="form-check-input" <?= in_array($dc, $cycles, true) ? 'checked' : '' ?>> <?= e($dc) ?></label>
              <?php endforeach; ?>
            </div>
          </div>

          <div class="col-md-4"><label class="form-label small fw-medium">Start Date</label></div>
          <div class="col-md-8"><input type="date" name="start_date" class="form-control form-control-sm" style="max-width:200px;" value="<?= e((string) ($ed['start_date'] ?? '')) ?>"><div class="form-text">Leave blank for none</div></div>

          <div class="col-md-4"><label class="form-label small fw-medium">Expiry Date</label></div>
          <div class="col-md-8"><input type="date" name="expires_at" class="form-control form-control-sm" style="max-width:200px;" value="<?= e((string) ($ed['expires_at'] ?? '')) ?>"><div class="form-text">Leave blank for none</div></div>

          <div class="col-md-4"><label class="form-label small fw-medium">Maximum Uses</label></div>
          <div class="col-md-8 d-flex align-items-center gap-2 small"><input type="number" min="0" name="max_uses" class="form-control form-control-sm" style="max-width:140px;" value="<?= (int) ($ed['max_uses'] ?? 0) ?>"><span class="text-secondary">(Enter 0 to allow unlimited uses)</span></div>

          <div class="col-md-4"><label class="form-label small fw-medium">Number of Uses</label></div>
          <div class="col-md-8"><input type="number" min="0" name="uses" class="form-control form-control-sm" style="max-width:140px;" value="<?= (int) ($ed['uses'] ?? 0) ?>"></div>

          <div class="col-md-4"><label class="form-label small fw-medium">Eligibility Rules</label></div>
          <div class="col-md-8 small d-flex flex-column gap-1">
            <label class="form-check"><input type="checkbox" name="lifetime" value="1" class="form-check-input" <?= !empty($ed['lifetime']) ? 'checked' : '' ?>> <strong>Lifetime Promotion:</strong> Discounted pricing applies even on upgrade/downgrade orders</label>
            <label class="form-check"><input type="checkbox" name="apply_once" value="1" class="form-check-input" <?= !empty($ed['apply_once']) ? 'checked' : '' ?>> <strong>Apply Once:</strong> Apply only once per order (even if multiple items qualify)</label>
            <label class="form-check"><input type="checkbox" name="new_signups" value="1" class="form-check-input" <?= !empty($ed['new_signups']) ? 'checked' : '' ?>> <strong>New Signups:</strong> Apply to new signups only (no previous active orders)</label>
            <label class="form-check"><input type="checkbox" name="once_per_client" value="1" class="form-check-input" <?= !empty($ed['once_per_client']) ? 'checked' : '' ?>> <strong>Apply Once / Client:</strong> Only one order allowed per client globally</label>
            <label class="form-check"><input type="checkbox" name="existing_client" value="1" class="form-check-input" <?= !empty($ed['existing_client']) ? 'checked' : '' ?>> <strong>Existing Client:</strong> Apply to existing clients only (must have active order)</label>
            <label class="form-check"><input type="checkbox" name="upgrades" value="1" class="form-check-input" <?= !empty($ed['upgrades']) ? 'checked' : '' ?>> <strong>Upgrades/Downgrades:</strong> Enable for product upgrades</label>
          </div>

          <div class="col-md-4"><label class="form-label small fw-medium">Admin Notes</label></div>
          <div class="col-md-8"><textarea name="notes" rows="3" class="form-control form-control-sm"><?= e((string) ($ed['notes'] ?? '')) ?></textarea></div>
        </div>
        <div class="mt-3 pt-2 border-top d-flex gap-2">
          <button type="submit" class="btn btn-primary btn-sm">Save Changes</button>
          <a href="<?= e(admin_url('setup/promotions')) ?>" class="btn btn-outline-secondary btn-sm">Cancel Changes</a>
        </div>
      </form>
    </div>
  </div>
<?php else: $f = $filter ?? 'active'; ?>
  <div class="d-flex justify-content-between align-items-center mb-2">
    <div class="small text-secondary"><?= count($items ?? []) ?> Record(s) Found</div>
    <div class="btn-group btn-group-sm">
      <a href="<?= e(admin_url('setup/promotions?filter=active')) ?>" class="btn <?= $f === 'active' ? 'btn-primary' : 'btn-outline-secondary' ?>">Active Promotions</a>
      <a href="<?= e(admin_url('setup/promotions?filter=expired')) ?>" class="btn <?= $f === 'expired' ? 'btn-primary' : 'btn-outline-secondary' ?>">Expired Promotions</a>
      <a href="<?= e(admin_url('setup/promotions?filter=all')) ?>" class="btn <?= $f === 'all' ? 'btn-primary' : 'btn-outline-secondary' ?>">All Promotions</a>
    </div>
  </div>
  <div class="card">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead><tr><th>Promotion Code</th><th>Type</th><th>Value</th><th>Recurring</th><th>Uses</th><th>Start Date</th><th>Expiry Date</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
          <?php foreach (($items ?? []) as $p): ?>
            <tr>
              <td class="fw-semibold"><a href="<?= e(admin_url('setup/promotions?action=edit&id=' . (int) $p['id'])) ?>" class="text-decoration-none"><?= e($p['code']) ?></a></td>
              <td><?= e($p['type']) ?></td>
              <td><?= e((string) $p['value']) ?></td>
              <td><?= !empty($p['recurring']) ? '<span class="badge bg-success-lt">Yes</span>' : '-' ?></td>
              <td><?= (int) $p['uses'] ?> / <?= (int) $p['max_uses'] ?></td>
              <td class="small text-secondary"><?= e((string) ($p['start_date'] ?: '-')) ?></td>
              <td class="small text-secondary"><?= e((string) ($p['expires_at'] ?: '-')) ?></td>
              <td class="text-end text-nowrap">
                <form method="post" action="<?= e(admin_url('setup/promotions')) ?>" class="d-inline">
                  <?= \App\Core\Csrf::field() ?>
                  <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                  <button type="submit" name="action" value="duplicate" class="btn btn-outline-success btn-sm py-0 px-2">Duplicate</button>
                  <button type="submit" name="action" value="expire" class="btn btn-outline-warning btn-sm py-0 px-2">Expire Now</button>
                </form>
                <a href="<?= e(admin_url('setup/promotions?action=edit&id=' . (int) $p['id'])) ?>" class="btn btn-outline-primary btn-sm py-0 px-2">Edit</a>
                <form method="post" action="<?= e(admin_url('setup/promotions')) ?>" class="d-inline" onsubmit="return confirm('Delete promotion <?= e($p['code']) ?>?')">
                  <?= \App\Core\Csrf::field() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                  <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2">&times;</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (empty($items)): ?><tr><td colspan="8" class="text-center text-secondary py-4">No promotions found in this filter.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
