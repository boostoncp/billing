<?php
/** @var array $domains @var ?string $success @var ?string $error */
ob_start();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h4 fw-semibold mb-0">My Domains</h1>
  <a href="<?= e(app_url('cart/domains')) ?>" class="btn btn-primary btn-sm"><i class="bi bi-globe me-1"></i>Register Domain</a>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<form method="post" action="<?= e(app_url('client/domains/bulk')) ?>" id="bb-dom-bulk-form">
  <?= \App\Core\Csrf::field() ?>
  <div class="card">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr>
            <th style="width:36px;"><input type="checkbox" id="bb-dom-chk-all" class="form-check-input"></th>
            <th>Domain</th>
            <th>Registration Date</th>
            <th>Expiry Date</th>
            <th>Lock</th>
            <th>Auto Renew</th>
            <th>Status</th>
            <th class="text-end">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($domains)): ?>
            <tr><td colspan="8" class="text-center text-secondary py-4">No domains registered yet.</td></tr>
          <?php else: foreach ($domains as $d): ?>
            <tr>
              <td><input type="checkbox" name="dom_ids[]" value="<?= (int) $d['id'] ?>" class="form-check-input bb-dom-chk"></td>
              <td class="fw-medium"><?= e($d['domain']) ?></td>
              <td><?= e(substr((string) ($d['registration_date'] ?? '—'), 0, 10)) ?></td>
              <td><?= e(substr((string) ($d['expiry_date'] ?? '—'), 0, 10)) ?></td>
              <td>
                <?php if (!empty($d['registrar_lock'])): ?>
                  <span class="badge text-bg-success-subtle text-success border"><i class="bi bi-lock-fill me-1"></i>Locked</span>
                <?php else: ?>
                  <span class="badge text-bg-warning-subtle text-warning border"><i class="bi bi-unlock me-1"></i>Unlocked</span>
                <?php endif; ?>
              </td>
              <td><?= !empty($d['do_not_renew']) ? '<span class="badge bg-secondary">Off</span>' : '<span class="badge bg-success">On</span>' ?></td>
              <td><span class="badge bg-<?= $d['status'] === 'Active' ? 'success' : ($d['status'] === 'Pending' ? 'warning' : 'secondary') ?>"><?= e($d['status']) ?></span></td>
              <td class="text-end text-nowrap">
                <?php if (in_array($d['status'], ['Active', 'Expired'], true)): ?>
                  <button type="submit" form="bb-renew-form-<?= (int) $d['id'] ?>" class="btn btn-sm btn-outline-success me-1">Renew</button>
                <?php endif; ?>
                <a href="<?= e(app_url('client/domains/' . $d['id'])) ?>" class="btn btn-sm btn-outline-primary">Manage</a>
              </td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
    <?php if (!empty($domains)): ?>
      <div class="card-footer d-flex flex-wrap align-items-center justify-content-between gap-2 py-2">
        <div class="d-flex flex-wrap align-items-center gap-2 small">
          <span>Selected: <strong id="bb-dom-sel-cnt">0</strong></span>
          <select name="bulk_action" id="bb-dom-bulk-act" class="form-select form-select-sm" style="width:auto;">
            <option value="">Bulk Action...</option>
            <option value="lock">Enable Registrar Lock</option>
            <option value="unlock">Disable Registrar Lock</option>
            <option value="autorenew_on">Enable Auto-Renew</option>
            <option value="autorenew_off">Disable Auto-Renew</option>
            <option value="nameservers">Update Nameservers</option>
          </select>
          <div class="d-none d-flex align-items-center gap-1" id="bb-dom-bulk-ns">
            <input type="text" name="ns1" class="form-control form-control-sm" style="width:150px;" placeholder="ns1.example.com">
            <input type="text" name="ns2" class="form-control form-control-sm" style="width:150px;" placeholder="ns2.example.com">
          </div>
          <button type="submit" class="btn btn-sm btn-primary" id="bb-dom-bulk-btn" disabled>Apply</button>
        </div>
      </div>
    <?php endif; ?>
  </div>
</form>

<?php foreach ($domains as $d): if (!in_array($d['status'], ['Active', 'Expired'], true)) continue; ?>
  <form method="post" action="<?= e(app_url('cart/add')) ?>" id="bb-renew-form-<?= (int) $d['id'] ?>" class="d-none">
    <?= \App\Core\Csrf::field() ?>
    <input type="hidden" name="cart_type" value="domain_renew">
    <input type="hidden" name="domain_id" value="<?= (int) $d['id'] ?>">
    <input type="hidden" name="years" value="1">
  </form>
<?php endforeach; ?>

<script>
(() => {
  const all = document.getElementById('bb-dom-chk-all');
  const chks = () => Array.from(document.querySelectorAll('.bb-dom-chk'));
  const btn = document.getElementById('bb-dom-bulk-btn');
  const cnt = document.getElementById('bb-dom-sel-cnt');
  const act = document.getElementById('bb-dom-bulk-act');
  const nsBox = document.getElementById('bb-dom-bulk-ns');

  function sync() {
    const n = chks().filter(c => c.checked).length;
    if (cnt) cnt.textContent = n;
    if (btn) btn.disabled = n === 0;
  }
  all?.addEventListener('change', () => { chks().forEach(c => c.checked = all.checked); sync(); });
  document.addEventListener('change', e => { if (e.target.classList.contains('bb-dom-chk')) sync(); });
  act?.addEventListener('change', () => { nsBox?.classList.toggle('d-none', act.value !== 'nameservers'); });
})();
</script>
<?php
$content = ob_get_clean();
require \App\Core\Theme::clientLayoutPath();
