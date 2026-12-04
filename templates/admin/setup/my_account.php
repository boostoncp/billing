<?php
ob_start();
?>
<h1 class="h5 fw-semibold mb-3">My Account</h1>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<div class="row g-3">
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header"><h3 class="card-title">Profile &amp; Password</h3></div>
      <div class="card-body">
        <form method="post" action="<?= e(admin_url('my-account')) ?>">
          <?= \App\Core\Csrf::field() ?>
          <div class="mb-2"><label class="form-label">Username</label><input type="text" class="form-control" value="<?= e($admin['username']) ?>" disabled></div>
          <div class="mb-2"><label class="form-label">First Name</label><input type="text" name="first_name" class="form-control" value="<?= e($admin['first_name']) ?>" required></div>
          <div class="mb-2"><label class="form-label">Last Name</label><input type="text" name="last_name" class="form-control" value="<?= e($admin['last_name']) ?>"></div>
          <div class="mb-3"><label class="form-label">New Password (optional, 8+ chars)</label><input type="password" name="new_password" class="form-control" minlength="8"></div>
          <button type="submit" class="btn btn-primary btn-sm">Update Account</button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">Two-Factor Authentication (TOTP)</h3>
        <span class="badge <?= !empty($has2fa) ? 'bg-success-lt' : 'text-bg-light border' ?>"><?= !empty($has2fa) ? 'Enabled' : 'Disabled' ?></span>
      </div>
      <div class="card-body small">
        <?php if (!empty($has2fa)): ?>
          <p class="text-secondary">Two-Factor Authentication is currently active on your administrator account.</p>
          <form method="post" action="<?= e(admin_url('my-account/2fa')) ?>">
            <?= \App\Core\Csrf::field() ?>
            <input type="hidden" name="action" value="disable">
            <button type="submit" class="btn btn-outline-danger btn-sm">Disable 2FA</button>
          </form>
        <?php else: ?>
          <p class="text-secondary mb-2">Add this setup key into Google Authenticator / Authy, then enter the 6-digit code to enable:</p>
          <div class="p-2 rounded border mb-2"><strong>Secret Key:</strong> <code><?= e($newSecret ?? '') ?></code></div>
          <form method="post" action="<?= e(admin_url('my-account/2fa')) ?>">
            <?= \App\Core\Csrf::field() ?>
            <input type="hidden" name="action" value="enable">
            <input type="hidden" name="secret" value="<?= e($newSecret ?? '') ?>">
            <div class="input-group input-group-sm mb-2">
              <input type="text" name="code" class="form-control" placeholder="Enter 6-digit code" maxlength="6" pattern="\d{6}" required>
              <button type="submit" class="btn btn-primary">Verify &amp; Enable 2FA</button>
            </div>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
