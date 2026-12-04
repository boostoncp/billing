<?php
ob_start();
?>
<h1 class="h5 fw-semibold mb-3">My Products &amp; Services</h1>
<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead><tr><th>Product/Service</th><th>Domain</th><th>Pricing</th><th>Next Due Date</th><th>Status</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($services as $s): ?>
          <tr>
            <td class="fw-medium"><?= e($s['product_name'] ?? 'Hosting') ?></td>
            <td><?= e($s['domain'] ?: '-') ?></td>
            <td><?= e(format_currency($s['amount'])) ?> (<?= e($s['billing_cycle']) ?>)</td>
            <td><?= e((string) ($s['next_due_date'] ?: '-')) ?></td>
            <td><span class="badge text-bg-light border"><?= e($s['status']) ?></span></td>
            <td class="text-end"><a href="<?= e(app_url('client/services/' . $s['id'])) ?>" class="btn btn-sm btn-outline-primary">Manage</a></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($services)): ?><tr><td colspan="6" class="text-center text-secondary py-4">No active services yet. <a href="<?= e(app_url('cart')) ?>">Order now</a>.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/client/layouts/main.php');
