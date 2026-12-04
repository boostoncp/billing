<!doctype html>
<html lang="en" data-bs-theme="light">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin Login — <?= e($companyName ?? 'Booston Billing') ?></title>
  <link rel="icon" type="image/svg+xml" href="<?= e(app_url('public/assets/img/brand/icon.svg')) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="<?= e(app_url('public/assets/css/booston-admin.css')) ?>?v=<?= (int) @filemtime(base_path('public/assets/css/booston-admin.css')) ?>">
  <script src="<?= e(app_url('public/assets/js/booston-admin.js')) ?>?v=<?= (int) @filemtime(base_path('public/assets/js/booston-admin.js')) ?>"></script>
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 p-3">
  <div class="w-100" style="max-width: 400px;">
    <div class="text-center mb-4">
      <img src="<?= e(app_url('public/assets/img/brand/logo-stacked.svg')) ?>" alt="BoostonBilling" height="84" class="bb-logo-light mb-2" style="width:auto;">
      <img src="<?= e(app_url('public/assets/img/brand/logo-stacked-dark.svg')) ?>" alt="BoostonBilling" height="84" class="bb-logo-dark mb-2" style="width:auto;">
      <p class="text-secondary small mb-0"><?= e($companyName ?? 'Booston Billing') ?> — Administrator Area</p>
    </div>

    <div class="card">
      <div class="card-body p-4">
        <?php if (!empty($error)): ?>
          <div class="alert alert-danger py-2 small"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= e(admin_url('login')) ?>">
          <?= \App\Core\Csrf::field() ?>
          <div class="mb-3">
            <label class="form-label fw-medium">Username or Email</label>
            <input type="text" name="username" class="form-control" autocomplete="username" required autofocus>
          </div>
          <div class="mb-3">
            <label class="form-label fw-medium">Password</label>
            <input type="password" name="password" class="form-control" autocomplete="current-password" required>
          </div>
          <button type="submit" class="btn btn-primary w-100 py-2">Sign In</button>
        </form>
      </div>
    </div>

    <div class="d-flex justify-content-between align-items-center mt-3 px-1">
      <a href="<?= e(app_url()) ?>" class="small text-secondary text-decoration-none">&larr; Client Area</a>
      <button type="button" id="bb-theme-toggle" class="btn btn-sm btn-outline-secondary" title="Toggle Light/Dark Mode">
        <span id="bb-theme-icon">🌙</span> Theme
      </button>
    </div>
  </div>
</body>
</html>
