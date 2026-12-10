<?php
ob_start();
$curFilter = (string) ($filter ?? 'all');
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">Service Addons</h1>
    <div class="small text-secondary">Manage client-ordered service addons across all hosting services.</div>
  </div>
  <div class="d-flex flex-wrap align-items-center gap-2">
    <div class="btn-group btn-group-sm" role="group" aria-label="Filter service addons">
      <?php foreach (['all' => 'All', 'Pending' => 'Pending', 'Active' => 'Active', 'Suspended' => 'Suspended', 'Cancelled' => 'Cancelled'] as $k => $lbl): ?>
        <a href="<?= e(admin_url($k === 'all' ? 'addons/services' : 'addons/services?status=' . $k)) ?>" class="btn <?= $curFilter === $k ? 'btn-primary' : 'btn-outline-secondary' ?>"><?= e($lbl) ?></a>
      <?php endforeach; ?>
    </div>
    <a href="<?= e(admin_url('setup/product-addons')) ?>" class="btn btn-sm btn-outline-secondary">Addon Catalog</a>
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
          <th>Addon</th>
          <th>Client / Service</th>
          <th>Billing</th>
          <th>Next Due</th>
          <th>Status</th>
          <th class="text-end">Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach (($addons ?? []) as $a): ?>
          <?php
            $haId = (int) $a['id'];
            $st   = (string) ($a['status'] ?? 'Pending');
            $badge = match ($st) {
                'Active'     => 'bg-success',
                'Pending', 'Suspended' => 'bg-warning',
                'Cancelled', 'Terminated' => 'bg-secondary',
                default      => 'text-bg-light border',
            };
          ?>
          <tr>
            <td>#<?= $haId ?></td>
            <td class="fw-medium"><?= e((string) ($a['name'] ?: 'Addon #' . $a['addon_id'])) ?></td>
            <td>
              <?php if (!empty($a['client_id'])): ?>
                <a href="<?= e(admin_url('clients/' . (int) $a['client_id'])) ?>" class="text-decoration-none fw-medium"><?= e(trim(($a['first_name'] ?? '') . ' ' . ($a['last_name'] ?? ''))) ?></a>
              <?php else: ?>
                <span>-</span>
              <?php endif; ?>
              <div class="text-secondary" style="font-size:.75rem;">
                <a href="<?= e(admin_url('services/' . (int) $a['service_id'])) ?>" class="text-decoration-none">Service #<?= (int) $a['service_id'] ?></a>
                <?= !empty($a['domain']) ? ' — ' . e((string) $a['domain']) : '' ?>
              </div>
            </td>
            <td><?= e(format_currency((float) ($a['recurring'] ?? 0))) ?> <span class="text-secondary">/ <?= e((string) ($a['billing_cycle'] ?? 'Monthly')) ?></span></td>
            <td><?= e((string) ($a['next_due_date'] ?: '-')) ?></td>
            <td><span class="badge <?= $badge ?>"><?= e($st) ?></span></td>
            <td class="text-end text-nowrap">
              <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                <?php if ($st !== 'Active'): ?>
                  <form method="post" action="<?= e(admin_url('addons/services')) ?>" class="d-inline m-0">
                    <?= \App\Core\Csrf::field() ?>
                    <input type="hidden" name="ha_id" value="<?= $haId ?>">
                    <input type="hidden" name="act" value="set_status">
                    <input type="hidden" name="status" value="Active">
                    <button type="submit" class="btn btn-sm btn-success py-0 px-2">Activate</button>
                  </form>
                <?php endif; ?>
                <?php if ($st === 'Active'): ?>
                  <form method="post" action="<?= e(admin_url('addons/services')) ?>" class="d-inline m-0">
                    <?= \App\Core\Csrf::field() ?>
                    <input type="hidden" name="ha_id" value="<?= $haId ?>">
                    <input type="hidden" name="act" value="set_status">
                    <input type="hidden" name="status" value="Suspended">
                    <button type="submit" class="btn btn-sm btn-outline-warning py-0 px-2">Suspend</button>
                  </form>
                <?php endif; ?>
                <?php if (!in_array($st, ['Cancelled', 'Terminated'], true)): ?>
                  <form method="post" action="<?= e(admin_url('addons/services')) ?>" class="d-inline m-0">
                    <?= \App\Core\Csrf::field() ?>
                    <input type="hidden" name="ha_id" value="<?= $haId ?>">
                    <input type="hidden" name="act" value="set_status">
                    <input type="hidden" name="status" value="Cancelled">
                    <button type="submit" class="btn btn-sm btn-outline-secondary py-0 px-2" onclick="return confirm('Cancel this service addon?')">Cancel</button>
                  </form>
                <?php endif; ?>
                <form method="post" action="<?= e(admin_url('addons/services')) ?>" class="d-inline m-0">
                  <?= \App\Core\Csrf::field() ?>
                  <input type="hidden" name="ha_id" value="<?= $haId ?>">
                  <input type="hidden" name="act" value="delete">
                  <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="return confirm('Delete this service addon permanently?')">Delete</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($addons)): ?>
          <tr><td colspan="7" class="text-center text-secondary py-4">No service addons found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
