<!doctype html>
<html lang="en" data-bs-theme="light">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Two-Factor Authentication — <?= e($companyName ?? 'Booston Billing') ?></title>
  <link rel="icon" type="image/svg+xml" href="<?= e(app_url('public/assets/img/brand/icon.svg')) ?>">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="<?= e(app_url('public/assets/css/booston-admin.css')) ?>?v=<?= (int) @filemtime(base_path('public/assets/css/booston-admin.css')) ?>">
  <script src="<?= e(app_url('public/assets/js/booston-admin.js')) ?>?v=<?= (int) @filemtime(base_path('public/assets/js/booston-admin.js')) ?>"></script>
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 p-3">
  <div class="w-100" style="max-width: 380px;">
    <div class="card">
      <div class="card-header"><h1 class="card-title">Two-Factor Authentication</h1></div>
      <div class="card-body p-4">
        <?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>
        <form method="post" action="<?= e(admin_url('2fa')) ?>">
          <?= \App\Core\Csrf::field() ?>
          <div class="mb-3">
            <label class="form-label">6-Digit Authenticator Code</label>
            <input type="text" name="code" class="form-control text-center fs-4" maxlength="6" pattern="\d{6}" autocomplete="one-time-code" required autofocus>
          </div>
          <button type="submit" class="btn btn-primary w-100">Verify &amp; Sign In</button>
        </form>
      </div>
    </div>
  </div>
</body>
</html>
