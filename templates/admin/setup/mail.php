<?php
ob_start();
$driver = $settings['mail_driver'] ?? 'mail';
$hasSmtpPass = !empty($settings['smtp_password_enc']);
?>
<div class="d-flex align-items-center justify-content-between mb-3">
  <h1 class="h5 fw-semibold mb-0">Mail &amp; SMTP Settings</h1>
  <a href="<?= e(admin_url('setup')) ?>" class="btn btn-sm btn-outline-secondary">&larr; System Settings</a>
</div>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<div class="row g-3">
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header"><h3 class="card-title">Mail Transport Configuration</h3></div>
      <div class="card-body">
        <form method="post" action="<?= e(admin_url('setup/mail')) ?>">
          <?= \App\Core\Csrf::field() ?>
          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label">Mail Driver</label>
              <select name="mail_driver" class="form-select">
                <option value="mail" <?= $driver === 'mail' ? 'selected' : '' ?>>PHP mail()</option>
                <option value="smtp" <?= $driver === 'smtp' ? 'selected' : '' ?>>SMTP (TLS / SSL / Auth)</option>
              </select>
            </div>
            <div class="col-md-5">
              <label class="form-label">From Name</label>
              <input type="text" name="smtp_from_name" class="form-control" value="<?= e($settings['smtp_from_name'] ?? ($settings['company_name'] ?? 'Booston Billing')) ?>">
            </div>
            <div class="col-md-3">
              <label class="form-label">From Email</label>
              <input type="email" name="smtp_from_email" class="form-control" value="<?= e($settings['smtp_from_email'] ?? ($settings['system_email'] ?? '')) ?>" placeholder="billing@yourdomain.com">
            </div>

            <div class="col-12"><hr class="my-1"><h4 class="h6 fw-semibold mt-1 mb-0">SMTP Server Details</h4></div>
            <div class="col-md-6">
              <label class="form-label">SMTP Host</label>
              <input type="text" name="smtp_host" class="form-control" value="<?= e($settings['smtp_host'] ?? '') ?>" placeholder="smtp.gmail.com">
            </div>
            <div class="col-md-3">
              <label class="form-label">SMTP Port</label>
              <input type="number" name="smtp_port" class="form-control" value="<?= e($settings['smtp_port'] ?? '587') ?>">
            </div>
            <div class="col-md-3">
              <label class="form-label">Encryption</label>
              <?php $enc = $settings['smtp_encryption'] ?? 'tls'; ?>
              <select name="smtp_encryption" class="form-select">
                <option value="tls" <?= $enc === 'tls' ? 'selected' : '' ?>>TLS (STARTTLS - 587)</option>
                <option value="ssl" <?= $enc === 'ssl' ? 'selected' : '' ?>>SSL (465)</option>
                <option value="none" <?= $enc === 'none' ? 'selected' : '' ?>>None (25)</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">SMTP Username</label>
              <input type="text" name="smtp_username" class="form-control" value="<?= e($settings['smtp_username'] ?? '') ?>" autocomplete="off">
            </div>
            <div class="col-md-6">
              <label class="form-label">SMTP Password</label>
              <input type="password" name="smtp_password" class="form-control" placeholder="<?= $hasSmtpPass ? 'Saved (leave blank to keep)' : 'Enter SMTP password' ?>" autocomplete="new-password">
            </div>
          </div>
          <div class="mt-4 d-flex justify-content-end">
            <button type="submit" class="btn btn-primary btn-sm">Save Mail Settings</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="card">
      <div class="card-header"><h3 class="card-title">Send Test Email</h3></div>
      <div class="card-body">
        <p class="small text-secondary mb-3">Verify your Mail / SMTP settings by sending a test message right now.</p>
        <form method="post" action="<?= e(admin_url('setup/mail/test')) ?>">
          <?= \App\Core\Csrf::field() ?>
          <div class="mb-3">
            <label class="form-label">Recipient Email *</label>
            <input type="email" name="test_email" class="form-control" value="<?= e($admin['email'] ?? '') ?>" required>
          </div>
          <button type="submit" class="btn btn-outline-primary btn-sm w-100">Send Test Email</button>
        </form>
      </div>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
