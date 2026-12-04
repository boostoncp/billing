<?php
ob_start();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h5 fw-semibold mb-0">Support Tickets</h1>
  <a href="<?= e(admin_url('support/tickets/open')) ?>" class="btn btn-primary btn-sm">+ Open New Ticket</a>
</div>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>

<div class="card mb-3">
  <div class="card-body py-2 d-flex flex-wrap gap-2">
    <?php foreach (['' => 'All', 'Open' => 'Open', 'Customer-Reply' => 'Customer-Reply', 'Answered' => 'Answered', 'On Hold' => 'On Hold', 'Closed' => 'Closed'] as $st => $lbl): ?>
      <a href="<?= e(admin_url('support/tickets' . ($st ? '?status=' . urlencode($st) : ''))) ?>" class="btn btn-sm <?= ($status ?? '') === $st ? 'btn-primary' : 'btn-outline-secondary' ?>"><?= e($lbl) ?></a>
    <?php endforeach; ?>
  </div>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead><tr><th>Ticket #</th><th>Department</th><th>Subject</th><th>Submitter</th><th>Priority</th><th>Status</th><th>Last Reply</th></tr></thead>
      <tbody>
        <?php foreach ($tickets as $t): ?>
          <tr>
            <td><a href="<?= e(admin_url('support/tickets/' . $t['id'])) ?>" class="fw-medium">#<?= e($t['tid']) ?></a></td>
            <td><?= e($t['dept_name'] ?? 'Support') ?></td>
            <td><a href="<?= e(admin_url('support/tickets/' . $t['id'])) ?>"><?= e($t['subject']) ?></a></td>
            <td><?= e($t['name']) ?></td>
            <td><?= e($t['priority']) ?></td>
            <td><span class="badge text-bg-light border"><?= e($t['status']) ?></span></td>
            <td class="small text-secondary"><?= e($t['last_reply_at']) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($tickets)): ?><tr><td colspan="7" class="text-center text-secondary py-4">No support tickets found.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
