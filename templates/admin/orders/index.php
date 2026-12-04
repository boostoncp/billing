<?php
ob_start();
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
  <h1 class="h5 fw-semibold mb-0">Orders <?= $status ? '(' . e($status) . ')' : '' ?></h1>
  <a href="<?= e(admin_url('orders/add')) ?>" class="btn btn-primary btn-sm">+ Add New Order</a>
</div>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<div class="card mb-3">
  <div class="card-body py-2 d-flex flex-wrap gap-2">
    <?php foreach (['' => 'All', 'Pending' => 'Pending', 'Active' => 'Active', 'Fraud' => 'Fraud', 'Cancelled' => 'Cancelled'] as $st => $label): ?>
      <a href="<?= e(admin_url('orders' . ($st ? '?status=' . $st : ''))) ?>" class="btn btn-sm <?= ($status ?? '') === $st ? 'btn-primary' : 'btn-outline-secondary' ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
  </div>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead><tr><th>ID</th><th>Order #</th><th>Date</th><th>Client</th><th>Payment Method</th><th>Total</th><th>Payment Status</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach (($orders ?? []) as $o): ?>
          <tr>
            <td><a href="<?= e(admin_url('orders/' . $o['id'])) ?>">#<?= (int) $o['id'] ?></a></td>
            <td><a href="<?= e(admin_url('orders/' . $o['id'])) ?>" class="fw-medium"><?= e($o['order_num']) ?></a></td>
            <td class="small text-secondary"><?= e(substr((string) $o['created_at'], 0, 16)) ?></td>
            <td><a href="<?= e(admin_url('clients/' . $o['client_id'])) ?>"><?= e($o['first_name'] . ' ' . $o['last_name']) ?></a></td>
            <td><?= e($o['payment_method']) ?></td>
            <td><?= e(format_currency($o['amount'])) ?></td>
            <td><span class="badge text-bg-light border"><?= e($o['invoice_status'] ?? '-') ?></span></td>
            <td><span class="badge text-bg-light border"><?= e($o['status']) ?></span></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($orders)): ?><tr><td colspan="8" class="text-center text-secondary py-4">No orders found.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
