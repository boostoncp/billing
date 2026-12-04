<?php
ob_start();
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">Domain Registrars (<?= count($registrars ?? []) ?> Modules)</h1>
    <div class="small text-secondary">Configure API keys for ResellerClub, Namecheap, NameSilo, Porkbun, GoDaddy, eNom, and more.</div>
  </div>
  <div class="d-flex gap-2 align-items-center">
    <input type="text" id="bb-reg-search" class="form-control form-control-sm" style="width:220px;" placeholder="Filter registrars...">
    <a href="<?= e(admin_url('setup')) ?>" class="btn btn-sm btn-outline-secondary">&larr; System Settings</a>
  </div>
</div>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>

<div class="row g-3">
  <?php foreach (($registrars ?? []) as $reg): $id = $reg['id']; $vals = $reg['values'] ?? []; ?>
    <div class="col-md-6 bb-reg-card" data-reg-search="<?= e(strtolower($id . ' ' . $reg['name'])) ?>">
      <div class="card h-100">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h3 class="card-title mb-0"><?= e($reg['name']) ?></h3>
          <span class="badge text-bg-light border"><code><?= e($id) ?></code></span>
        </div>
        <div class="card-body">
          <?php if (empty($reg['fields'])): ?>
            <div class="small text-secondary">No configuration fields required. Ready for domain operations.</div>
          <?php else: ?>
            <form method="post" action="<?= e(admin_url('setup/registrars/config')) ?>">
              <?= \App\Core\Csrf::field() ?>
              <input type="hidden" name="module" value="<?= e($id) ?>">
              <?php foreach ($reg['fields'] as $f): $k = $f['key']; $cur = $vals[$k] ?? ($f['default'] ?? ''); ?>
                <div class="mb-2">
                  <?php if ($f['type'] === 'yesno'): ?>
                    <label class="form-check small">
                      <input type="checkbox" name="cfg[<?= e($k) ?>]" value="on" class="form-check-input" <?= !empty($cur) ? 'checked' : '' ?>>
                      <span class="form-check-label"><?= e($f['label']) ?></span>
                    </label>
                  <?php elseif ($f['type'] === 'password'): ?>
                    <label class="form-label small mb-1"><?= e($f['label']) ?></label>
                    <input type="password" name="cfg[<?= e($k) ?>]" class="form-control form-control-sm" placeholder="<?= $cur !== '' ? 'Saved (leave blank to keep)' : '' ?>">
                  <?php else: ?>
                    <label class="form-label small mb-1"><?= e($f['label']) ?></label>
                    <input type="text" name="cfg[<?= e($k) ?>]" class="form-control form-control-sm" value="<?= e((string) $cur) ?>">
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
              <button type="submit" class="btn btn-outline-primary btn-sm mt-1">Save Configuration</button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<script>
document.getElementById('bb-reg-search')?.addEventListener('input', function () {
  const q = this.value.toLowerCase().trim();
  document.querySelectorAll('.bb-reg-card').forEach(el => {
    el.style.display = (q === '' || el.dataset.regSearch.includes(q)) ? '' : 'none';
  });
});
</script>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
