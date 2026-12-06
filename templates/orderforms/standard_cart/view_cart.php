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

<?php $orderStep = 3; require base_path('templates/orderforms/standard_cart/_stepper.php'); ?>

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
                <th>Configuration / Period</th>
                <th class="text-end">Price</th>
                <th class="text-end" style="width:60px;"></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($items as $it): ?>
                <tr>
                  <td class="fw-medium"><?= e($it['title']) ?></td>
                  <td class="small text-secondary">
                    <?php if (in_array($it['type'], ['domain', 'domain_renew'], true)): $curYrs = (int) ($it['years'] ?? ($it['raw']['years'] ?? 1)); ?>
                      <form method="post" action="<?= e(app_url('cart/update-years')) ?>" class="d-inline-flex align-items-center gap-1 m-0">
                        <?= \App\Core\Csrf::field() ?>
                        <input type="hidden" name="idx" value="<?= (int) $it['idx'] ?>">
                        <select name="years" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
                          <?php for ($y = 1; $y <= 5; $y++): ?>
                            <option value="<?= $y ?>" <?= $curYrs === $y ? 'selected' : '' ?>><?= $y ?> Year<?= $y > 1 ? 's' : '' ?></option>
                          <?php endfor; ?>
                        </select>
                      </form>
                    <?php else: ?>
                      <div><?= e($it['meta']) ?></div>
                      <?php if (!empty($it['extras']) && is_array($it['extras'])): ?>
                        <ul class="list-unstyled mb-0 mt-1" style="font-size:.78rem;">
                          <?php foreach ($it['extras'] as $ex): ?>
                            <li><i class="bi bi-dot"></i><?= e($ex['desc']) ?> (<?= e(format_currency((float) $ex['amount'], $curPre, $curSuf)) ?>)</li>
                          <?php endforeach; ?>
                        </ul>
                      <?php endif; ?>
                    <?php endif; ?>
                  </td>
                  <td class="text-end fw-semibold text-nowrap"><?= e(format_currency((float) $it['amount'], $curPre, $curSuf)) ?></td>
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
          <div class="card-header"><h3 class="card-title mb-0">Payment Method, Promo &amp; Customer Account</h3></div>
          <div class="card-body">
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label small fw-medium">Payment Method</label>
                <select name="payment_method" class="form-select form-select-sm">
                  <?php foreach (($gateways ?? ['banktransfer']) as $gw): ?>
                    <option value="<?= e($gw) ?>"><?= e(gateway_display_name((string) $gw)) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-medium">Promo Code (optional)</label>
                <div class="input-group input-group-sm">
                  <input type="text" name="promo_code" id="bb-cart-promo-in" class="form-control" placeholder="Enter coupon code">
                  <button type="button" id="bb-cart-promo-btn" class="btn btn-outline-primary">Apply</button>
                </div>
                <div id="bb-cart-promo-msg" class="small mt-1"></div>
              </div>
            </div>

            <?php require base_path('templates/orderforms/standard_cart/_customer_auth.php'); ?>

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
          <div class="d-flex justify-content-between mb-1"><span class="text-secondary">Subtotal:</span><span id="vc-sub"><?= e(format_currency($subtotal, $curPre, $curSuf)) ?></span></div>
          <div class="d-flex justify-content-between mb-1 text-success d-none" id="vc-disc-row"><span>Promo Discount:</span><span id="vc-disc">-$0.00</span></div>
          <?php if ($taxRate > 0): ?>
            <div class="d-flex justify-content-between mb-1"><span class="text-secondary">Tax (<?= e((string) $taxRate) ?>%):</span><span id="vc-tax"><?= e(format_currency($taxAmt, $curPre, $curSuf)) ?></span></div>
          <?php endif; ?>
          <div class="d-flex justify-content-between fs-5 fw-semibold pt-2 border-top mt-2 mb-3">
            <span>Total Due:</span>
            <span class="text-primary" id="vc-tot"><?= e(format_currency($total, $curPre, $curSuf)) ?></span>
          </div>
          <button type="submit" form="bb-view-cart-form" class="btn btn-primary w-100">Checkout &amp; Pay &rarr;</button>
        </div>
      </div>
    </div>
  </div>
  <script>
    (() => {
      const sub = <?= json_encode($subtotal) ?>;
      const taxRate = <?= json_encode($taxRate) ?>;
      const curPre = <?= json_encode($curPre) ?>;
      const curSuf = <?= json_encode($curSuf) ?>;
      const fmt = n => curPre + Number(n || 0).toFixed(2) + curSuf;
      document.getElementById('bb-cart-promo-btn')?.addEventListener('click', async () => {
        const code = (document.getElementById('bb-cart-promo-in')?.value || '').trim();
        const msg = document.getElementById('bb-cart-promo-msg');
        if (!code) return;
        const r = await fetch('<?= e(app_url('cart/promo-check')) ?>?code=' + encodeURIComponent(code));
        const d = await r.json();
        if (!d.ok) {
          msg.className = 'small mt-1 text-danger';
          msg.textContent = d.message || 'Invalid promo code.';
          document.getElementById('vc-disc-row')?.classList.add('d-none');
          const tax = taxRate > 0 ? Math.round(sub * (taxRate / 100) * 100) / 100 : 0;
          const taxEl = document.getElementById('vc-tax'); if (taxEl) taxEl.textContent = fmt(tax);
          document.getElementById('vc-tot').textContent = fmt(sub + tax);
          return;
        }
        msg.className = 'small mt-1 text-success fw-medium';
        msg.textContent = 'Applied: ' + d.code + ' (' + d.label + ')';
        let disc = 0;
        if (d.type === 'Percentage') disc = Math.round(sub * (parseFloat(d.value || 0) / 100) * 100) / 100;
        else if (d.type === 'Fixed Amount') disc = Math.min(sub, parseFloat(d.value || 0));
        const discRow = document.getElementById('vc-disc-row');
        if (disc > 0) {
          discRow?.classList.remove('d-none');
          document.getElementById('vc-disc').textContent = '-' + fmt(disc);
        }
        const taxable = Math.max(0, sub - disc);
        const tax = taxRate > 0 ? Math.round(taxable * (taxRate / 100) * 100) / 100 : 0;
        const taxEl = document.getElementById('vc-tax'); if (taxEl) taxEl.textContent = fmt(tax);
        document.getElementById('vc-tot').textContent = fmt(taxable + tax);
      });
    })();
  </script>
<?php endif; ?>
<?php
$content = ob_get_clean();
require \App\Core\Theme::clientLayoutPath();
