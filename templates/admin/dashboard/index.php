<?php
ob_start();
$cs = $cronStats ?? [];
$hScore = (int) ($healthScore ?? 85);
?>
<div class="d-flex align-items-center justify-content-between mb-3">
  <h1 class="h5 fw-semibold mb-0">Dashboard</h1>
  <a href="<?= e(admin_url('setup')) ?>" class="btn btn-sm btn-outline-secondary">
    <i class="bi bi-sliders me-1"></i> Settings
  </a>
</div>

<!-- 4 WHMCS Colorful Stat Banners -->
<div class="row g-3 mb-3">
  <div class="col-12 col-sm-6 col-xl-3">
    <a href="<?= e(admin_url('orders?status=Pending')) ?>" class="card text-white text-decoration-none border-0 shadow-sm h-100" style="background:linear-gradient(135deg,#4caf50,#43a047);">
      <div class="card-body d-flex align-items-center justify-content-between py-3">
        <i class="bi bi-cart3 fs-1 opacity-75"></i>
        <div class="text-end">
          <div class="fs-2 fw-bold lh-1"><?= (int) ($stats['pending_orders'] ?? 0) ?></div>
          <div class="small opacity-90 mt-1">Pending Orders</div>
        </div>
      </div>
    </a>
  </div>
  <div class="col-12 col-sm-6 col-xl-3">
    <a href="<?= e(admin_url('support/tickets')) ?>" class="card text-white text-decoration-none border-0 shadow-sm h-100" style="background:linear-gradient(135deg,#ec407a,#d81b60);">
      <div class="card-body d-flex align-items-center justify-content-between py-3">
        <i class="bi bi-chat-dots-fill fs-1 opacity-75"></i>
        <div class="text-end">
          <div class="fs-2 fw-bold lh-1"><?= (int) ($stats['tickets_waiting'] ?? 0) ?></div>
          <div class="small opacity-90 mt-1">Tickets Waiting</div>
        </div>
      </div>
    </a>
  </div>
  <div class="col-12 col-sm-6 col-xl-3">
    <a href="<?= e(admin_url('cancellations')) ?>" class="card text-white text-decoration-none border-0 shadow-sm h-100" style="background:linear-gradient(135deg,#f59e0b,#d97706);">
      <div class="card-body d-flex align-items-center justify-content-between py-3">
        <i class="bi bi-slash-circle fs-1 opacity-75"></i>
        <div class="text-end">
          <div class="fs-2 fw-bold lh-1"><?= (int) ($stats['pending_cancels'] ?? 0) ?></div>
          <div class="small opacity-90 mt-1">Pending Cancellations</div>
        </div>
      </div>
    </a>
  </div>
  <div class="col-12 col-sm-6 col-xl-3">
    <a href="<?= e(admin_url('utilities/module-queue')) ?>" class="card text-white text-decoration-none border-0 shadow-sm h-100" style="background:linear-gradient(135deg,#26a69a,#00897b);">
      <div class="card-body d-flex align-items-center justify-content-between py-3">
        <i class="bi bi-exclamation-triangle-fill fs-1 opacity-75"></i>
        <div class="text-end">
          <div class="fs-2 fw-bold lh-1"><?= (int) ($stats['pending_module'] ?? 0) ?></div>
          <div class="small opacity-90 mt-1">Pending Module Actions</div>
        </div>
      </div>
    </a>
  </div>
</div>

<!-- Row 1: System Overview Chart (8 cols) + Automation Overview (4 cols) -->
<div class="row g-3 mb-3">
  <div class="col-lg-8">
    <div class="card h-100">
      <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2 py-2">
        <h3 class="card-title mb-0">System Overview</h3>
        <div class="btn-group btn-group-sm" role="group" id="bb-chart-range">
          <button type="button" class="btn btn-primary" data-range="today">Today</button>
          <button type="button" class="btn btn-outline-secondary" data-range="30d">Last 30 Days</button>
          <button type="button" class="btn btn-outline-secondary" data-range="1y">Last 1 Year</button>
        </div>
      </div>
      <div class="card-body">
        <div style="height:260px;position:relative;">
          <canvas id="bbSystemChart"></canvas>
        </div>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between align-items-center py-2">
        <h3 class="card-title mb-0">Automation Overview</h3>
        <a href="<?= e(admin_url('utilities/automation')) ?>" class="small text-decoration-none">Configure</a>
      </div>
      <div class="card-body">
        <div class="row g-3 text-center">
          <div class="col-6">
            <div class="border-bottom border-2 border-info pb-1 mb-1"></div>
            <div class="small text-secondary">Invoices Created</div>
            <div class="fs-4 fw-semibold text-info"><?= (int) ($cs['invoices_generated'] ?? 0) ?></div>
          </div>
          <div class="col-6">
            <div class="border-bottom border-2 border-success pb-1 mb-1"></div>
            <div class="small text-secondary">Domains Synced</div>
            <div class="fs-4 fw-semibold text-success"><?= (int) ($cs['domains_synced'] ?? 0) ?></div>
          </div>
          <div class="col-6">
            <div class="border-bottom border-2 border-warning pb-1 mb-1"></div>
            <div class="small text-secondary">Overdue Suspensions</div>
            <div class="fs-4 fw-semibold text-warning"><?= (int) ($cs['services_suspended'] ?? 0) ?></div>
          </div>
          <div class="col-6">
            <div class="border-bottom border-2 border-primary pb-1 mb-1"></div>
            <div class="small text-secondary">Inactive Tickets Closed</div>
            <div class="fs-4 fw-semibold text-primary"><?= (int) ($cs['tickets_closed'] ?? 0) ?></div>
          </div>
          <div class="col-6">
            <div class="border-bottom border-2 border-secondary pb-1 mb-1"></div>
            <div class="small text-secondary">Overdue Reminders</div>
            <div class="fs-4 fw-semibold"><?= (int) ($cs['invoices_overdue'] ?? 0) ?></div>
          </div>
          <div class="col-6">
            <div class="border-bottom border-2 border-danger pb-1 mb-1"></div>
            <div class="small text-secondary">Emails Sent</div>
            <div class="fs-4 fw-semibold text-danger"><?= (int) ($cs['emails_sent'] ?? 0) ?></div>
          </div>
        </div>
        <div class="text-center small text-secondary mt-3 pt-2 border-top">
          <i class="bi bi-check-circle-fill text-success me-1"></i>
          Last Automation Run: <strong><?= e($cronLastRun !== '' ? $cronLastRun : 'Never') ?></strong>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Row 2: Client Activity + Billing + Support / Health / Activity / To-Do / Servers -->
