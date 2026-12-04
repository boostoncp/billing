<?php
ob_start();
?>
<div class="d-flex align-items-center justify-content-between mb-3">
  <h1 class="h5 fw-semibold mb-0">Dashboard</h1>
  <a href="<?= e(admin_url('setup')) ?>" class="btn btn-sm btn-outline-secondary">
    <i class="bi bi-sliders me-1"></i> Settings
  </a>
</div>

<!-- 4 Top Status Cards (WHMCS 1:1) -->
<div class="row g-3 mb-4">
  <div class="col-12 col-sm-6 col-xl-3">
    <a href="<?= e(admin_url('orders?status=Pending')) ?>" class="bb-stat-card">
      <div>
        <div class="bb-stat-value"><?= (int) ($stats['pending_orders'] ?? 0) ?></div>
        <div class="bb-stat-label">Pending Orders</div>
      </div>
      <div class="bb-stat-icon"><i class="bi bi-cart-check"></i></div>
    </a>
  </div>
  <div class="col-12 col-sm-6 col-xl-3">
    <a href="<?= e(admin_url('support/tickets')) ?>" class="bb-stat-card">
      <div>
        <div class="bb-stat-value"><?= (int) ($stats['tickets_waiting'] ?? 0) ?></div>
        <div class="bb-stat-label">Tickets Waiting</div>
      </div>
      <div class="bb-stat-icon bb-icon-orange"><i class="bi bi-chat-left-text"></i></div>
    </a>
  </div>
  <div class="col-12 col-sm-6 col-xl-3">
    <a href="<?= e(admin_url('cancellations')) ?>" class="bb-stat-card">
      <div>
        <div class="bb-stat-value">0</div>
        <div class="bb-stat-label">Pending Cancellations</div>
      </div>
      <div class="bb-stat-icon bb-icon-red"><i class="bi bi-x-circle"></i></div>
    </a>
  </div>
  <div class="col-12 col-sm-6 col-xl-3">
    <a href="<?= e(admin_url('utilities/module-queue')) ?>" class="bb-stat-card">
      <div>
        <div class="bb-stat-value">0</div>
        <div class="bb-stat-label">Pending Module Actions</div>
      </div>
      <div class="bb-stat-icon bb-icon-green"><i class="bi bi-hdd-stack"></i></div>
    </a>
  </div>
</div>

<!-- WHMCS-Parity Dashboard Widgets Grid -->
<div class="row g-3">
  <!-- System Overview -->
  <div class="col-12 col-lg-6">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">System Overview</h3>
        <span class="badge text-bg-light border">Live</span>
      </div>
      <div class="card-body">
        <div class="row text-center g-3">
          <div class="col-6 col-sm-3">
            <div class="fs-5 fw-semibold"><?= (int) ($stats['active_clients'] ?? 0) ?></div>
            <div class="small text-secondary">Active Clients</div>
          </div>
          <div class="col-6 col-sm-3">
            <div class="fs-5 fw-semibold"><?= (int) ($stats['active_services'] ?? 0) ?></div>
            <div class="small text-secondary">Active Services</div>
          </div>
          <div class="col-6 col-sm-3">
            <div class="fs-5 fw-semibold"><?= (int) ($stats['unpaid_invoices'] ?? 0) ?></div>
            <div class="small text-secondary">Unpaid Invoices</div>
          </div>
          <div class="col-6 col-sm-3">
            <div class="fs-5 fw-semibold text-danger"><?= (int) ($stats['overdue_invoices'] ?? 0) ?></div>
            <div class="small text-secondary">Overdue</div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Billing Income -->
  <div class="col-12 col-lg-6">
    <div class="card h-100">
      <div class="card-header">
        <h3 class="card-title">Billing</h3>
      </div>
      <div class="card-body">
        <div class="row text-center g-3">
          <div class="col-12 col-sm-4">
            <div class="fs-5 fw-semibold text-success text-nowrap"><?= e(format_currency($stats['income_today'] ?? 0)) ?></div>
            <div class="small text-secondary">Today</div>
          </div>
          <div class="col-12 col-sm-4">
            <div class="fs-5 fw-semibold text-primary text-nowrap"><?= e(format_currency($stats['income_month'] ?? 0)) ?></div>
            <div class="small text-secondary">This Month</div>
          </div>
          <div class="col-12 col-sm-4">
            <div class="fs-5 fw-semibold text-nowrap"><?= e(format_currency($stats['income_year'] ?? 0)) ?></div>
            <div class="small text-secondary">This Year</div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Automation Overview -->
  <div class="col-12 col-lg-4">
    <div class="card h-100">
      <div class="card-header">
        <h3 class="card-title">Automation Overview</h3>
      </div>
      <div class="card-body small">
        <div class="d-flex justify-content-between py-1 border-bottom">
          <span class="text-secondary">Cron Last Run</span>
          <span class="fw-medium"><?= e($cronLastRun !== '' ? $cronLastRun : 'Never') ?></span>
        </div>
        <div class="d-flex justify-content-between py-1 border-bottom">
          <span class="text-secondary">Cache Driver</span>
          <span class="fw-medium text-uppercase"><?= e($cacheDriver ?? 'file') ?></span>
        </div>
        <div class="d-flex justify-content-between py-1">
          <span class="text-secondary">BoostonCP Connector</span>
          <span class="badge bg-success-lt text-success">Ready</span>
        </div>
      </div>
    </div>
  </div>

  <!-- Activity -->
  <div class="col-12 col-lg-4">
    <div class="card h-100">
      <div class="card-header">
        <h3 class="card-title">Activity</h3>
      </div>
      <div class="card-body p-0">
        <ul class="list-group list-group-flush small">
          <?php if (empty($recentActivity)): ?>
            <li class="list-group-item text-secondary">No recent activity logged.</li>
          <?php else: ?>
            <?php foreach ($recentActivity as $act): ?>
              <li class="list-group-item d-flex justify-content-between gap-2">
                <span class="text-truncate"><?= e($act['description']) ?></span>
                <span class="text-secondary flex-shrink-0"><?= e(substr((string) $act['created_at'], 0, 16)) ?></span>
              </li>
            <?php endforeach; ?>
          <?php endif; ?>
        </ul>
      </div>
    </div>
  </div>

  <!-- To-Do List -->
  <div class="col-12 col-lg-4">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">To-Do List</h3>
        <a href="<?= e(admin_url('utilities/todolist')) ?>" class="small text-decoration-none">View All</a>
      </div>
      <div class="card-body p-0">
        <ul class="list-group list-group-flush small">
          <?php if (empty($todos)): ?>
            <li class="list-group-item text-secondary">No pending to-do items.</li>
          <?php else: ?>
            <?php foreach ($todos as $todo): ?>
              <li class="list-group-item d-flex justify-content-between">
                <span><?= e($todo['title']) ?></span>
                <span class="badge text-bg-light border"><?= e($todo['status']) ?></span>
              </li>
            <?php endforeach; ?>
          <?php endif; ?>
        </ul>
      </div>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
