<?php
/** @var array $tlds @var ?array $client @var array $gateways @var array $taxRule @var ?string $error */
ob_start();
$preDomain = trim((string) ($_GET['domain'] ?? ''));
$preTld    = trim((string) ($_GET['tld'] ?? ''));
if ($preDomain === '' && $preTld !== '') {
    $preDomain = 'yourdomain.' . ltrim($preTld, '.');
}
$allowReg  = \App\Core\Settings::get('allow_domain_register', '1') === '1';
$allowTrn  = \App\Core\Settings::get('allow_domain_transfer', '1') === '1';
$reqMode   = ($_GET['mode'] ?? '') === 'transfer' ? 'transfer' : 'register';
$initMode  = ($reqMode === 'transfer' && $allowTrn) ? 'transfer' : ($allowReg ? 'register' : 'transfer');

$cur = active_currency();
$curPrefix = (string) ($cur['prefix'] ?? '$');
$curSuffix = (string) ($cur['suffix'] ?? ' USD');
$taxRate   = (float) ($taxRule['rate'] ?? 0);
$ns1Def = trim(\App\Core\Settings::get('default_ns1', 'ns1.boostonserver.com'));
$ns2Def = trim(\App\Core\Settings::get('default_ns2', 'ns2.boostonserver.com'));

$tldPricingMap = [];
foreach ($tlds as $tl) {
    $tldPricingMap[strtolower((string) $tl['tld'])] = [
        'reg' => round(convert_currency((float) ($tl['register_price'] ?? 12.99)), 2),
        'trn' => round(convert_currency((float) ($tl['transfer_price'] ?? 12.99)), 2),
        'ren' => round(convert_currency((float) ($tl['renew_price'] ?? 12.99)), 2),
    ];
}
$defaultUnit = round(convert_currency(12.99), 2);
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h4 fw-semibold mb-0">Domain Registration &amp; Transfer</h1>
    <div class="small text-secondary">Search domain availability, explore extension suggestions, or verify registrar unlock status before transfer.</div>
  </div>
  <a href="<?= e(app_url('cart')) ?>" class="btn btn-sm btn-outline-secondary">&larr; Back to Hosting Plans</a>
</div>

