<?php
ob_start();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h5 fw-semibold mb-0">Support Overview</h1>
  <a href="<?= e(admin_url('support/tickets/open')) ?>" class="btn btn-primary btn-sm">+ Open New Ticket</a>
</div>
<div class="row g-3 mb-4">
  <div class="col-6 col-md-3"><div class="bb-stat-card"><div><div class="bb-stat-value"><?= (int) $counts['open'] ?></div><div class="bb-stat-label">Open</div></div><div class="bb-stat-icon"><i class="bi bi-envelope-open"></i></div></div></div>
  <div class="col-6 col-md-3"><div class="bb-stat-card"><div><div class="bb-stat-value"><?= (int) $counts['customer_reply'] ?></div><div class="bb-stat-label">Customer Reply</div></div><div class="bb-stat-icon bb-icon-orange"><i class="bi bi-reply"></i></div></div></div>
  <div class="col-6 col-md-3"><div class="bb-stat-card"><div><div class="bb-stat-value"><?= (int) $counts['answered'] ?></div><div class="bb-stat-label">Answered</div></div><div class="bb-stat-icon bb-icon-green"><i class="bi bi-check2-circle"></i></div></div></div>
  <div class="col-6 col-md-3"><div class="bb-stat-card"><div><div class="bb-stat-value"><?= (int) $counts['closed'] ?></div><div class="bb-stat-label">Closed</div></div><div class="bb-stat-icon"><i class="bi bi-archive"></i></div></div></div>
</div>
<div class="card">
  <div class="card-header"><h3 class="card-title">Recent Tickets</h3></div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead><tr><th>Ticket #</th><th>Department</th><th>Subject</th><th>Priority</th><th>Status</th><th>Last Reply</th></tr></thead>
      <tbody>
        <?php foreach ($recentTickets as $t): ?>
          <tr>
            <td><a href="<?= e(admin_url('support/tickets/' . $t['id'])) ?>" class="fw-medium">#<?= e($t['tid']) ?></a></td>
            <td><?= e($t['dept_name'] ?? 'Support') ?></td>
            <td><a href="<?= e(admin_url('support/tickets/' . $t['id'])) ?>"><?= e($t['subject']) ?></a></td>
            <td><?= e($t['priority']) ?></td>
            <td><span class="badge text-bg-light border"><?= e($t['status']) ?></span></td>
            <td class="small text-secondary"><?= e($t['last_reply_at']) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($recentTickets)): ?><tr><td colspan="6" class="text-center text-secondary py-4">No tickets yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
