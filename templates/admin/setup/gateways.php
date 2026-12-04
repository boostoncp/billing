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
    <?php
      $id = $gw['id'];
      $isActive = (($activeMap[$id]['active'] ?? '0') === '1');
      $fields = $schemaFields[$id] ?? [];
      $vals   = $decValues[$id] ?? [];
    ?>
    <div class="col-md-6">
      <div class="card h-100">
        <div class="card-header d-flex justify-content-between align-items-center gap-2">
          <div>
            <h3 class="card-title"><?= e($gw['name']) ?></h3>
            <div class="small text-secondary"><?= e($gw['desc']) ?></div>
          </div>
          <form method="post" action="<?= e(admin_url('setup/gateways/toggle')) ?>" class="m-0">
            <?= \App\Core\Csrf::field() ?>
            <input type="hidden" name="module" value="<?= e($id) ?>">
            <input type="hidden" name="active" value="<?= $isActive ? '0' : '1' ?>">
            <button type="submit" class="btn btn-sm <?= $isActive ? 'btn-outline-danger' : 'btn-primary' ?>">
              <?= $isActive ? 'Deactivate' : 'Activate' ?>
            </button>
          </form>
        </div>
        <?php if (!empty($fields)): ?>
          <div class="card-body">
            <form method="post" action="<?= e(admin_url('setup/gateways/config')) ?>">
              <?= \App\Core\Csrf::field() ?>
              <input type="hidden" name="module" value="<?= e($id) ?>">
              <?php foreach ($fields as $f): ?>
                <?php $k = $f['key']; $cur = $vals[$k] ?? ($f['default'] ?? ''); ?>
                <div class="mb-2">
                  <label class="form-label small mb-1"><?= e($f['label']) ?></label>
                  <?php if ($f['type'] === 'password'): ?>
                    <input type="password" name="cfg[<?= e($k) ?>]" class="form-control form-control-sm" placeholder="<?= $cur !== '' ? '•••••••• (saved, leave blank to keep)' : 'Enter secret...' ?>">
                  <?php else: ?>
                    <input type="text" name="cfg[<?= e($k) ?>]" class="form-control form-control-sm" value="<?= e((string) $cur) ?>">
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
              <button type="submit" class="btn btn-outline-primary btn-sm mt-1">Save Credentials</button>
            </form>
          </div>
        <?php endif; ?>
      </div>
    </div>
  <?php endforeach; ?>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
