<?php
/** @var array $tlds @var ?array $client @var array $gateways @var array $taxRule @var ?string $error */
ob_start();
$preDomain = trim((string) ($_GET['domain'] ?? ''));
$cur = active_currency();
$ns1Def = trim(\App\Core\Settings::get('default_ns1', 'ns1.boostonserver.com'));
$ns2Def = trim(\App\Core\Settings::get('default_ns2', 'ns2.boostonserver.com'));
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h4 fw-semibold mb-0">Domain Registration &amp; Transfer</h1>
    <div class="small text-secondary">Search domain availability, transfer your existing domain, or configure nameservers.</div>
  </div>
  <a href="<?= e(app_url('cart')) ?>" class="btn btn-sm btn-outline-secondary">&larr; Back to Hosting Plans</a>
</div>

<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<div class="row g-3">
  <div class="col-lg-8">
    <div class="card mb-3">
      <div class="card-header"><h3 class="card-title mb-0">Check Domain Availability</h3></div>
      <div class="card-body">
        <div class="input-group">
          <input type="text" id="bb-dom-search-in" class="form-control" value="<?= e($preDomain) ?>" placeholder="yourdomain.com">
          <button type="button" id="bb-dom-search-btn" class="btn btn-primary">Search</button>
        </div>
        <div id="bb-dom-search-out" class="small mt-2 d-none"></div>
      </div>
    </div>

    <div class="card mb-3">
      <div class="card-header"><h3 class="card-title mb-0">Complete Domain Order</h3></div>
      <div class="card-body">
        <form method="post" action="<?= e(app_url('cart/domains/checkout')) ?>" id="bb-dom-order-form">
          <?= \App\Core\Csrf::field() ?>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Domain Name *</label>
              <input type="text" name="domain" id="bb-dom-order-input" class="form-control" value="<?= e($preDomain) ?>" placeholder="example.com" required>
            </div>
            <div class="col-md-3">
              <label class="form-label">Order Type</label>
              <select name="mode" id="bb-dom-mode" class="form-select">
                <?php if (\App\Core\Settings::get('allow_domain_register', '1') === '1'): ?>
                  <option value="register">Register New Domain</option>
                <?php endif; ?>
                <?php if (\App\Core\Settings::get('allow_domain_transfer', '1') === '1'): ?>
                  <option value="transfer">Transfer Domain</option>
                <?php endif; ?>
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label">Period</label>
              <select name="years" id="bb-dom-years" class="form-select">
                <?php for ($y = 1; $y <= 5; $y++): ?>
                  <option value="<?= $y ?>"><?= $y ?> Year<?= $y > 1 ? 's' : '' ?></option>
                <?php endfor; ?>
              </select>
            </div>

            <div class="col-md-6 d-none" id="bb-epp-wrap">
              <label class="form-label">EPP / Auth Transfer Code</label>
              <input type="text" name="epp_code" class="form-control" placeholder="Required for domain transfers">
            </div>

            <div class="col-md-6">
              <label class="form-label">Nameserver 1</label>
              <input type="text" name="ns1" class="form-control" value="<?= e($ns1Def) ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Nameserver 2</label>
              <input type="text" name="ns2" class="form-control" value="<?= e($ns2Def) ?>">
            </div>

            <div class="col-md-6">
              <label class="form-label">Payment Method</label>
              <select name="payment_method" class="form-select">
                <?php foreach (($gateways ?? ['banktransfer']) as $gw): ?>
                  <option value="<?= e($gw) ?>"><?= e(ucfirst($gw)) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <?php if (empty($client)): ?>
            <hr class="my-3">
            <h4 class="h6 fw-semibold mb-2">Account Registration Details</h4>
            <div class="row g-3">
              <div class="col-md-6"><label class="form-label">First Name *</label><input type="text" name="first_name" class="form-control" required></div>
              <div class="col-md-6"><label class="form-label">Last Name</label><input type="text" name="last_name" class="form-control"></div>
              <div class="col-md-6"><label class="form-label">Email Address *</label><input type="email" name="email" class="form-control" required></div>
              <div class="col-md-6"><label class="form-label">Password *</label><input type="password" name="password" class="form-control" minlength="<?= max(6, (int) \App\Core\Settings::get('password_min_length', '8')) ?>" required></div>
            </div>
          <?php endif; ?>

          <?php if (\App\Core\Settings::get('enable_tos', '0') === '1'): $tosUrl = trim(\App\Core\Settings::get('tos_url', '')); ?>
            <label class="form-check mt-3 small">
              <input type="checkbox" name="tos_agreed" value="1" class="form-check-input" required>
              <span class="form-check-label">I accept the <?= $tosUrl !== '' ? '<a href="' . e($tosUrl) . '" target="_blank">Terms of Service</a>' : 'Terms of Service' ?></span>
            </label>
          <?php endif; ?>

          <button type="submit" class="btn btn-primary mt-3">Place Domain Order &rarr;</button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="card">
      <div class="card-header"><h3 class="card-title mb-0">TLD Pricing (<?= e($cur['code']) ?>)</h3></div>
      <div class="table-responsive">
        <table class="table table-sm align-middle mb-0 small">
          <thead><tr><th>TLD</th><th>Register</th><th>Transfer</th><th>Renew</th></tr></thead>
          <tbody>
            <?php foreach ($tlds as $tl): ?>
              <tr>
                <td class="fw-semibold"><?= e($tl['tld']) ?></td>
                <td><?= e(format_price($tl['register_price'])) ?></td>
                <td><?= e(format_price($tl['transfer_price'])) ?></td>
                <td><?= e(format_price($tl['renew_price'])) ?></td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($tlds)): ?>
              <tr><td colspan="4" class="text-center text-secondary py-3">Default rate: <?= e(format_price(12.99)) ?>/yr</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<script>
document.getElementById('bb-dom-mode')?.addEventListener('change', function () {
  document.getElementById('bb-epp-wrap')?.classList.toggle('d-none', this.value !== 'transfer');
});
document.getElementById('bb-dom-search-btn')?.addEventListener('click', async function () {
  const dom = (document.getElementById('bb-dom-search-in').value || '').trim();
  const out = document.getElementById('bb-dom-search-out');
  if (!dom) return;
  out.className = 'small mt-2 alert alert-secondary py-2 mb-0';
  out.textContent = 'Checking ' + dom + '...';
  try {
    const r = await fetch('<?= e(app_url('cart/domain-check')) ?>?domain=' + encodeURIComponent(dom));
    const d = await r.json();
    out.className = 'small mt-2 alert py-2 mb-0 ' + (d.available ? 'alert-success' : 'alert-warning');
    out.textContent = d.message || 'Checked';
    const orderIn = document.getElementById('bb-dom-order-input');
    if (orderIn && d.ok) orderIn.value = d.domain || dom;
  } catch (e) {
    out.className = 'small mt-2 alert alert-danger py-2 mb-0';
    out.textContent = 'Lookup failed.';
  }
});
</script>
<?php
$content = ob_get_clean();
require \App\Core\Theme::clientLayoutPath();
