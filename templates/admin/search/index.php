<?php
ob_start();
?>
<div class="d-flex align-items-center justify-content-between mb-3">
  <h1 class="h5 fw-semibold mb-0">Search Results <?= $q !== '' ? 'for "' . e($q) . '"' : '' ?></h1>
</div>

<div class="row g-3">
  <div class="col-md-6">
    <div class="card">
      <div class="card-header"><h3 class="card-title">Clients (<?= count($results['clients']) ?>)</h3></div>
      <div class="list-group list-group-flush small">
        <?php foreach ($results['clients'] as $c): ?>
          <a href="<?= e(admin_url('clients/' . $c['id'])) ?>" class="list-group-item list-group-item-action d-flex justify-content-between">
            <span>#<?= (int) $c['id'] ?> — <?= e($c['first_name'] . ' ' . $c['last_name']) ?> (<?= e($c['email']) ?>)</span>
            <span class="badge text-bg-light border"><?= e($c['status']) ?></span>
          </a>
        <?php endforeach; ?>
        <?php if (empty($results['clients'])): ?><div class="list-group-item text-secondary">No matching clients.</div><?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-md-6">
    <div class="card">
      <div class="card-header"><h3 class="card-title">Invoices (<?= count($results['invoices']) ?>)</h3></div>
      <div class="list-group list-group-flush small">
        <?php foreach ($results['invoices'] as $i): ?>
          <a href="<?= e(admin_url('billing/invoices/' . $i['id'])) ?>" class="list-group-item list-group-item-action d-flex justify-content-between">
            <span>#<?= e($i['invoice_num'] ?: $i['id']) ?> — <?= e(format_currency($i['total'])) ?></span>
            <span class="badge text-bg-light border"><?= e($i['status']) ?></span>
          </a>
        <?php endforeach; ?>
        <?php if (empty($results['invoices'])): ?><div class="list-group-item text-secondary">No matching invoices.</div><?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-md-6">
    <div class="card">
      <div class="card-header"><h3 class="card-title">Orders (<?= count($results['orders']) ?>)</h3></div>
      <div class="list-group list-group-flush small">
        <?php foreach ($results['orders'] as $o): ?>
          <a href="<?= e(admin_url('orders/' . $o['id'])) ?>" class="list-group-item list-group-item-action d-flex justify-content-between">
            <span>Order #<?= e($o['order_num']) ?> — <?= e(format_currency($o['amount'])) ?></span>
            <span class="badge text-bg-light border"><?= e($o['status']) ?></span>
          </a>
        <?php endforeach; ?>
        <?php if (empty($results['orders'])): ?><div class="list-group-item text-secondary">No matching orders.</div><?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-md-6">
    <div class="card">
      <div class="card-header"><h3 class="card-title">Services (<?= count($results['services']) ?>)</h3></div>
      <div class="list-group list-group-flush small">
        <?php foreach ($results['services'] as $s): ?>
          <a href="<?= e(admin_url('services/' . $s['id'])) ?>" class="list-group-item list-group-item-action d-flex justify-content-between">
            <span>#<?= (int) $s['id'] ?> — <?= e($s['domain'] ?: $s['username']) ?></span>
            <span class="badge text-bg-light border"><?= e($s['status']) ?></span>
          </a>
        <?php endforeach; ?>
        <?php if (empty($results['services'])): ?><div class="list-group-item text-secondary">No matching services.</div><?php endif; ?>
      </div>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
