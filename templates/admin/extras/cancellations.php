<?php
ob_start();
$curFilter  = (string) ($filter ?? 'all');
$curPage    = (int) ($pg['page'] ?? 1);
$totalPages = (int) ($pg['totalPages'] ?? 1);
$perPageVal = (int) ($pg['perPage'] ?? 25);
$totalCount = (int) ($pg['total'] ?? count($requests ?? []));
$filterQuery = ['status' => $curFilter !== 'all' ? $curFilter : '', 'q' => $q ?? ''];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">Cancellation Requests <?= $curFilter !== 'all' ? '(' . e($curFilter) . ')' : '' ?></h1>
    <div class="small text-secondary"><?= $totalCount ?> Record(s) Found, Page <?= $curPage ?> of <?= $totalPages ?></div>
  </div>
  <div class="d-flex flex-wrap align-items-center gap-2">
    <div class="btn-group btn-group-sm" role="group" aria-label="Filter cancellations">
      <a href="<?= e(admin_pagination_url('cancellations', 1, ['q' => $q ?? ''], $perPageVal)) ?>" class="btn <?= $curFilter === 'all' ? 'btn-primary' : 'btn-outline-secondary' ?>">All</a>
      <a href="<?= e(admin_pagination_url('cancellations', 1, ['status' => 'Pending', 'q' => $q ?? ''], $perPageVal)) ?>" class="btn <?= $curFilter === 'Pending' ? 'btn-primary' : 'btn-outline-secondary' ?>">Pending (<?= (int) ($pendingCount ?? 0) ?>)</a>
      <a href="<?= e(admin_pagination_url('cancellations', 1, ['status' => 'Completed', 'q' => $q ?? ''], $perPageVal)) ?>" class="btn <?= $curFilter === 'Completed' ? 'btn-primary' : 'btn-outline-secondary' ?>">Completed</a>
    </div>
    <a href="<?= e(admin_url('utilities/automation')) ?>" class="btn btn-sm btn-outline-secondary">Automation Settings</a>
  </div>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<div class="card mb-3">
  <div class="card-body py-2">
    <form method="get" action="<?= e(admin_url('cancellations')) ?>" class="row g-2 align-items-center">
      <?php if ($curFilter !== 'all'): ?><input type="hidden" name="status" value="<?= e($curFilter) ?>"><?php endif; ?>
      <div class="col-md-5"><input type="text" name="q" class="form-control form-control-sm" value="<?= e($q ?? '') ?>" placeholder="Client, email, domain, product or reason..."></div>
      <div class="col-md-7 d-flex flex-wrap gap-2 align-items-center">
        <select name="per_page" class="form-select form-select-sm" style="width:auto;">
          <?php foreach ([25, 50, 100, 200] as $pp): ?>
            <option value="<?= $pp ?>" <?= $perPageVal === $pp ? 'selected' : '' ?>><?= $pp ?> / page</option>
          <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary btn-sm">Filter</button>
        <a href="<?= e(admin_url('cancellations')) ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-sm table-hover align-middle mb-0 small">
      <thead>
        <tr>
          <th style="width:36px;"><input type="checkbox" id="bb-cr-all" class="form-check-input"></th>
          <th>ID</th>
          <th>Client</th>
          <th>Service</th>
          <th>Type</th>
          <th>Reason</th>
          <th>Status</th>
          <th class="text-end">Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach (($requests ?? []) as $r): ?>
          <?php
            $rid       = (int) ($r['id'] ?? 0);
            $sid       = (int) ($r['service_id'] ?? 0);
            $cid       = (int) ($r['client_id'] ?? 0);
            $clientNm  = trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? ''));
            $svcStatus = (string) ($r['service_status'] ?? '');
            $isPending = ($r['status'] ?? '') === 'Pending';
            $svcBadge  = match ($svcStatus) {
                'Active'     => 'bg-success',
                'Suspended'  => 'bg-warning',
                'Terminated', 'Cancelled' => 'bg-secondary',
                default      => 'text-bg-light border',
            };
          ?>
          <tr>
            <td><input type="checkbox" form="bb-cr-bulk-form" name="request_ids[]" value="<?= $rid ?>" class="form-check-input bb-cr-chk"></td>
            <td class="text-nowrap">
              <div class="fw-medium">#<?= $rid ?></div>
              <?php if (!empty($r['created_at'])): ?>
                <div class="text-secondary" style="font-size:.75rem;"><?= e(substr((string) $r['created_at'], 0, 16)) ?></div>
              <?php endif; ?>
            </td>
            <td>
              <?php if ($cid > 0): ?>
                <a href="<?= e(admin_url('clients/' . $cid)) ?>" class="text-decoration-none fw-medium"><?= e($clientNm !== '' ? $clientNm : 'Client #' . $cid) ?></a>
              <?php else: ?>
                <span>-</span>
              <?php endif; ?>
              <?php if (!empty($r['client_email'])): ?>
                <div class="text-secondary" style="font-size:.75rem;"><?= e((string) $r['client_email']) ?></div>
              <?php endif; ?>
            </td>
            <td>
              <?php if ($sid > 0): ?>
                <a href="<?= e(admin_url('services/' . $sid)) ?>" class="text-decoration-none fw-medium">#<?= $sid ?><?= !empty($r['domain']) ? ' — ' . e((string) $r['domain']) : '' ?></a>
              <?php else: ?>
                <span>#<?= $sid ?></span>
              <?php endif; ?>
              <div class="d-flex flex-wrap align-items-center gap-1 mt-1">
                <?php if (!empty($r['product_name'])): ?>
                  <span class="text-secondary" style="font-size:.75rem;"><?= e((string) $r['product_name']) ?></span>
                <?php endif; ?>
                <?php if ($svcStatus !== ''): ?>
                  <span class="badge <?= $svcBadge ?>"><?= e($svcStatus) ?></span>
                <?php else: ?>
                  <span class="badge text-bg-light border">Service Removed</span>
                <?php endif; ?>
              </div>
            </td>
            <td class="text-nowrap">
              <div><?= e((string) ($r['type'] ?? 'Immediate')) ?></div>
              <?php if (!empty($r['next_due_date']) && ($r['type'] ?? '') === 'End of Billing Period'): ?>
                <div class="text-secondary" style="font-size:.75rem;">Due: <?= e((string) $r['next_due_date']) ?></div>
              <?php endif; ?>
            </td>
            <td style="max-width:280px;white-space:normal;word-break:break-word;">
              <?= trim((string) ($r['reason'] ?? '')) !== '' ? nl2br(e((string) $r['reason'])) : '<span class="text-secondary">-</span>' ?>
            </td>
            <td>
              <span class="badge <?= $isPending ? 'bg-warning' : 'bg-success' ?>"><?= e((string) ($r['status'] ?? 'Pending')) ?></span>
            </td>
            <td class="text-end text-nowrap">
              <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                <?php if ($isPending): ?>
                  <form method="post" action="<?= e(admin_url('cancellations')) ?>" class="d-inline m-0">
                    <?= \App\Core\Csrf::field() ?>
                    <input type="hidden" name="request_id" value="<?= $rid ?>">
                    <input type="hidden" name="act" value="terminate_complete">
                    <button type="submit" class="btn btn-sm btn-danger py-0 px-2" onclick="return confirm('Run server TerminateAccount for Service #<?= $sid ?> and complete this cancellation?')">Terminate &amp; Complete</button>
                  </form>
                  <form method="post" action="<?= e(admin_url('cancellations')) ?>" class="d-inline m-0">
                    <?= \App\Core\Csrf::field() ?>
                    <input type="hidden" name="request_id" value="<?= $rid ?>">
                    <input type="hidden" name="act" value="mark_completed">
                    <button type="submit" class="btn btn-sm btn-outline-success py-0 px-2" onclick="return confirm('Mark Service #<?= $sid ?> Cancelled and complete this request without calling the server module?')">Mark Completed</button>
                  </form>
                <?php endif; ?>
                <form method="post" action="<?= e(admin_url('cancellations')) ?>" class="d-inline m-0">
                  <?= \App\Core\Csrf::field() ?>
                  <input type="hidden" name="request_id" value="<?= $rid ?>">
                  <input type="hidden" name="act" value="dismiss">
                  <button type="submit" class="btn btn-sm btn-outline-secondary py-0 px-2" onclick="return confirm('<?= $isPending ? 'Dismiss and delete this pending cancellation request?' : 'Remove this cancellation record?' ?>')"><?= $isPending ? 'Dismiss' : 'Delete' ?></button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($requests)): ?>
          <tr><td colspan="8" class="text-center text-secondary py-4">No cancellation requests found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
  <form id="bb-cr-bulk-form" method="post" action="<?= e(admin_url('cancellations')) ?>">
    <?= \App\Core\Csrf::field() ?>
    <input type="hidden" name="act" value="bulk">
    <input type="hidden" name="filter_status" value="<?= e($curFilter) ?>">
    <input type="hidden" name="q" value="<?= e($q ?? '') ?>">
    <input type="hidden" name="page" value="<?= $curPage ?>">
    <input type="hidden" name="per_page" value="<?= $perPageVal ?>">
    <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 small">
      <div class="d-flex flex-wrap align-items-center gap-2">
        <?php if (!empty($requests)): ?>
          <span class="text-secondary">With Selected:</span>
          <button type="submit" name="bulk_action" value="mark_completed" class="btn btn-outline-success btn-sm">Mark Completed</button>
          <button type="submit" name="bulk_action" value="delete" class="btn btn-danger btn-sm"
            data-danger-confirm="Bulk Delete Cancellation Requests"
            data-danger-impact="All selected cancellation requests will be permanently deleted."
            data-danger-count-selector=".bb-cr-chk:checked">Delete</button>
        <?php endif; ?>
      </div>
      <?= admin_pagination_html('cancellations', $curPage, $totalPages, $perPageVal, $filterQuery) ?>
    </div>
  </form>
</div>
<script>
document.getElementById('bb-cr-all')?.addEventListener('change', function () {
  document.querySelectorAll('.bb-cr-chk').forEach(c => c.checked = this.checked);
});
</script>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
