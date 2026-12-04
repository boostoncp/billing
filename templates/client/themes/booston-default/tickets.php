<?php
/** @var array $tickets @var ?string $success */
ob_start();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h4 fw-semibold mb-0">Support Tickets</h1>
  <a href="<?= e(app_url('client/tickets/open')) ?>" class="btn btn-primary btn-sm"><i class="bi bi-plus-circle me-1"></i>Open New Ticket</a>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead>
        <tr>
          <th>Department</th>
          <th>Subject</th>
          <th>Priority</th>
          <th>Status</th>
          <th>Last Updated</th>
          <th class="text-end">Action</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($tickets)): ?>
          <tr><td colspan="6" class="text-center text-secondary py-4">No support tickets found.</td></tr>
        <?php else: foreach ($tickets as $t): ?>
          <tr>
            <td><?= e($t['dept_name'] ?: 'General') ?></td>
            <td>
              <a href="<?= e(app_url('client/tickets/' . $t['id'])) ?>" class="fw-medium text-decoration-none">
                #<?= e($t['tid']) ?> — <?= e($t['subject']) ?>
              </a>
            </td>
            <td><span class="badge bg-secondary bg-opacity-25 text-body"><?= e($t['priority']) ?></span></td>
            <td><span class="badge bg-<?= $t['status'] === 'Open' ? 'success' : ($t['status'] === 'Answered' ? 'primary' : 'secondary') ?>"><?= e($t['status']) ?></span></td>
            <td><?= e(substr((string) ($t['last_reply_at'] ?? $t['created_at']), 0, 16)) ?></td>
            <td class="text-end"><a href="<?= e(app_url('client/tickets/' . $t['id'])) ?>" class="btn btn-sm btn-outline-primary">View</a></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
$content = ob_get_clean();
require \App\Core\Theme::clientLayoutPath();
