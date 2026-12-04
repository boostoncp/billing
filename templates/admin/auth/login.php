<!doctype html>
<html lang="en" data-bs-theme="light">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin Login — <?= e($companyName ?? 'Booston Billing') ?></title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="<?= e(app_url('public/assets/css/booston-admin.css')) ?>?v=<?= (int) @filemtime(base_path('public/assets/css/booston-admin.css')) ?>">
  <script src="<?= e(app_url('public/assets/js/booston-admin.js')) ?>?v=<?= (int) @filemtime(base_path('public/assets/js/booston-admin.js')) ?>"></script>
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 p-3">
  <div class="w-100" style="max-width: 400px;">
    <div class="text-center mb-4">
      <div class="d-inline-flex align-items-center justify-content-center rounded-3 text-white fw-semibold mb-2" style="width:44px;height:44px;background:#1858a8;font-size:18px;">B</div>
      <h1 class="h4 fw-semibold mb-1"><?= e($companyName ?? 'Booston Billing') ?></h1>
      <p class="text-secondary small mb-0">Administrator Area</p>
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
