<?php
ob_start();
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h1 class="h5 fw-semibold mb-0">Support Overview</h1>
  <div class="d-flex gap-2">
    <a href="<?= e(admin_url('support/tickets')) ?>" class="btn btn-outline-secondary btn-sm">All Tickets &amp; Filter (<?= (int) ($totalCount ?? 0) ?>)</a>
    <a href="<?= e(admin_url('support/tickets/open')) ?>" class="btn btn-primary btn-sm">+ Open New Ticket</a>
  </div>
</div>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>
<div class="row g-3 mb-4">
  <div class="col-6 col-md-3"><a href="<?= e(admin_url('support/tickets?status=Open')) ?>" class="text-decoration-none text-reset d-block"><div class="bb-stat-card"><div><div class="bb-stat-value"><?= (int) $counts['open'] ?></div><div class="bb-stat-label">Open</div></div><div class="bb-stat-icon"><i class="bi bi-envelope-open"></i></div></div></a></div>
  <div class="col-6 col-md-3"><a href="<?= e(admin_url('support/tickets?status=Customer-Reply')) ?>" class="text-decoration-none text-reset d-block"><div class="bb-stat-card"><div><div class="bb-stat-value"><?= (int) $counts['customer_reply'] ?></div><div class="bb-stat-label">Customer Reply</div></div><div class="bb-stat-icon bb-icon-orange"><i class="bi bi-reply"></i></div></div></a></div>
  <div class="col-6 col-md-3"><a href="<?= e(admin_url('support/tickets?status=Answered')) ?>" class="text-decoration-none text-reset d-block"><div class="bb-stat-card"><div><div class="bb-stat-value"><?= (int) $counts['answered'] ?></div><div class="bb-stat-label">Answered</div></div><div class="bb-stat-icon bb-icon-green"><i class="bi bi-check2-circle"></i></div></div></a></div>
  <div class="col-6 col-md-3"><a href="<?= e(admin_url('support/tickets?status=Closed')) ?>" class="text-decoration-none text-reset d-block"><div class="bb-stat-card"><div><div class="bb-stat-value"><?= (int) $counts['closed'] ?></div><div class="bb-stat-label">Closed</div></div><div class="bb-stat-icon"><i class="bi bi-archive"></i></div></div></a></div>
</div>
<form method="post" action="<?= e(admin_url('support/tickets/bulk')) ?>">
  <?= \App\Core\Csrf::field() ?>
  <input type="hidden" name="return_to" value="overview">
  <div class="card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
      <h3 class="card-title mb-0">Recent Tickets (Latest 10)</h3>
      <div class="d-flex flex-wrap align-items-center gap-1">
        <?php foreach (['' => 'All', 'Open' => 'Open', 'Customer-Reply' => 'Customer-Reply', 'Answered' => 'Answered', 'Closed' => 'Closed'] as $st => $lbl): ?>
          <a href="<?= e(admin_url('support/tickets' . ($st !== '' ? '?status=' . urlencode($st) : ''))) ?>" class="btn btn-outline-secondary btn-sm"><?= e($lbl) ?></a>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr>
            <th style="width:36px;"><input type="checkbox" id="bb-ov-tk-all" class="form-check-input"></th>
            <th>Ticket #</th>
            <th>Department</th>
            <th>Subject</th>
            <th>Priority</th>
            <th>Status</th>
            <th>Last Reply</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($recentTickets as $t): ?>
            <tr>
              <td><input type="checkbox" name="ticket_ids[]" value="<?= (int) $t['id'] ?>" class="form-check-input bb-ov-tk-chk"></td>
              <td><a href="<?= e(admin_url('support/tickets/' . $t['id'])) ?>" class="fw-medium text-decoration-none">#<?= e($t['tid']) ?></a></td>
              <td><?= e($t['dept_name'] ?? 'Support') ?></td>
              <td><a href="<?= e(admin_url('support/tickets/' . $t['id'])) ?>" class="text-decoration-none"><?= e($t['subject']) ?></a></td>
              <td><span class="badge <?= $t['priority'] === 'High' ? 'bg-danger-subtle text-danger' : 'text-bg-light border' ?>"><?= e($t['priority']) ?></span></td>
              <td><span class="badge text-bg-light border"><?= e($t['status']) ?></span></td>
              <td class="small text-secondary"><?= e($t['last_reply_at']) ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if (empty($recentTickets)): ?><tr><td colspan="7" class="text-center text-secondary py-4">No tickets yet.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
    <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 small">
      <div class="d-flex flex-wrap align-items-center gap-2">
        <?php if (!empty($recentTickets)): ?>
          <span class="text-secondary">With Selected:</span>
          <button type="submit" name="bulk_action" value="close" class="btn btn-outline-secondary btn-sm">Close</button>
          <button type="submit" name="bulk_action" value="answered" class="btn btn-outline-success btn-sm">Mark Answered</button>
          <button type="submit" name="bulk_action" value="on_hold" class="btn btn-outline-secondary btn-sm">On Hold</button>
          <button type="submit" name="bulk_action" value="high_priority" class="btn btn-outline-warning btn-sm">High Priority</button>
          <button type="submit" name="bulk_action" value="delete" class="btn btn-danger btn-sm"
            data-danger-confirm="Bulk Delete Support Tickets"
            data-danger-impact="All selected support tickets and their complete reply histories will be permanently deleted."
            data-danger-count-selector=".bb-ov-tk-chk:checked">Delete</button>
        <?php endif; ?>
      </div>
      <a href="<?= e(admin_url('support/tickets')) ?>" class="btn btn-outline-primary btn-sm">View All Tickets &amp; Pagination (<?= (int) ($totalCount ?? 0) ?>) &raquo;</a>
    </div>
  </div>
</form>
<script>
document.getElementById('bb-ov-tk-all')?.addEventListener('change', function () {
  document.querySelectorAll('.bb-ov-tk-chk').forEach(c => c.checked = this.checked);
});
</script>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
