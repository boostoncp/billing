<?php
ob_start();
$curPage    = (int) ($pg['page'] ?? 1);
$totalPages = (int) ($pg['totalPages'] ?? 1);
$perPageVal = (int) ($pg['perPage'] ?? 25);
$totalCount = (int) ($pg['total'] ?? count($logs ?? []));
$filterQuery = ['q' => $q ?? ''];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">System Activity Log</h1>
    <div class="small text-secondary"><?= $totalCount ?> Record(s) Found, Page <?= $curPage ?> of <?= $totalPages ?></div>
  </div>
  <form method="get" action="<?= e(admin_url('utilities/activity-log')) ?>" class="d-flex flex-wrap gap-2 align-items-center">
    <input type="text" name="q" class="form-control form-control-sm" style="width:220px;" value="<?= e($q ?? '') ?>" placeholder="Filter log, user or IP...">
    <select name="per_page" class="form-select form-select-sm" style="width:auto;">
      <?php foreach ([25, 50, 100, 200] as $pp): ?>
        <option value="<?= $pp ?>" <?= $perPageVal === $pp ? 'selected' : '' ?>><?= $pp ?> / page</option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-primary btn-sm">Filter</button>
    <a href="<?= e(admin_url('utilities/activity-log')) ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
  </form>
</div>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<form method="post" action="<?= e(admin_url('utilities/activity-log')) ?>">
  <?= \App\Core\Csrf::field() ?>
  <input type="hidden" name="act" value="bulk_delete">
  <input type="hidden" name="q" value="<?= e($q ?? '') ?>">
  <input type="hidden" name="page" value="<?= $curPage ?>">
  <input type="hidden" name="per_page" value="<?= $perPageVal ?>">
  <div class="card">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr>
            <th style="width:36px;"><input type="checkbox" id="bb-act-all" class="form-check-input"></th>
            <th>Date</th>
            <th>Description</th>
            <th>User</th>
            <th>IP Address</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($logs as $lg): ?>
            <tr>
              <td><input type="checkbox" name="log_ids[]" value="<?= (int) $lg['id'] ?>" class="form-check-input bb-act-chk"></td>
              <td class="small text-secondary text-nowrap"><?= e($lg['created_at']) ?></td>
              <td><?= e($lg['description']) ?></td>
              <td><?= e($lg['admin_user'] ?? 'System') ?></td>
              <td class="small text-secondary"><?= e($lg['ip_address']) ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if (empty($logs)): ?><tr><td colspan="5" class="text-center text-secondary py-4">No activity logs found.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
    <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 small">
      <div>
        <?php if (!empty($logs)): ?>
          <button type="submit" class="btn btn-danger btn-sm"
            data-danger-confirm="Delete Activity Logs"
            data-danger-impact="All selected activity log records will be permanently deleted."
            data-danger-count-selector=".bb-act-chk:checked">Delete Selected</button>
        <?php endif; ?>
      </div>
      <?= admin_pagination_html('utilities/activity-log', $curPage, $totalPages, $perPageVal, $filterQuery) ?>
    </div>
  </div>
</form>
<script>
document.getElementById('bb-act-all')?.addEventListener('change', function () {
  document.querySelectorAll('.bb-act-chk').forEach(c => c.checked = this.checked);
});
</script>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
