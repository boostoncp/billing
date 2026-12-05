<?php
ob_start();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h5 fw-semibold mb-0">Support Tickets</h1>
  <a href="<?= e(admin_url('support/tickets/open')) ?>" class="btn btn-primary btn-sm">+ Open New Ticket</a>
</div>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<div class="card mb-3">
  <div class="card-body py-2 d-flex flex-wrap gap-2">
    <?php foreach (['' => 'All', 'Open' => 'Open', 'Customer-Reply' => 'Customer-Reply', 'Answered' => 'Answered', 'On Hold' => 'On Hold', 'Closed' => 'Closed'] as $st => $lbl): ?>
      <a href="<?= e(admin_url('support/tickets' . ($st ? '?status=' . urlencode($st) : ''))) ?>" class="btn btn-sm <?= ($status ?? '') === $st ? 'btn-primary' : 'btn-outline-secondary' ?>"><?= e($lbl) ?></a>
    <?php endforeach; ?>
  </div>
</div>

<form method="post" action="<?= e(admin_url('support/tickets/bulk')) ?>">
  <?= \App\Core\Csrf::field() ?>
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
    <?php if (!empty($tickets)): ?>
      <div class="card-footer d-flex flex-wrap align-items-center gap-2 py-2 small">
        <span class="text-secondary">With Selected:</span>
        <button type="submit" name="bulk_action" value="close" class="btn btn-outline-secondary btn-sm">Close</button>
        <button type="submit" name="bulk_action" value="answered" class="btn btn-outline-success btn-sm">Mark Answered</button>
        <button type="submit" name="bulk_action" value="on_hold" class="btn btn-outline-secondary btn-sm">On Hold</button>
        <button type="submit" name="bulk_action" value="high_priority" class="btn btn-outline-warning btn-sm">High Priority</button>
        <button type="submit" name="bulk_action" value="delete" class="btn btn-danger btn-sm"
          data-danger-confirm="Bulk Delete Support Tickets"
          data-danger-impact="All selected support tickets and their complete reply histories will be permanently deleted."
          data-danger-count-selector=".bb-tk-chk:checked">Delete</button>
      </div>
    <?php endif; ?>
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
