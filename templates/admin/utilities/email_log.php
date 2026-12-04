<?php
ob_start();
?>
<h1 class="h5 fw-semibold mb-3">Email Message Log</h1>
<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead><tr><th>Date</th><th>Recipient</th><th>Subject</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach ($logs as $lg): ?>
          <tr>
            <td class="small text-secondary text-nowrap"><?= e($lg['created_at']) ?></td>
            <td><?= e($lg['to_email']) ?></td>
            <td><?= e($lg['subject']) ?></td>
            <td><span class="badge <?= $lg['status'] === 'sent' ? 'bg-success-lt' : 'bg-danger-subtle text-danger' ?>"><?= e($lg['status']) ?></span></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($logs)): ?><tr><td colspan="4" class="text-center text-secondary py-4">No emails logged yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
