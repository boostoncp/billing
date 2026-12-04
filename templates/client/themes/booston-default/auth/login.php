<?php
ob_start();
?>
<div class="mx-auto my-4" style="max-width:420px;">
  <div class="card">
    <div class="card-header"><h1 class="card-title">Client Login</h1></div>
    <div class="card-body p-4">
      <?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>
      <?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
      <form method="post" action="<?= e(app_url('login')) ?>">
        <?= \App\Core\Csrf::field() ?>
        <div class="mb-3"><label class="form-label">Email Address</label><input type="email" name="email" class="form-control" required autofocus></div>
        <div class="mb-3"><label class="form-label">Password</label><input type="password" name="password" class="form-control" required></div>
        <div class="d-flex justify-content-end mb-3"><a href="<?= e(app_url('password/reset')) ?>" class="small text-decoration-none">Forgot Password?</a></div>
        <?= render_captcha_widget() ?>
        <button type="submit" class="btn btn-primary w-100">Sign In</button>
      </form>
      <div class="text-center mt-3 small">Don't have an account? <a href="<?= e(app_url('register')) ?>">Register</a></div>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require \App\Core\Theme::clientLayoutPath();
