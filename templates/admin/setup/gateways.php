<?php
ob_start();
?>
<div class="d-flex align-items-center justify-content-between mb-3">
  <h1 class="h5 fw-semibold mb-0">Payment Gateways</h1>
  <a href="<?= e(admin_url('setup')) ?>" class="btn btn-sm btn-outline-secondary">&larr; System Settings</a>
</div>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>

<div class="row g-3">
  <?php foreach (($gateways ?? []) as $gw): ?>
    <?php $isActive = (($activeMap[$gw['id']]['active'] ?? '0') === '1'); ?>
    <div class="col-md-6">
      <div class="card h-100">
        <div class="card-body d-flex justify-content-between align-items-center gap-3">
          <div>
            <h3 class="h6 fw-semibold mb-1"><?= e($gw['name']) ?></h3>
            <p class="small text-secondary mb-0"><?= e($gw['desc']) ?></p>
          </div>
          <form method="post" action="<?= e(admin_url('setup/gateways/toggle')) ?>">
            <?= \App\Core\Csrf::field() ?>
            <input type="hidden" name="module" value="<?= e($gw['id']) ?>">
            <input type="hidden" name="active" value="<?= $isActive ? '0' : '1' ?>">
            <button type="submit" class="btn btn-sm <?= $isActive ? 'btn-outline-danger' : 'btn-primary' ?>">
              <?= $isActive ? 'Deactivate' : 'Activate' ?>
            </button>
          </form>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
