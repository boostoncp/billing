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
  <?php foreach (($registrars ?? []) as $reg):
    $id = $reg['id'];
    $vals = $reg['values'] ?? [];
    $isConfigured = !empty(array_filter($vals, static fn($x) => $x !== ''));
  ?>
    <div class="col-md-6 bb-reg-card" data-reg-search="<?= e(strtolower($id . ' ' . $reg['name'])) ?>">
      <div class="card h-100">
        <div class="card-header d-flex justify-content-between align-items-center">
          <div class="d-flex align-items-center gap-2">
            <h3 class="card-title mb-0"><?= e($reg['name']) ?></h3>
            <?php if ($isConfigured): ?>
              <span class="badge text-bg-success-subtle text-success border border-success-subtle">Configured</span>
            <?php endif; ?>
          </div>
          <span class="badge text-bg-secondary-subtle text-body border"><code><?= e($id) ?></code></span>
        </div>
        <div class="card-body">
          <?php if (empty($reg['fields'])): ?>
            <div class="small text-secondary mb-3">No configuration fields required. Ready for domain operations.</div>
            <button type="button" class="btn btn-outline-secondary btn-sm bb-test-reg-btn" data-module="<?= e($id) ?>">Test Status</button>
            <div class="bb-reg-test-result mt-2 small"></div>
          <?php else: ?>
            <form method="post" action="<?= e(admin_url('setup/registrars/config')) ?>" class="bb-reg-form">
              <?= \App\Core\Csrf::field() ?>
              <input type="hidden" name="module" value="<?= e($id) ?>">
              <?php foreach ($reg['fields'] as $f): $k = $f['key']; $cur = (string) ($vals[$k] ?? ($f['default'] ?? '')); ?>
                <div class="mb-2">
                  <?php if ($f['type'] === 'yesno'): ?>
                    <label class="form-check small">
                      <input type="checkbox" name="cfg[<?= e($k) ?>]" value="on" class="form-check-input" <?= !empty($cur) ? 'checked' : '' ?>>
                      <span class="form-check-label"><?= e($f['label']) ?></span>
                    </label>
                  <?php elseif ($f['type'] === 'password'): ?>
                    <div class="d-flex justify-content-between align-items-center mb-1">
                      <label class="form-label small mb-0"><?= e($f['label']) ?></label>
                      <?php if ($cur !== ''): ?>
                        <span class="badge text-bg-success-subtle text-success border border-success-subtle">Saved &bull;&bull;&bull;&bull;</span>
                      <?php endif; ?>
                    </div>
                    <input type="password" name="cfg[<?= e($k) ?>]" class="form-control form-control-sm" placeholder="<?= $cur !== '' ? '•••••••••••• (Saved — enter new key to replace)' : 'Enter API secret...' ?>">
                  <?php else: ?>
                    <label class="form-label small mb-1"><?= e($f['label']) ?></label>
                    <input type="text" name="cfg[<?= e($k) ?>]" class="form-control form-control-sm" value="<?= e($cur) ?>">
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
              <div class="d-flex flex-wrap gap-2 mt-2">
                <button type="submit" class="btn btn-primary btn-sm">Save Configuration</button>
                <button type="button" class="btn btn-outline-secondary btn-sm bb-test-reg-btn" data-module="<?= e($id) ?>">Test Connection</button>
              </div>
              <div class="bb-reg-test-result mt-2 small"></div>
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

document.querySelectorAll('.bb-test-reg-btn').forEach(btn => {
  btn.addEventListener('click', function () {
    const form = this.closest('form');
    const cardBody = this.closest('.card-body');
    const out = cardBody.querySelector('.bb-reg-test-result');
    const origText = this.textContent;
    this.disabled = true;
    this.textContent = 'Testing...';
    out.innerHTML = '';

    let body;
    if (form) {
      body = new FormData(form);
    } else {
      body = new FormData();
      body.append('module', this.dataset.module || '');
      const csrf = document.querySelector('input[name="_token"]');
      if (csrf) body.append('_token', csrf.value);
    }

    fetch('<?= e(admin_url('setup/registrars/test')) ?>', { method: 'POST', body })
      .then(async r => {
        const text = await r.text();
        try { return JSON.parse(text); } catch { return { ok: false, message: 'HTTP ' + r.status + ': ' + text.slice(0, 120) }; }
      })
      .then(d => {
        out.innerHTML = '<div class="alert py-2 px-2 mb-0 ' + (d.ok ? 'alert-success' : 'alert-danger') + '">' +
          (d.message ? d.message.replace(/</g, '&lt;') : 'Completed') + '</div>';
      })
      .catch(() => {
        out.innerHTML = '<div class="alert alert-danger py-2 px-2 mb-0">Request failed. Check server connectivity.</div>';
      })
      .finally(() => {
        this.disabled = false;
        this.textContent = origText;
      });
  });
});
</script>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
