<?php
ob_start();
$sid = (int) $server['id'];
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">Server Sync &mdash; <?= e($server['name']) ?> (<?= e($server['hostname']) ?>)</h1>
    <div class="small text-secondary">Compare remote <?= e(ucfirst($server['module'])) ?> accounts with Booston Billing and import/sync cleanly.</div>
  </div>
  <a href="<?= e(admin_url('setup/servers')) ?>" class="btn btn-sm btn-outline-secondary">&larr; Back to Servers</a>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>
<?php if (!empty($remoteError)): ?><div class="alert alert-danger py-2 small"><?= e($remoteError) ?></div><?php endif; ?>

<form method="post" action="<?= e(admin_url("setup/servers/{$sid}/sync")) ?>">
  <?= \App\Core\Csrf::field() ?>

  <div class="card mb-3">
    <div class="card-body d-flex flex-wrap align-items-end justify-content-between gap-3">
      <div>
        <label class="form-label small fw-semibold">Product Assignment for Unmatched Accounts</label>
        <select name="target_product_id" class="form-select form-select-sm" style="min-width:280px;">
          <option value="0">Auto-Match / Auto-Create Product by Server Package</option>
          <?php foreach (($products ?? []) as $p): ?>
            <option value="<?= (int) $p['id'] ?>"><?= e($p['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="d-flex gap-2">
        <button type="button" id="bb-sync-check-all" class="btn btn-sm btn-outline-secondary">Check All</button>
        <button type="button" id="bb-sync-check-unmatched" class="btn btn-sm btn-outline-primary">Check Unmatched Only</button>
        <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-arrow-repeat me-1"></i>Import / Sync Selected</button>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="table-responsive">
      <table class="table table-hover table-sm align-middle mb-0">
        <thead>
          <tr>
            <th colspan="6" class="text-center border-end">Remote Server (<?= e($server['hostname']) ?>)</th>
            <th colspan="5" class="text-center border-end">Booston Billing</th>
            <th class="text-center">Import / Sync</th>
          </tr>
          <tr>
            <th>Domain</th>
            <th>Primary IP</th>
            <th>Username</th>
            <th>Package</th>
            <th>Status</th>
            <th class="border-end">Created</th>
            <th>ID</th>
            <th>Domain</th>
            <th>Username</th>
            <th>Product</th>
            <th class="border-end">Status</th>
            <th class="text-center"><input type="checkbox" id="bb-sync-master" class="form-check-input"></th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($rows)): ?>
            <tr><td colspan="12" class="text-center text-secondary py-4">No remote accounts returned from server.</td></tr>
          <?php else: foreach ($rows as $idx => $r):
            $rem = $r['remote'];
            $loc = $r['local'];
            $matched = !empty($loc);
          ?>
            <tr>
              <td class="fw-medium"><?= e($rem['domain'] ?: '—') ?></td>
              <td><code><?= e($rem['primary_ip'] ?: '—') ?></code></td>
              <td><code><?= e($rem['username']) ?></code></td>
              <td><?= e($r['pkg_display'] ?: '—') ?></td>
              <td><span class="badge <?= $rem['status'] === 'Active' ? 'bg-success-lt' : 'bg-danger-subtle text-danger' ?>"><?= e($rem['status']) ?></span></td>
              <td class="border-end small"><?= e($rem['created'] ?: '—') ?></td>

              <?php if ($matched): ?>
                <td><a href="<?= e(admin_url('services/' . $loc['id'])) ?>">#<?= (int) $loc['id'] ?></a></td>
                <td><?= e($loc['domain'] ?: '—') ?></td>
                <td><code><?= e($loc['username'] ?: '—') ?></code></td>
                <td><?= e($loc['product_name'] ?: '—') ?></td>
                <td class="border-end"><span class="badge text-bg-light border"><?= e($loc['status']) ?></span></td>
              <?php else: ?>
                <td colspan="5" class="text-center text-secondary small border-end">No match found in Booston Billing</td>
              <?php endif; ?>

              <td class="text-center">
                <input type="checkbox" name="selected[]" value="<?= (int) $idx ?>" class="form-check-input bb-sync-cb <?= $matched ? 'is-matched' : 'is-unmatched' ?>">
              </td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</form>

<script>
(function () {
  const cbs = document.querySelectorAll('.bb-sync-cb');
  const master = document.getElementById('bb-sync-master');
  if (master) {
    master.addEventListener('change', () => cbs.forEach(c => c.checked = master.checked));
  }
  document.getElementById('bb-sync-check-all')?.addEventListener('click', () => {
    cbs.forEach(c => c.checked = true);
    if (master) master.checked = true;
  });
  document.getElementById('bb-sync-check-unmatched')?.addEventListener('click', () => {
    cbs.forEach(c => c.checked = c.classList.contains('is-unmatched'));
  });
})();
</script>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