<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<div class="row g-3">
  <div class="col-lg-8">
    <div class="card mb-3">
      <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h3 class="card-title mb-0">Search &amp; Check Domain</h3>
        <div class="btn-group btn-group-sm" role="group">
          <?php if ($allowReg): ?>
            <button type="button" class="btn <?= $initMode === 'register' ? 'btn-primary' : 'btn-outline-secondary' ?> bb-mode-tab" data-mode="register">Register New</button>
          <?php endif; ?>
          <?php if ($allowTrn): ?>
            <button type="button" class="btn <?= $initMode === 'transfer' ? 'btn-primary' : 'btn-outline-secondary' ?> bb-mode-tab" data-mode="transfer">Transfer Domain</button>
          <?php endif; ?>
        </div>
      </div>
      <div class="card-body">
        <form id="bb-dom-search-form" class="input-group">
          <input type="text" id="bb-dom-search-in" class="form-control" value="<?= e($preDomain) ?>" placeholder="<?= $initMode === 'transfer' ? 'Enter domain to transfer (e.g. mybrand.com)' : 'Search domain name or keyword (e.g. mybrand or mybrand.com)' ?>">
          <button type="submit" id="bb-dom-search-btn" class="btn btn-primary px-4"><i class="bi bi-search me-1"></i> Check</button>
        </form>

        <div id="bb-dom-search-out" class="mt-3 d-none"></div>
        <div id="bb-dom-suggestions" class="mt-3 d-none">
          <div class="small fw-semibold text-secondary mb-2">Suggested Extensions</div>
          <div class="row g-2" id="bb-dom-sug-grid"></div>
        </div>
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
                <?php if ($allowReg): ?>
                  <option value="register" <?= $initMode === 'register' ? 'selected' : '' ?>>Register New</option>
                <?php endif; ?>
                <?php if ($allowTrn): ?>
                  <option value="transfer" <?= $initMode === 'transfer' ? 'selected' : '' ?>>Transfer Domain</option>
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

            <div class="col-12 <?= $initMode === 'transfer' ? '' : 'd-none' ?>" id="bb-epp-wrap">
              <div class="border rounded p-3 bg-body-tertiary">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                  <span class="small fw-semibold"><i class="bi bi-shield-lock me-1"></i>Domain Transfer Requirements</span>
                  <span id="bb-transfer-lock-badge" class="badge text-bg-secondary">Click Check above to verify unlock status</span>
                </div>
                <label class="form-label small mb-1">EPP / Authorization Code *</label>
                <input type="text" name="epp_code" id="bb-epp-input" class="form-control form-control-sm" minlength="4" placeholder="Enter EPP / Auth code from your current registrar" <?= $initMode === 'transfer' ? 'required' : '' ?>>
                <div class="form-text">Your domain must be unlocked at your current registrar before transfer can succeed.</div>
              </div>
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

          <div class="d-flex flex-wrap gap-2 mt-3">
            <button type="submit" class="btn btn-primary" id="bb-dom-submit-btn">Place Domain Order &rarr;</button>
            <button type="submit" formaction="<?= e(app_url('cart/add')) ?>" formnovalidate class="btn btn-outline-primary">
              <i class="bi bi-cart-plus me-1"></i>Add to Cart
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="card mb-3">
      <div class="card-header"><h3 class="card-title mb-0">Order Summary</h3></div>
      <div class="card-body small">
        <div class="d-flex justify-content-between mb-1"><span class="text-secondary">Domain:</span><span class="fw-semibold" id="bb-sum-dom">&mdash;</span></div>
        <div class="d-flex justify-content-between mb-1"><span class="text-secondary">Action:</span><span id="bb-sum-mode">Register</span></div>
        <div class="d-flex justify-content-between mb-2"><span class="text-secondary">Period:</span><span id="bb-sum-years">1 Year</span></div>
        <hr class="my-2">
        <div class="d-flex justify-content-between mb-1"><span class="text-secondary">Subtotal:</span><span id="bb-sum-sub"><?= e(format_currency($defaultUnit, $curPrefix, $curSuffix)) ?></span></div>
        <?php if ($taxRate > 0): ?>
          <div class="d-flex justify-content-between mb-1"><span class="text-secondary">Tax (<?= e((string) $taxRate) ?>%):</span><span id="bb-sum-tax"><?= e(format_currency(0, $curPrefix, $curSuffix)) ?></span></div>
        <?php endif; ?>
        <div class="d-flex justify-content-between fs-6 fw-semibold pt-2 border-top mt-2">
          <span>Total Due:</span>
          <span class="text-primary" id="bb-sum-tot"><?= e(format_currency($defaultUnit, $curPrefix, $curSuffix)) ?></span>
        </div>
      </div>
    </div>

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
(() => {
  const pricingMap = <?= json_encode($tldPricingMap, JSON_UNESCAPED_SLASHES) ?>;
  const defUnit = <?= json_encode($defaultUnit) ?>;
  const taxRate = <?= json_encode($taxRate) ?>;
  const curPre  = <?= json_encode($curPrefix) ?>;
  const curSuf  = <?= json_encode($curSuffix) ?>;

  const modeSel  = document.getElementById('bb-dom-mode');
  const yearsSel = document.getElementById('bb-dom-years');
  const orderIn  = document.getElementById('bb-dom-order-input');
  const searchIn = document.getElementById('bb-dom-search-in');
  const eppWrap  = document.getElementById('bb-epp-wrap');
  const eppIn    = document.getElementById('bb-epp-input');
  const lockBdg  = document.getElementById('bb-transfer-lock-badge');

  function fmt(n) { return curPre + Number(n || 0).toFixed(2) + curSuf; }
  function esc(s) { return String(s || '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])); }

  function setMode(m) {
    if (modeSel) modeSel.value = m;
    document.querySelectorAll('.bb-mode-tab').forEach(b => {
      const on = b.dataset.mode === m;
      b.classList.toggle('btn-primary', on);
      b.classList.toggle('btn-outline-secondary', !on);
    });
    const isTrn = m === 'transfer';
    eppWrap?.classList.toggle('d-none', !isTrn);
    if (eppIn) eppIn.required = isTrn;
    if (searchIn) searchIn.placeholder = isTrn
      ? 'Enter domain to transfer (e.g. mybrand.com)'
      : 'Search domain name or keyword (e.g. mybrand or mybrand.com)';
    updateSummary();
  }

  function updateSummary() {
    const dom = (orderIn?.value || '').trim().toLowerCase();
    const mode = modeSel?.value || 'register';
    const yrs = parseInt(yearsSel?.value || '1', 10) || 1;
    let unit = defUnit;
    if (dom.includes('.')) {
      const tld = '.' + dom.split('.').slice(1).join('.');
      if (pricingMap[tld]) {
        unit = mode === 'transfer' ? pricingMap[tld].trn : pricingMap[tld].reg;
      }
    }
    const sub = Math.round(unit * yrs * 100) / 100;
    const tax = taxRate > 0 ? Math.round(sub * (taxRate / 100) * 100) / 100 : 0;
    const tot = Math.round((sub + tax) * 100) / 100;

    document.getElementById('bb-sum-dom').textContent = dom || '—';
    document.getElementById('bb-sum-mode').textContent = mode === 'transfer' ? 'Transfer' : 'Register';
    document.getElementById('bb-sum-years').textContent = yrs + (yrs > 1 ? ' Years' : ' Year');
    document.getElementById('bb-sum-sub').textContent = fmt(sub);
    const taxEl = document.getElementById('bb-sum-tax');
    if (taxEl) taxEl.textContent = fmt(tax);
    document.getElementById('bb-sum-tot').textContent = fmt(tot);
  }

  document.querySelectorAll('.bb-mode-tab').forEach(b => b.addEventListener('click', () => setMode(b.dataset.mode)));
  modeSel?.addEventListener('change', () => setMode(modeSel.value));
  yearsSel?.addEventListener('change', updateSummary);
  orderIn?.addEventListener('input', updateSummary);

  async function runCheck() {
    const dom = (searchIn?.value || '').trim();
    const out = document.getElementById('bb-dom-search-out');
    const sugBox = document.getElementById('bb-dom-suggestions');
    const sugGrid = document.getElementById('bb-dom-sug-grid');
    if (!dom) return;

    const mode = modeSel?.value || 'register';
    out.className = 'mt-3 alert alert-secondary py-2 small mb-0';
    out.innerHTML = '<i class="bi bi-hourglass-split me-1"></i> Checking ' + esc(dom) + ' via RDAP &amp; DNS...';
    sugBox?.classList.add('d-none');

    try {
      const r = await fetch('<?= e(app_url('cart/domain-check')) ?>?domain=' + encodeURIComponent(dom) + '&mode=' + encodeURIComponent(mode));
      const d = await r.json();
      if (!d.ok) {
        out.className = 'mt-3 alert alert-danger py-2 small mb-0';
        out.textContent = d.message || 'Invalid domain.';
        return;
      }

      if (orderIn) orderIn.value = d.domain;
      if (searchIn) searchIn.value = d.domain;
      updateSummary();

      // Update Transfer Lock status badge
      if (lockBdg) {
        if (d.available) {
          lockBdg.className = 'badge text-bg-warning';
          lockBdg.textContent = 'Domain not registered (use Register New)';
        } else if (d.transfer_locked === true) {
          lockBdg.className = 'badge text-bg-danger';
          lockBdg.textContent = 'LOCKED (clientTransferProhibited)';
        } else if (d.transfer_locked === false) {
          lockBdg.className = 'badge text-bg-success';
          lockBdg.textContent = 'UNLOCKED — Ready to Transfer';
        } else {
          lockBdg.className = 'badge text-bg-secondary';
          lockBdg.textContent = 'Lock status unavailable via RDAP — verify at registrar';
        }
      }

      let badgeCls = d.available ? 'alert-success' : (d.transfer_locked === true ? 'alert-danger' : 'alert-warning');
      if (mode === 'transfer' && !d.available && d.transfer_locked === false) badgeCls = 'alert-success';

      let actionBtn = '';
      if (d.available) {
        actionBtn = '<button type="button" class="btn btn-sm btn-success bb-pick-dom" data-dom="' + esc(d.domain) + '" data-mode="register">Select (' + esc(d.register_price) + '/yr)</button>';
      } else if (d.transfer_locked !== true) {
        actionBtn = '<button type="button" class="btn btn-sm btn-primary bb-pick-dom" data-dom="' + esc(d.domain) + '" data-mode="transfer">Transfer (' + esc(d.transfer_price) + '/yr)</button>';
      }

      const regNote = d.current_registrar ? '<div class="text-secondary mt-1">Current Registrar: <strong>' + esc(d.current_registrar) + '</strong></div>' : '';
      out.className = 'mt-3 alert py-2 px-3 small mb-0 ' + badgeCls;
      out.innerHTML = '<div class="d-flex flex-wrap justify-content-between align-items-center gap-2"><div><div class="fw-semibold">' + esc(d.message) + '</div>' + regNote + '</div>' + actionBtn + '</div>';

      if (Array.isArray(d.suggestions) && d.suggestions.length > 0 && sugGrid && sugBox) {
        sugGrid.innerHTML = d.suggestions.map(s => {
          const stBadge = s.available
            ? '<span class="badge text-bg-success-subtle text-success border">Available</span>'
            : '<span class="badge text-bg-secondary-subtle text-secondary border">Taken</span>';
          const btn = s.available
            ? '<button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 bb-pick-dom" data-dom="' + esc(s.domain) + '" data-mode="register">' + esc(s.register_price) + '</button>'
            : '<button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 bb-pick-dom" data-dom="' + esc(s.domain) + '" data-mode="transfer">Transfer</button>';
          return '<div class="col-md-6"><div class="border rounded px-2 py-2 d-flex justify-content-between align-items-center gap-2 small"><div><span class="fw-medium">' + esc(s.domain) + '</span> ' + stBadge + '</div>' + btn + '</div></div>';
        }).join('');
        sugBox.classList.remove('d-none');
      }

      document.querySelectorAll('.bb-pick-dom').forEach(btn => {
        btn.addEventListener('click', () => {
          if (orderIn) orderIn.value = btn.dataset.dom;
          setMode(btn.dataset.mode || 'register');
          orderIn?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        });
      });
    } catch (e) {
      out.className = 'mt-3 alert alert-danger py-2 small mb-0';
      out.textContent = 'Lookup failed.';
    }
  }

  document.getElementById('bb-dom-search-form')?.addEventListener('submit', (e) => { e.preventDefault(); runCheck(); });
  updateSummary();
  if (searchIn?.value && !searchIn.value.startsWith('yourdomain.')) runCheck();
})();
</script>
<?php
$content = ob_get_clean();
require \App\Core\Theme::clientLayoutPath();
