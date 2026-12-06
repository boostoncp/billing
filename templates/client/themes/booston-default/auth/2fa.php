<?php
/** @var ?string $error */
ob_start();
?>
<div class="mx-auto my-4" style="max-width:420px;">
  <?php require __DIR__ . '/_brand_logo.php'; ?>
  <div class="card">
    <div class="card-header"><h1 class="card-title">Two-Factor Verification</h1></div>
    <div class="card-body p-4">
      <?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>
      <p class="small text-secondary mb-3">Enter the 6-digit verification code from your authenticator app to complete sign in.</p>
      <form method="post" action="<?= e(app_url('2fa')) ?>">
        <?= \App\Core\Csrf::field() ?>
        <div class="mb-3">
          <label class="form-label">Authenticator Code</label>
          <input type="text" name="code" class="form-control text-center fs-5" maxlength="6" pattern="\d{6}" placeholder="000000" required autofocus>
        </div>
        <button type="submit" class="btn btn-primary w-100">Verify &amp; Continue</button>
      </form>
      <div class="text-center mt-3 small"><a href="<?= e(app_url('login')) ?>">Back to Login</a></div>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require \App\Core\Theme::clientLayoutPath();
