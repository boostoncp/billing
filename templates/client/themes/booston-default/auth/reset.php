<?php
/** @var string $token @var ?string $error */
ob_start();
?>
<div class="mx-auto my-4" style="max-width:420px;">
  <?php require __DIR__ . '/_brand_logo.php'; ?>
  <div class="card">
    <div class="card-header"><h1 class="card-title">Choose New Password</h1></div>
    <div class="card-body p-4">
      <?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>
      <form method="post" action="<?= e(app_url('password/reset/' . $token)) ?>">
        <?= \App\Core\Csrf::field() ?>
        <div class="mb-3">
          <label class="form-label">New Password (min 8 chars)</label>
          <input type="password" name="password" class="form-control" minlength="8" required autofocus>
        </div>
        <div class="mb-3">
          <label class="form-label">Confirm New Password</label>
          <input type="password" name="password_confirm" class="form-control" minlength="8" required>
        </div>
        <button type="submit" class="btn btn-primary w-100">Reset Password</button>
      </form>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require \App\Core\Theme::clientLayoutPath();