<div class="row g-3">
  <!-- Client Activity -->
  <div class="col-12 col-md-6 col-xl-4">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between align-items-center py-2">
        <h3 class="card-title mb-0">Client Activity</h3>
        <a href="<?= e(admin_url('clients')) ?>" class="small text-decoration-none">View All</a>
      </div>
      <div class="card-body">
        <div class="d-flex justify-content-around text-center pb-2 mb-2 border-bottom">
          <div>
            <div class="fs-5 fw-bold text-primary"><?= (int) ($stats['active_clients'] ?? 0) ?></div>
            <div class="small text-secondary">Active Clients</div>
          </div>
          <div>
            <div class="fs-5 fw-bold text-success"><?= (int) ($stats['active_services'] ?? 0) ?></div>
            <div class="small text-secondary">Active Services</div>
          </div>
        </div>
        <div class="small">
          <?php foreach (($recentClients ?? []) as $rc): ?>
            <div class="d-flex justify-content-between align-items-center py-1 border-bottom">
              <div>
                <a href="<?= e(admin_url('clients/' . (int) $rc['id'])) ?>" class="fw-medium text-decoration-none"><?= e(trim($rc['first_name'] . ' ' . $rc['last_name']) ?: $rc['email']) ?></a>
                <div class="text-secondary" style="font-size:11px;"><?= e($rc['last_login_ip'] ?: $rc['email']) ?></div>
              </div>
              <span class="text-secondary" style="font-size:11px;"><?= e(substr((string) $rc['created_at'], 0, 10)) ?></span>
            </div>
          <?php endforeach; ?>
          <?php if (empty($recentClients)): ?><div class="text-secondary text-center py-2">No active clients yet.</div><?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <!-- Billing Summary -->
  <div class="col-12 col-md-6 col-xl-4">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between align-items-center py-2">
        <h3 class="card-title mb-0">Billing</h3>
        <a href="<?= e(admin_url('billing/transactions')) ?>" class="small text-decoration-none">Transactions</a>
      </div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-6">
            <div class="fs-5 fw-bold text-success text-nowrap"><?= e(format_currency($stats['income_today'] ?? 0)) ?></div>
            <div class="small text-secondary">Today</div>
          </div>
          <div class="col-6">
            <div class="fs-5 fw-bold text-warning text-nowrap"><?= e(format_currency($stats['income_month'] ?? 0)) ?></div>
            <div class="small text-secondary">This Month</div>
          </div>
          <div class="col-6">
            <div class="fs-5 fw-bold text-danger text-nowrap"><?= e(format_currency($stats['income_year'] ?? 0)) ?></div>
            <div class="small text-secondary">This Year</div>
          </div>
          <div class="col-6">
            <div class="fs-5 fw-bold text-nowrap"><?= e(format_currency($stats['income_all'] ?? 0)) ?></div>
            <div class="small text-secondary">All Time</div>
          </div>
        </div>
        <hr class="my-3">
        <div class="d-flex justify-content-between small">
          <span class="text-secondary">Unpaid Invoices: <strong><?= (int) ($stats['unpaid_invoices'] ?? 0) ?></strong></span>
          <span class="text-danger">Overdue: <strong><?= (int) ($stats['overdue_invoices'] ?? 0) ?></strong></span>
        </div>
      </div>
    </div>
  </div>

  <!-- Support & System Health -->
  <div class="col-12 col-md-6 col-xl-4">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between align-items-center py-2">
        <h3 class="card-title mb-0">Support &amp; System Health</h3>
        <a href="<?= e(admin_url('setup/health')) ?>" class="small text-decoration-none">View Issues &rarr;</a>
      </div>
      <div class="card-body">
        <div class="d-flex justify-content-around text-center pb-2 mb-3 border-bottom">
          <div>
            <div class="fs-5 fw-bold text-primary"><?= (int) ($stats['tickets_waiting'] ?? 0) ?></div>
            <div class="small text-secondary">Awaiting Reply</div>
          </div>
          <div>
            <div class="fs-5 fw-bold"><?= count($onlineStaff ?? []) ?></div>
            <div class="small text-secondary">Staff Accounts</div>
          </div>
        </div>
        <div class="d-flex justify-content-between small mb-1">
          <span class="fw-semibold">Overall Health Rating</span>
          <span class="text-success fw-semibold"><?= $hScore >= 85 ? 'Good' : 'Fair' ?> (<?= $hScore ?>%)</span>
        </div>
        <div class="progress mb-3" style="height:10px;">
          <div class="progress-bar bg-success" style="width:<?= $hScore ?>%;"></div>
        </div>
        <div class="d-flex gap-2">
          <a href="<?= e(admin_url('support/tickets')) ?>" class="btn btn-outline-primary btn-sm flex-fill">View All Tickets</a>
          <a href="<?= e(admin_url('support/tickets/open')) ?>" class="btn btn-outline-secondary btn-sm flex-fill">Open New Ticket</a>
        </div>
      </div>
    </div>
  </div>

  <!-- Activity Log -->
  <div class="col-12 col-md-6 col-xl-4">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between align-items-center py-2">
        <h3 class="card-title mb-0">Activity</h3>
        <a href="<?= e(admin_url('utilities/activity-log')) ?>" class="small text-decoration-none">View Log</a>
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
  <div class="col-12 col-md-6 col-xl-4">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between align-items-center py-2">
        <h3 class="card-title mb-0">To-Do List</h3>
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

  <!-- Network / Server Status -->
  <div class="col-12 col-md-6 col-xl-4">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between align-items-center py-2">
        <h3 class="card-title mb-0">Network Status</h3>
        <a href="<?= e(admin_url('setup/servers')) ?>" class="small text-decoration-none">Servers</a>
      </div>
      <div class="card-body p-0">
        <ul class="list-group list-group-flush small">
          <?php if (empty($servers)): ?>
            <li class="list-group-item text-secondary">No servers configured yet.</li>
          <?php else: ?>
            <?php foreach ($servers as $srv): ?>
              <li class="list-group-item d-flex justify-content-between align-items-center">
                <div>
                  <div class="fw-medium"><?= e($srv['name']) ?></div>
                  <div class="text-secondary" style="font-size:11px;"><?= e($srv['hostname']) ?> (<?= e($srv['module']) ?>)</div>
                </div>
                <span class="badge <?= empty($srv['disabled']) ? 'bg-success-lt' : 'bg-secondary-subtle text-secondary' ?>"><?= empty($srv['disabled']) ? 'Online' : 'Disabled' ?></span>
              </li>
            <?php endforeach; ?>
          <?php endif; ?>
        </ul>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
