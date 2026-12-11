<?php
ob_start();
$curFilter  = (string) ($filter ?? 'all');
$curPage    = (int) ($pg['page'] ?? 1);
$totalPages = (int) ($pg['totalPages'] ?? 1);
$perPageVal = (int) ($pg['perPage'] ?? 25);
$totalCount = (int) ($pg['total'] ?? count($addons ?? []));
$filterQuery = ['status' => $curFilter !== 'all' ? $curFilter : '', 'q' => $q ?? ''];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">Service Addons <?= $curFilter !== 'all' ? '(' . e($curFilter) . ')' : '' ?></h1>
    <div class="small text-secondary"><?= $totalCount ?> Record(s) Found, Page <?= $curPage ?> of <?= $totalPages ?></div>
  </div>
  <div class="d-flex flex-wrap align-items-center gap-2">
    <div class="btn-group btn-group-sm" role="group" aria-label="Filter service addons">
      <?php foreach (['all' => 'All', 'Pending' => 'Pending', 'Active' => 'Active', 'Suspended' => 'Suspended', 'Cancelled' => 'Cancelled'] as $k => $lbl): ?>
        <a href="<?= e(admin_pagination_url('addons/services', 1, ['status' => $k === 'all' ? '' : $k, 'q' => $q ?? ''], $perPageVal)) ?>" class="btn <?= $curFilter === $k ? 'btn-primary' : 'btn-outline-secondary' ?>"><?= e($lbl) ?></a>
      <?php endforeach; ?>
    </div>
    <a href="<?= e(admin_url('setup/product-addons')) ?>" class="btn btn-sm btn-outline-secondary">Addon Catalog</a>
  </div>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<div class="card mb-3">
  <div class="card-body py-2">
    <form method="get" action="<?= e(admin_url('addons/services')) ?>" class="row g-2 align-items-center">
      <?php if ($curFilter !== 'all'): ?><input type="hidden" name="status" value="<?= e($curFilter) ?>"><?php endif; ?>
      <div class="col-md-5"><input type="text" name="q" class="form-control form-control-sm" value="<?= e($q ?? '') ?>" placeholder="Addon name, domain, product or client..."></div>
      <div class="col-md-7 d-flex flex-wrap gap-2 align-items-center">
        <select name="per_page" class="form-select form-select-sm" style="width:auto;">
          <?php foreach ([25, 50, 100, 200] as $pp): ?>
            <option value="<?= $pp ?>" <?= $perPageVal === $pp ? 'selected' : '' ?>><?= $pp ?> / page</option>
          <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary btn-sm">Filter</button>
        <a href="<?= e(admin_url('addons/services')) ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-sm table-hover align-middle mb-0 small">
      <thead>
        <tr>
          <th style="width:36px;"><input type="checkbox" id="bb-ha-all" class="form-check-input"></th>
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
            <td><input type="checkbox" form="bb-ha-bulk-form" name="ha_ids[]" value="<?= $haId ?>" class="form-check-input bb-ha-chk"></td>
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
                    <input type="hidden" name="filter_status" value="<?= e($curFilter) ?>">
                    <input type="hidden" name="q" value="<?= e($q ?? '') ?>">
                    <input type="hidden" name="page" value="<?= $curPage ?>">
                    <input type="hidden" name="per_page" value="<?= $perPageVal ?>">
                    <button type="submit" class="btn btn-sm btn-success py-0 px-2">Activate</button>
                  </form>
                <?php endif; ?>
                <?php if ($st === 'Active'): ?>
                  <form method="post" action="<?= e(admin_url('addons/services')) ?>" class="d-inline m-0">
                    <?= \App\Core\Csrf::field() ?>
                    <input type="hidden" name="ha_id" value="<?= $haId ?>">
                    <input type="hidden" name="act" value="set_status">
                    <input type="hidden" name="status" value="Suspended">
                    <input type="hidden" name="filter_status" value="<?= e($curFilter) ?>">
                    <input type="hidden" name="q" value="<?= e($q ?? '') ?>">
                    <input type="hidden" name="page" value="<?= $curPage ?>">
                    <input type="hidden" name="per_page" value="<?= $perPageVal ?>">
                    <button type="submit" class="btn btn-sm btn-outline-warning py-0 px-2">Suspend</button>
                  </form>
                <?php endif; ?>
                <?php if (!in_array($st, ['Cancelled', 'Terminated'], true)): ?>
                  <form method="post" action="<?= e(admin_url('addons/services')) ?>" class="d-inline m-0">
                    <?= \App\Core\Csrf::field() ?>
                    <input type="hidden" name="ha_id" value="<?= $haId ?>">
                    <input type="hidden" name="act" value="set_status">
                    <input type="hidden" name="status" value="Cancelled">
                    <input type="hidden" name="filter_status" value="<?= e($curFilter) ?>">
                    <input type="hidden" name="q" value="<?= e($q ?? '') ?>">
                    <input type="hidden" name="page" value="<?= $curPage ?>">
                    <input type="hidden" name="per_page" value="<?= $perPageVal ?>">
                    <button type="submit" class="btn btn-sm btn-outline-secondary py-0 px-2" onclick="return confirm('Cancel this service addon?')">Cancel</button>
                  </form>
                <?php endif; ?>
                <form method="post" action="<?= e(admin_url('addons/services')) ?>" class="d-inline m-0">
                  <?= \App\Core\Csrf::field() ?>
                  <input type="hidden" name="ha_id" value="<?= $haId ?>">
                  <input type="hidden" name="act" value="delete">
                  <input type="hidden" name="filter_status" value="<?= e($curFilter) ?>">
                  <input type="hidden" name="q" value="<?= e($q ?? '') ?>">
                  <input type="hidden" name="page" value="<?= $curPage ?>">
                  <input type="hidden" name="per_page" value="<?= $perPageVal ?>">
                  <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="return confirm('Delete this service addon permanently?')">Delete</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($addons)): ?>
          <tr><td colspan="8" class="text-center text-secondary py-4">No service addons found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
  <form id="bb-ha-bulk-form" method="post" action="<?= e(admin_url('addons/services')) ?>">
    <?= \App\Core\Csrf::field() ?>
    <input type="hidden" name="act" value="bulk">
    <input type="hidden" name="filter_status" value="<?= e($curFilter) ?>">
    <input type="hidden" name="q" value="<?= e($q ?? '') ?>">
    <input type="hidden" name="page" value="<?= $curPage ?>">
    <input type="hidden" name="per_page" value="<?= $perPageVal ?>">
    <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 small">
      <div class="d-flex flex-wrap align-items-center gap-2">
        <?php if (!empty($addons)): ?>
          <span class="text-secondary">With Selected:</span>
          <button type="submit" name="bulk_action" value="Active" class="btn btn-outline-success btn-sm">Activate</button>
          <button type="submit" name="bulk_action" value="Suspended" class="btn btn-outline-warning btn-sm">Suspend</button>
          <button type="submit" name="bulk_action" value="Cancelled" class="btn btn-outline-secondary btn-sm">Cancel</button>
          <button type="submit" name="bulk_action" value="delete" class="btn btn-danger btn-sm"
            data-danger-confirm="Bulk Delete Service Addons"
            data-danger-impact="All selected service addon records will be permanently deleted."
            data-danger-count-selector=".bb-ha-chk:checked">Delete</button>
        <?php endif; ?>
      </div>
      <?= admin_pagination_html('addons/services', $curPage, $totalPages, $perPageVal, $filterQuery) ?>
    </div>
  </form>
</div>
<script>
document.getElementById('bb-ha-all')?.addEventListener('change', function () {
  document.querySelectorAll('.bb-ha-chk').forEach(c => c.checked = this.checked);
});
</script>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
