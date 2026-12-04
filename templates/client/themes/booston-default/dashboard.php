<?php
/** @var string $pageTitle @var array $client @var array $stats @var array $recentServices @var array $recentInvoices @var array $recentTickets @var array $announcements */
ob_start();
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
  <div>
    <h1 class="h4 fw-semibold mb-1">Welcome back, <?= e($client['first_name']) ?></h1>
    <div class="small text-secondary">Manage your hosting services, domains, invoices, and support requests.</div>
  </div>
  <div class="d-flex gap-2">
    <a href="<?= e(app_url('client/add-funds')) ?>" class="btn btn-outline-primary btn-sm"><i class="bi bi-wallet2 me-1"></i>Add Funds</a>
    <a href="<?= e(app_url('cart')) ?>" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>Order New Service</a>
  </div>
</div>

<!-- 4 Summary Tiles -->
<div class="row g-3 mb-4">
  <div class="col-6 col-xl-3">
    <a href="<?= e(app_url('client/services')) ?>" class="card text-decoration-none h-100">
      <div class="card-body d-flex justify-content-between align-items-center">
        <div>
          <div class="fs-3 fw-semibold"><?= (int) ($stats['services'] ?? 0) ?></div>
          <div class="small text-secondary">Active Services</div>
        </div>
        <div class="rounded-3 p-2 bg-primary bg-opacity-10 text-primary"><i class="bi bi-hdd-stack fs-4"></i></div>
      </div>
    </a>
  </div>
  <div class="col-6 col-xl-3">
    <a href="<?= e(app_url('client/domains')) ?>" class="card text-decoration-none h-100">
      <div class="card-body d-flex justify-content-between align-items-center">
        <div>
          <div class="fs-3 fw-semibold"><?= (int) ($stats['domains'] ?? 0) ?></div>
          <div class="small text-secondary">Active Domains</div>
        </div>
        <div class="rounded-3 p-2 bg-success bg-opacity-10 text-success"><i class="bi bi-globe fs-4"></i></div>
      </div>
    </a>
  </div>
  <div class="col-6 col-xl-3">
    <a href="<?= e(app_url('client/invoices')) ?>" class="card text-decoration-none h-100">
      <div class="card-body d-flex justify-content-between align-items-center">
        <div>
          <div class="fs-3 fw-semibold"><?= (int) ($stats['invoices'] ?? 0) ?></div>
          <div class="small text-secondary">Unpaid (<?= e(format_currency($stats['unpaid_sum'] ?? 0)) ?>)</div>
        </div>
        <div class="rounded-3 p-2 bg-danger bg-opacity-10 text-danger"><i class="bi bi-receipt fs-4"></i></div>
      </div>
    </a>
  </div>
  <div class="col-6 col-xl-3">
    <a href="<?= e(app_url('client/tickets')) ?>" class="card text-decoration-none h-100">
      <div class="card-body d-flex justify-content-between align-items-center">
        <div>
          <div class="fs-3 fw-semibold"><?= (int) ($stats['tickets'] ?? 0) ?></div>
          <div class="small text-secondary">Open Tickets</div>
        </div>
        <div class="rounded-3 p-2 bg-warning bg-opacity-10 text-warning"><i class="bi bi-chat-left-text fs-4"></i></div>
      </div>
    </a>
  </div>
</div>

<div class="row g-3">
  <!-- Active Products / Services -->
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span class="fw-semibold">Your Active Products / Services</span>
        <a href="<?= e(app_url('client/services')) ?>" class="small text-decoration-none">View All</a>
      </div>
      <div class="list-group list-group-flush">
        <?php if (empty($recentServices)): ?>
          <div class="list-group-item text-secondary small py-3">No services found. <a href="<?= e(app_url('cart')) ?>">Order your first service</a>.</div>
        <?php else: foreach ($recentServices as $s): ?>
          <a href="<?= e(app_url('client/services/' . $s['id'])) ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
            <div>
              <div class="fw-medium"><?= e($s['product_name'] ?: 'Service #' . $s['id']) ?></div>
              <div class="small text-secondary"><?= e($s['domain'] ?: ($s['server_module'] ?: 'Hosting')) ?></div>
            </div>
            <span class="badge bg-<?= $s['status'] === 'Active' ? 'success' : ($s['status'] === 'Pending' ? 'warning' : 'secondary') ?>"><?= e($s['status']) ?></span>
          </a>
        <?php endforeach; endif; ?>
      </div>
    </div>
  </div>

  <!-- Recent Invoices -->
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span class="fw-semibold">Recent Invoices</span>
        <a href="<?= e(app_url('client/invoices')) ?>" class="small text-decoration-none">View All</a>
      </div>
      <div class="list-group list-group-flush">
        <?php if (empty($recentInvoices)): ?>
          <div class="list-group-item text-secondary small py-3">No invoices yet.</div>
        <?php else: foreach ($recentInvoices as $inv): ?>
          <a href="<?= e(app_url('client/invoices/' . $inv['id'])) ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
            <div>
              <div class="fw-medium">Invoice #<?= e($inv['invoice_num'] ?: (string) $inv['id']) ?></div>
              <div class="small text-secondary">Due <?= e(substr((string) $inv['due_date'], 0, 10)) ?> &bull; <?= e(format_currency($inv['total'])) ?></div>
            </div>
            <span class="badge bg-<?= $inv['status'] === 'Paid' ? 'success' : ($inv['status'] === 'Unpaid' ? 'danger' : 'secondary') ?>"><?= e($inv['status']) ?></span>
          </a>
        <?php endforeach; endif; ?>
      </div>
    </div>
  </div>

  <!-- Recent Support Tickets -->
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span class="fw-semibold">Recent Support Tickets</span>
        <a href="<?= e(app_url('client/tickets/open')) ?>" class="small text-decoration-none">+ Open Ticket</a>
      </div>
      <div class="list-group list-group-flush">
        <?php if (empty($recentTickets)): ?>
          <div class="list-group-item text-secondary small py-3">No support tickets yet.</div>
        <?php else: foreach ($recentTickets as $t): ?>
          <a href="<?= e(app_url('client/tickets/' . $t['id'])) ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
            <div>
              <div class="fw-medium">#<?= e($t['tid'] ?: (string) $t['id']) ?> — <?= e($t['subject']) ?></div>
              <div class="small text-secondary">Last reply <?= e(substr((string) ($t['last_reply_at'] ?? $t['created_at']), 0, 16)) ?></div>
            </div>
            <span class="badge bg-<?= $t['status'] === 'Open' ? 'success' : ($t['status'] === 'Answered' ? 'primary' : 'secondary') ?>"><?= e($t['status']) ?></span>
          </a>
        <?php endforeach; endif; ?>
      </div>
    </div>
  </div>

  <!-- Announcements -->
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span class="fw-semibold">Latest Announcements</span>
        <a href="<?= e(app_url('announcements')) ?>" class="small text-decoration-none">View All</a>
      </div>
      <div class="list-group list-group-flush">
        <?php if (empty($announcements)): ?>
          <div class="list-group-item text-secondary small py-3">No announcements posted.</div>
        <?php else: foreach ($announcements as $ann): ?>
          <div class="list-group-item">
            <div class="fw-medium"><?= e($ann['title']) ?></div>
            <div class="small text-secondary"><?= e(substr(strip_tags((string) ($ann['body'] ?? '')), 0, 120)) ?></div>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require \App\Core\Theme::clientLayoutPath();
