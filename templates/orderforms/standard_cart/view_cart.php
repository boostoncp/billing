<?php
/** @var array $items @var float $subtotal @var array $taxRule @var ?array $client @var array $gateways @var ?string $success @var ?string $error */
ob_start();
$cur = active_currency();
$curPre = (string) ($cur['prefix'] ?? '$');
$curSuf = (string) ($cur['suffix'] ?? ' USD');
$taxRate = (float) ($taxRule['rate'] ?? 0);
$taxAmt  = $taxRate > 0 ? round($subtotal * ($taxRate / 100), 2) : 0.0;
$total   = round($subtotal + $taxAmt, 2);
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h4 fw-semibold mb-0"><i class="bi bi-cart3 me-1"></i> Review &amp; Checkout</h1>
    <div class="small text-secondary"><?= count($items) ?> item(s) in your shopping cart</div>
  </div>
  <div class="d-flex gap-2">
    <a href="<?= e(app_url('cart')) ?>" class="btn btn-sm btn-outline-primary">+ Add Hosting</a>
    <a href="<?= e(app_url('cart/domains')) ?>" class="btn btn-sm btn-outline-secondary">+ Add Domain</a>
  </div>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<?php if (empty($items)): ?>
  <div class="card">
    <div class="card-body text-center py-5">
      <div class="text-secondary mb-3">Your shopping cart is currently empty.</div>
      <a href="<?= e(app_url('cart')) ?>" class="btn btn-primary btn-sm">Browse Hosting Plans</a>
      <a href="<?= e(app_url('cart/domains')) ?>" class="btn btn-outline-primary btn-sm ms-2">Register a Domain</a>
    </div>
  </div>
<?php else: ?>
  <div class="row g-3">
    <div class="col-lg-8">
      <div class="card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h3 class="card-title mb-0">Cart Items</h3>
          <form method="post" action="<?= e(app_url('cart/empty')) ?>" class="m-0">
            <?= \App\Core\Csrf::field() ?>
            <button type="submit" class="btn btn-sm btn-outline-danger py-0" onclick="return confirm('Clear all items from cart?')">Empty Cart</button>
          </form>
        </div>
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead>
              <tr>
                <th>Item</th>
                <th>Details</th>
                <th class="text-end">Price</th>
                <th class="text-end" style="width:70px;"></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($items as $it): ?>
                <tr>
                  <td class="fw-medium"><?= e($it['title']) ?></td>
                  <td class="small text-secondary"><?= e($it['meta']) ?></td>
                  <td class="text-end fw-semibold"><?= e(format_currency((float) $it['amount'], $curPre, $curSuf)) ?></td>
                  <td class="text-end">
                    <form method="post" action="<?= e(app_url('cart/remove/' . (int) $it['idx'])) ?>" class="m-0">
                      <?= \App\Core\Csrf::field() ?>
                      <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" title="Remove"><i class="bi bi-x-lg"></i></button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <form method="post" action="<?= e(app_url('cart/view/checkout')) ?>" id="bb-view-cart-form">
        <?= \App\Core\Csrf::field() ?>
        <div class="card mb-3">
          <div class="card-header"><h3 class="card-title mb-0">Payment &amp; Promo</h3></div>
          <div class="card-body">
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label small fw-medium">Payment Method</label>
                <select name="payment_method" class="form-select form-select-sm">
                  <?php foreach (($gateways ?? ['banktransfer']) as $gw): ?>
                    <option value="<?= e($gw) ?>"><?= e(ucfirst($gw)) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-medium">Promo Code (optional)</label>
                <input type="text" name="promo_code" class="form-control form-control-sm" placeholder="Enter coupon code">
              </div>
            </div>

            <?php if (empty($client)): ?>
              <hr class="my-3">
              <h4 class="h6 fw-semibold mb-2">Account Registration Details</h4>
              <div class="row g-2">
                <div class="col-md-6"><label class="form-label small">First Name *</label><input type="text" name="first_name" class="form-control form-control-sm" required></div>
                <div class="col-md-6"><label class="form-label small">Last Name</label><input type="text" name="last_name" class="form-control form-control-sm"></div>
                <div class="col-md-6"><label class="form-label small">Email Address *</label><input type="email" name="email" class="form-control form-control-sm" required></div>
                <div class="col-md-6"><label class="form-label small">Password *</label><input type="password" name="password" class="form-control form-control-sm" minlength="<?= max(6, (int) \App\Core\Settings::get('password_min_length', '8')) ?>" required></div>
              </div>
            <?php endif; ?>

            <?php if (\App\Core\Settings::get('enable_tos', '0') === '1'): $tosUrl = trim(\App\Core\Settings::get('tos_url', '')); ?>
              <label class="form-check mt-3 small">
                <input type="checkbox" name="tos_agreed" value="1" class="form-check-input" required>
                <span class="form-check-label">I accept the <?= $tosUrl !== '' ? '<a href="' . e($tosUrl) . '" target="_blank">Terms of Service</a>' : 'Terms of Service' ?></span>
              </label>
            <?php endif; ?>
          </div>
        </div>
      </form>
    </div>

    <div class="col-lg-4">
      <div class="card">
        <div class="card-header"><h3 class="card-title mb-0">Order Summary</h3></div>
        <div class="card-body small">
          <div class="d-flex justify-content-between mb-1"><span class="text-secondary">Subtotal:</span><span><?= e(format_currency($subtotal, $curPre, $curSuf)) ?></span></div>
          <?php if ($taxRate > 0): ?>
            <div class="d-flex justify-content-between mb-1"><span class="text-secondary">Tax (<?= e((string) $taxRate) ?>%):</span><span><?= e(format_currency($taxAmt, $curPre, $curSuf)) ?></span></div>
          <?php endif; ?>
          <div class="d-flex justify-content-between fs-5 fw-semibold pt-2 border-top mt-2 mb-3">
            <span>Total Due:</span>
            <span class="text-primary"><?= e(format_currency($total, $curPre, $curSuf)) ?></span>
          </div>
          <button type="submit" form="bb-view-cart-form" class="btn btn-primary w-100">Checkout &amp; Pay &rarr;</button>
        </div>
      </div>
    </div>
  </div>
<?php endif; ?>
<?php
$content = ob_get_clean();
require \App\Core\Theme::clientLayoutPath();
