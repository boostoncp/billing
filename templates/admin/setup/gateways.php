<?php
ob_start();
$activeGateways = array_values(array_filter($gateways ?? [], static fn($g) => !empty($g['active'])));
$inactiveGateways = array_values(array_filter($gateways ?? [], static fn($g) => empty($g['active'])));
$categories = ['All', 'Bangladesh', 'International', 'Crypto', 'Manual'];
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">Payment Gateways</h1>
    <div class="small text-secondary"><?= count($activeGateways) ?> active &middot; <?= count($gateways ?? []) ?> total modules loaded.</div>
  </div>
  <div class="d-flex flex-wrap gap-2 align-items-center">
    <input type="text" id="bb-gw-search" class="form-control form-control-sm" style="width:220px;" placeholder="Search gateways...">
    <a href="<?= e(admin_url('addons')) ?>" class="btn btn-sm btn-outline-secondary">Gateway Fees</a>
    <a href="<?= e(admin_url('setup')) ?>" class="btn btn-sm btn-outline-secondary">&larr; System Settings</a>
  </div>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>

<div class="d-flex flex-wrap gap-1 mb-3" id="bb-gw-cats">
  <?php foreach ($categories as $idx => $cat): ?>
    <button type="button" class="btn btn-sm <?= $idx === 0 ? 'btn-primary' : 'btn-outline-secondary' ?> bb-cat-btn" data-cat="<?= e($cat) ?>">
      <?= e($cat) ?>
    </button>
  <?php endforeach; ?>
</div>

<?php
$renderCard = static function (array $gw, bool $expanded) use ($activeMap, $schemaFields, $decValues): void {
    $id = (string) ($gw['id'] ?? '');
    $isActive = !empty($gw['active']);
    $cat = (string) ($gw['category'] ?? 'International');
    $fields = is_array($schemaFields[$id] ?? null) ? $schemaFields[$id] : [];
    $vals   = is_array($decValues[$id] ?? null) ? $decValues[$id] : [];
    $credVals = $vals;
    unset($credVals['active']);
    $isConfigured = !empty(array_filter($credVals, static fn($x) => is_scalar($x) && trim((string) $x) !== ''));
    $feeSample = function_exists('gateway_fee_for') ? gateway_fee_for($id, 100.0) : ['enabled' => false, 'fee' => 0.0];
    $collapseId = 'bb-gw-cfg-' . preg_replace('/[^a-z0-9_]/i', '', $id);
?>
  <div class="<?= $isActive ? 'col-lg-6' : 'col-md-6 col-xl-4' ?> bb-gw-card"
       data-gw-cat="<?= e($cat) ?>"
       data-gw-search="<?= e(strtolower($id . ' ' . $gw['name'] . ' ' . $gw['desc'] . ' ' . $cat)) ?>">
    <div class="card h-100 <?= $isActive ? 'border-primary' : '' ?>">
      <div class="card-header d-flex justify-content-between align-items-start gap-2">
        <div>
          <div class="d-flex flex-wrap align-items-center gap-1 mb-1">
            <h3 class="card-title mb-0"><?= e($gw['name']) ?></h3>
            <?php if ($isActive): ?><span class="badge text-bg-success-subtle text-success border border-success-subtle">Active</span><?php endif; ?>
            <?php if ($isConfigured): ?><span class="badge text-bg-primary-subtle text-primary border border-primary-subtle">Configured</span><?php endif; ?>
            <?php if (!empty($feeSample['enabled']) && (float) ($feeSample['fee'] ?? 0) > 0): ?>
              <span class="badge text-bg-warning-subtle text-warning border border-warning-subtle">Fee Active</span>
            <?php endif; ?>
          </div>
          <div class="small text-secondary"><?= e($gw['desc']) ?></div>
        </div>
        <div class="d-flex align-items-center gap-1 flex-shrink-0">
          <?php if (!$expanded && !empty($fields)): ?>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#<?= e($collapseId) ?>">Configure</button>
          <?php endif; ?>
          <form method="post" action="<?= e(admin_url('setup/gateways/toggle')) ?>" class="m-0">
            <?= \App\Core\Csrf::field() ?>
            <input type="hidden" name="module" value="<?= e($id) ?>">
            <input type="hidden" name="active" value="<?= $isActive ? '0' : '1' ?>">
            <button type="submit" class="btn btn-sm <?= $isActive ? 'btn-outline-danger' : 'btn-primary' ?>">
              <?= $isActive ? 'Deactivate' : 'Activate' ?>
            </button>
          </form>
        </div>
      </div>

      <?php if (!empty($fields)): ?>
        <div id="<?= e($collapseId) ?>" class="collapse <?= $expanded ? 'show' : '' ?>">
          <div class="card-body border-top">
            <form method="post" action="<?= e(admin_url('setup/gateways/config')) ?>">
              <?= \App\Core\Csrf::field() ?>
              <input type="hidden" name="module" value="<?= e($id) ?>">
              <div class="row g-2">
                <?php foreach ($fields as $f): ?>
                  <?php $k = $f['key']; $cur = $vals[$k] ?? ($f['default'] ?? ''); ?>
                  <div class="<?= $f['type'] === 'textarea' ? 'col-12' : 'col-12' ?>">
                    <?php if ($f['type'] === 'yesno'): ?>
                      <?php $isChecked = !empty($cur) && $cur !== '0'; ?>
                      <input type="hidden" name="cfg[<?= e($k) ?>]" value="0">
                      <label class="form-check form-switch small mb-0 mt-1">
                        <input type="checkbox" name="cfg[<?= e($k) ?>]" value="1" class="form-check-input" <?= $isChecked ? 'checked' : '' ?>>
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
              </div>
              <button type="submit" class="btn btn-primary btn-sm mt-3">Save Credentials</button>
            </form>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </div>
<?php
};
?>

<?php if (!empty($activeGateways)): ?>
  <h2 class="h6 fw-semibold text-uppercase text-secondary mb-2" style="letter-spacing:.04em;">Active Gateways (<?= count($activeGateways) ?>)</h2>
  <div class="row g-3 mb-4">
    <?php foreach ($activeGateways as $gw): $renderCard($gw, true); endforeach; ?>
  </div>
<?php endif; ?>

<h2 class="h6 fw-semibold text-uppercase text-secondary mb-2" style="letter-spacing:.04em;">Available Modules (<?= count($inactiveGateways) ?>)</h2>
<div class="row g-3" id="bb-gw-grid">
  <?php foreach ($inactiveGateways as $gw): $renderCard($gw, false); endforeach; ?>
</div>

<script>
(function () {
  let activeCat = 'All';
  const searchEl = document.getElementById('bb-gw-search');

  function applyFilter() {
    const q = (searchEl?.value || '').toLowerCase().trim();
    document.querySelectorAll('.bb-gw-card').forEach(el => {
      const catOk = (activeCat === 'All' || el.dataset.gwCat === activeCat);
      const qOk   = (q === '' || (el.dataset.gwSearch || '').includes(q));
      el.style.display = (catOk && qOk) ? '' : 'none';
    });
  }

  searchEl?.addEventListener('input', applyFilter);
  document.querySelectorAll('.bb-cat-btn').forEach(btn => {
    btn.addEventListener('click', function () {
      activeCat = this.dataset.cat || 'All';
      document.querySelectorAll('.bb-cat-btn').forEach(b => {
        b.classList.toggle('btn-primary', b === this);
        b.classList.toggle('btn-outline-secondary', b !== this);
      });
      applyFilter();
    });
  });
})();
</script>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
