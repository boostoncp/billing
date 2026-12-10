<?php
/**
 * Booston-Pro Client & Storefront Theme Layout
 * Dynamic Settings-driven 2-Row Header + Promo CTA + 4-Column Footer (Light/Dark + Responsive).
 * @var string $pageTitle
 * @var string $companyName
 * @var string $content
 */
$clientUser = \App\Core\Auth::client();
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '/';
$showSidebar = $clientUser && str_contains($currentPath, '/client');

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

$annEnabled   = \App\Core\Settings::get('header_announcement_enabled', '0') === '1';
$annText      = trim(\App\Core\Settings::get('header_announcement_text', ''));
$annUrl       = trim(\App\Core\Settings::get('header_announcement_url', ''));
$logoLight    = brand_logo_url('light');
$logoDark     = brand_logo_url('dark');
$sysEmail     = trim(\App\Core\Settings::get('system_email', ''));
$supportPhone = trim(\App\Core\Settings::get('support_phone', ''));
$supportTag   = trim(\App\Core\Settings::get('support_tagline', '24x7 Technical Support'));
$footerAbout  = trim(\App\Core\Settings::get('footer_about', 'High-speed NVMe SSD Web Hosting solutions for your business with 99.9% uptime and 24x7 technical support.'));
$partnerBadge = trim(\App\Core\Settings::get('footer_partner_badge', 'VERIFIED PARTNER'));
$promoBadge   = trim(\App\Core\Settings::get('footer_promo_badge', 'EXCLUSIVE OFFER'));
$promoTitle   = trim(\App\Core\Settings::get('footer_promo_title', 'Host Your Website on Premium NVMe SSD Servers!'));
$promoDesc    = trim(\App\Core\Settings::get('footer_promo_desc', 'Fast, secure, and reliable web hosting with instant automated provisioning.'));
$promoCta     = trim(\App\Core\Settings::get('footer_promo_cta', 'Get Started Now'));
$promoUrl     = trim(\App\Core\Settings::get('footer_promo_url', '/cart'));

$navCartCnt = is_array($_SESSION['_bb_cart'] ?? null) ? count($_SESSION['_bb_cart']) : 0;
$allCur     = all_currencies();
$actCur     = active_currency();