(function(){
  const datasets = <?= json_encode($chartData ?? [], JSON_UNESCAPED_UNICODE) ?>;
  const ctx = document.getElementById('bbSystemChart');
  if (!ctx || !window.Chart) return;

  let chart;
  function render(range) {
    const d = datasets[range] || datasets.today || { labels: [], orders: [], active: [], income: [] };
    if (chart) chart.destroy();
    chart = new Chart(ctx, {
      type: 'line',
      data: {
        labels: d.labels,
        datasets: [
          {
            label: 'New Orders',
            data: d.orders,
            borderColor: '#94a3b8',
            backgroundColor: 'rgba(148,163,184,0.18)',
            fill: true,
            tension: 0.35,
            yAxisID: 'yOrders'
          },
          {
            label: 'Activated Orders',
            data: d.active,
            borderColor: '#3b82f6',
            backgroundColor: 'rgba(59,130,246,0.18)',
            fill: true,
            tension: 0.35,
            yAxisID: 'yOrders'
          },
          {
            label: 'Income',
            data: d.income,
            borderColor: '#22c55e',
            backgroundColor: 'rgba(34,197,94,0.22)',
            fill: true,
            tension: 0.35,
            yAxisID: 'yIncome'
          }
        ]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        plugins: { legend: { position: 'top' } },
        scales: {
          yOrders: { type: 'linear', position: 'left', beginAtZero: true, title: { display: true, text: 'Orders' }, ticks: { precision: 0 } },
          yIncome: { type: 'linear', position: 'right', beginAtZero: true, grid: { drawOnChartArea: false }, title: { display: true, text: 'Income' } }
        }
      }
    });
  }

  render('today');
  document.querySelectorAll('#bb-chart-range [data-range]').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('#bb-chart-range [data-range]').forEach(b => b.className = 'btn btn-outline-secondary');
      btn.className = 'btn btn-primary';
      render(btn.dataset.range);
    });
  });
})();
</script>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
