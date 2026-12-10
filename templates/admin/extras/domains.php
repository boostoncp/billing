<?php
ob_start();
$curFilter = (string) ($filter ?? 'all');
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">Domain Registrations</h1>
    <div class="small text-secondary">Manage registered domains, sync registrar expiry dates, or jump directly to client domain controls.</div>
  </div>
  <div class="d-flex flex-wrap align-items-center gap-2">
    <div class="btn-group btn-group-sm" role="group" aria-label="Filter domains">
      <?php foreach (['all' => 'All', 'Active' => 'Active', 'Pending' => 'Pending', 'Expired' => 'Expired', 'Cancelled' => 'Cancelled'] as $k => $lbl): ?>
        <a href="<?= e(admin_url($k === 'all' ? 'domains' : 'domains?status=' . $k)) ?>" class="btn <?= $curFilter === $k ? 'btn-primary' : 'btn-outline-secondary' ?>"><?= e($lbl) ?></a>
      <?php endforeach; ?>
    </div>
    <a href="<?= e(admin_url('utilities/tld-sync')) ?>" class="btn btn-sm btn-outline-secondary">TLD &amp; Registrar Sync</a>
  </div>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<div class="card">
  <div class="table-responsive">
    <table class="table table-sm table-hover align-middle mb-0 small">
      <thead>
        <tr>
          <th>ID</th>
          <th>Domain</th>
          <th>Client</th>
          <th>Registrar</th>
          <th>Recurring</th>
          <th>Expiry</th>
          <th>Status</th>
          <th class="text-end">Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach (($domains ?? []) as $d): ?>
          <?php
            $did = (int) $d['id'];
            $cid = (int) ($d['client_id'] ?? 0);
            $st  = (string) ($d['status'] ?? 'Pending');
            $reg = (string) ($d['registrar'] ?: 'manual');
            $badge = match ($st) {
                'Active'  => 'bg-success',
                'Pending' => 'bg-warning',
                'Expired' => 'bg-danger',
                default   => 'bg-secondary',
            };
          ?>
          <tr>
            <td>#<?= $did ?></td>
            <td class="fw-medium">
              <a href="<?= e(admin_url("clients/{$cid}?tab=domains&domain_id={$did}")) ?>" class="text-decoration-none"><?= e((string) $d['domain']) ?></a>
            </td>
            <td>
              <a href="<?= e(admin_url("clients/{$cid}?tab=domains")) ?>" class="text-decoration-none"><?= e(trim(($d['first_name'] ?? '') . ' ' . ($d['last_name'] ?? ''))) ?></a>
            </td>
            <td><?= e($reg) ?></td>
            <td><?= e(format_currency((float) ($d['recurring_amount'] ?? 0))) ?></td>
            <td><?= e((string) ($d['expiry_date'] ?: '-')) ?></td>
            <td><span class="badge <?= $badge ?>"><?= e($st) ?></span></td>
            <td class="text-end text-nowrap">
              <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                <a href="<?= e(admin_url("clients/{$cid}?tab=domains&domain_id={$did}")) ?>" class="btn btn-sm btn-outline-primary py-0 px-2">Manage</a>
                <?php if ($reg !== 'manual' && $reg !== ''): ?>
                  <form method="post" action="<?= e(admin_url('domains')) ?>" class="d-inline m-0">
                    <?= \App\Core\Csrf::field() ?>
                    <input type="hidden" name="domain_id" value="<?= $did ?>">
                    <input type="hidden" name="act" value="sync">
                    <button type="submit" class="btn btn-sm btn-outline-secondary py-0 px-2">Sync</button>
                  </form>
                  <form method="post" action="<?= e(admin_url('domains')) ?>" class="d-inline m-0">
                    <?= \App\Core\Csrf::field() ?>
                    <input type="hidden" name="domain_id" value="<?= $did ?>">
                    <input type="hidden" name="act" value="renew">
                    <button type="submit" class="btn btn-sm btn-success py-0 px-2" onclick="return confirm('Renew domain <?= e((string) $d['domain']) ?> with registrar <?= e($reg) ?>?')">Renew</button>
                  </form>
                <?php endif; ?>
                <form method="post" action="<?= e(admin_url('domains')) ?>" class="d-inline-flex gap-1 m-0">
                  <?= \App\Core\Csrf::field() ?>
                  <input type="hidden" name="domain_id" value="<?= $did ?>">
                  <input type="hidden" name="act" value="set_status">
                  <select name="status" class="form-select form-select-sm py-0" style="width:auto;" onchange="this.form.submit()" aria-label="Change domain status">
                    <?php foreach (['Pending', 'Active', 'Expired', 'Cancelled', 'Transferred Away', 'Fraud'] as $opt): ?>
                      <option value="<?= e($opt) ?>" <?= $st === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
                    <?php endforeach; ?>
                  </select>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($domains)): ?>
          <tr><td colspan="8" class="text-center text-secondary py-4">No domains registered yet.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