$activeGateways = [];
try {
    $gwRows = \App\Core\Database::fetchAll(
        "SELECT module_name FROM module_configs WHERE module_type = 'gateway' AND setting_key = 'active' AND setting_value = '1' ORDER BY module_name ASC LIMIT 8"
    );
    foreach ($gwRows as $gr) {
        $slug = (string) ($gr['module_name'] ?? '');
        if ($slug !== '') {
            $schema = \App\Services\ModuleLoader::getGatewaySchema($slug);
            $activeGateways[] = ['gateway' => $slug, 'name' => (string) ($schema['name'] ?? ucfirst($slug))];
        }
    }
} catch (\Throwable) {
    $activeGateways = [];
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
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="<?= e(app_url('public/assets/css/booston-admin.css')) ?>?v=<?= (int) @filemtime(base_path('public/assets/css/booston-admin.css')) ?>">
  <script src="<?= e(app_url('public/assets/js/booston-admin.js')) ?>?v=<?= (int) @filemtime(base_path('public/assets/js/booston-admin.js')) ?>"></script>
  <style>
    .bp-utilbar {
      background: var(--bb-surface);
      border-bottom: 1px solid var(--bb-border);
      color: var(--bb-text-muted);
      font-size: 13px;
    }
    .bp-utilbar a { color: var(--bb-text); text-decoration: none; }
    .bp-utilbar a:hover { color: var(--bb-primary); }
    .bp-navbar {
      background: linear-gradient(90deg, #1e3a8a 0%, #1858a8 55%, #2563eb 100%);
      border-bottom: 1px solid rgba(255,255,255,0.12);
    }
    [data-bs-theme="dark"] .bp-navbar {
      background: #0b2545;
      border-bottom: 1px solid #1e3a5f;
    }
    .bp-navbar .nav-link {
      color: rgba(255,255,255,0.92) !important;
      font-weight: 500;
      font-size: 14px;
      padding: 0.5rem 0.75rem;
    }
    .bp-navbar .nav-link:hover,
    .bp-navbar .nav-link:focus { color: #ffffff !important; }
    .bp-pill-btn {
      border: 1px solid rgba(255,255,255,0.35);
      background: rgba(255,255,255,0.1);
      color: #ffffff !important;
      border-radius: 6px;
      font-size: 13px;
      font-weight: 500;
    }
    .bp-pill-btn:hover { background: rgba(255,255,255,0.2); color: #ffffff !important; }
    .bp-cart-pill,
    .bp-util-pill {
      background: rgba(24, 88, 168, 0.08);
      color: var(--bb-primary) !important;
      border: 1px solid rgba(24, 88, 168, 0.22);
      border-radius: 999px;
      padding: 0.2rem 0.65rem;
      font-weight: 500;
      font-size: 12px;
      white-space: nowrap;
    }
    .bp-util-pill {
      background: var(--bb-surface);
      color: var(--bb-text) !important;
      border-color: var(--bb-border);
    }
    .bp-util-pill:hover {
      border-color: var(--bb-primary);
      color: var(--bb-primary) !important;
    }
    [data-bs-theme="dark"] .bp-cart-pill {
      background: rgba(59, 130, 246, 0.18);
      color: #93c5fd !important;
      border-color: rgba(59, 130, 246, 0.35);
    }
    @media (max-width: 575.98px) {
      .bp-cart-pill,
      .bp-util-pill {
        padding: 0.18rem 0.5rem;
        font-size: 11.5px;
      }
    }
    .bp-promo-banner {
      background: #0f172a;
      border: 1px solid #1e293b;
      border-radius: 12px;
      color: #f8fafc;
    }
    .bp-footer {
      background: var(--bb-surface);
      border-top: 1px solid var(--bb-border);
      color: var(--bb-text-muted);
    }
    .bp-footer-title {
      font-size: 12.5px;
      font-weight: 600;
      letter-spacing: 0.04em;
      text-transform: uppercase;
      color: var(--bb-text);
      margin-bottom: 0.75rem;
    }
    .bp-footer-link {
      display: flex;
      align-items: center;
      gap: 0.45rem;
      color: var(--bb-text-muted);
      text-decoration: none;
      font-size: 13.5px;
      padding: 0.22rem 0;
    }
    .bp-footer-link:hover { color: var(--bb-primary); }
    .bp-gw-chip {
      display: inline-flex;
      align-items: center;
      padding: 0.2rem 0.55rem;
      border-radius: 5px;
      border: 1px solid var(--bb-border);
      background: var(--bb-surface-muted);
      color: var(--bb-text);
      font-size: 11px;
      font-weight: 500;
    }
    .bp-theme-switch {
      position: relative;
      display: inline-flex;
      align-items: center;
      justify-content: space-between;
      width: 44px;
      height: 22px;
      padding: 0 5px;
      border-radius: 999px;
      border: 1px solid var(--bb-border);
      background: #e2e8f0;
      cursor: pointer;
      transition: background-color .2s ease, border-color .2s ease;
    }
    .bp-switch-sun,
    .bp-switch-moon {
      font-size: 10px;
      line-height: 1;
      z-index: 1;
      transition: opacity .2s ease;
    }
    .bp-switch-sun { color: #dbeafe; opacity: 0; }
    .bp-switch-moon { color: #475569; opacity: 1; }
    .bp-theme-switch-knob {
      position: absolute;
      top: 2px;
      left: 2px;
      width: 16px;
      height: 16px;
      border-radius: 50%;
      background: #ffffff;
      box-shadow: 0 1px 2px rgba(15, 23, 42, 0.2);
      z-index: 2;
      transition: transform .2s ease;
    }
    [data-bs-theme="dark"] .bp-theme-switch {
      background: #2563eb;
      border-color: #3b82f6;
    }
    [data-bs-theme="dark"] .bp-switch-sun { opacity: 1; }
    [data-bs-theme="dark"] .bp-switch-moon { opacity: 0; }
    [data-bs-theme="dark"] .bp-theme-switch-knob {
      transform: translateX(22px);
      background: #ffffff;
    }
    .bp-footer-logo-wrap {
      display: inline-block;
      background: #0f2c59;
      padding: 0.3rem 0.6rem;
      border-radius: 6px;
    }
    [data-bs-theme="dark"] .bp-footer-logo-wrap {
      background: transparent;
      padding: 0;
    }
  </style>
</head>
<body class="d-flex flex-column min-vh-100">
  <?php if ($annEnabled && $annText !== ''): ?>
    <div class="bg-primary text-white text-center py-1 px-3 small">
      <?php if ($annUrl !== ''): ?>
        <a href="<?= e(resolve_menu_url($annUrl, (bool) $clientUser)) ?>" class="text-white text-decoration-none fw-medium"><?= e($annText) ?> &rarr;</a>
      <?php else: ?>
        <span><?= e($annText) ?></span>
      <?php endif; ?>
    </div>
  <?php endif; ?>

  <!-- Top Utility Bar -->
  <div class="bp-utilbar py-2">
    <div class="container d-flex justify-content-center justify-content-md-between align-items-center gap-2">
      <div class="d-none d-md-flex align-items-center gap-3">
        <?php if ($supportTag !== ''): ?>
          <span><i class="bi bi-headset me-1 text-primary"></i><?= e($supportTag) ?></span>
        <?php endif; ?>
        <?php if ($supportPhone !== ''): ?>
          <a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $supportPhone)) ?>" class="fw-medium">
            <i class="bi bi-telephone me-1 text-primary"></i><?= e($supportPhone) ?>
          </a>
        <?php elseif ($sysEmail !== ''): ?>
          <a href="mailto:<?= e($sysEmail) ?>"><i class="bi bi-envelope me-1 text-primary"></i><?= e($sysEmail) ?></a>
        <?php endif; ?>
      </div>

      <div class="d-flex align-items-center justify-content-center gap-2 flex-nowrap">
        <button type="button" id="bb-theme-toggle" class="bp-theme-switch flex-shrink-0" title="Toggle Light / Dark Mode" aria-label="Toggle Light / Dark Mode">
          <i class="bi bi-sun-fill bp-switch-sun"></i>
          <i class="bi bi-moon-fill bp-switch-moon"></i>
          <span class="bp-theme-switch-knob"></span>
          <span id="bb-theme-icon" class="d-none">🌙</span>
        </button>
        <?php if (!$clientUser): ?>
          <a href="<?= e(app_url('login')) ?>" class="bp-util-pill d-inline-flex align-items-center gap-1"><i class="bi bi-box-arrow-in-right"></i><span>Login</span></a>
          <a href="<?= e(app_url('register')) ?>" class="bp-util-pill d-inline-flex align-items-center gap-1"><i class="bi bi-person-plus"></i><span>Register</span></a>
        <?php endif; ?>
        <a href="<?= e(app_url('cart/view')) ?>" class="bp-cart-pill d-inline-flex align-items-center gap-1 position-relative">
          <i class="bi bi-bag"></i>
          <span>View Cart</span>
          <span id="bb-nav-cart-badge" class="badge rounded-pill bg-danger <?= $navCartCnt > 0 ? '' : 'd-none' ?>" style="font-size:10px;"><?= $navCartCnt ?></span>
        </a>
      </div>
    </div>
  </div>

  <!-- Main Brand Navbar -->
  <nav class="navbar navbar-expand-lg bp-navbar py-2">
    <div class="container">
      <div class="d-flex align-items-center gap-2">
        <?php if ($showSidebar): ?>
          <button type="button" id="bb-mobile-sidebar-toggle" class="btn btn-sm text-white d-lg-none border-0 p-1" aria-label="Toggle Sidebar">
            <i class="bi bi-list fs-4"></i>
          </button>
        <?php endif; ?>
        <a class="navbar-brand d-flex align-items-center me-2 me-lg-3 text-white fw-semibold" href="<?= e(app_url($clientUser ? 'client' : '')) ?>">
          <?php if ($logoDark !== '' || $logoLight !== ''): ?>
            <img src="<?= e($logoDark !== '' ? $logoDark : $logoLight) ?>" alt="<?= e($companyName ?? 'Portal') ?>" height="32" style="width:auto;display:block;max-height:34px;">
          <?php else: ?>
            <span class="fs-5"><?= e($companyName ?? 'Booston Billing') ?></span>
          <?php endif; ?>
        </a>
      </div>

      <?php
        ob_start();
        if ($clientUser):
      ?>
        <div class="dropdown">
          <button class="btn btn-sm bp-pill-btn dropdown-toggle px-3 py-1" type="button" data-bs-toggle="dropdown">
            <i class="bi bi-person-circle me-1"></i><?= e($clientUser['first_name']) ?>
          </button>
          <ul class="dropdown-menu dropdown-menu-end">
            <li><a class="dropdown-item" href="<?= e(app_url('client')) ?>">Client Dashboard</a></li>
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
        </div>
      <?php else: ?>
        <div class="dropdown">
          <button class="btn btn-sm bp-pill-btn dropdown-toggle px-3 py-1" type="button" data-bs-toggle="dropdown">
            <i class="bi bi-person-circle me-1"></i>Portal Account
          </button>
          <ul class="dropdown-menu dropdown-menu-end">
            <li><a class="dropdown-item" href="<?= e(app_url('login')) ?>">Login</a></li>
            <li><a class="dropdown-item" href="<?= e(app_url('register')) ?>">Create Account</a></li>
            <li><a class="dropdown-item" href="<?= e(app_url('password/reset')) ?>">Forgot Password</a></li>
          </ul>
        </div>
      <?php
        endif;
        $portalDropdownHtml = ob_get_clean();
      ?>

      <div class="d-flex align-items-center gap-2 order-lg-3">
        <?php if (count($allCur) > 1): ?>
          <div class="dropdown">
            <button class="btn btn-sm bp-pill-btn dropdown-toggle px-2 px-sm-3 py-1" type="button" data-bs-toggle="dropdown">
              <?= e($actCur['code']) ?><?= !empty($actCur['prefix']) ? ' (' . e($actCur['prefix']) . ')' : '' ?>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
              <?php foreach ($allCur as $curItem): ?>
                <li>
                  <a class="dropdown-item <?= (int) $curItem['id'] === (int) $actCur['id'] ? 'active' : '' ?>" href="<?= e(app_url('currency/' . urlencode($curItem['code']))) ?>">
                    <?= e($curItem['code']) ?> (<?= e(trim($curItem['prefix'] . ' ' . $curItem['suffix'])) ?>)
                  </a>
                </li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>
        <div class="d-none d-lg-block">
          <?= $portalDropdownHtml ?>
        </div>
        <button class="navbar-toggler border-0 text-white p-1" type="button" data-bs-toggle="collapse" data-bs-target="#bpMainNav" aria-label="Toggle Navigation">
          <i class="bi bi-list fs-3"></i>
        </button>
      </div>

      <div class="collapse navbar-collapse order-lg-2" id="bpMainNav">
        <ul class="navbar-nav me-auto gap-1 mt-2 mt-lg-0">
          <?php foreach (header_menu_items(true) as $navItem): ?>
            <?php if (!empty($navItem['children'])): ?>
              <li class="nav-item dropdown">
                <a class="nav-link dropdown-toggle" href="<?= e($navItem['href']) ?>" data-bs-toggle="dropdown"><?= e($navItem['label']) ?></a>
                <ul class="dropdown-menu">
                  <?php foreach ($navItem['children'] as $sub): ?>
                    <li>
                      <a class="dropdown-item" href="<?= e($sub['href']) ?>"<?= !empty($sub['new_tab']) ? ' target="_blank" rel="noopener"' : '' ?>><?= e($sub['label']) ?></a>
                    </li>
                  <?php endforeach; ?>
                </ul>
              </li>
            <?php else: ?>
              <li class="nav-item">
                <a class="nav-link" href="<?= e($navItem['href']) ?>"<?= !empty($navItem['new_tab']) ? ' target="_blank" rel="noopener"' : '' ?>><?= e($navItem['label']) ?></a>
              </li>
            <?php endif; ?>
          <?php endforeach; ?>
        </ul>

        <div class="d-lg-none mt-2">
          <?= $portalDropdownHtml ?>
        </div>
      </div>
    </div>
  </nav>

  <?php if ($showSidebar): ?>
    <div class="bb-shell flex-fill">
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

  <?php if (!$showSidebar && $promoTitle !== ''): ?>
    <section class="container pb-4 mt-2">
      <div class="bp-promo-banner p-4 d-flex flex-column flex-md-row align-items-start align-items-md-center justify-content-between gap-3">
        <div>
          <?php if ($promoBadge !== ''): ?>
            <span class="badge bg-warning text-dark fw-semibold mb-2"><?= e($promoBadge) ?></span>
          <?php endif; ?>
          <h2 class="h5 fw-semibold mb-1 text-white"><?= e($promoTitle) ?></h2>
          <?php if ($promoDesc !== ''): ?>
            <p class="mb-0 small text-white-50"><?= e($promoDesc) ?></p>
          <?php endif; ?>
        </div>
        <a href="<?= e(resolve_menu_url($promoUrl ?: '/cart', (bool) $clientUser)) ?>" class="btn btn-warning fw-semibold text-dark px-4 text-nowrap flex-shrink-0">
          <?= e($promoCta ?: 'Get Started Now') ?> &rarr;
        </a>
      </div>
    </section>
  <?php endif; ?>

  <footer class="bp-footer mt-auto pt-4 pb-3">
    <div class="container">
      <div class="row g-4 pb-4 border-bottom">
        <div class="col-md-4 col-lg-4">
          <div class="mb-2">
            <?php if ($logoLight !== '' && $logoDark !== '' && $logoLight !== $logoDark): ?>
              <img src="<?= e($logoLight) ?>" alt="<?= e($companyName ?? 'Portal') ?>" height="30" class="bb-logo-light" style="width:auto;max-height:34px;">
              <img src="<?= e($logoDark) ?>" alt="<?= e($companyName ?? 'Portal') ?>" height="30" class="bb-logo-dark" style="width:auto;max-height:34px;">
            <?php elseif ($logoLight !== '' || $logoDark !== ''): ?>
              <?php $singleLogo = $logoDark !== '' ? $logoDark : $logoLight; ?>
              <span class="bp-footer-logo-wrap"><img src="<?= e($singleLogo) ?>" alt="<?= e($companyName ?? 'Portal') ?>" height="28" style="width:auto;max-height:30px;display:block;"></span>
            <?php else: ?>
              <span class="h6 fw-semibold mb-0"><?= e($companyName ?? 'Booston Billing') ?></span>
            <?php endif; ?>
          </div>
          <p class="small mb-0" style="line-height:1.6;max-width:300px;"><?= e($footerAbout) ?></p>
        </div>

        <div class="col-6 col-md-4 col-lg-3">
          <div class="bp-footer-title">Quick Navigation</div>
          <a href="<?= e(app_url()) ?>" class="bp-footer-link"><i class="bi bi-chevron-right small"></i> Home</a>
          <a href="<?= e(app_url('announcements')) ?>" class="bp-footer-link"><i class="bi bi-chevron-right small"></i> Announcements</a>
          <a href="<?= e(app_url('kb')) ?>" class="bp-footer-link"><i class="bi bi-chevron-right small"></i> Knowledgebase</a>
          <a href="<?= e(app_url('network-issues')) ?>" class="bp-footer-link"><i class="bi bi-chevron-right small"></i> Network Status</a>
          <a href="<?= e(app_url('client')) ?>" class="bp-footer-link"><i class="bi bi-chevron-right small"></i> Client Portal</a>
        </div>

        <div class="col-6 col-md-4 col-lg-2">
          <div class="bp-footer-title">Services</div>
          <a href="<?= e(app_url('cart')) ?>" class="bp-footer-link"><i class="bi bi-hdd-stack small"></i> Hosting Store</a>
          <a href="<?= e(app_url('cart/domains')) ?>" class="bp-footer-link"><i class="bi bi-globe small"></i> Domain Search</a>
          <a href="<?= e(app_url('cart/domains?mode=transfer')) ?>" class="bp-footer-link"><i class="bi bi-arrow-left-right small"></i> Transfer Domain</a>
          <a href="<?= e(app_url('cart/view')) ?>" class="bp-footer-link"><i class="bi bi-cart3 small"></i> View Cart</a>
          <a href="<?= e(app_url('client/tickets/open')) ?>" class="bp-footer-link"><i class="bi bi-life-preserver small"></i> Support Ticket</a>
        </div>

        <div class="col-md-12 col-lg-3">
          <div class="bp-footer-title">Get In Touch</div>
          <?php if ($supportPhone !== ''): ?>
            <a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $supportPhone)) ?>" class="bp-footer-link">
              <i class="bi bi-telephone text-warning"></i> <?= e($supportPhone) ?>
            </a>
          <?php endif; ?>
          <?php if ($sysEmail !== ''): ?>
            <a href="mailto:<?= e($sysEmail) ?>" class="bp-footer-link">
              <i class="bi bi-envelope text-warning"></i> <?= e($sysEmail) ?>
            </a>
          <?php endif; ?>
          <?php if ($supportTag !== ''): ?>
            <div class="bp-footer-link"><i class="bi bi-clock text-warning"></i> <?= e($supportTag) ?></div>
          <?php endif; ?>
          <?php if ($partnerBadge !== ''): ?>
            <div class="mt-2">
              <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle fw-medium px-2 py-1">
                <i class="bi bi-check-circle-fill me-1"></i><?= e($partnerBadge) ?>
              </span>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <div class="pt-3 d-flex flex-wrap justify-content-between align-items-center gap-2 small">
        <span>Copyright &copy; <?= date('Y') ?> <?= e($companyName ?? 'Booston Billing') ?>. All Rights Reserved.</span>
        <div class="d-flex flex-wrap align-items-center gap-2">
          <?= render_social_links() ?>
          <?php foreach ($activeGateways as $ag): ?>
            <span class="bp-gw-chip"><?= e((string) ($ag['name'] ?: ucfirst((string) $ag['gateway']))) ?></span>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </footer>

  <?= render_ga_snippet() ?>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
