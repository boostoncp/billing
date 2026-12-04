<?php
ob_start();
$oid = (int) $order['id'];
?>
<div class="d-flex align-items-center justify-content-between mb-3">
  <h1 class="h5 fw-semibold mb-0">Manage Order #<?= e($order['order_num']) ?></h1>
  <a href="<?= e(admin_url('orders')) ?>" class="btn btn-sm btn-outline-secondary">&larr; Back to Orders</a>
</div>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<div class="row g-3 mb-3">
  <div class="col-md-6">
    <div class="card h-100">
      <div class="card-header"><h3 class="card-title">Order Information</h3></div>
      <div class="card-body small">
        <div class="mb-1"><strong>Client:</strong> <a href="<?= e(admin_url('clients/' . $order['client_id'])) ?>"><?= e($order['first_name'] . ' ' . $order['last_name']) ?></a></div>
        <div class="mb-1"><strong>Order #:</strong> <?= e($order['order_num']) ?></div>
        <div class="mb-1"><strong>Invoice:</strong> <a href="<?= e(admin_url('billing/invoices/' . $order['invoice_id'])) ?>">#<?= e($order['invoice_num'] ?: $order['invoice_id']) ?></a> (<?= e($order['invoice_status'] ?? '-') ?>)</div>
        <div class="mb-1"><strong>Amount:</strong> <?= e(format_currency($order['amount'])) ?></div>
        <div><strong>Status:</strong> <span class="badge text-bg-light border"><?= e($order['status']) ?></span></div>
      </div>
    </div>
  </div>
  <div class="col-md-6">
    <div class="card h-100">
      <div class="card-header"><h3 class="card-title">Order Actions</h3></div>
      <div class="card-body">
        <form method="post" action="<?= e(admin_url("orders/{$oid}/status")) ?>" class="mb-3">
          <?= \App\Core\Csrf::field() ?>
          <label class="form-check mb-2">
            <input class="form-check-input" type="checkbox" name="run_provision" value="1">
            <span class="form-check-label small">Run Module Create on Accept (BoostonCP / Server)</span>
          </label>
          <div class="d-flex flex-wrap gap-2">
            <button type="submit" name="action" value="accept" class="btn btn-success btn-sm">Accept Order</button>
            <button type="submit" name="action" value="cancel" class="btn btn-outline-secondary btn-sm">Cancel Order</button>
            <button type="submit" name="action" value="fraud" class="btn btn-outline-danger btn-sm">Set as Fraud</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header"><h3 class="card-title">Order Items</h3></div>
  <div class="table-responsive">
    <table class="table table-sm mb-0">
      <thead><tr><th>Service ID</th><th>Product</th><th>Domain</th><th>Cycle</th><th>Amount</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach (($services ?? []) as $s): ?>
          <tr>
            <td><a href="<?= e(admin_url('services/' . $s['id'])) ?>">#<?= (int) $s['id'] ?></a></td>
            <td><?= e($s['product_name'] ?? '') ?></td>
            <td><?= e($s['domain']) ?></td>
            <td><?= e($s['billing_cycle']) ?></td>
            <td><?= e(format_currency($s['amount'])) ?></td>
            <td><span class="badge text-bg-light border"><?= e($s['status']) ?></span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
