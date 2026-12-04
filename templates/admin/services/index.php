<?php
ob_start();
?>
<div class="d-flex align-items-center justify-content-between mb-3">
  <h1 class="h5 fw-semibold mb-0">Products / Services</h1>
  <a href="<?= e(admin_url('orders/add')) ?>" class="btn btn-primary btn-sm">+ Add New Order</a>
</div>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead><tr><th>ID</th><th>Client</th><th>Product</th><th>Domain</th><th>Server</th><th>Amount</th><th>Next Due</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach (($services ?? []) as $s): ?>
          <tr>
            <td><a href="<?= e(admin_url('services/' . $s['id'])) ?>">#<?= (int) $s['id'] ?></a></td>
            <td><a href="<?= e(admin_url('clients/' . $s['client_id'])) ?>"><?= e($s['first_name'] . ' ' . $s['last_name']) ?></a></td>
            <td><?= e($s['product_name'] ?? 'Service') ?></td>
            <td><?= e($s['domain']) ?></td>
            <td><?= e($s['server_name'] ?? '-') ?></td>
            <td><?= e(format_currency($s['amount'])) ?></td>
            <td><?= e((string) $s['next_due_date']) ?></td>
            <td><span class="badge text-bg-light border"><?= e($s['status']) ?></span></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($services)): ?><tr><td colspan="8" class="text-center text-secondary py-4">No services found.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
