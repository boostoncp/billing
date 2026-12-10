<?php
/**
 * Booston-Default Client Area Theme Layout (Sajano-Guchano Sidebar + Responsive + Light/Dark).
 * @var string $pageTitle
 * @var string $companyName
 * @var string $content
 */
$clientUser = \App\Core\Auth::client();
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '/';
$showSidebar = $clientUser && (str_contains($currentPath, '/client'));

$sidebarClient = null;
$emailUnverifiedBanner = false;
if ($clientUser) {
    $sidebarClient = \App\Core\Database::fetchOne(
        'SELECT id, first_name, last_name, company_name, email, credit, status, email_verified FROM clients WHERE id = :id LIMIT 1',
        ['id' => (int) $clientUser['id']]
    );
    if ($sidebarClient && \App\Core\Settings::get('enable_email_verification', '1') === '1' && isset($sidebarClient['email_verified']) && (int) $sidebarClient['email_verified'] === 0) {
        $emailUnverifiedBanner = true;
    }
}
?>
<!doctype html>
<html lang="en" data-bs-theme="light" data-default-theme="<?= e(\App\Core\Settings::get('default_theme', 'light')) ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle ?? 'Client Portal') ?> — <?= e($companyName ?? 'Booston Billing') ?></title>
  <link rel="icon" href="<?= e(brand_favicon_url()) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="<?= e(app_url('public/assets/css/booston-admin.css')) ?>?v=<?= (int) @filemtime(base_path('public/assets/css/booston-admin.css')) ?>">
  <script src="<?= e(app_url('public/assets/js/booston-admin.js')) ?>?v=<?= (int) @filemtime(base_path('public/assets/js/booston-admin.js')) ?>"></script>
  <style>.bb-hdr-light .nav-link,.bb-hdr-light .navbar-brand{color:var(--bs-body-color)!important;}.bb-hdr-light .nav-link:hover{opacity:.75;}</style>
