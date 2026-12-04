<?php
ob_start();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h5 fw-semibold mb-0">My Support Tickets</h1>
  <a href="<?= e(app_url('client/tickets/open')) ?>" class="btn btn-primary btn-sm">+ Open Ticket</a>
</div>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead><tr><th>Ticket #</th><th>Department</th><th>Subject</th><th>Status</th><th>Last Updated</th></tr></thead>
      <tbody>
        <?php foreach ($tickets as $t): ?>
          <tr>
            <td><a href="<?= e(app_url('client/tickets/' . $t['id'])) ?>" class="fw-medium">#<?= e($t['tid']) ?></a></td>
            <td><?= e($t['dept_name'] ?? 'Support') ?></td>
            <td><a href="<?= e(app_url('client/tickets/' . $t['id'])) ?>"><?= e($t['subject']) ?></a></td>
            <td><span class="badge text-bg-light border"><?= e($t['status']) ?></span></td>
            <td class="small text-secondary"><?= e($t['last_reply_at']) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($tickets)): ?><tr><td colspan="5" class="text-center text-secondary py-4">No support tickets found.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/client/layouts/main.php');
