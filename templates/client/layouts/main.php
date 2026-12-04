<?php
/** @var string $pageTitle */
/** @var string $companyName */
/** @var string $content */
$clientUser = \App\Core\Auth::client();
?>
<!doctype html>
<html lang="en" data-bs-theme="light">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle ?? 'Client Portal') ?> — <?= e($companyName ?? 'Booston Billing') ?></title>
  <link rel="icon" type="image/svg+xml" href="<?= e(app_url('public/assets/img/brand/icon.svg')) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="<?= e(app_url('public/assets/css/booston-admin.css')) ?>?v=<?= (int) @filemtime(base_path('public/assets/css/booston-admin.css')) ?>">
  <script src="<?= e(app_url('public/assets/js/booston-admin.js')) ?>?v=<?= (int) @filemtime(base_path('public/assets/js/booston-admin.js')) ?>"></script>
</head>
<body class="d-flex flex-column min-vh-100">
  <nav class="navbar navbar-expand-lg bb-topbar px-3">
    <div class="container">
      <a class="navbar-brand d-flex align-items-center me-3" href="<?= e(app_url()) ?>">
        <img src="<?= e(app_url('public/assets/img/brand/logo-white.svg')) ?>" alt="BoostonBilling" height="30" style="width:auto;display:block;">
      </a>
      <button class="navbar-toggler border-0 text-white" type="button" data-bs-toggle="collapse" data-bs-target="#bbClientNav">
        <i class="bi bi-list fs-4"></i>
      </button>
      <div class="collapse navbar-collapse" id="bbClientNav">
        <ul class="navbar-nav me-auto gap-1">
          <li class="nav-item"><a class="nav-link" href="<?= e(app_url($clientUser ? 'client' : '')) ?>">Home</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= e(app_url('cart')) ?>">Order Now</a></li>
          <?php if ($clientUser): ?>
            <li class="nav-item"><a class="nav-link" href="<?= e(app_url('client/services')) ?>">Services</a></li>
            <li class="nav-item"><a class="nav-link" href="<?= e(app_url('client/domains')) ?>">Domains</a></li>
            <li class="nav-item"><a class="nav-link" href="<?= e(app_url('client/invoices')) ?>">Billing</a></li>
            <li class="nav-item"><a class="nav-link" href="<?= e(app_url('client/tickets')) ?>">Support</a></li>
          <?php else: ?>
            <li class="nav-item"><a class="nav-link" href="<?= e(app_url('kb')) ?>">Knowledgebase</a></li>
            <li class="nav-item"><a class="nav-link" href="<?= e(app_url('announcements')) ?>">Announcements</a></li>
          <?php endif; ?>
        </ul>
        <ul class="navbar-nav align-items-lg-center gap-2">
          <li class="nav-item">
            <button type="button" id="bb-theme-toggle" class="nav-link border-0 bg-transparent" title="Toggle Theme">
              <span id="bb-theme-icon">🌙</span>
            </button>
          </li>
          <?php if ($clientUser): ?>
            <li class="nav-item dropdown">
              <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                <i class="bi bi-person-circle me-1"></i><?= e($clientUser['first_name']) ?>
              </a>
              <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" href="<?= e(app_url('client/profile')) ?>">Edit Account Details</a></li>
                <li><hr class="dropdown-divider"></li>
                <li>
                  <form method="post" action="<?= e(app_url('logout')) ?>" class="m-0">
                    <?= \App\Core\Csrf::field() ?>
                    <button type="submit" class="dropdown-item text-danger">Logout</button>
                  </form>
                </li>
              </ul>
            </li>
          <?php else: ?>
            <li class="nav-item"><a class="nav-link" href="<?= e(app_url('login')) ?>">Login</a></li>
            <li class="nav-item"><a class="btn btn-sm btn-light text-primary fw-medium" href="<?= e(app_url('register')) ?>">Register</a></li>
          <?php endif; ?>
        </ul>
      </div>
    </div>
  </nav>

  <main class="container py-4 flex-fill">
    <?= $content ?>
  </main>

  <footer class="border-top py-3 mt-auto small text-secondary" style="background:var(--bb-surface);">
    <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2">
      <span>&copy; <?= date('Y') ?> <?= e($companyName ?? 'Booston Billing') ?>. Powered by Booston Billing.</span>
      <div class="d-flex gap-3">
        <a href="<?= e(app_url('announcements')) ?>" class="text-decoration-none">Announcements</a>
        <a href="<?= e(app_url('kb')) ?>" class="text-decoration-none">Knowledgebase</a>
        <a href="<?= e(app_url('network-issues')) ?>" class="text-decoration-none">Network Status</a>
      </div>
    </div>
  </footer>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
