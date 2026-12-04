<?php
ob_start();
$preDomain = trim((string) ($_GET['domain'] ?? ''));
$cyclesList = $cycles ?? [['name' => 'Monthly', 'price' => (float) ($product['monthly'] ?? 0), 'mult' => 1]];
$setupFeeVal = (float) ($setupFee ?? 0);
$curPrefix = (string) ($currency['prefix'] ?? '$');
$curSuffix = (string) ($currency['suffix'] ?? ' USD');
$taxRate = (float) ($taxRule['rate'] ?? 0);
$taxName = (string) ($taxRule['name'] ?? 'Tax');
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h5 fw-semibold mb-0">Configure &amp; Checkout — <?= e($product['name']) ?></h1>
  <a href="<?= e(app_url('cart')) ?>" class="btn btn-sm btn-outline-secondary">&larr; Back to Store</a>
</div>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<form method="post" action="<?= e(app_url('cart/checkout')) ?>" id="bb-checkout-form">
  <?= \App\Core\Csrf::field() ?>
  <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
  <div class="row g-3">
    <div class="col-lg-8">
      <div class="card mb-3">
        <div class="card-header"><h3 class="card-title">1. Product Configuration</h3></div>
        <div class="card-body row g-3">
          <div class="col-md-6"><label class="form-label">Domain Name</label><input type="text" name="domain" class="form-control" value="<?= e($preDomain) ?>" placeholder="example.com">
            <?php if (!empty($freeDomainCfg['mode'])): ?>
              <div class="form-text text-success fw-medium">
                <i class="bi bi-gift me-1"></i>Free Domain (<?= e($freeDomainCfg['mode'] === 'recurring' ? 'Recurring' : 'One-Time') ?>) included
                <?= !empty($freeDomainCfg['terms']) ? 'on ' . e(implode(', ', $freeDomainCfg['terms'])) : '' ?>
                <?= !empty($freeDomainCfg['tlds']) ? ' (' . e($freeDomainCfg['tlds']) . ')' : '' ?>
              </div>
            <?php endif; ?>
          </div>
          <div class="col-md-6">
            <label class="form-label">Billing Cycle</label>
            <select name="billing_cycle" id="bb-cycle" class="form-select">
              <?php foreach ($cyclesList as $cy): ?>
                <option value="<?= e($cy['name']) ?>" data-price="<?= (float) $cy['price'] ?>" data-mult="<?= (int) $cy['mult'] ?>">
                  <?= e($cy['name']) ?> — <?= e(format_currency((float) $cy['price'], $curPrefix, $curSuffix)) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="col-md-6">
            <label class="form-label">Promo Code (optional)</label>
            <div class="input-group">
              <input type="text" name="promo_code" id="bb-promo-input" class="form-control" placeholder="SAVE20">
              <button type="button" id="bb-promo-btn" class="btn btn-outline-primary">Apply</button>
            </div>
            <div id="bb-promo-msg" class="small mt-1"></div>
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
      </div>

      <?php if (!empty($configOptions)): ?>
        <div class="card mb-3">
          <div class="card-header"><h3 class="card-title">2. Configurable Options</h3></div>
          <div class="card-body row g-3">
            <?php foreach ($configOptions as $opt):
              $oid = (int) $opt['id'];
              $price = convert_currency((float) $opt['monthly_price']);
              $subs = json_decode((string) ($opt['sub_options'] ?? '[]'), true);
              $hasSubs = is_array($subs) && !empty($subs) && $opt['option_type'] === 'dropdown';
            ?>
              <div class="col-md-6">
                <label class="form-label small fw-medium"><?= e($opt['option_name']) ?><?= !$hasSubs ? ' (' . e(format_currency($price)) . '/mo)' : '' ?></label>
                <?php if ($opt['option_type'] === 'yesno'): ?>
                  <div class="form-check">
                    <input class="form-check-input bb-opt-input" type="checkbox" name="config_opt[<?= $oid ?>]" value="1" id="opt_<?= $oid ?>" data-price="<?= $price ?>">
                    <label class="form-check-label small" for="opt_<?= $oid ?>">Include (+<?= e(format_currency($price)) ?>/mo)</label>
                  </div>
                <?php elseif ($opt['option_type'] === 'quantity'): ?>
                  <input type="number" min="0" max="100" value="0" name="config_opt[<?= $oid ?>]" class="form-control form-control-sm bb-opt-qty" data-price="<?= $price ?>">
                <?php elseif ($hasSubs): ?>
                  <select name="config_opt[<?= $oid ?>]" class="form-select form-select-sm bb-opt-select" data-has-subs="1" data-price="0">
                    <option value="0" data-monthly="0" data-quarterly="0" data-semiannually="0" data-annually="0" data-biennially="0" data-triennially="0">None</option>
                    <?php foreach ($subs as $sIdx => $sv):
                      if (!empty($sv['hidden'])) continue;
                      $sm = convert_currency((float) ($sv['monthly'] ?? 0));
                      $sq = convert_currency((float) ($sv['quarterly'] ?? ($sv['monthly'] ?? 0) * 3));
                      $ss = convert_currency((float) ($sv['semiannually'] ?? ($sv['monthly'] ?? 0) * 6));
                      $sa = convert_currency((float) ($sv['annually'] ?? ($sv['monthly'] ?? 0) * 12));
                      $sb = convert_currency((float) ($sv['biennially'] ?? ($sv['monthly'] ?? 0) * 24));
                      $st = convert_currency((float) ($sv['triennially'] ?? ($sv['monthly'] ?? 0) * 36));
                    ?>
                      <option value="<?= $sIdx + 1 ?>"
                        data-price="<?= $sm ?>"
                        data-monthly="<?= $sm ?>"
                        data-quarterly="<?= $sq ?>"
                        data-semiannually="<?= $ss ?>"
                        data-annually="<?= $sa ?>"
                        data-biennially="<?= $sb ?>"
                        data-triennially="<?= $st ?>"><?= e($sv['name']) ?> (+<?= e(format_currency($sm)) ?>/mo)</option>
                    <?php endforeach; ?>
                  </select>
                <?php else: ?>
                  <select name="config_opt[<?= $oid ?>]" class="form-select form-select-sm bb-opt-select" data-has-subs="0" data-price="<?= $price ?>">
                    <option value="0">None ($0.00)</option>
                    <option value="1">Enable (+<?= e(format_currency($price)) ?>/mo)</option>
                  </select>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>

      <?php if (!empty($customFields)): ?>
        <div class="card mb-3">
          <div class="card-header"><h3 class="card-title">Additional Product Configuration</h3></div>
          <div class="card-body row g-3">
            <?php foreach ($customFields as $cf): $cfId = (int) $cf['id']; ?>
              <div class="col-md-6">
                <label class="form-label small fw-medium"><?= e($cf['field_name']) ?><?= !empty($cf['required']) ? ' *' : '' ?></label>
                <?php if ($cf['field_type'] === 'dropdown'):
                  $opts = array_filter(array_map('trim', explode(',', (string) ($cf['field_options'] ?? ''))));
                ?>
                  <select name="custom_field[<?= $cfId ?>]" class="form-select form-select-sm" <?= !empty($cf['required']) ? 'required' : '' ?>>
                    <?php foreach ($opts as $ov): ?><option value="<?= e($ov) ?>"><?= e($ov) ?></option><?php endforeach; ?>
                  </select>
                <?php elseif ($cf['field_type'] === 'tickbox'): ?>
                  <label class="form-check small"><input type="checkbox" name="custom_field[<?= $cfId ?>]" value="1" class="form-check-input"> <?= e($cf['description'] ?: $cf['field_name']) ?></label>
                <?php elseif ($cf['field_type'] === 'textarea'): ?>
                  <textarea name="custom_field[<?= $cfId ?>]" rows="2" class="form-control form-control-sm" <?= !empty($cf['required']) ? 'required' : '' ?>></textarea>
                <?php else: ?>
                  <input type="<?= $cf['field_type'] === 'password' ? 'password' : 'text' ?>" name="custom_field[<?= $cfId ?>]" class="form-control form-control-sm" <?= !empty($cf['required']) ? 'required' : '' ?>>
                <?php endif; ?>
                <?php if (!empty($cf['description']) && $cf['field_type'] !== 'tickbox'): ?><div class="form-text"><?= e($cf['description']) ?></div><?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>

      <?php if (!empty($addons)): ?>
        <div class="card mb-3">
          <div class="card-header"><h3 class="card-title">Available Product Addons</h3></div>
          <div class="card-body row g-2">
            <?php foreach ($addons as $ad): $aid = (int) $ad['id']; $ap = (float) $ad['price']; ?>
              <div class="col-md-6">
                <label class="border rounded p-2 d-flex align-items-start gap-2 w-100" style="cursor:pointer;">
                  <input type="checkbox" name="addons[]" value="<?= $aid ?>" class="form-check-input mt-1 bb-addon-check" data-price="<?= $ap ?>">
                  <span class="small">
                    <span class="fw-semibold d-block"><?= e($ad['name']) ?> (+<?= e(format_currency($ap)) ?> / <?= e($ad['billing_cycle']) ?>)</span>
                    <?php if (!empty($ad['description'])): ?><span class="text-secondary"><?= e($ad['description']) ?></span><?php endif; ?>
                  </span>
                </label>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>

      <?php if (empty($client)): ?>
        <div class="card">
          <div class="card-header d-flex justify-content-between"><h3 class="card-title">Account Details</h3><a href="<?= e(app_url('login')) ?>" class="small">Already registered? Login</a></div>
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

          <div class="d-flex justify-content-between mb-1"><span>Base Plan</span><span id="sum-base"><?= e(format_currency(0, $curPrefix, $curSuffix)) ?></span></div>
          <?php if ($setupFeeVal > 0): ?>
            <div class="d-flex justify-content-between mb-1"><span>Setup Fee</span><span><?= e(format_currency($setupFeeVal, $curPrefix, $curSuffix)) ?></span></div>
          <?php endif; ?>
          <div class="d-flex justify-content-between mb-1"><span>Options &amp; Addons</span><span id="sum-extras"><?= e(format_currency(0, $curPrefix, $curSuffix)) ?></span></div>
          <div class="d-flex justify-content-between mb-1 text-success" id="sum-disc-row" style="display:none !important;"><span>Discount</span><span id="sum-disc">-$0.00</span></div>
          <?php if ($taxRate > 0): ?>
            <div class="d-flex justify-content-between mb-1"><span><?= e($taxName) ?> (<?= e((string) $taxRate) ?>%)</span><span id="sum-tax">$0.00</span></div>
          <?php endif; ?>
          <hr class="my-2">
          <div class="d-flex justify-content-between fw-semibold fs-6 mb-3"><span>Total Due Today</span><span id="sum-total">$0.00</span></div>

          <?php if (\App\Core\Settings::get('allow_order_notes', '1') === '1'): ?>
            <div class="mb-3">
              <label class="form-label small mb-1">Order Notes (optional)</label>
              <textarea name="order_notes" rows="2" class="form-control form-control-sm" placeholder="Additional setup instructions..."></textarea>
            </div>
          <?php endif; ?>

          <?php if (\App\Core\Settings::get('enable_tos', '0') === '1'): $tosUrl = trim(\App\Core\Settings::get('tos_url', '')); ?>
            <label class="form-check mb-3 small">
              <input type="checkbox" name="tos_agreed" value="1" class="form-check-input" required>
              <span class="form-check-label">
                I have read and agree to the
                <?php if ($tosUrl !== ''): ?>
                  <a href="<?= e($tosUrl) ?>" target="_blank" rel="noopener">Terms of Service</a>
                <?php else: ?>
                  Terms of Service
                <?php endif; ?>
              </span>
            </label>
          <?php endif; ?>

          <button type="submit" class="btn btn-primary w-100">Complete Order &rarr;</button>
        </div>
      </div>
    </div>
  </div>
