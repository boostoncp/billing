<?php
/** @var bool $has2fa @var string $newSecret @var ?string $success @var ?string $error @var string $companyName */
ob_start();
$clientSession = \App\Core\Auth::client();
$otpUri = (!$has2fa && $newSecret !== '')
    ? \App\Core\Totp::getUri($companyName ?? 'Booston Billing', (string) ($clientSession['email'] ?? 'client'), $newSecret)
    : '';
?>
<h1 class="h4 fw-semibold mb-3">Security &amp; Two-Factor Authentication</h1>

<?php if (!empty($success)): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

<div class="row g-3">
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header fw-semibold">Change Account Password</div>
      <div class="card-body">
        <form method="post" action="<?= e(app_url('client/security')) ?>">
          <?= \App\Core\Csrf::field() ?>
          <input type="hidden" name="action" value="change_password">
          <div class="mb-3"><label class="form-label small">Current Password</label><input type="password" name="current_password" class="form-control" required></div>
          <div class="mb-3"><label class="form-label small">New Password (min 8 chars)</label><input type="password" name="new_password" class="form-control" minlength="8" required></div>
          <button type="submit" class="btn btn-primary btn-sm">Update Password</button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header fw-semibold">Two-Factor Authentication (TOTP)</div>
      <div class="card-body">
        <?php if ($has2fa): ?>
          <div class="alert alert-success small mb-3"><i class="bi bi-shield-check me-1"></i>Two-Factor Authentication is currently <strong>Enabled</strong> on your account.</div>
          <form method="post" action="<?= e(app_url('client/security')) ?>">
            <?= \App\Core\Csrf::field() ?>
            <input type="hidden" name="action" value="disable_2fa">
            <button type="submit" class="btn btn-outline-danger btn-sm">Disable 2FA</button>
          </form>
        <?php else: ?>
          <p class="small text-secondary mb-2">Scan or enter this setup key in Google Authenticator or Authy, then confirm with a 6-digit code:</p>
          <div class="p-2 border rounded mb-2 small">
            <div>Setup Secret: <code class="fw-semibold"><?= e($newSecret) ?></code></div>
            <div class="text-truncate mt-1">OTP URI: <code class="small"><?= e($otpUri) ?></code></div>
          </div>
          <form method="post" action="<?= e(app_url('client/security')) ?>">
            <?= \App\Core\Csrf::field() ?>
            <input type="hidden" name="action" value="enable_2fa">
            <input type="hidden" name="secret" value="<?= e($newSecret) ?>">
            <div class="input-group">
              <input type="text" name="code" class="form-control" placeholder="6-digit code" maxlength="6" pattern="\d{6}" required>
              <button type="submit" class="btn btn-success">Enable 2FA</button>
            </div>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require \App\Core\Theme::clientLayoutPath();
