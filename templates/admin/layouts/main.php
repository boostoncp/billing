<?php
/** @var string $pageTitle */
/** @var array $admin */
/** @var array $stats */
/** @var string $companyName */
/** @var string $version */
/** @var array $onlineStaff */
/** @var string $content */
?>
<!doctype html>
<html lang="en" data-bs-theme="light" data-default-theme="<?= e(\App\Core\Settings::get('default_theme', 'light')) ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle ?? 'Dashboard') ?> — <?= e($companyName ?? 'Booston Billing') ?></title>
  <link rel="icon" type="image/svg+xml" href="<?= e(app_url('public/assets/img/brand/icon.svg')) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="<?= e(app_url('public/assets/css/booston-admin.css')) ?>?v=<?= (int) @filemtime(base_path('public/assets/css/booston-admin.css')) ?>">
  <script src="<?= e(app_url('public/assets/js/booston-admin.js')) ?>?v=<?= (int) @filemtime(base_path('public/assets/js/booston-admin.js')) ?>"></script>
</head>
<body>
  <!-- WHMCS 1:1 Top Header Navigation -->
  <nav class="navbar navbar-expand-lg bb-topbar px-3">
    <div class="container-fluid px-0">
      <div class="d-flex align-items-center gap-2 bb-brand-slot">
        <button type="button" id="bb-mobile-sidebar-toggle" class="btn btn-sm text-white d-lg-none border-0 p-1" aria-label="Toggle Sidebar">
          <i class="bi bi-list fs-4"></i>
        </button>
        <a class="navbar-brand d-flex align-items-center justify-content-lg-center m-0" href="<?= e(admin_url()) ?>">
          <img src="<?= e(app_url('public/assets/img/brand/logo-white.svg')) ?>?v=<?= (int) @filemtime(base_path('public/assets/img/brand/logo-white.svg')) ?>" alt="Boost On Billing" height="40" style="height:40px;width:auto;display:block;">
        </a>
      </div>

      <button class="navbar-toggler border-0 text-white" type="button" data-bs-toggle="collapse" data-bs-target="#bbTopNav" aria-label="Toggle Navigation">
        <i class="bi bi-three-dots-vertical"></i>
      </button>

      <div class="collapse navbar-collapse" id="bbTopNav">
        <!-- Left WHMCS Primary Menus -->
        <ul class="navbar-nav me-auto align-items-lg-center gap-1">
          <!-- + Add New -->
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown" title="Add New">
              <i class="bi bi-plus-lg"></i>
            </a>
            <ul class="dropdown-menu">
              <li><a class="dropdown-item" href="<?= e(admin_url('clients/add')) ?>">New Client</a></li>
              <li><a class="dropdown-item" href="<?= e(admin_url('orders/add')) ?>">New Order</a></li>
              <li><a class="dropdown-item" href="<?= e(admin_url('billing/invoices/new')) ?>">New Invoice</a></li>
              <li><a class="dropdown-item" href="<?= e(admin_url('billing/quotes/new')) ?>">New Quote</a></li>
              <li><a class="dropdown-item" href="<?= e(admin_url('support/tickets/open')) ?>">New Ticket</a></li>
              <!-- Help -->
          <li class="nav-item">
            <a class="nav-link" href="<?= e(admin_url('setup/health')) ?>" title="System Health &amp; Help"><i class="bi bi-question-circle"></i></a>
          </li>
        </ul>
          </li>

          <!-- Clients -->
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">Clients</a>
            <ul class="dropdown-menu">
              <li><a class="dropdown-item" href="<?= e(admin_url('clients')) ?>">View/Search Clients</a></li>
              <li><a class="dropdown-item" href="<?= e(admin_url('users')) ?>">Manage Users</a></li>
              <li><a class="dropdown-item" href="<?= e(admin_url('clients/add')) ?>">Add New Client</a></li>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item" href="<?= e(admin_url('services')) ?>">Products/Services</a></li>
              <li><a class="dropdown-item" href="<?= e(admin_url('addons/services')) ?>">Service Addons</a></li>
              <li><a class="dropdown-item" href="<?= e(admin_url('domains')) ?>">Domain Registrations</a></li>
              <li><a class="dropdown-item" href="<?= e(admin_url('cancellations')) ?>">Cancellation Requests</a></li>
              <li><a class="dropdown-item" href="<?= e(admin_url('affiliates')) ?>">Manage Affiliates</a></li>
              <!-- Help -->
          <li class="nav-item">
            <a class="nav-link" href="<?= e(admin_url('setup/health')) ?>" title="System Health &amp; Help"><i class="bi bi-question-circle"></i></a>
          </li>
        </ul>
          </li>

          <!-- Orders -->
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">Orders</a>
            <ul class="dropdown-menu">
              <li><a class="dropdown-item" href="<?= e(admin_url('orders')) ?>">List All Orders</a></li>
              <li><a class="dropdown-item ps-4" href="<?= e(admin_url('orders?status=Pending')) ?>">- Pending Orders</a></li>
              <li><a class="dropdown-item ps-4" href="<?= e(admin_url('orders?status=Active')) ?>">- Active Orders</a></li>
              <li><a class="dropdown-item ps-4" href="<?= e(admin_url('orders?status=Fraud')) ?>">- Fraud Orders</a></li>
              <li><a class="dropdown-item ps-4" href="<?= e(admin_url('orders?status=Cancelled')) ?>">- Cancelled Orders</a></li>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item" href="<?= e(admin_url('orders/add')) ?>">Add New Order</a></li>
              <!-- Help -->
          <li class="nav-item">
            <a class="nav-link" href="<?= e(admin_url('setup/health')) ?>" title="System Health &amp; Help"><i class="bi bi-question-circle"></i></a>
          </li>
        </ul>
          </li>

          <!-- Billing -->
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">Billing</a>
            <ul class="dropdown-menu">
              <li><a class="dropdown-item" href="<?= e(admin_url('billing/transactions')) ?>">Transactions List</a></li>
              <li><a class="dropdown-item" href="<?= e(admin_url('billing/invoices')) ?>">Invoices</a></li>
              <li><a class="dropdown-item" href="<?= e(admin_url('billing/billable-items')) ?>">Billable Items</a></li>
              <li><a class="dropdown-item" href="<?= e(admin_url('billing/quotes')) ?>">Quotes</a></li>
              <li><a class="dropdown-item" href="<?= e(admin_url('billing/disputes')) ?>">Disputes</a></li>
              <li><a class="dropdown-item" href="<?= e(admin_url('billing/gateway-log')) ?>">Gateway Log</a></li>
              <!-- Help -->
          <li class="nav-item">
            <a class="nav-link" href="<?= e(admin_url('setup/health')) ?>" title="System Health &amp; Help"><i class="bi bi-question-circle"></i></a>
          </li>
        </ul>
          </li>

          <!-- Support -->
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">Support</a>
            <ul class="dropdown-menu">
              <li><a class="dropdown-item" href="<?= e(admin_url('support')) ?>">Support Overview</a></li>
              <li><a class="dropdown-item" href="<?= e(admin_url('support/tickets')) ?>">Support Tickets</a></li>
              <li><a class="dropdown-item" href="<?= e(admin_url('support/tickets/open')) ?>">Open New Ticket</a></li>
              <li><a class="dropdown-item" href="<?= e(admin_url('support/predefined-replies')) ?>">Predefined Replies</a></li>
              <li><a class="dropdown-item" href="<?= e(admin_url('support/announcements')) ?>">Announcements</a></li>
              <li><a class="dropdown-item" href="<?= e(admin_url('support/downloads')) ?>">Downloads</a></li>
              <li><a class="dropdown-item" href="<?= e(admin_url('support/kb')) ?>">Knowledgebase</a></li>
              <li><a class="dropdown-item" href="<?= e(admin_url('support/network-issues')) ?>">Network Issues</a></li>
              <!-- Help -->
          <li class="nav-item">
            <a class="nav-link" href="<?= e(admin_url('setup/health')) ?>" title="System Health &amp; Help"><i class="bi bi-question-circle"></i></a>
          </li>
        </ul>
          </li>

          <!-- Reports -->
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">Reports</a>
            <ul class="dropdown-menu">
              <li><a class="dropdown-item" href="<?= e(admin_url('reports')) ?>">Reports</a></li>
              <li><a class="dropdown-item" href="<?= e(admin_url('reports?report=daily_performance')) ?>">Daily Performance</a></li>
              <li><a class="dropdown-item" href="<?= e(admin_url('reports?report=income_forecast')) ?>">Income Forecast</a></li>
              <li><a class="dropdown-item" href="<?= e(admin_url('reports?report=annual_income_report')) ?>">Annual Income Report</a></li>
              <li><a class="dropdown-item" href="<?= e(admin_url('reports?report=new_customers')) ?>">New Customers</a></li>
              <li><a class="dropdown-item" href="<?= e(admin_url('reports?report=pdf_batch')) ?>">Batch Invoice PDF Export</a></li>
              <!-- Help -->
          <li class="nav-item">
            <a class="nav-link" href="<?= e(admin_url('setup/health')) ?>" title="System Health &amp; Help"><i class="bi bi-question-circle"></i></a>
          </li>
        </ul>
          </li>

          <!-- Utilities -->
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">Utilities</a>
            <ul class="dropdown-menu">
              <li><a class="dropdown-item" href="<?= e(admin_url('utilities/automation')) ?>">Automation Status</a></li>
              <li><a class="dropdown-item" href="<?= e(admin_url('utilities/module-queue')) ?>">Module Queue</a></li>
              <li><a class="dropdown-item" href="<?= e(admin_url('utilities/tld-sync')) ?>">Registrar TLD Sync</a></li>
              <li><a class="dropdown-item" href="<?= e(admin_url('utilities/email-campaigns')) ?>">Email Campaigns</a></li>
              <li><a class="dropdown-item" href="<?= e(admin_url('utilities/calendar')) ?>">Calendar</a></li>
              <li><a class="dropdown-item" href="<?= e(admin_url('utilities/todolist')) ?>">To-Do List</a></li>
              <li><a class="dropdown-item" href="<?= e(admin_url('utilities/whois')) ?>">WHOIS Lookup</a></li>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item" href="<?= e(admin_url('utilities/database')) ?>">Database Status</a></li>
              <li><a class="dropdown-item" href="<?= e(admin_url('utilities/update')) ?>">Update Booston Billing</a></li>
              <li><a class="dropdown-item" href="<?= e(admin_url('utilities/cleanup')) ?>">System Cleanup</a></li>
              <li><a class="dropdown-item" href="<?= e(admin_url('utilities/phpinfo')) ?>">PHP Info</a></li>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item" href="<?= e(admin_url('utilities/whmcs-migrator')) ?>">1-Click WHMCS Migrator</a></li>
              <!-- Help -->
          <li class="nav-item">
            <a class="nav-link" href="<?= e(admin_url('setup/health')) ?>" title="System Health &amp; Help"><i class="bi bi-question-circle"></i></a>
          </li>
        </ul>
          </li>

          <!-- Addons -->
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">Addons</a>
            <ul class="dropdown-menu">
              <li><a class="dropdown-item" href="<?= e(admin_url('addons')) ?>">Manage Addons</a></li>
              <li><a class="dropdown-item" href="<?= e(admin_url('setup/addons')) ?>">Addon Modules</a></li>
              <!-- Help -->
          <li class="nav-item">
            <a class="nav-link" href="<?= e(admin_url('setup/health')) ?>" title="System Health &amp; Help"><i class="bi bi-question-circle"></i></a>
          </li>
        </ul>
          </li>
          <!-- Help -->
          <li class="nav-item">
            <a class="nav-link" href="<?= e(admin_url('setup/health')) ?>" title="System Health &amp; Help"><i class="bi bi-question-circle"></i></a>
          </li>
        </ul>

        <!-- Right WHMCS Utility Icons -->
        <ul class="navbar-nav flex-row flex-wrap align-items-center justify-content-start justify-content-lg-end gap-2 mt-2 mt-lg-0 pt-2 pt-lg-0 bb-nav-utility">
          <li class="nav-item">
            <a class="nav-link" href="<?= e(admin_url('search')) ?>" title="Quick Search"><i class="bi bi-search"></i></a>
          </li>
          <li class="nav-item">
            <button type="button" id="bb-theme-toggle" class="nav-link border-0 bg-transparent" title="Toggle Light/Dark Mode">
              <span id="bb-theme-icon">🌙</span>
            </button>
          </li>

          <!-- Notifications -->
          <li class="nav-item dropdown">
            <a class="nav-link position-relative" href="#" data-bs-toggle="dropdown" title="Notifications">
              <i class="bi bi-bell"></i>
              <?php $notifCount = ($stats['pending_orders'] ?? 0) + ($stats['overdue_invoices'] ?? 0) + ($stats['tickets_waiting'] ?? 0); ?>
              <?php if ($notifCount > 0): ?>
                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size:10px;"><?= (int) $notifCount ?></span>
              <?php endif; ?>
            </a>
            <ul class="dropdown-menu dropdown-menu-end">
              <li><a class="dropdown-item" href="<?= e(admin_url('orders?status=Pending')) ?>"><?= (int) ($stats['pending_orders'] ?? 0) ?> Pending Orders</a></li>
              <li><a class="dropdown-item" href="<?= e(admin_url('billing/invoices?status=Overdue')) ?>"><?= (int) ($stats['overdue_invoices'] ?? 0) ?> Overdue Invoices</a></li>
              <li><a class="dropdown-item" href="<?= e(admin_url('support/tickets')) ?>"><?= (int) ($stats['tickets_waiting'] ?? 0) ?> Ticket(s) Awaiting Reply</a></li>
              <!-- Help -->
          <li class="nav-item">
            <a class="nav-link" href="<?= e(admin_url('setup/health')) ?>" title="System Health &amp; Help"><i class="bi bi-question-circle"></i></a>
          </li>
        </ul>
          </li>

          <li class="nav-item">
            <a class="nav-link" href="<?= e(admin_url('utilities/automation')) ?>" title="Automation Status"><i class="bi bi-gear-wide-connected"></i></a>
          </li>
          <li class="nav-item">
            <a class="nav-link text-warning" href="<?= e(admin_url('utilities/update')) ?>" title="Update Booston Billing"><i class="bi bi-download"></i></a>
          </li>

          <!-- Configuration / System Settings (Wrench) -->
          <li class="nav-item dropdown">
            <a class="nav-link" href="#" data-bs-toggle="dropdown" title="Configuration"><i class="bi bi-wrench"></i></a>
            <ul class="dropdown-menu dropdown-menu-end">
              <li><a class="dropdown-item" href="<?= e(admin_url('setup')) ?>">System Settings</a></li>
              <li><a class="dropdown-item" href="<?= e(admin_url('setup/menus')) ?>">Header &amp; Menu Manager</a></li>
              <li><a class="dropdown-item" href="<?= e(admin_url('setup/apps')) ?>">Apps &amp; Integrations</a></li>
              <li><a class="dropdown-item" href="<?= e(admin_url('setup/admins')) ?>">Manage Admins</a></li>
              <li><a class="dropdown-item" href="<?= e(admin_url('setup/health')) ?>">System Health</a></li>
              <li><a class="dropdown-item" href="<?= e(admin_url('utilities/activity-log')) ?>">System Logs</a></li>
              <!-- Help -->
          <li class="nav-item">
            <a class="nav-link" href="<?= e(admin_url('setup/health')) ?>" title="System Health &amp; Help"><i class="bi bi-question-circle"></i></a>
          </li>
        </ul>
          </li>

          <!-- Account -->
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown" title="Account">
              <i class="bi bi-person-circle me-1"></i><?= e($admin['username'] ?? 'admin') ?>
            </a>
            <ul class="dropdown-menu dropdown-menu-end">
              <li><a class="dropdown-item" href="<?= e(admin_url('my-account')) ?>">My Account</a></li>
              <li><a class="dropdown-item" href="<?= e(app_url()) ?>" target="_blank">Visit Client Area</a></li>
              <li><hr class="dropdown-divider"></li>
              <li>
                <form method="post" action="<?= e(admin_url('logout')) ?>" class="m-0">
                  <?= \App\Core\Csrf::field() ?>
                  <button type="submit" class="dropdown-item text-danger">Logout</button>
                </form>
              </li>
              <!-- Help -->
          <li class="nav-item">
            <a class="nav-link" href="<?= e(admin_url('setup/health')) ?>" title="System Health &amp; Help"><i class="bi bi-question-circle"></i></a>
          </li>
        </ul>
          </li>
          <!-- Help -->
          <li class="nav-item">
            <a class="nav-link" href="<?= e(admin_url('setup/health')) ?>" title="System Health &amp; Help"><i class="bi bi-question-circle"></i></a>
          </li>
        </ul>
      </div>
    </div>
  </nav>

  <!-- Shell: Left Sidebar + Main Content -->
  <div class="bb-shell">
    <?php $currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: ''; ?>
    <?php
      $isClientsSection = str_contains($currentPath, '/admin/clients') || str_contains($currentPath, '/admin/services') || str_contains($currentPath, '/admin/domains') || str_contains($currentPath, '/admin/users') || str_contains($currentPath, '/admin/affiliates') || str_contains($currentPath, '/admin/cancellations');
      $isSupportSection = str_contains($currentPath, '/admin/support');
      $isBillingSection = str_contains($currentPath, '/admin/billing') || str_contains($currentPath, '/admin/orders');
    ?>
    <!-- WHMCS 1:1 Compact Contextual Sidebar -->
    <aside id="bb-sidebar" class="bb-sidebar">
      <?php if ($isClientsSection): ?>
        <div class="bb-sidebar-section">
          <div class="bb-sidebar-title">Clients</div>
          <a href="<?= e(admin_url('clients')) ?>" class="bb-sidebar-link"><i class="bi bi-people"></i> View/Search Clients</a>
          <a href="<?= e(admin_url('clients/add')) ?>" class="bb-sidebar-link"><i class="bi bi-person-plus"></i> Add New Client</a>
          <a href="<?= e(admin_url('users')) ?>" class="bb-sidebar-link"><i class="bi bi-person-badge"></i> Manage Users</a>
        </div>
        <div class="bb-sidebar-section">
          <div class="bb-sidebar-title">Products/Services</div>
          <a href="<?= e(admin_url('services')) ?>" class="bb-sidebar-link"><i class="bi bi-box-seam"></i> List All Products/Services</a>
          <a href="<?= e(admin_url('domains')) ?>" class="bb-sidebar-link"><i class="bi bi-globe"></i> Domain Registrations</a>
          <a href="<?= e(admin_url('cancellations')) ?>" class="bb-sidebar-link"><i class="bi bi-x-circle"></i> Cancellation Requests</a>
          <a href="<?= e(admin_url('affiliates')) ?>" class="bb-sidebar-link"><i class="bi bi-share"></i> Manage Affiliates</a>
        </div>
      <?php elseif ($isSupportSection): ?>
        <div class="bb-sidebar-section">
          <div class="bb-sidebar-title">Support</div>
          <a href="<?= e(admin_url('support')) ?>" class="bb-sidebar-link"><i class="bi bi-speedometer2"></i> Support Overview</a>
          <a href="<?= e(admin_url('support/tickets')) ?>" class="bb-sidebar-link"><i class="bi bi-chat-left-text"></i> All Support Tickets</a>
          <a href="<?= e(admin_url('support/tickets?status=Open')) ?>" class="bb-sidebar-link ps-3">- Open Tickets</a>
          <a href="<?= e(admin_url('support/tickets?status=Customer-Reply')) ?>" class="bb-sidebar-link ps-3">- Customer-Reply</a>
          <a href="<?= e(admin_url('support/tickets/open')) ?>" class="bb-sidebar-link"><i class="bi bi-plus-circle"></i> Open New Ticket</a>
        </div>
        <div class="bb-sidebar-section">
          <div class="bb-sidebar-title">Knowledge &amp; Status</div>
          <a href="<?= e(admin_url('support/predefined-replies')) ?>" class="bb-sidebar-link"><i class="bi bi-chat-quote"></i> Predefined Replies</a>
          <a href="<?= e(admin_url('support/kb')) ?>" class="bb-sidebar-link"><i class="bi bi-book"></i> Knowledgebase</a>
          <a href="<?= e(admin_url('support/downloads')) ?>" class="bb-sidebar-link"><i class="bi bi-download"></i> Downloads</a>
          <a href="<?= e(admin_url('support/announcements')) ?>" class="bb-sidebar-link"><i class="bi bi-megaphone"></i> Announcements</a>
          <a href="<?= e(admin_url('support/network-issues')) ?>" class="bb-sidebar-link"><i class="bi bi-wifi"></i> Network Issues</a>
        </div>
      <?php elseif ($isBillingSection): ?>
        <div class="bb-sidebar-section">
          <div class="bb-sidebar-title">Orders</div>
          <a href="<?= e(admin_url('orders')) ?>" class="bb-sidebar-link"><i class="bi bi-cart"></i> List All Orders</a>
          <a href="<?= e(admin_url('orders?status=Pending')) ?>" class="bb-sidebar-link ps-3">- Pending Orders</a>
          <a href="<?= e(admin_url('orders?status=Active')) ?>" class="bb-sidebar-link ps-3">- Active Orders</a>
          <a href="<?= e(admin_url('orders/add')) ?>" class="bb-sidebar-link"><i class="bi bi-cart-plus"></i> Add New Order</a>
        </div>
        <div class="bb-sidebar-section">
          <div class="bb-sidebar-title">Billing</div>
          <a href="<?= e(admin_url('billing/invoices')) ?>" class="bb-sidebar-link"><i class="bi bi-receipt"></i> Invoices</a>
          <a href="<?= e(admin_url('billing/transactions')) ?>" class="bb-sidebar-link"><i class="bi bi-credit-card"></i> Transactions List</a>
          <a href="<?= e(admin_url('billing/billable-items')) ?>" class="bb-sidebar-link"><i class="bi bi-list-check"></i> Billable Items</a>
          <a href="<?= e(admin_url('billing/quotes')) ?>" class="bb-sidebar-link"><i class="bi bi-file-earmark-text"></i> Quotes</a>
          <a href="<?= e(admin_url('billing/gateway-log')) ?>" class="bb-sidebar-link"><i class="bi bi-journal-code"></i> Gateway Log</a>
        </div>
      <?php else: ?>
        <div class="bb-sidebar-section">
          <a href="<?= e(admin_url()) ?>" class="bb-sidebar-link active mb-2">
            <i class="bi bi-house-door"></i> Home
          </a>
          <form method="get" action="<?= e(admin_url('search')) ?>">
            <div class="input-group input-group-sm">
              <input type="text" name="q" class="form-control" placeholder="Search...">
              <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-search"></i></button>
            </div>
          </form>
        </div>

        <div class="bb-sidebar-section">
          <div class="bb-sidebar-title">Shortcuts</div>
          <a href="<?= e(admin_url('clients/add')) ?>" class="bb-sidebar-link"><i class="bi bi-person-plus"></i> Add New Client</a>
          <a href="<?= e(admin_url('orders/add')) ?>" class="bb-sidebar-link"><i class="bi bi-cart-plus"></i> Add New Order</a>
          <a href="<?= e(admin_url('billing/quotes/new')) ?>" class="bb-sidebar-link"><i class="bi bi-file-earmark-text"></i> Create New Quote</a>
          <a href="<?= e(admin_url('utilities/todolist')) ?>" class="bb-sidebar-link"><i class="bi bi-check2-square"></i> Create New To-Do</a>
          <a href="<?= e(admin_url('support/tickets/open')) ?>" class="bb-sidebar-link"><i class="bi bi-life-preserver"></i> Open New Ticket</a>
          <a href="<?= e(admin_url('utilities/whois')) ?>" class="bb-sidebar-link"><i class="bi bi-globe"></i> WHOIS Lookup</a>
        </div>

        <div class="bb-sidebar-section">
          <div class="bb-sidebar-title">System Information</div>
          <div class="small text-secondary d-flex flex-column gap-1">
            <div><span class="fw-medium text-body">Edition:</span> Booston Billing MIT</div>
            <div><span class="fw-medium text-body">Version:</span> <?= e($version ?? '1.0.0') ?></div>
            <div><span class="fw-medium text-body">Cache:</span> <?= e(strtoupper($cacheDriver ?? 'file')) ?></div>
          </div>
        </div>
      <?php endif; ?>

      <div class="bb-sidebar-section">
        <div class="bb-sidebar-title">Advanced Search</div>
        <form method="get" action="<?= e(admin_url('search')) ?>" class="d-flex flex-column gap-2">
          <select name="category" class="form-select form-select-sm">
            <option value="clients">Clients</option>
            <option value="orders">Orders</option>
            <option value="services">Services</option>
            <option value="domains">Domains</option>
            <option value="invoices">Invoices</option>
            <option value="tickets">Tickets</option>
          </select>
          <select name="field" class="form-select form-select-sm">
            <option value="name">Client Name</option>
            <option value="id">Client ID</option>
            <option value="company">Company Name</option>
            <option value="email">Email Address</option>
            <option value="phone">Phone Number</option>
          </select>
          <input type="text" name="q" class="form-control form-control-sm" placeholder="Search...">
          <button type="submit" class="btn btn-primary btn-sm">Search</button>
        </form>
      </div>

      <div class="bb-sidebar-section">
        <div class="bb-sidebar-title">Staff Online</div>
        <div class="d-flex flex-wrap gap-1">
          <?php $staffList = !empty($onlineStaff) ? $onlineStaff : [$admin]; ?>
          <?php foreach ($staffList as $staff): ?>
            <span class="badge text-bg-light border"><?= e($staff['username'] ?? 'admin') ?></span>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="d-none d-lg-block">
        <a href="#" id="bb-sidebar-collapse" class="bb-sidebar-link text-secondary">
          <i class="bi bi-chevron-double-left"></i> Minimise Sidebar
        </a>
      </div>
    </aside>

    <!-- WHMCS-style vertical Open Sidebar handle -->
    <button type="button" id="bb-sidebar-opener" class="bb-sidebar-opener" title="Open Sidebar">
      Open Sidebar
    </button>

    <!-- Main Page Content -->
    <main class="bb-main">
      <?= $content ?>
    </main>
  </div>

  <?php require base_path('templates/admin/partials/danger_guard.php'); ?>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
