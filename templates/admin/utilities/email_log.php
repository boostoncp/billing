<?php
ob_start();
$curPage    = (int) ($pg['page'] ?? 1);
$totalPages = (int) ($pg['totalPages'] ?? 1);
$perPageVal = (int) ($pg['perPage'] ?? 25);
$totalCount = (int) ($pg['total'] ?? count($logs ?? []));
$filterQuery = ['q' => $q ?? '', 'status' => $status ?? ''];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">Email Message Log</h1>
    <div class="small text-secondary"><?= $totalCount ?> Record(s) Found, Page <?= $curPage ?> of <?= $totalPages ?></div>
  </div>
  <form method="get" action="<?= e(admin_url('utilities/email-log')) ?>" class="d-flex flex-wrap gap-2 align-items-center">
    <input type="text" name="q" class="form-control form-control-sm" style="width:210px;" value="<?= e($q ?? '') ?>" placeholder="Recipient email or subject...">
    <select name="status" class="form-select form-select-sm" style="width:auto;">
      <option value="">All Status</option>
      <option value="sent" <?= ($status ?? '') === 'sent' ? 'selected' : '' ?>>Sent</option>
      <option value="failed" <?= ($status ?? '') === 'failed' ? 'selected' : '' ?>>Failed</option>
    </select>
    <select name="per_page" class="form-select form-select-sm" style="width:auto;">
      <?php foreach ([25, 50, 100, 200] as $pp): ?>
        <option value="<?= $pp ?>" <?= $perPageVal === $pp ? 'selected' : '' ?>><?= $pp ?> / page</option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-primary btn-sm">Filter</button>
    <a href="<?= e(admin_url('utilities/email-log')) ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
  </form>
</div>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<form method="post" action="<?= e(admin_url('utilities/email-log')) ?>">
  <?= \App\Core\Csrf::field() ?>
  <input type="hidden" name="act" value="bulk_delete">
  <input type="hidden" name="q" value="<?= e($q ?? '') ?>">
  <input type="hidden" name="status" value="<?= e($status ?? '') ?>">
  <input type="hidden" name="page" value="<?= $curPage ?>">
  <input type="hidden" name="per_page" value="<?= $perPageVal ?>">
  <div class="card">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr>
            <th style="width:36px;"><input type="checkbox" id="bb-em-all" class="form-check-input"></th>
            <th>Date</th>
            <th>Recipient</th>
            <th>Subject</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($logs as $lg): ?>
            <tr>
              <td><input type="checkbox" name="email_ids[]" value="<?= (int) $lg['id'] ?>" class="form-check-input bb-em-chk"></td>
              <td class="small text-secondary text-nowrap"><?= e($lg['created_at']) ?></td>
              <td><?= e($lg['to_email']) ?></td>
              <td><?= e($lg['subject']) ?></td>
              <td><span class="badge <?= $lg['status'] === 'sent' ? 'bg-success-lt' : 'bg-danger-subtle text-danger' ?>"><?= e($lg['status']) ?></span></td>
            </tr>
          <?php endforeach; ?>
          <?php if (empty($logs)): ?><tr><td colspan="5" class="text-center text-secondary py-4">No emails logged yet.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
    <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 small">
      <div>
        <?php if (!empty($logs)): ?>
          <button type="submit" class="btn btn-danger btn-sm"
            data-danger-confirm="Delete Email Logs"
            data-danger-impact="All selected email log entries will be permanently deleted."
            data-danger-count-selector=".bb-em-chk:checked">Delete Selected</button>
        <?php endif; ?>
      </div>
      <?= admin_pagination_html('utilities/email-log', $curPage, $totalPages, $perPageVal, $filterQuery) ?>
    </div>
  </div>
</form>
<script>
document.getElementById('bb-em-all')?.addEventListener('change', function () {
  document.querySelectorAll('.bb-em-chk').forEach(c => c.checked = this.checked);
});
</script>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