</head>
<body class="d-flex flex-column min-vh-100">
  <?php
    $annEnabled = \App\Core\Settings::get('header_announcement_enabled', '0') === '1';
    $annText    = trim(\App\Core\Settings::get('header_announcement_text', ''));
    $annUrl     = trim(\App\Core\Settings::get('header_announcement_url', ''));
    $logoLight   = brand_logo_url('light');
    $logoDark    = brand_logo_url('dark');
    $headerStyle = \App\Core\Settings::get('header_style', 'classic');
    $isLightHdr  = $headerStyle === 'modern_light';
    $navStyleCss = match ($headerStyle) {
        'modern_light'  => 'background:var(--bs-body-bg);border-bottom:1px solid var(--bs-border-color);color:var(--bs-body-color);',
        'centered_pro'  => 'background:#1e293b;',
        'gradient_hero' => 'background:linear-gradient(135deg,#1e3a8a,#4f46e5);',
        default         => '',
    };
  ?>
  <?php if ($annEnabled && $annText !== ''): ?>
    <div class="bg-primary text-white text-center py-1 px-3 small">
      <?php if ($annUrl !== ''): ?>
        <a href="<?= e(resolve_menu_url($annUrl, (bool) $clientUser)) ?>" class="text-white text-decoration-none fw-medium"><?= e($annText) ?> &rarr;</a>
      <?php else: ?>
        <span><?= e($annText) ?></span>
      <?php endif; ?>
    </div>
  <?php endif; ?>

  <?php if (in_array($headerStyle, ['modern_light', 'gradient_hero'], true)): ?>
    <div class="bg-dark text-white-50 py-1 px-3 small d-none d-md-flex justify-content-between align-items-center" style="font-size:12px;">
      <div class="d-flex align-items-center gap-3">
        <?php $sysMail = trim(\App\Core\Settings::get('system_email', '')); if ($sysMail !== ''): ?>
          <span><i class="bi bi-envelope me-1"></i><?= e($sysMail) ?></span>
        <?php endif; ?>
        <a href="<?= e(app_url('network-issues')) ?>" class="text-white-50 text-decoration-none"><i class="bi bi-activity me-1"></i>Network Status</a>
      </div>
      <div class="d-flex align-items-center gap-3">
        <a href="<?= e(app_url('client/tickets/open')) ?>" class="text-white-50 text-decoration-none">Open Support Ticket</a>
        <a href="<?= e(app_url('cart/view')) ?>" class="text-white text-decoration-none fw-medium"><i class="bi bi-cart3 me-1"></i>View Cart</a>
      </div>
    </div>
  <?php endif; ?>

  <!-- Top Bar -->
  <nav class="navbar navbar-expand-lg bb-topbar px-3 <?= $isLightHdr ? 'bb-hdr-light shadow-sm' : '' ?>" <?= $navStyleCss !== '' ? 'style="' . e($navStyleCss) . '"' : '' ?>>
    <div class="container-fluid px-0">
      <div class="d-flex align-items-center gap-2">
        <?php if ($showSidebar): ?>
          <button type="button" id="bb-mobile-sidebar-toggle" class="btn btn-sm <?= $isLightHdr ? 'text-body' : 'text-white' ?> d-lg-none border-0 p-1" aria-label="Toggle Sidebar">
            <i class="bi bi-list fs-4"></i>
          </button>
        <?php endif; ?>
        <a class="navbar-brand d-flex align-items-center me-3 <?= $isLightHdr ? 'text-body' : 'text-white' ?> fw-bold" href="<?= e(app_url($clientUser ? 'client' : '')) ?>">
          <?php if ($isLightHdr): ?>
            <?php if ($logoLight !== '' && $logoDark !== '' && $logoLight !== $logoDark): ?>
              <img src="<?= e($logoLight) ?>" alt="<?= e($companyName ?? 'Portal') ?>" height="32" class="bb-logo-light" style="width:auto;max-height:36px;">
              <img src="<?= e($logoDark) ?>" alt="<?= e($companyName ?? 'Portal') ?>" height="32" class="bb-logo-dark" style="width:auto;max-height:36px;">
            <?php elseif ($logoLight !== '' || $logoDark !== ''): ?>
              <img src="<?= e($logoLight !== '' ? $logoLight : $logoDark) ?>" alt="<?= e($companyName ?? 'Portal') ?>" height="32" style="width:auto;display:block;max-height:36px;">
            <?php else: ?>
              <span class="fs-5 tracking-tight"><?= e($companyName ?? 'Billing Portal') ?></span>
            <?php endif; ?>
          <?php elseif ($logoDark !== ''): ?>
            <img src="<?= e($logoDark) ?>" alt="<?= e($companyName ?? 'Portal') ?>" height="32" style="width:auto;display:block;max-height:36px;">
          <?php else: ?>
            <span class="fs-5 tracking-tight"><?= e($companyName ?? 'Billing Portal') ?></span>
          <?php endif; ?>
        </a>
      </div>

      <button class="navbar-toggler border-0 <?= $isLightHdr ? 'text-body' : 'text-white' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#bbClientNav" aria-label="Toggle Navigation">
        <i class="bi bi-three-dots-vertical"></i>
      </button>

      <div class="collapse navbar-collapse" id="bbClientNav">
        <ul class="navbar-nav <?= $headerStyle === 'centered_pro' ? 'mx-auto' : 'me-auto' ?> gap-1">
          <?php foreach (header_menu_items(true) as $navItem): ?>
            <?php if (!empty($navItem['children'])): ?>
              <li class="nav-item dropdown">
                <a class="nav-link dropdown-toggle" href="<?= e($navItem['href']) ?>" data-bs-toggle="dropdown"><?= e($navItem['label']) ?></a>
                <ul class="dropdown-menu">
                  <?php foreach ($navItem['children'] as $sub): ?>
                    <li>
                      <a class="dropdown-item" href="<?= e($sub['href']) ?>"<?= !empty($sub['new_tab']) ? ' target="_blank" rel="noopener"' : '' ?>>
                        <?= e($sub['label']) ?>
                      </a>
                    </li>
                  <?php endforeach; ?>
                </ul>
              </li>
            <?php else: ?>
              <li class="nav-item">
                <a class="nav-link" href="<?= e($navItem['href']) ?>"<?= !empty($navItem['new_tab']) ? ' target="_blank" rel="noopener"' : '' ?>>
                  <?= e($navItem['label']) ?>
                </a>
              </li>
            <?php endif; ?>
          <?php endforeach; ?>
        </ul>

        <ul class="navbar-nav flex-row flex-wrap flex-lg-nowrap align-items-center justify-content-start justify-content-lg-end gap-2 mt-2 mt-lg-0 pt-2 pt-lg-0 bb-nav-utility text-nowrap">
          <?php $navCartCnt = is_array($_SESSION['_bb_cart'] ?? null) ? count($_SESSION['_bb_cart']) : 0; ?>
          <li class="nav-item">
            <a class="nav-link position-relative px-2" href="<?= e(app_url('cart/view')) ?>" title="View Shopping Cart">
              <i class="bi bi-cart3"></i>
              <span id="bb-nav-cart-badge" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger <?= $navCartCnt > 0 ? '' : 'd-none' ?>" style="font-size:10px;"><?= $navCartCnt ?></span>
            </a>
          </li>
          <?php $allCur = all_currencies(); $actCur = active_currency(); if (count($allCur) > 1): ?>
            <li class="nav-item dropdown">
              <a class="nav-link dropdown-toggle py-1 px-2 border rounded small" href="#" data-bs-toggle="dropdown" title="Switch Currency">
                <?= e($actCur['code']) ?>
              </a>
              <ul class="dropdown-menu dropdown-menu-end">
                <?php foreach ($allCur as $curItem): ?>
                  <li>
                    <a class="dropdown-item <?= (int) $curItem['id'] === (int) $actCur['id'] ? 'active' : '' ?>" href="<?= e(app_url('currency/' . urlencode($curItem['code']))) ?>">
                      <?= e($curItem['code']) ?> (<?= e(trim($curItem['prefix'] . ' ' . $curItem['suffix'])) ?>)
                    </a>
                  </li>
                <?php endforeach; ?>
              </ul>
            </li>
          <?php endif; ?>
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
                <li><a class="dropdown-item" href="<?= e(app_url('client/security')) ?>">Security &amp; 2FA</a></li>
                <li><a class="dropdown-item" href="<?= e(app_url('client/contacts')) ?>">Contacts / Sub-Users</a></li>
                <li><a class="dropdown-item" href="<?= e(app_url('client/emails')) ?>">Email History</a></li>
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
            <li class="nav-item"><a class="nav-link text-nowrap" href="<?= e(app_url('login')) ?>">Login</a></li>
            <li class="nav-item"><a class="btn btn-sm btn-light fw-semibold text-nowrap" style="color:#0f2c59;" href="<?= e(app_url('register')) ?>">Register</a></li>
          <?php endif; ?>
        </ul>
      </div>
    </div>
  </nav>

  <?php if ($showSidebar): ?>
    <div class="bb-shell flex-fill">
      <!-- Sajano-Guchano Client Sidebar -->
      <aside id="bb-sidebar" class="bb-sidebar" style="--bb-sidebar-width: 225px;">
        <?php if ($sidebarClient): ?>
          <div class="bb-sidebar-section">
            <div class="fw-semibold text-truncate"><?= e($sidebarClient['first_name'] . ' ' . $sidebarClient['last_name']) ?></div>
            <?php if ($sidebarClient['company_name'] !== ''): ?>
              <div class="small text-secondary text-truncate"><?= e($sidebarClient['company_name']) ?></div>
            <?php endif; ?>
            <div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top small">
              <span class="text-secondary">Credit: <strong class="text-success"><?= e(format_currency($sidebarClient['credit'])) ?></strong></span>
              <a href="<?= e(app_url('client/add-funds')) ?>" class="badge bg-success-lt text-decoration-none">+ Add</a>
            </div>
          </div>
        <?php endif; ?>

        <div class="bb-sidebar-section">
          <div class="bb-sidebar-title">Dashboard</div>
          <a href="<?= e(app_url('client')) ?>" class="bb-sidebar-link <?= $currentPath === '/client' ? 'active' : '' ?>"><i class="bi bi-speedometer2"></i> Overview</a>
        </div>

        <div class="bb-sidebar-section">
          <div class="bb-sidebar-title">Services &amp; Domains</div>
          <a href="<?= e(app_url('client/services')) ?>" class="bb-sidebar-link <?= str_contains($currentPath, '/client/services') ? 'active' : '' ?>"><i class="bi bi-hdd-stack"></i> My Services</a>
          <a href="<?= e(app_url('cart')) ?>" class="bb-sidebar-link"><i class="bi bi-cart-plus"></i> Order New Service</a>
          <a href="<?= e(app_url('client/domains')) ?>" class="bb-sidebar-link <?= str_contains($currentPath, '/client/domains') ? 'active' : '' ?>"><i class="bi bi-globe"></i> My Domains</a>
        </div>

        <div class="bb-sidebar-section">
          <div class="bb-sidebar-title">Billing</div>
          <a href="<?= e(app_url('client/invoices')) ?>" class="bb-sidebar-link <?= str_contains($currentPath, '/client/invoices') ? 'active' : '' ?>"><i class="bi bi-receipt"></i> My Invoices</a>
          <a href="<?= e(app_url('client/add-funds')) ?>" class="bb-sidebar-link <?= str_contains($currentPath, '/client/add-funds') ? 'active' : '' ?>"><i class="bi bi-wallet2"></i> Add Funds</a>
          <a href="<?= e(app_url('client/quotes')) ?>" class="bb-sidebar-link <?= str_contains($currentPath, '/client/quotes') ? 'active' : '' ?>"><i class="bi bi-file-earmark-text"></i> My Quotes</a>
          <a href="<?= e(app_url('client/transactions')) ?>" class="bb-sidebar-link <?= str_contains($currentPath, '/client/transactions') ? 'active' : '' ?>"><i class="bi bi-credit-card"></i> Transactions</a>
        </div>

        <div class="bb-sidebar-section">
          <div class="bb-sidebar-title">Support</div>
          <a href="<?= e(app_url('client/tickets')) ?>" class="bb-sidebar-link <?= str_contains($currentPath, '/client/tickets') ? 'active' : '' ?>"><i class="bi bi-chat-left-text"></i> Support Tickets</a>
          <a href="<?= e(app_url('client/tickets/open')) ?>" class="bb-sidebar-link"><i class="bi bi-plus-circle"></i> Open Ticket</a>
          <a href="<?= e(app_url('kb')) ?>" class="bb-sidebar-link"><i class="bi bi-book"></i> Knowledgebase</a>
          <a href="<?= e(app_url('downloads')) ?>" class="bb-sidebar-link <?= str_contains($currentPath, '/downloads') ? 'active' : '' ?>"><i class="bi bi-download"></i> Downloads</a>
        </div>

        <div class="bb-sidebar-section">
          <div class="bb-sidebar-title">Account</div>
          <a href="<?= e(app_url('client/affiliates')) ?>" class="bb-sidebar-link <?= str_contains($currentPath, '/client/affiliates') ? 'active' : '' ?>"><i class="bi bi-share"></i> Affiliates</a>
          <a href="<?= e(app_url('client/profile')) ?>" class="bb-sidebar-link <?= str_contains($currentPath, '/client/profile') ? 'active' : '' ?>"><i class="bi bi-person-gear"></i> Profile Details</a>
          <a href="<?= e(app_url('client/contacts')) ?>" class="bb-sidebar-link <?= str_contains($currentPath, '/client/contacts') ? 'active' : '' ?>"><i class="bi bi-people"></i> Contacts</a>
          <a href="<?= e(app_url('client/security')) ?>" class="bb-sidebar-link <?= str_contains($currentPath, '/client/security') ? 'active' : '' ?>"><i class="bi bi-shield-lock"></i> Security &amp; 2FA</a>
          <a href="<?= e(app_url('client/emails')) ?>" class="bb-sidebar-link <?= str_contains($currentPath, '/client/emails') ? 'active' : '' ?>"><i class="bi bi-envelope"></i> Email History</a>
        </div>

        <div class="d-none d-lg-block">
          <a href="#" id="bb-sidebar-collapse" class="bb-sidebar-link text-secondary">
            <i class="bi bi-chevron-double-left"></i> Minimise Sidebar
          </a>
        </div>
      </aside>

      <button type="button" id="bb-sidebar-opener" class="bb-sidebar-opener" title="Open Sidebar">
        Open Sidebar
      </button>

      <main class="bb-main">
        <?php if ($emailUnverifiedBanner && $sidebarClient): ?>
          <div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 small mb-3">
            <div><i class="bi bi-envelope-exclamation me-1"></i>Please verify your email address (<strong><?= e($sidebarClient['email']) ?></strong>). Check your inbox or click Resend.</div>
            <form method="post" action="<?= e(app_url('verify-email/resend')) ?>" class="m-0">
              <?= \App\Core\Csrf::field() ?>
              <button type="submit" class="btn btn-sm btn-warning py-0 px-2">Resend Verification Email</button>
            </form>
          </div>
        <?php endif; ?>
        <?php if ($_ufS = flash('success')): ?><div class="alert alert-success py-2 small"><?= e($_ufS) ?></div><?php endif; ?>
        <?php if ($_ufE = flash('error')): ?><div class="alert alert-danger py-2 small"><?= e($_ufE) ?></div><?php endif; ?>
        <?= $content ?>
      </main>
    </div>
  <?php else: ?>
    <main class="container py-4 flex-fill">
      <?php if ($emailUnverifiedBanner && $sidebarClient): ?>
        <div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 small mb-3">
          <div><i class="bi bi-envelope-exclamation me-1"></i>Please verify your email address (<strong><?= e($sidebarClient['email']) ?></strong>).</div>
          <form method="post" action="<?= e(app_url('verify-email/resend')) ?>" class="m-0">
            <?= \App\Core\Csrf::field() ?>
            <button type="submit" class="btn btn-sm btn-warning py-0 px-2">Resend Verification Email</button>
          </form>
        </div>
      <?php endif; ?>
      <?php if ($_ufS = flash('success')): ?><div class="alert alert-success py-2 small"><?= e($_ufS) ?></div><?php endif; ?>
      <?php if ($_ufE = flash('error')): ?><div class="alert alert-danger py-2 small"><?= e($_ufE) ?></div><?php endif; ?>
      <?= $content ?>
    </main>
  <?php endif; ?>

  <footer class="border-top py-3 mt-auto small text-secondary" style="background:var(--bb-surface);">
    <div class="container-fluid px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
      <span>&copy; <?= date('Y') ?> <?= e($companyName ?? 'Booston Billing') ?>. Powered by Booston Billing.</span>
      <div class="d-flex flex-wrap align-items-center gap-3">
        <?= render_social_links() ?>
        <a href="<?= e(app_url('announcements')) ?>" class="text-decoration-none">Announcements</a>
        <a href="<?= e(app_url('kb')) ?>" class="text-decoration-none">Knowledgebase</a>
        <a href="<?= e(app_url('network-issues')) ?>" class="text-decoration-none">Network Status</a>
      </div>
    </div>
  </footer>

  <?= render_ga_snippet() ?>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
