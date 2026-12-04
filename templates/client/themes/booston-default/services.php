<?php
/** @var array $services @var ?string $success */
ob_start();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h4 fw-semibold mb-0">My Products &amp; Services</h1>
  <a href="<?= e(app_url('cart')) ?>" class="btn btn-primary btn-sm"><i class="bi bi-cart-plus me-1"></i>Order New Service</a>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead>
        <tr>
          <th>Product / Service</th>
          <th>Domain</th>
          <th>Module</th>
          <th>Pricing</th>
          <th>Next Due Date</th>
          <th>Status</th>
          <th class="text-end">Action</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($services)): ?>
          <tr><td colspan="7" class="text-center text-secondary py-4">No services yet.</td></tr>
        <?php else: foreach ($services as $s): ?>
          <tr>
            <td class="fw-medium"><?= e($s['product_name'] ?: 'Service #' . $s['id']) ?></td>
            <td><?= e($s['domain'] ?: '—') ?></td>
            <td><span class="badge bg-secondary bg-opacity-25 text-body"><?= e($s['server_module'] ?: 'manual') ?></span></td>
            <td><?= e(format_currency($s['amount'])) ?> <span class="small text-secondary">/ <?= e($s['billing_cycle']) ?></span></td>
            <td><?= e(substr((string) ($s['next_due_date'] ?? '—'), 0, 10)) ?></td>
            <td><span class="badge bg-<?= $s['status'] === 'Active' ? 'success' : ($s['status'] === 'Pending' ? 'warning' : 'secondary') ?>"><?= e($s['status']) ?></span></td>
            <td class="text-end">
              <a href="<?= e(app_url('client/services/' . $s['id'])) ?>" class="btn btn-sm btn-outline-primary">Manage</a>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
$content = ob_get_clean();
require \App\Core\Theme::clientLayoutPath();
