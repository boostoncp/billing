<?php
ob_start();
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">Payment Gateways (<?= count($gateways ?? []) ?> Modules Loaded)</h1>
    <div class="small text-secondary">Active gateways appear at the top. Activate and configure any gateway below.</div>
  </div>
  <div class="d-flex gap-2 align-items-center">
    <input type="text" id="bb-gw-search" class="form-control form-control-sm" style="width:220px;" placeholder="Filter gateways (e.g. bkash, stripe, paypal)...">
    <a href="<?= e(admin_url('setup')) ?>" class="btn btn-sm btn-outline-secondary">&larr; System Settings</a>
  </div>
</div>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>

<div class="row g-3" id="bb-gw-grid">
  <?php foreach (($gateways ?? []) as $gw): ?>
    <?php
      $id = (string) ($gw['id'] ?? '');
      $isActive = (($activeMap[$id]['active'] ?? '0') === '1');
      $fields = is_array($schemaFields[$id] ?? null) ? $schemaFields[$id] : [];
      $vals   = is_array($decValues[$id] ?? null) ? $decValues[$id] : [];
      $credVals = $vals;
      unset($credVals['active']);
      $isConfigured = !empty(array_filter($credVals, static fn($x) => is_scalar($x) && trim((string) $x) !== ''));
      $feeSample = function_exists('gateway_fee_for') ? gateway_fee_for($id, 100.0) : ['enabled' => false, 'fee' => 0.0];
    ?>
    <div class="col-md-6 bb-gw-card" data-gw-search="<?= e(strtolower($id . ' ' . $gw['name'] . ' ' . $gw['desc'])) ?>">
      <div class="card h-100 <?= $isActive ? 'border-primary' : '' ?>">
        <div class="card-header d-flex justify-content-between align-items-center gap-2">
          <div>
            <h3 class="card-title mb-0 d-flex flex-wrap align-items-center gap-1">
              <span><?= e($gw['name']) ?></span>
              <?php if ($isActive): ?><span class="badge text-bg-success-subtle text-success border border-success-subtle">Active</span><?php endif; ?>
              <?php if ($isConfigured): ?><span class="badge text-bg-primary-subtle text-primary border border-primary-subtle">Configured</span><?php endif; ?>
              <?php if (!empty($feeSample['enabled']) && (float) ($feeSample['fee'] ?? 0) > 0): ?>
                <span class="badge text-bg-warning-subtle text-warning border border-warning-subtle" title="Gateway Fees Addon Active">Surcharge Active</span>
              <?php endif; ?>
            </h3>
            <div class="small text-secondary"><?= e($gw['desc']) ?></div>
          </div>
          <form method="post" action="<?= e(admin_url('setup/gateways/toggle')) ?>" class="m-0">
            <?= \App\Core\Csrf::field() ?>
            <input type="hidden" name="module" value="<?= e($id) ?>">
            <input type="hidden" name="active" value="<?= $isActive ? '0' : '1' ?>">
            <button type="submit" class="btn btn-sm <?= $isActive ? 'btn-outline-danger' : 'btn-primary' ?>">
              <?= $isActive ? 'Deactivate' : 'Activate' ?>
            </button>
          </form>
        </div>
        <?php if (!empty($fields)): ?>
          <div class="card-body">
            <form method="post" action="<?= e(admin_url('setup/gateways/config')) ?>">
              <?= \App\Core\Csrf::field() ?>
              <input type="hidden" name="module" value="<?= e($id) ?>">
              <?php foreach ($fields as $f): ?>
                <?php $k = $f['key']; $cur = $vals[$k] ?? ($f['default'] ?? ''); ?>
                <div class="mb-2">
                  <?php if ($f['type'] === 'yesno'): ?>
                    <input type="hidden" name="cfg[<?= e($k) ?>]" value="">
                    <label class="form-check small">
                      <input type="checkbox" name="cfg[<?= e($k) ?>]" value="on" class="form-check-input" <?= !empty($cur) ? 'checked' : '' ?>>
                      <span class="form-check-label"><?= e($f['label']) ?></span>
                    </label>
                  <?php elseif ($f['type'] === 'textarea'): ?>
                    <label class="form-label small mb-1"><?= e($f['label']) ?></label>
                    <textarea name="cfg[<?= e($k) ?>]" rows="2" class="form-control form-control-sm"><?= e((string) $cur) ?></textarea>
                  <?php elseif ($f['type'] === 'dropdown' && !empty($f['options']) && is_array($f['options'])): ?>
                    <label class="form-label small mb-1"><?= e($f['label']) ?></label>
                    <select name="cfg[<?= e($k) ?>]" class="form-select form-select-sm">
                      <?php foreach ($f['options'] as $ov => $ol): ?>
                        <option value="<?= e((string) $ov) ?>" <?= (string) $cur === (string) $ov ? 'selected' : '' ?>><?= e((string) $ol) ?></option>
                      <?php endforeach; ?>
                    </select>
                  <?php elseif ($f['type'] === 'password'): ?>
                    <div class="d-flex justify-content-between align-items-center mb-1">
                      <label class="form-label small mb-0"><?= e($f['label']) ?></label>
                      <?php if ($cur !== ''): ?>
                        <span class="badge text-bg-success-subtle text-success border border-success-subtle" style="font-size:10px;">Saved &bull;&bull;&bull;&bull;</span>
                      <?php endif; ?>
                    </div>
                    <input type="password" name="cfg[<?= e($k) ?>]" class="form-control form-control-sm" placeholder="<?= $cur !== '' ? '•••••••••••• (Saved — leave blank to keep)' : 'Enter secret...' ?>">
                  <?php else: ?>
                    <label class="form-label small mb-1"><?= e($f['label']) ?></label>
                    <input type="text" name="cfg[<?= e($k) ?>]" class="form-control form-control-sm" value="<?= e((string) $cur) ?>">
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
              <button type="submit" class="btn btn-outline-primary btn-sm mt-1">Save Credentials</button>
            </form>
          </div>
        <?php endif; ?>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<script>
document.getElementById('bb-gw-search')?.addEventListener('input', function () {
  const q = this.value.toLowerCase().trim();
  document.querySelectorAll('.bb-gw-card').forEach(el => {
    el.style.display = (q === '' || el.dataset.gwSearch.includes(q)) ? '' : 'none';
  });
});
</script>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
