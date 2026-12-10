<?php
ob_start();
$curPage    = max(1, (int) ($page ?? 1));
$totalPages = max(1, (int) ($totalPages ?? 1));
$perPageVal = max(10, (int) ($perPage ?? 25));
$qsBase = http_build_query(array_filter([
    'status'   => $status ?? '',
    'dept'     => (int) ($deptId ?? 0) > 0 ? (int) $deptId : null,
    'priority' => $priority ?? '',
    'q'        => $q ?? '',
    'per_page' => $perPageVal,
], static fn($v): bool => $v !== null && $v !== ''));
$pageUrl = static fn(int $p): string => admin_url('support/tickets?' . ($qsBase !== '' ? $qsBase . '&' : '') . 'page=' . $p);
$statusUrl = static function (string $st) use ($deptId, $priority, $q, $perPageVal): string {
    $qs = http_build_query(array_filter([
        'status'   => $st,
        'dept'     => (int) ($deptId ?? 0) > 0 ? (int) $deptId : null,
        'priority' => $priority ?? '',
        'q'        => $q ?? '',
        'per_page' => $perPageVal,
    ], static fn($v): bool => $v !== null && $v !== ''));
    return admin_url('support/tickets' . ($qs !== '' ? '?' . $qs : ''));
};
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">Support Tickets <?= !empty($status) ? '(' . e($status) . ')' : '' ?></h1>
    <div class="small text-secondary"><?= (int) ($total ?? 0) ?> Record(s) Found, Page <?= $curPage ?> of <?= $totalPages ?></div>
  </div>
  <a href="<?= e(admin_url('support/tickets/open')) ?>" class="btn btn-primary btn-sm">+ Open New Ticket</a>
</div>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<div class="card mb-3">
  <div class="card-body py-2 d-flex flex-wrap gap-2">
    <?php foreach (['' => 'All', 'Open' => 'Open', 'Customer-Reply' => 'Customer-Reply', 'Answered' => 'Answered', 'On Hold' => 'On Hold', 'In Progress' => 'In Progress', 'Closed' => 'Closed'] as $st => $lbl): ?>
      <a href="<?= e($statusUrl($st)) ?>" class="btn btn-sm <?= ($status ?? '') === $st ? 'btn-primary' : 'btn-outline-secondary' ?>"><?= e($lbl) ?></a>
    <?php endforeach; ?>
  </div>
</div>

<div class="card mb-3">
  <div class="card-body py-2">
    <form method="get" action="<?= e(admin_url('support/tickets')) ?>" class="row g-2 align-items-center">
      <?php if (!empty($status)): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
      <div class="col-md-4">
        <input type="text" name="q" class="form-control form-control-sm" value="<?= e($q ?? '') ?>" placeholder="Ticket #, subject, submitter or email...">
      </div>
      <div class="col-md-2">
        <select name="dept" class="form-select form-select-sm">
          <option value="">All Departments</option>
          <?php foreach (($depts ?? []) as $d): ?>
            <option value="<?= (int) $d['id'] ?>" <?= (int) ($deptId ?? 0) === (int) $d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <select name="priority" class="form-select form-select-sm">
          <option value="">Any Priority</option>
          <?php foreach (['Low', 'Medium', 'High'] as $pri): ?>
            <option value="<?= e($pri) ?>" <?= ($priority ?? '') === $pri ? 'selected' : '' ?>><?= e($pri) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4 d-flex flex-wrap gap-2 align-items-center">
        <select name="per_page" class="form-select form-select-sm" style="width:auto;" title="Records per page">
          <?php foreach ([25, 50, 100, 200] as $pp): ?>
            <option value="<?= $pp ?>" <?= $perPageVal === $pp ? 'selected' : '' ?>><?= $pp ?> / page</option>
          <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary btn-sm">Filter</button>
        <a href="<?= e(admin_url('support/tickets')) ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
        <div class="ms-auto d-flex align-items-center gap-1 small">
          <span class="text-secondary text-nowrap">Page:</span>
          <select class="form-select form-select-sm" style="width:auto;" onchange="location.href=this.value">
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
              <option value="<?= e($pageUrl($i)) ?>" <?= $i === $curPage ? 'selected' : '' ?>><?= $i ?></option>
            <?php endfor; ?>
          </select>
        </div>
      </div>
    </form>
  </div>
</div>

