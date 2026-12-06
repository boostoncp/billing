<?php
ob_start();
$sid = (int) $service['id'];
?>
<div class="d-flex align-items-center justify-content-between mb-3">
  <h1 class="h5 fw-semibold mb-0">Service #<?= $sid ?> — <?= e($service['product_name'] ?? '') ?></h1>
  <a href="<?= e(admin_url('clients/' . $service['client_id'] . '?tab=services')) ?>" class="btn btn-sm btn-outline-secondary">&larr; Client Profile</a>
</div>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<div class="row g-3">
  <div class="col-md-6">
    <div class="card">
      <div class="card-header"><h3 class="card-title">Service Details</h3></div>
      <div class="card-body small">
        <div class="mb-1"><strong>Client:</strong> <a href="<?= e(admin_url('clients/' . $service['client_id'])) ?>"><?= e($service['first_name'] . ' ' . $service['last_name']) ?></a></div>
        <div class="mb-1"><strong>Domain:</strong> <?= e($service['domain'] ?: '-') ?></div>
        <div class="mb-1"><strong>Username:</strong> <?= e($service['username'] ?: '-') ?></div>
        <div class="mb-1"><strong>Server:</strong> <?= e($service['server_name'] ?? 'Unassigned') ?> (<?= e($service['server_module'] ?: 'boostoncp') ?>)</div>
        <div class="mb-1"><strong>Billing Cycle:</strong> <?= e($service['billing_cycle']) ?> — <?= e(format_currency($service['amount'])) ?></div>
        <div class="mb-2"><strong>Status:</strong> <span class="badge text-bg-light border"><?= e($service['status']) ?></span></div>
        <?php if (!empty($configRows)): ?>
          <div class="border-top pt-2 mt-2">
            <div class="fw-semibold mb-1">Configurable Options</div>
            <?php foreach ($configRows as $cr): ?>
              <div class="d-flex justify-content-between text-secondary">
                <span><?= e($cr['option_name']) ?></span>
                <span class="text-body fw-medium"><?= e($cr['display_value']) ?></span>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <div class="col-md-6">
    <div class="card">
      <div class="card-header"><h3 class="card-title">Module Commands</h3></div>
      <div class="card-body d-flex flex-wrap gap-2">
        <?php foreach (['CreateAccount' => 'Create', 'SuspendAccount' => 'Suspend', 'UnsuspendAccount' => 'Unsuspend', 'TerminateAccount' => 'Terminate'] as $cmd => $label): ?>
          <form method="post" action="<?= e(admin_url("services/{$sid}/module")) ?>">
            <?= \App\Core\Csrf::field() ?>
            <input type="hidden" name="command" value="<?= e($cmd) ?>">
            <button type="submit" class="btn btn-sm <?= $cmd === 'TerminateAccount' ? 'btn-outline-danger' : 'btn-outline-primary' ?>">
              <?= e($label) ?>
            </button>
          </form>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
