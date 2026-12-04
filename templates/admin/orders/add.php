<?php
ob_start();
?>
<div class="d-flex align-items-center justify-content-between mb-3">
  <h1 class="h5 fw-semibold mb-0">Add New Order</h1>
  <a href="<?= e(admin_url('orders')) ?>" class="btn btn-sm btn-outline-secondary">&larr; Orders</a>
</div>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<div class="card">
  <div class="card-body">
    <form method="post" action="<?= e(admin_url('orders/add')) ?>">
      <?= \App\Core\Csrf::field() ?>
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Client *</label>
          <select name="client_id" class="form-select" required>
            <option value="">Select Client...</option>
            <?php foreach (($clients ?? []) as $c): ?>
              <option value="<?= (int) $c['id'] ?>" <?= (int) ($selectedClientId ?? 0) === (int) $c['id'] ? 'selected' : '' ?>>
                #<?= (int) $c['id'] ?> — <?= e($c['first_name'] . ' ' . $c['last_name'] . ' (' . $c['email'] . ')') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label">Product / Service *</label>
          <select name="product_id" class="form-select" required>
            <option value="">Select Product...</option>
            <?php foreach (($products ?? []) as $p): ?>
              <option value="<?= (int) $p['id'] ?>"><?= e(($p['group_name'] ?? '') . ' - ' . $p['name'] . ' (' . format_currency($p['monthly'] ?? 0) . '/mo)') ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4"><label class="form-label">Domain</label><input type="text" name="domain" class="form-control" placeholder="example.com"></div>
        <div class="col-md-4">
          <label class="form-label">Billing Cycle</label>
          <select name="billing_cycle" class="form-select"><option value="Monthly">Monthly</option><option value="Annually">Annually</option></select>
        </div>
        <div class="col-md-4">
          <label class="form-label">Server</label>
          <select name="server_id" class="form-select">
            <option value="0">None / Auto</option>
            <?php foreach (($servers ?? []) as $s): ?>
              <option value="<?= (int) $s['id'] ?>"><?= e($s['name']) ?> (<?= e($s['module']) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label">Payment Method</label>
          <select name="payment_method" class="form-select">
            <option value="banktransfer">Bank Transfer</option>
            <option value="bkash">bKash</option>
            <option value="nagad">Nagad</option>
            <option value="sslcommerz">SSLCommerz</option>
            <option value="stripe">Stripe</option>
          </select>
        </div>
      </div>
      <div class="mt-4 d-flex justify-content-end"><button type="submit" class="btn btn-primary">Submit Order</button></div>
    </form>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
