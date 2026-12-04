<?php
ob_start();
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h1 class="h5 fw-semibold mb-0">Welcome back, <?= e($client['first_name']) ?>!</h1>
  <a href="<?= e(app_url('cart')) ?>" class="btn btn-primary btn-sm">+ Order New Service</a>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-md-3"><a href="<?= e(app_url('client/services')) ?>" class="bb-stat-card"><div><div class="bb-stat-value"><?= (int) $stats['services'] ?></div><div class="bb-stat-label">Services</div></div><div class="bb-stat-icon"><i class="bi bi-hdd-stack"></i></div></a></div>
  <div class="col-6 col-md-3"><a href="<?= e(app_url('client/domains')) ?>" class="bb-stat-card"><div><div class="bb-stat-value"><?= (int) $stats['domains'] ?></div><div class="bb-stat-label">Domains</div></div><div class="bb-stat-icon bb-icon-green"><i class="bi bi-globe"></i></div></a></div>
  <div class="col-6 col-md-3"><a href="<?= e(app_url('client/invoices')) ?>" class="bb-stat-card"><div><div class="bb-stat-value"><?= (int) $stats['invoices'] ?></div><div class="bb-stat-label">Unpaid Invoices</div></div><div class="bb-stat-icon bb-icon-red"><i class="bi bi-receipt"></i></div></a></div>
  <div class="col-6 col-md-3"><a href="<?= e(app_url('client/tickets')) ?>" class="bb-stat-card"><div><div class="bb-stat-value"><?= (int) $stats['tickets'] ?></div><div class="bb-stat-label">Open Tickets</div></div><div class="bb-stat-icon bb-icon-orange"><i class="bi bi-chat-left-text"></i></div></a></div>
</div>

<div class="row g-3">
  <div class="col-md-6">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between"><h3 class="card-title">Your Active Products/Services</h3><a href="<?= e(app_url('client/services')) ?>" class="small">View All</a></div>
      <div class="list-group list-group-flush small">
        <?php foreach ($recentServices as $s): ?>
          <a href="<?= e(app_url('client/services/' . $s['id'])) ?>" class="list-group-item list-group-item-action d-flex justify-content-between">
            <span><strong><?= e($s['product_name'] ?? 'Service') ?></strong> — <?= e($s['domain']) ?></span>
            <span class="badge text-bg-light border"><?= e($s['status']) ?></span>
          </a>
        <?php endforeach; ?>
        <?php if (empty($recentServices)): ?><div class="list-group-item text-secondary">No services yet.</div><?php endif; ?>
      </div>
    </div>
  </div>
  <div class="col-md-6">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between"><h3 class="card-title">Recent Invoices</h3><a href="<?= e(app_url('client/invoices')) ?>" class="small">View All</a></div>
      <div class="list-group list-group-flush small">
        <?php foreach ($recentInvoices as $inv): ?>
          <a href="<?= e(app_url('client/invoices/' . $inv['id'])) ?>" class="list-group-item list-group-item-action d-flex justify-content-between">
            <span>#<?= e($inv['invoice_num'] ?: $inv['id']) ?> — <?= e(format_currency($inv['total'])) ?></span>
            <span class="badge text-bg-light border"><?= e($inv['status']) ?></span>
          </a>
        <?php endforeach; ?>
        <?php if (empty($recentInvoices)): ?><div class="list-group-item text-secondary">No invoices yet.</div><?php endif; ?>
      </div>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/client/layouts/main.php');