<form method="post" action="<?= e(admin_url('support/tickets/bulk')) ?>">
  <?= \App\Core\Csrf::field() ?>
  <input type="hidden" name="return_to" value="tickets">
  <input type="hidden" name="status" value="<?= e($status ?? '') ?>">
  <input type="hidden" name="dept" value="<?= (int) ($deptId ?? 0) ?>">
  <input type="hidden" name="priority" value="<?= e($priority ?? '') ?>">
  <input type="hidden" name="q" value="<?= e($q ?? '') ?>">
  <input type="hidden" name="page" value="<?= $curPage ?>">
  <input type="hidden" name="per_page" value="<?= $perPageVal ?>">
  <div class="card">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr>
            <th style="width:36px;"><input type="checkbox" id="bb-tk-all" class="form-check-input"></th>
            <th>Ticket #</th>
            <th>Department</th>
            <th>Subject</th>
            <th>Submitter</th>
            <th>Priority</th>
            <th>Status</th>
            <th>Last Reply</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($tickets as $t): ?>
            <tr>
              <td><input type="checkbox" name="ticket_ids[]" value="<?= (int) $t['id'] ?>" class="form-check-input bb-tk-chk"></td>
              <td><a href="<?= e(admin_url('support/tickets/' . $t['id'])) ?>" class="fw-medium text-decoration-none">#<?= e($t['tid']) ?></a></td>
              <td><?= e($t['dept_name'] ?? 'Support') ?></td>
              <td><a href="<?= e(admin_url('support/tickets/' . $t['id'])) ?>" class="text-decoration-none"><?= e($t['subject']) ?></a></td>
              <td><?= e($t['name']) ?></td>
              <td><span class="badge <?= $t['priority'] === 'High' ? 'bg-danger-subtle text-danger' : 'text-bg-light border' ?>"><?= e($t['priority']) ?></span></td>
              <td><span class="badge text-bg-light border"><?= e($t['status']) ?></span></td>
              <td class="small text-secondary"><?= e($t['last_reply_at']) ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if (empty($tickets)): ?><tr><td colspan="8" class="text-center text-secondary py-4">No support tickets found.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
    <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 small">
      <div class="d-flex flex-wrap align-items-center gap-2">
        <?php if (!empty($tickets)): ?>
          <span class="text-secondary">With Selected:</span>
          <button type="submit" name="bulk_action" value="close" class="btn btn-outline-secondary btn-sm">Close</button>
          <button type="submit" name="bulk_action" value="answered" class="btn btn-outline-success btn-sm">Mark Answered</button>
          <button type="submit" name="bulk_action" value="on_hold" class="btn btn-outline-secondary btn-sm">On Hold</button>
          <button type="submit" name="bulk_action" value="high_priority" class="btn btn-outline-warning btn-sm">High Priority</button>
          <button type="submit" name="bulk_action" value="delete" class="btn btn-danger btn-sm"
            data-danger-confirm="Bulk Delete Support Tickets"
            data-danger-impact="All selected support tickets and their complete reply histories will be permanently deleted."
            data-danger-count-selector=".bb-tk-chk:checked">Delete</button>
        <?php else: ?>
          <span class="text-secondary">Showing 0 records</span>
        <?php endif; ?>
      </div>
      <?php if ($totalPages > 1): ?>
        <div class="btn-group btn-group-sm">
          <a href="<?= e($pageUrl(max(1, $curPage - 1))) ?>" class="btn btn-outline-secondary <?= $curPage <= 1 ? 'disabled' : '' ?>">&laquo; Prev</a>
          <?php
            $startPage = max(1, $curPage - 2);
            $endPage   = min($totalPages, $curPage + 2);
          ?>
          <?php if ($startPage > 1): ?>
            <a href="<?= e($pageUrl(1)) ?>" class="btn btn-outline-secondary">1</a>
            <?php if ($startPage > 2): ?><span class="btn btn-outline-secondary disabled">…</span><?php endif; ?>
          <?php endif; ?>
          <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
            <a href="<?= e($pageUrl($i)) ?>" class="btn <?= $i === $curPage ? 'btn-primary' : 'btn-outline-secondary' ?>"><?= $i ?></a>
          <?php endfor; ?>
          <?php if ($endPage < $totalPages): ?>
            <?php if ($endPage < $totalPages - 1): ?><span class="btn btn-outline-secondary disabled">…</span><?php endif; ?>
            <a href="<?= e($pageUrl($totalPages)) ?>" class="btn btn-outline-secondary"><?= $totalPages ?></a>
          <?php endif; ?>
          <a href="<?= e($pageUrl(min($totalPages, $curPage + 1))) ?>" class="btn btn-outline-secondary <?= $curPage >= $totalPages ? 'disabled' : '' ?>">Next &raquo;</a>
        </div>
      <?php endif; ?>
    </div>
  </div>
</form>

<script>
document.getElementById('bb-tk-all')?.addEventListener('change', function () {
  document.querySelectorAll('.bb-tk-chk').forEach(c => c.checked = this.checked);
});
</script>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
