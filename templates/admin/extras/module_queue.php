<?php
ob_start();
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">Module Queue</h1>
    <div class="small text-secondary">Pending services awaiting server provisioning. Retry CreateAccount or cancel stale items.</div>
  </div>
  <a href="<?= e(admin_url('services')) ?>" class="btn btn-sm btn-outline-secondary">All Services</a>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<div class="card">
  <div class="table-responsive">
    <table class="table table-sm table-hover align-middle mb-0 small">
      <thead>
        <tr>
          <th>Service</th>
          <th>Client</th>
          <th>Product / Server</th>
          <th>Domain</th>
          <th>Status</th>
          <th class="text-end">Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach (($items ?? []) as $r): ?>
          <?php $sid = (int) $r['id']; ?>
          <tr>
            <td><a href="<?= e(admin_url('services/' . $sid)) ?>" class="fw-medium text-decoration-none">#<?= $sid ?></a></td>
            <td>
              <?php if (!empty($r['client_id'])): ?>
                <a href="<?= e(admin_url('clients/' . (int) $r['client_id'])) ?>" class="text-decoration-none"><?= e(trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? ''))) ?></a>
              <?php else: ?>
                <span>-</span>
              <?php endif; ?>
            </td>
            <td>
              <div><?= e((string) ($r['product_name'] ?? 'Service')) ?></div>
              <div class="text-secondary" style="font-size:.75rem;"><?= e((string) ($r['server_name'] ?: ($r['server_module'] ?: 'boostoncp'))) ?></div>
            </td>
            <td><?= e((string) ($r['domain'] ?: '-')) ?></td>
            <td><span class="badge bg-warning"><?= e((string) $r['status']) ?></span></td>
            <td class="text-end text-nowrap">
              <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                <form method="post" action="<?= e(admin_url('utilities/module-queue')) ?>" class="d-inline m-0">
                  <?= \App\Core\Csrf::field() ?>
                  <input type="hidden" name="service_id" value="<?= $sid ?>">
                  <input type="hidden" name="act" value="retry_create">
                  <button type="submit" class="btn btn-sm btn-primary py-0 px-2">Retry Create</button>
                </form>
                <form method="post" action="<?= e(admin_url('utilities/module-queue')) ?>" class="d-inline m-0">
                  <?= \App\Core\Csrf::field() ?>
                  <input type="hidden" name="service_id" value="<?= $sid ?>">
                  <input type="hidden" name="act" value="mark_cancelled">
                  <button type="submit" class="btn btn-sm btn-outline-secondary py-0 px-2" onclick="return confirm('Mark pending Service #<?= $sid ?> as Cancelled?')">Cancel</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($items)): ?>
          <tr><td colspan="6" class="text-center text-secondary py-4">No pending module actions.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