</form>

<script>
(function () {
  const taxRate = <?= json_encode($taxRate) ?>;
  const setupFee = <?= json_encode($setupFeeVal) ?>;
  const curPrefix = <?= json_encode($curPrefix) ?>;
  const curSuffix = <?= json_encode($curSuffix) ?>;
  const curRate = <?= json_encode((float) ($currency['rate'] ?? 1.0)) ?>;
  let activePromo = null;

  function fmtCur(v) { return curPrefix + Number(v).toFixed(2) + curSuffix; }

  function calc() {
    const cycleSel = document.getElementById('bb-cycle');
    const opt = cycleSel.options[cycleSel.selectedIndex];
    const base = parseFloat(opt.dataset.price || '0');
    const mult = parseInt(opt.dataset.mult || '1', 10);

    const cycleColMap = {
      'Monthly': 'monthly',
      'Quarterly': 'quarterly',
      'Semi-Annually': 'semiannually',
      'Annually': 'annually',
      'Biennially': 'biennially',
      'Triennially': 'triennially',
      'One Time': 'monthly'
    };
    const cycleKey = cycleColMap[opt.value] || 'monthly';

    let extras = 0;
    document.querySelectorAll('.bb-opt-input:checked').forEach(el => {
      extras += parseFloat(el.dataset.price || '0') * mult;
    });
    document.querySelectorAll('.bb-opt-qty').forEach(el => {
      const q = Math.max(0, parseInt(el.value || '0', 10));
      extras += parseFloat(el.dataset.price || '0') * q * mult;
    });
    document.querySelectorAll('.bb-opt-select').forEach(el => {
      if (el.dataset.hasSubs === '1') {
        const selOpt = el.options[el.selectedIndex];
        if (selOpt && el.value !== '0') {
          extras += parseFloat(selOpt.dataset[cycleKey] || selOpt.dataset.monthly || '0');
        }
      } else {
        const q = Math.max(0, parseInt(el.value || '0', 10));
        extras += parseFloat(el.dataset.price || '0') * q * mult;
      }
    });
    document.querySelectorAll('.bb-addon-check:checked').forEach(el => {
      extras += parseFloat(el.dataset.price || '0') * curRate;
    });

    let discount = 0;
    let effSetupFee = setupFee;
    if (activePromo) {
      if (activePromo.type === 'Percentage') {
        discount = +(base * (activePromo.value / 100)).toFixed(2);
      } else if (activePromo.type === 'Fixed Amount') {
        discount = Math.min(base, +(activePromo.value * curRate).toFixed(2));
      } else if (activePromo.type === 'Free Setup') {
        effSetupFee = 0;
      }
    }

    const subtotal = Math.max(0, base - discount) + effSetupFee + extras;
    const tax = taxRate > 0 ? +(subtotal * (taxRate / 100)).toFixed(2) : 0;
    const total = +(subtotal + tax).toFixed(2);

    document.getElementById('sum-base').textContent = fmtCur(base);
    document.getElementById('sum-extras').textContent = fmtCur(extras);
    const discRow = document.getElementById('sum-disc-row');
    if (discount > 0) {
      discRow.style.removeProperty('display');
      document.getElementById('sum-disc').textContent = '-' + fmtCur(discount);
    } else {
      discRow.style.setProperty('display', 'none', 'important');
    }
    const taxEl = document.getElementById('sum-tax');
    if (taxEl) taxEl.textContent = fmtCur(tax);
    document.getElementById('sum-total').textContent = fmtCur(total);
  }

  document.getElementById('bb-promo-btn')?.addEventListener('click', function () {
    const code = (document.getElementById('bb-promo-input').value || '').trim();
    const msgEl = document.getElementById('bb-promo-msg');
    const cycleSel = document.getElementById('bb-cycle');
    const cycleVal = cycleSel ? cycleSel.value : '';
    fetch('<?= e(app_url('cart/promo-check')) ?>?code=' + encodeURIComponent(code) + '&pid=<?= (int) $product['id'] ?>&cycle=' + encodeURIComponent(cycleVal))
      .then(r => r.json())
      .then(d => {
        activePromo = d.ok ? d : null;
        msgEl.className = 'small mt-1 ' + (d.ok ? 'text-success' : 'text-danger');
        msgEl.textContent = d.message || '';
        calc();
      });
  });

  document.getElementById('bb-cycle')?.addEventListener('change', calc);
  document.querySelectorAll('.bb-opt-input, .bb-opt-qty, .bb-opt-select, .bb-addon-check').forEach(el => {
    el.addEventListener('change', calc);
    el.addEventListener('input', calc);
  });
  calc();
})();
</script>
<?php
$content = ob_get_clean();
require \App\Core\Theme::clientLayoutPath();
