<?php
ob_start();
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h1 class="h5 fw-semibold mb-0">System Activity Log</h1>
  <form method="get" action="<?= e(admin_url('utilities/activity-log')) ?>" class="d-flex gap-2">
    <input type="text" name="q" class="form-control form-control-sm" value="<?= e($q ?? '') ?>" placeholder="Filter log...">
    <button type="submit" class="btn btn-primary btn-sm">Filter</button>
  </form>
</div>
<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead><tr><th>Date</th><th>Description</th><th>User</th><th>IP Address</th></tr></thead>
      <tbody>
        <?php foreach ($logs as $lg): ?>
          <tr>
            <td class="small text-secondary text-nowrap"><?= e($lg['created_at']) ?></td>
            <td><?= e($lg['description']) ?></td>
            <td><?= e($lg['admin_user'] ?? 'System') ?></td>
            <td class="small text-secondary"><?= e($lg['ip_address']) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($logs)): ?><tr><td colspan="4" class="text-center text-secondary py-4">No activity logs found.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
