<?php
/** @var ?string $error @var ?string $success */
ob_start();
?>
<div class="mx-auto my-4" style="max-width:420px;">
  <?php require __DIR__ . '/_brand_logo.php'; ?>
  <div class="card">
    <div class="card-header"><h1 class="card-title">Forgot Password</h1></div>
    <div class="card-body p-4">
      <?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>
      <?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
      <p class="small text-secondary mb-3">Enter your account email address and we will send you a password reset link.</p>
      <form method="post" action="<?= e(app_url('password/reset')) ?>">
        <?= \App\Core\Csrf::field() ?>
        <div class="mb-3">
          <label class="form-label">Email Address</label>
          <input type="email" name="email" class="form-control" required autofocus>
        </div>
        <button type="submit" class="btn btn-primary w-100">Send Reset Link</button>
      </form>
      <div class="text-center mt-3 small"><a href="<?= e(app_url('login')) ?>">Back to Login</a></div>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require \App\Core\Theme::clientLayoutPath();
