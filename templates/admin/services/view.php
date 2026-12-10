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
  <div class="col-12">
    <div class="card">
      <div class="card-header"><h3 class="card-title mb-0">Edit Service Details</h3></div>
      <div class="card-body">
        <form method="post" action="<?= e(admin_url("services/{$sid}/update")) ?>">
          <?= \App\Core\Csrf::field() ?>
          <div class="row g-3 small">
            <div class="col-md-4">
              <label class="form-label">Product</label>
              <select name="product_id" class="form-select form-select-sm">
                <?php foreach (($products ?? []) as $p): ?>
                  <option value="<?= (int) $p['id'] ?>" <?= (int) $service['product_id'] === (int) $p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">Server</label>
              <select name="server_id" class="form-select form-select-sm">
                <option value="0">Unassigned</option>
                <?php foreach (($servers ?? []) as $srv): ?>
                  <option value="<?= (int) $srv['id'] ?>" <?= (int) ($service['server_id'] ?? 0) === (int) $srv['id'] ? 'selected' : '' ?>><?= e($srv['name']) ?> (<?= e($srv['module']) ?>)</option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">Status</label>
              <select name="status" class="form-select form-select-sm">
                <?php foreach (['Pending', 'Active', 'Suspended', 'Terminated', 'Cancelled', 'Fraud'] as $st): ?>
                  <option value="<?= e($st) ?>" <?= ($service['status'] ?? '') === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">Domain</label>
              <input type="text" name="domain" class="form-control form-control-sm" value="<?= e((string) ($service['domain'] ?? '')) ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label">Username</label>
              <input type="text" name="username" class="form-control form-control-sm" value="<?= e((string) ($service['username'] ?? '')) ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label">Billing Cycle</label>
              <select name="billing_cycle" class="form-select form-select-sm">
                <?php foreach (['Free Account', 'One Time', 'Monthly', 'Quarterly', 'Semi-Annually', 'Annually', 'Biennially', 'Triennially'] as $cyc): ?>
                  <option value="<?= e($cyc) ?>" <?= ($service['billing_cycle'] ?? 'Monthly') === $cyc ? 'selected' : '' ?>><?= e($cyc) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">Recurring Amount</label>
              <input type="number" step="0.01" min="0" name="amount" class="form-control form-control-sm" value="<?= e((string) ($service['amount'] ?? '0.00')) ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label">Next Due Date</label>
              <input type="date" name="next_due_date" class="form-control form-control-sm" value="<?= e((string) ($service['next_due_date'] ?? '')) ?>">
            </div>
            <div class="col-12">
              <label class="form-label">Admin Notes</label>
              <textarea name="notes" rows="2" class="form-control form-control-sm"><?= e((string) ($service['notes'] ?? '')) ?></textarea>
            </div>
          </div>
          <div class="mt-3 d-flex justify-content-end">
            <button type="submit" class="btn btn-primary btn-sm">Save Changes</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
