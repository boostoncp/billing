<?php
ob_start();
$preDomain = trim((string) ($_GET['domain'] ?? ''));
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h5 fw-semibold mb-0">Configure &amp; Checkout — <?= e($product['name']) ?></h1>
  <a href="<?= e(app_url('cart')) ?>" class="btn btn-sm btn-outline-secondary">&larr; Back to Store</a>
</div>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<form method="post" action="<?= e(app_url('cart/checkout')) ?>">
  <?= \App\Core\Csrf::field() ?>
  <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
  <div class="row g-3">
    <div class="col-lg-8">
      <div class="card mb-3">
        <div class="card-header"><h3 class="card-title">1. Product Configuration</h3></div>
        <div class="card-body row g-3">
          <div class="col-md-6"><label class="form-label">Domain Name</label><input type="text" name="domain" class="form-control" value="<?= e($preDomain) ?>" placeholder="example.com"></div>
          <div class="col-md-6">
            <label class="form-label">Billing Cycle</label>
            <select name="billing_cycle" class="form-select">
              <option value="Monthly">Monthly — <?= e(format_currency($product['monthly'] ?? 0)) ?></option>
              <?php if ((float) ($product['annually'] ?? -1) >= 0): ?>
                <option value="Annually">Annually — <?= e(format_currency($product['annually'])) ?></option>
              <?php endif; ?>
            </select>
          </div>
          <div class="col-md-6"><label class="form-label">Promo Code (optional)</label><input type="text" name="promo_code" class="form-control" placeholder="SAVE20"></div>
          <div class="col-md-6">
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
      </div>

      <?php if (empty($client)): ?>
        <div class="card">
          <div class="card-header d-flex justify-content-between"><h3 class="card-title">2. Your Account Details</h3><a href="<?= e(app_url('login')) ?>" class="small">Already registered? Login</a></div>
          <div class="card-body row g-3">
            <div class="col-md-6"><label class="form-label">First Name *</label><input type="text" name="first_name" class="form-control" required></div>
            <div class="col-md-6"><label class="form-label">Last Name</label><input type="text" name="last_name" class="form-control"></div>
            <div class="col-md-6"><label class="form-label">Email Address *</label><input type="email" name="email" class="form-control" required></div>
            <div class="col-md-6"><label class="form-label">Password (8+ chars) *</label><input type="password" name="password" class="form-control" minlength="8" required></div>
          </div>
        </div>
      <?php endif; ?>
    </div>

    <div class="col-lg-4">
      <div class="card">
        <div class="card-header"><h3 class="card-title">Order Summary</h3></div>
        <div class="card-body small">
          <div class="fw-semibold mb-1"><?= e($product['name']) ?></div>
          <div class="text-secondary mb-3"><?= e($product['group_name'] ?? 'Service') ?></div>
          <button type="submit" class="btn btn-primary w-100">Complete Order &rarr;</button>
        </div>
      </div>
    </div>
  </div>
</form>
<?php
$content = ob_get_clean();
require \App\Core\Theme::clientLayoutPath();
