<?php
ob_start();
?>
<h1 class="h5 fw-semibold mb-3">System Cleanup</h1>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<div class="row g-3">
  <div class="col-md-6">
    <div class="card"><div class="card-header"><h3 class="card-title">Empty Cache</h3></div>
      <div class="card-body small">
        <p class="text-secondary">Clear cached dashboard aggregates, settings, and file cache artifacts.</p>
        <form method="post" action="<?= e(admin_url('utilities/cleanup')) ?>">
          <?= \App\Core\Csrf::field() ?>
          <input type="hidden" name="action" value="flush_cache">
          <button type="submit" class="btn btn-primary btn-sm">Flush Cache</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-md-6">
    <div class="card"><div class="card-header"><h3 class="card-title">Prune Old Activity Logs</h3></div>
      <div class="card-body small">
        <p class="text-secondary">Remove system activity logs older than 90 days.</p>
        <form method="post" action="<?= e(admin_url('utilities/cleanup')) ?>">
          <?= \App\Core\Csrf::field() ?>
          <input type="hidden" name="action" value="prune_logs">
          <button type="submit" class="btn btn-outline-danger btn-sm">Prune Logs (&gt;90 days)</button>
        </form>
      </div>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
