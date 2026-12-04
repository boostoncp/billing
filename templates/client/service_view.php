<?php
ob_start();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h5 fw-semibold mb-0"><?= e($service['product_name'] ?? 'Service Details') ?></h1>
  <a href="<?= e(app_url('client/services')) ?>" class="btn btn-sm btn-outline-secondary">&larr; Back to Services</a>
</div>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>

<div class="row g-3">
  <div class="col-md-6">
    <div class="card h-100">
      <div class="card-header"><h3 class="card-title">Service Information</h3></div>
      <div class="card-body small">
        <div class="mb-1"><strong>Domain:</strong> <?= e($service['domain'] ?: '-') ?></div>
        <div class="mb-1"><strong>Username:</strong> <?= e($service['username'] ?: '-') ?></div>
        <div class="mb-1"><strong>Server Host:</strong> <?= e($service['hostname'] ?? '-') ?></div>
        <div class="mb-1"><strong>Nameservers:</strong> <?= e(trim(($service['nameserver1'] ?? '') . ' / ' . ($service['nameserver2'] ?? ''), ' /') ?: '-') ?></div>
        <div class="mb-1"><strong>Recurring Amount:</strong> <?= e(format_currency($service['amount'])) ?> (<?= e($service['billing_cycle']) ?>)</div>
        <div><strong>Status:</strong> <span class="badge text-bg-light border"><?= e($service['status']) ?></span></div>
      </div>
    </div>
  </div>
  <div class="col-md-6">
    <div class="card h-100">
      <div class="card-header"><h3 class="card-title">Request Cancellation</h3></div>
      <div class="card-body">
        <form method="post" action="<?= e(app_url('client/services/' . $service['id'] . '/cancel')) ?>">
          <?= \App\Core\Csrf::field() ?>
          <div class="mb-2">
            <label class="form-label">Cancellation Type</label>
            <select name="type" class="form-select form-select-sm"><option value="End of Billing Period">End of Billing Period</option><option value="Immediate">Immediate</option></select>
          </div>
          <div class="mb-3"><label class="form-label">Reason</label><textarea name="reason" rows="3" class="form-control form-control-sm" required></textarea></div>
          <button type="submit" class="btn btn-outline-danger btn-sm">Request Cancellation</button>
        </form>
      </div>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/client/layouts/main.php');
