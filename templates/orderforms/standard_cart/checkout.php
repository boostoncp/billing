<?php
ob_start();
$preDomain = trim((string) ($_GET['domain'] ?? ''));
$preSld = '';
$preTld = '';
if ($preDomain !== '' && str_contains($preDomain, '.')) {
    [$preSld, $rest] = explode('.', $preDomain, 2);
    $preTld = '.' . strtolower($rest);
}
$cyclesList = $cycles ?? [['name' => 'Monthly', 'price' => (float) ($product['monthly'] ?? 0), 'mult' => 1]];
$setupFeeVal = (float) ($setupFee ?? 0);
$curPrefix = (string) ($currency['prefix'] ?? '$');
$curSuffix = (string) ($currency['suffix'] ?? ' USD');
$taxRate = (float) ($taxRule['rate'] ?? 0);
$taxName = (string) ($taxRule['name'] ?? 'Tax');

$isVpsOrNoDom = !empty($isServerProduct) || empty($requireDomain);
$cliDoms = $clientDomains ?? [];
$tldOpts = !empty($tlds) ? $tlds : [['tld' => '.com', 'register' => 12.99, 'transfer' => 12.99, 'renew' => 13.99]];
$freeCfg = $freeDomainCfg ?? ['mode' => '', 'terms' => [], 'tlds' => []];
$freeTldsArr = is_array($freeCfg['tlds'] ?? null) ? $freeCfg['tlds'] : [];

if ($isVpsOrNoDom) {
    $defaultMode = !empty($cliDoms) ? 'vps_subdomain' : 'vps_custom';
} elseif ($preDomain !== '' && empty($preTld)) {
    $defaultMode = 'existing';
} else {
    $defaultMode = 'register';
}
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">Configure &amp; Checkout — <?= e($product['name']) ?></h1>
    <div class="small text-secondary"><?= e($product['group_name'] ?? 'Service') ?></div>
  </div>
  <a href="<?= e(app_url('cart')) ?>" class="btn btn-sm btn-outline-secondary">&larr; Back to Store</a>
</div>

<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>
<?php $orderStep = 2; require base_path('templates/orderforms/standard_cart/_stepper.php'); ?>
<?php if (!empty($outOfStock)): ?>
  <div class="alert alert-danger py-2 small"><i class="bi bi-exclamation-octagon me-1"></i> This product is currently out of stock and cannot be ordered.</div>
<?php endif; ?>

<form method="post" action="<?= e(app_url('cart/checkout')) ?>" id="bb-checkout-form">
  <?= \App\Core\Csrf::field() ?>
  <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
  <input type="hidden" name="domain_mode" id="bb-domain-mode" value="<?= e($defaultMode) ?>">

  <div class="row g-3">
    <div class="col-lg-8">

      <!-- 1. Smart Domain / Hostname Selector -->
      <div class="card mb-3">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
          <h3 class="card-title mb-0">
            <i class="bi bi-globe2 me-1 text-primary"></i>
            <?= $isVpsOrNoDom ? '1. Server Hostname &amp; Domain Setup' : '1. Choose a Domain Name' ?>
          </h3>
          <?php if (!empty($freeCfg['mode'])): ?>
            <span class="badge bg-success-subtle text-success border border-success-subtle">
              <i class="bi bi-gift me-1"></i>Free Domain (<?= e($freeCfg['mode'] === 'recurring' ? 'Recurring' : '1st Year') ?>)
              <?= !empty($freeCfg['terms']) ? 'on ' . e(implode(', ', $freeCfg['terms'])) : '' ?>
              <?= !empty($freeTldsArr) ? ' (' . e(implode(', ', $freeTldsArr)) . ')' : '' ?>
            </span>
          <?php endif; ?>
        </div>
        <div class="card-body">
          <?php if ($isVpsOrNoDom): ?>
            <!-- VPS / Server Multi-Option Hostname Pills -->
            <div class="btn-group btn-group-sm flex-wrap mb-3" role="group">
              <?php if (!empty($cliDoms)): ?>
                <button type="button" class="btn btn-outline-primary bb-dom-tab <?= $defaultMode === 'vps_subdomain' ? 'active' : '' ?>" data-mode="vps_subdomain">
                  <i class="bi bi-diagram-3 me-1"></i>Subdomain on Your Domain
                </button>
              <?php endif; ?>
              <button type="button" class="btn btn-outline-primary bb-dom-tab <?= $defaultMode === 'vps_custom' ? 'active' : '' ?>" data-mode="vps_custom">
                <i class="bi bi-hdd-network me-1"></i>Custom / Auto Hostname
              </button>
              <button type="button" class="btn btn-outline-primary bb-dom-tab <?= $defaultMode === 'register' ? 'active' : '' ?>" data-mode="register">
                <i class="bi bi-plus-circle me-1"></i>Register New Domain
              </button>
            </div>

            <?php if (!empty($cliDoms)): ?>
              <div class="bb-dom-pane <?= $defaultMode === 'vps_subdomain' ? '' : 'd-none' ?>" data-pane="vps_subdomain">
                <label class="form-label small fw-medium">Build Hostname Using Your Existing Domain</label>
                <div class="input-group input-group-sm mb-2">
                  <input type="text" name="hostname_prefix" id="bb-host-prefix" class="form-control" value="vps1" placeholder="vps1 / srv1">
                  <span class="input-group-text">.</span>
                  <select name="hostname_base_domain" id="bb-host-base" class="form-select">
                    <?php foreach ($cliDoms as $cd): ?>
                      <option value="<?= e($cd) ?>"><?= e($cd) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="small text-secondary">Hostname Preview: <code id="bb-host-preview" class="fw-semibold text-primary">vps1.<?= e($cliDoms[0]) ?></code></div>
              </div>
            <?php endif; ?>

            <div class="bb-dom-pane <?= $defaultMode === 'vps_custom' ? '' : 'd-none' ?>" data-pane="vps_custom">
              <label class="form-label small fw-medium">Custom FQDN Hostname <?= empty($requireDomain) ? '<span class="text-secondary fw-normal">(Optional)</span>' : '*' ?></label>
              <div class="input-group input-group-sm">
                <input type="text" name="custom_hostname" id="bb-custom-host" class="form-control" value="<?= e($preDomain) ?>" placeholder="server1.yourdomain.com">
                <button type="button" class="btn btn-outline-secondary" id="bb-gen-host">
                  <i class="bi bi-magic me-1"></i>Auto-Generate
                </button>
              </div>
              <div class="form-text">Enter any hostname (e.g. <code>node1.yourdomain.com</code>) or click Auto-Generate for an instant hostname.</div>
            </div>
          <?php else: ?>
            <!-- Standard Hosting 3-Mode Domain Tabs -->
            <div class="btn-group btn-group-sm flex-wrap mb-3" role="group">
              <button type="button" class="btn btn-outline-primary bb-dom-tab <?= $defaultMode === 'register' ? 'active' : '' ?>" data-mode="register">
                <i class="bi bi-search me-1"></i>Register a New Domain
              </button>
              <button type="button" class="btn btn-outline-primary bb-dom-tab <?= $defaultMode === 'transfer' ? 'active' : '' ?>" data-mode="transfer">
                <i class="bi bi-arrow-left-right me-1"></i>Transfer Domain
              </button>
              <button type="button" class="btn btn-outline-primary bb-dom-tab <?= $defaultMode === 'existing' ? 'active' : '' ?>" data-mode="existing">
                <i class="bi bi-check2-circle me-1"></i>Use Existing Domain
              </button>
            </div>
          <?php endif; ?>

          <!-- Register / Transfer Pane (Shared cleanly) -->
          <div class="bb-dom-pane <?= in_array($defaultMode, ['register', 'transfer'], true) ? '' : 'd-none' ?>" data-pane="register-transfer">
            <label class="form-label small fw-medium" id="bb-reg-label">
              <?= $defaultMode === 'transfer' ? 'Enter Domain to Transfer' : 'Search &amp; Register a New Domain' ?>
            </label>
            <div class="input-group input-group-sm">
              <input type="text" name="domain_sld" id="bb-dom-sld" class="form-control" value="<?= e($preSld) ?>" placeholder="yourdomain">
              <select name="domain_tld" id="bb-dom-tld" class="form-select" style="max-width:170px;">
                <?php foreach ($tldOpts as $tl): ?>
                  <option value="<?= e($tl['tld']) ?>"
                    data-reg="<?= (float) $tl['register'] ?>"
                    data-trn="<?= (float) $tl['transfer'] ?>"
                    <?= $preTld === $tl['tld'] ? 'selected' : '' ?>>
                    <?= e($tl['tld']) ?> (<?= e(format_currency((float) $tl['register'], $curPrefix, $curSuffix)) ?>)
                  </option>
                <?php endforeach; ?>
              </select>
              <button type="button" class="btn btn-primary" id="bb-dom-check-btn">Check</button>
            </div>
            <div id="bb-dom-check-msg" class="small mt-2"></div>
            <div class="mt-2 <?= $defaultMode === 'transfer' ? '' : 'd-none' ?>" id="bb-epp-wrap">
              <input type="text" name="epp_code" id="bb-epp-input" class="form-control form-control-sm" minlength="4" placeholder="EPP / Authorization Code (required for transfers)" <?= $defaultMode === 'transfer' ? 'required' : '' ?>>
            </div>
          </div>

          <?php if (!$isVpsOrNoDom): ?>
            <!-- Existing Domain Pane -->
            <div class="bb-dom-pane <?= $defaultMode === 'existing' ? '' : 'd-none' ?>" data-pane="existing">
              <?php if (!empty($cliDoms)): ?>
                <div class="mb-2">
                  <div class="small text-secondary mb-1">Your Existing Domains (click to select):</div>
                  <div class="d-flex flex-wrap gap-1">
                    <?php foreach ($cliDoms as $cd): ?>
                      <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 bb-pick-existing" data-dom="<?= e($cd) ?>"><?= e($cd) ?></button>
                    <?php endforeach; ?>
                  </div>
                </div>
              <?php endif; ?>
              <label class="form-label small fw-medium">Enter Your Existing Domain *</label>
              <input type="text" name="existing_domain" id="bb-existing-dom" class="form-control form-control-sm" value="<?= e($preDomain) ?>" placeholder="example.com">
              <div class="form-text">You will need to point your domain nameservers to our servers after activation.</div>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- 2. Billing Cycle, Promo & Payment -->
      <div class="card mb-3">
        <div class="card-header"><h3 class="card-title mb-0">2. Billing Cycle &amp; Payment</h3></div>
        <div class="card-body row g-3">
          <div class="col-md-6">
            <label class="form-label small fw-medium">Billing Cycle</label>
            <select name="billing_cycle" id="bb-cycle" class="form-select form-select-sm">
              <?php foreach ($cyclesList as $cy): ?>
                <option value="<?= e($cy['name']) ?>" data-price="<?= (float) $cy['price'] ?>" data-mult="<?= (int) $cy['mult'] ?>">
                  <?= e($cy['name']) ?> — <?= e(format_currency((float) $cy['price'], $curPrefix, $curSuffix)) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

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
              <input type="text" name="promo_code" id="bb-promo-input" class="form-control" placeholder="SAVE20">
              <button type="button" id="bb-promo-btn" class="btn btn-outline-primary">Apply</button>
            </div>
            <div id="bb-promo-msg" class="small mt-1"></div>
          </div>
        </div>
      </div>

      <?php if (!empty($configOptions)): ?>
        <div class="card mb-3">
          <div class="card-header"><h3 class="card-title mb-0">3. Configurable Options</h3></div>
          <div class="card-body row g-3">
            <?php foreach ($configOptions as $opt):
              $oid = (int) $opt['id'];
              $oType = (string) ($opt['option_type'] ?? 'dropdown');
              [, $optLabel] = \App\Services\ConfigOptionsService::splitNameLabel((string) $opt['option_name']);
              $subs = is_array($opt['parsed_subs'] ?? null) ? $opt['parsed_subs'] : \App\Services\ConfigOptionsService::parseSubOptions((string) ($opt['sub_options'] ?? '[]'), true);
              $hasSubs = !empty($subs) && in_array($oType, ['dropdown', 'radio'], true);
              $unitSub = !$hasSubs && !empty($subs) ? $subs[0] : [];
              $unitBaseM = max(0.0, (float) ($opt['monthly_price'] ?? 0));
              $unitPrices = !empty($unitSub)
                ? \App\Services\ConfigOptionsService::subCyclePrices($unitSub, $unitBaseM)
                : ['monthly' => $unitBaseM, 'quarterly' => $unitBaseM * 3, 'semiannually' => $unitBaseM * 6, 'annually' => $unitBaseM * 12, 'biennially' => $unitBaseM * 24, 'triennially' => $unitBaseM * 36];
              $um = round(convert_currency($unitPrices['monthly']), 2);
              $uq = round(convert_currency($unitPrices['quarterly']), 2);
              $us = round(convert_currency($unitPrices['semiannually']), 2);
              $ua = round(convert_currency($unitPrices['annually']), 2);
              $ub = round(convert_currency($unitPrices['biennially']), 2);
              $ut = round(convert_currency($unitPrices['triennially']), 2);
              $qMin = max(0, (int) ($opt['qty_minimum'] ?? 0));
              $qMax = max(0, (int) ($opt['qty_maximum'] ?? 0));
            ?>
              <div class="col-md-6">
                <label class="form-label small fw-medium">
                  <?= e($optLabel) ?>
                  <?php if (!$hasSubs): ?>
                    <span class="text-secondary fw-normal bb-opt-unit-lbl" data-oid="<?= $oid ?>" data-monthly="<?= $um ?>" data-quarterly="<?= $uq ?>" data-semiannually="<?= $us ?>" data-annually="<?= $ua ?>" data-biennially="<?= $ub ?>" data-triennially="<?= $ut ?>">(<?= e(format_currency($um, $curPrefix, $curSuffix)) ?>/mo)</span>
                  <?php endif; ?>
                </label>
                <?php if ($oType === 'yesno'): ?>
                  <div class="form-check">
                    <input class="form-check-input bb-opt-input" type="checkbox" name="config_opt[<?= $oid ?>]" value="1" id="opt_<?= $oid ?>" data-label="<?= e($optLabel) ?>" data-price="<?= $um ?>" data-monthly="<?= $um ?>" data-quarterly="<?= $uq ?>" data-semiannually="<?= $us ?>" data-annually="<?= $ua ?>" data-biennially="<?= $ub ?>" data-triennially="<?= $ut ?>">
                    <label class="form-check-label small" for="opt_<?= $oid ?>">Include <span class="text-secondary bb-opt-dyn-price">(+<?= e(format_currency($um, $curPrefix, $curSuffix)) ?>/mo)</span></label>
                  </div>
                <?php elseif ($oType === 'quantity'): ?>
                  <div class="input-group input-group-sm">
                    <input type="number" min="<?= $qMin ?>" <?= $qMax > 0 ? 'max="' . $qMax . '"' : '' ?> value="<?= $qMin ?>" name="config_opt[<?= $oid ?>]" class="form-control bb-opt-qty" data-label="<?= e($optLabel) ?>" data-price="<?= $um ?>" data-monthly="<?= $um ?>" data-quarterly="<?= $uq ?>" data-semiannually="<?= $us ?>" data-annually="<?= $ua ?>" data-biennially="<?= $ub ?>" data-triennially="<?= $ut ?>">
                    <span class="input-group-text text-secondary"><?= $qMax > 0 ? "{$qMin}-{$qMax}" : "Min {$qMin}" ?></span>
                  </div>
                <?php elseif ($oType === 'radio' && $hasSubs): ?>
                  <div class="d-flex flex-column gap-1">
                    <label class="form-check small mb-0">
                      <input type="radio" name="config_opt[<?= $oid ?>]" value="0" class="form-check-input bb-opt-radio" data-label="<?= e($optLabel) ?>" data-subname="None" data-monthly="0" data-quarterly="0" data-semiannually="0" data-annually="0" data-biennially="0" data-triennially="0" checked>
                      <span class="form-check-label">None (<?= e(format_currency(0, $curPrefix, $curSuffix)) ?>)</span>
                    </label>
                    <?php foreach ($subs as $sv):
                      $sVal = (int) ($sv['orig_idx'] ?? 0) + 1;
                      $sp = \App\Services\ConfigOptionsService::subCyclePrices($sv, $unitBaseM);
                      $sm = round(convert_currency($sp['monthly']), 2);
                      $sq = round(convert_currency($sp['quarterly']), 2);
                      $ss = round(convert_currency($sp['semiannually']), 2);
                      $sa = round(convert_currency($sp['annually']), 2);
                      $sb = round(convert_currency($sp['biennially']), 2);
                      $st = round(convert_currency($sp['triennially']), 2);
                      [, $subLabel] = \App\Services\ConfigOptionsService::splitNameLabel((string) ($sv['name'] ?? 'Option'));
                    ?>
                      <label class="form-check small mb-0">
                        <input type="radio" name="config_opt[<?= $oid ?>]" value="<?= $sVal ?>" class="form-check-input bb-opt-radio" data-label="<?= e($optLabel) ?>" data-subname="<?= e($subLabel) ?>" data-monthly="<?= $sm ?>" data-quarterly="<?= $sq ?>" data-semiannually="<?= $ss ?>" data-annually="<?= $sa ?>" data-biennially="<?= $sb ?>" data-triennially="<?= $st ?>">
                        <span class="form-check-label"><?= e($subLabel) ?> <span class="text-secondary bb-radio-dyn" data-subname="<?= e($subLabel) ?>">(+<?= e(format_currency($sm, $curPrefix, $curSuffix)) ?>/mo)</span></span>
                      </label>
                    <?php endforeach; ?>
                  </div>
                <?php elseif ($hasSubs): ?>
                  <select name="config_opt[<?= $oid ?>]" class="form-select form-select-sm bb-opt-select" data-has-subs="1" data-label="<?= e($optLabel) ?>" data-price="0">
                    <option value="0" data-subname="None" data-monthly="0" data-quarterly="0" data-semiannually="0" data-annually="0" data-biennially="0" data-triennially="0">None</option>
                    <?php foreach ($subs as $sv):
                      $sVal = (int) ($sv['orig_idx'] ?? 0) + 1;
                      $sp = \App\Services\ConfigOptionsService::subCyclePrices($sv, $unitBaseM);
                      $sm = round(convert_currency($sp['monthly']), 2);
                      $sq = round(convert_currency($sp['quarterly']), 2);
                      $ss = round(convert_currency($sp['semiannually']), 2);
                      $sa = round(convert_currency($sp['annually']), 2);
                      $sb = round(convert_currency($sp['biennially']), 2);
                      $st = round(convert_currency($sp['triennially']), 2);
                      [, $subLabel] = \App\Services\ConfigOptionsService::splitNameLabel((string) ($sv['name'] ?? 'Option'));
                    ?>
                      <option value="<?= $sVal ?>" data-subname="<?= e($subLabel) ?>" data-price="<?= $sm ?>" data-monthly="<?= $sm ?>" data-quarterly="<?= $sq ?>" data-semiannually="<?= $ss ?>" data-annually="<?= $sa ?>" data-biennially="<?= $sb ?>" data-triennially="<?= $st ?>"><?= e($subLabel) ?> (+<?= e(format_currency($sm, $curPrefix, $curSuffix)) ?>/mo)</option>
                    <?php endforeach; ?>
                  </select>
                <?php else: ?>
                  <select name="config_opt[<?= $oid ?>]" class="form-select form-select-sm bb-opt-select" data-has-subs="0" data-label="<?= e($optLabel) ?>" data-price="<?= $um ?>" data-monthly="<?= $um ?>" data-quarterly="<?= $uq ?>" data-semiannually="<?= $us ?>" data-annually="<?= $ua ?>" data-biennially="<?= $ub ?>" data-triennially="<?= $ut ?>">
                    <option value="0">None (<?= e(format_currency(0, $curPrefix, $curSuffix)) ?>)</option>
                    <option value="1" class="bb-opt-enable-opt">Enable (+<?= e(format_currency($um, $curPrefix, $curSuffix)) ?>/mo)</option>
                  </select>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>

      <?php if (!empty($customFields)): ?>
        <div class="card mb-3">
          <div class="card-header"><h3 class="card-title mb-0">Additional Product Configuration</h3></div>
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
          <div class="card-header"><h3 class="card-title mb-0">Available Product Addons</h3></div>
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
          <div class="card-body">
            <?php require base_path('templates/orderforms/standard_cart/_customer_auth.php'); ?>
          </div>
        </div>
      <?php endif; ?>
    </div>

    <div class="col-lg-4">
      <div class="card">
        <div class="card-header"><h3 class="card-title mb-0">Order Summary</h3></div>
        <div class="card-body small">
          <div class="fw-semibold mb-1"><?= e($product['name']) ?></div>
          <div class="text-secondary mb-3"><?= e($product['group_name'] ?? 'Service') ?></div>

          <div class="d-flex justify-content-between mb-1"><span>Base Plan</span><span id="sum-base"><?= e(format_currency(0, $curPrefix, $curSuffix)) ?></span></div>
          <?php if ($setupFeeVal > 0): ?>
            <div class="d-flex justify-content-between mb-1"><span>Setup Fee</span><span><?= e(format_currency($setupFeeVal, $curPrefix, $curSuffix)) ?></span></div>
          <?php endif; ?>
          <div class="d-flex justify-content-between mb-1 d-none" id="sum-dom-row">
            <span id="sum-dom-label">Domain Registration</span>
            <span id="sum-dom-val">$0.00</span>
          </div>
          <div class="d-flex justify-content-between mb-1"><span>Options &amp; Addons</span><span id="sum-extras"><?= e(format_currency(0, $curPrefix, $curSuffix)) ?></span></div>
          <div id="sum-cfg-breakdown" class="ps-2 border-start mb-2 d-none" style="font-size:.78rem;"></div>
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

          <button type="submit" class="btn btn-primary w-100" <?= !empty($outOfStock) ? 'disabled' : '' ?>>Complete Order &rarr;</button>
          <button type="submit" formaction="<?= e(app_url('cart/add')) ?>" formnovalidate class="btn btn-outline-primary btn-sm w-100 mt-2" <?= !empty($outOfStock) ? 'disabled' : '' ?>>
            <i class="bi bi-cart-plus me-1"></i>Add to Cart &amp; Continue
          </button>
        </div>
      </div>
    </div>
  </div>
</form>

<script>
(function () {
  const taxRate   = <?= json_encode($taxRate) ?>;
  const setupFee  = <?= json_encode($setupFeeVal) ?>;
  const curPrefix = <?= json_encode($curPrefix) ?>;
  const curSuffix = <?= json_encode($curSuffix) ?>;
  const curRate   = <?= json_encode((float) ($currency['rate'] ?? 1.0)) ?>;
  const freeCfg   = <?= json_encode($freeCfg) ?>;
  const defHostBase = <?= json_encode($defaultHostBase ?? 'boostonserver.com') ?>;
  let activePromo = null;

  function fmtCur(v) { return curPrefix + Number(v).toFixed(2) + curSuffix; }

  // Domain Mode Tabs
  const modeInp = document.getElementById('bb-domain-mode');
  function switchDomainMode(mode) {
    modeInp.value = mode;
    document.querySelectorAll('.bb-dom-tab').forEach(b => b.classList.toggle('active', b.dataset.mode === mode));
    document.querySelectorAll('.bb-dom-pane').forEach(p => {
      const pname = p.dataset.pane;
      const show = (pname === mode) || (pname === 'register-transfer' && (mode === 'register' || mode === 'transfer'));
      p.classList.toggle('d-none', !show);
    });
    const epp = document.getElementById('bb-epp-wrap');
    const eppIn = document.getElementById('bb-epp-input');
    if (epp) epp.classList.toggle('d-none', mode !== 'transfer');
    if (eppIn) eppIn.required = (mode === 'transfer');
    const lbl = document.getElementById('bb-reg-label');
    if (lbl) lbl.textContent = mode === 'transfer' ? 'Enter Domain to Transfer' : 'Search & Register a New Domain';
    calc();
  }
  document.querySelectorAll('.bb-dom-tab').forEach(b => b.addEventListener('click', () => switchDomainMode(b.dataset.mode)));

  // VPS Subdomain live preview & auto-generate
  const hPrefix = document.getElementById('bb-host-prefix');
  const hBase   = document.getElementById('bb-host-base');
  const hPrev   = document.getElementById('bb-host-preview');
  function syncHostPreview() {
    if (!hPrev || !hPrefix || !hBase) return;
    const p = (hPrefix.value || 'vps1').toLowerCase().replace(/[^a-z0-9-]/g, '') || 'vps1';
    hPrev.textContent = p + '.' + hBase.value;
  }
  hPrefix?.addEventListener('input', syncHostPreview);
  hBase?.addEventListener('change', syncHostPreview);

  document.getElementById('bb-gen-host')?.addEventListener('click', () => {
    const rnd = Math.floor(1000 + Math.random() * 8999);
    const inp = document.getElementById('bb-custom-host');
    if (inp) inp.value = 'vps-' + rnd + '.' + defHostBase;
  });

  // Quick-pick existing domain pills
  document.querySelectorAll('.bb-pick-existing').forEach(btn => {
    btn.addEventListener('click', () => {
      const inp = document.getElementById('bb-existing-dom');
      if (inp) inp.value = btn.dataset.dom || '';
    });
  });

  // Domain Availability Check
  document.getElementById('bb-dom-check-btn')?.addEventListener('click', () => {
    const sld = (document.getElementById('bb-dom-sld')?.value || '').trim().toLowerCase().replace(/[^a-z0-9-]/g, '');
    const tld = document.getElementById('bb-dom-tld')?.value || '.com';
    const msg = document.getElementById('bb-dom-check-msg');
    if (!sld) {
      msg.className = 'small mt-2 text-danger';
      msg.textContent = 'Please enter a domain name first.';
      return;
    }
    msg.className = 'small mt-2 text-secondary';
    msg.textContent = 'Checking ' + sld + tld + '...';
    const curMode = document.getElementById('bb-dom-mode')?.value || 'register';
    fetch('<?= e(app_url('cart/domain-check')) ?>?domain=' + encodeURIComponent(sld + tld) + '&mode=' + encodeURIComponent(curMode))
      .then(r => r.json())
      .then(d => {
        const cls = (curMode === 'transfer' && d.transfer_locked === true)
          ? 'text-danger fw-medium'
          : (d.ok && (d.available || (curMode === 'transfer' && d.transfer_locked === false)) ? 'text-success fw-medium' : 'text-warning');
        msg.className = 'small mt-2 ' + cls;
        msg.textContent = d.message || '';
      });
  });

  function isFreeDomainEligible(cycleName, tld) {
    if (!freeCfg || !freeCfg.mode) return false;
    const terms = Array.isArray(freeCfg.terms) ? freeCfg.terms : [];
    const tlds  = Array.isArray(freeCfg.tlds) ? freeCfg.tlds : [];
    const termOk = terms.length === 0 || terms.includes(cycleName);
    const tldOk  = tlds.length === 0 || tlds.includes((tld || '').toLowerCase());
    return termOk && tldOk;
  }

  function calc() {
    const cycleSel = document.getElementById('bb-cycle');
    const opt = cycleSel.options[cycleSel.selectedIndex];
    const base = parseFloat(opt.dataset.price || '0');
    const mult = parseInt(opt.dataset.mult || '1', 10);
    const cycleColMap = { 'Monthly':'monthly', 'Quarterly':'quarterly', 'Semi-Annually':'semiannually', 'Annually':'annually', 'Biennially':'biennially', 'Triennially':'triennially', 'One Time':'monthly' };
    const cycleLblMap = { 'Monthly':'mo', 'Quarterly':'3mo', 'Semi-Annually':'6mo', 'Annually':'yr', 'Biennially':'2yr', 'Triennially':'3yr', 'One Time':'one-time' };
    const cycleKey = cycleColMap[opt.value] || 'monthly';
    const cycLbl = cycleLblMap[opt.value] || 'mo';

    document.querySelectorAll('.bb-opt-unit-lbl').forEach(lbl => {
      const p = parseFloat(lbl.dataset[cycleKey] || lbl.dataset.monthly || '0');
      lbl.textContent = '(' + fmtCur(p) + '/' + cycLbl + ')';
    });

    let extras = 0;
    const breakdown = [];
    document.querySelectorAll('.bb-opt-input').forEach(el => {
      const p = parseFloat(el.dataset[cycleKey] || el.dataset.monthly || el.dataset.price || '0');
      const wrapLbl = el.closest('.form-check')?.querySelector('.bb-opt-dyn-price');
      if (wrapLbl) wrapLbl.textContent = '(+' + fmtCur(p) + '/' + cycLbl + ')';
      if (el.checked) {
        extras += p;
        breakdown.push([el.dataset.label || 'Option', p]);
      }
    });
    document.querySelectorAll('.bb-opt-qty').forEach(el => {
      const q = Math.max(parseInt(el.min || '0', 10), parseInt(el.value || '0', 10));
      const unitP = parseFloat(el.dataset[cycleKey] || el.dataset.monthly || el.dataset.price || '0');
      const lineP = unitP * Math.max(0, q);
      if (q > 0) {
        extras += lineP;
        breakdown.push([(el.dataset.label || 'Qty') + ' x' + q, lineP]);
      }
    });
    document.querySelectorAll('.bb-opt-radio').forEach(el => {
      const p = parseFloat(el.dataset[cycleKey] || el.dataset.monthly || '0');
      const rSpan = el.closest('label')?.querySelector('.bb-radio-dyn');
      if (rSpan) rSpan.textContent = '(+' + fmtCur(p) + '/' + cycLbl + ')';
      if (el.checked && el.value !== '0') {
        extras += p;
        breakdown.push([(el.dataset.label || 'Option') + ': ' + (el.dataset.subname || ''), p]);
      }
    });
    document.querySelectorAll('.bb-opt-select').forEach(el => {
      if (el.dataset.hasSubs === '1') {
        Array.from(el.options).forEach(o => {
          if (o.value !== '0' && o.dataset.subname) {
            const op = parseFloat(o.dataset[cycleKey] || o.dataset.monthly || '0');
            o.textContent = o.dataset.subname + ' (+' + fmtCur(op) + '/' + cycLbl + ')';
          }
        });
        const selOpt = el.options[el.selectedIndex];
        if (selOpt && el.value !== '0') {
          const sp = parseFloat(selOpt.dataset[cycleKey] || selOpt.dataset.monthly || '0');
          extras += sp;
          breakdown.push([(el.dataset.label || 'Option') + ': ' + (selOpt.dataset.subname || ''), sp]);
        }
      } else {
        const ep = parseFloat(el.dataset[cycleKey] || el.dataset.monthly || el.dataset.price || '0');
        const enOpt = el.querySelector('.bb-opt-enable-opt');
        if (enOpt) enOpt.textContent = 'Enable (+' + fmtCur(ep) + '/' + cycLbl + ')';
        if (parseInt(el.value || '0', 10) > 0) {
          extras += ep;
          breakdown.push([el.dataset.label || 'Option', ep]);
        }
      }
    });
    document.querySelectorAll('.bb-addon-check:checked').forEach(el => {
      const ap = parseFloat(el.dataset.price || '0') * curRate;
      extras += ap;
      breakdown.push([el.closest('label')?.querySelector('.fw-semibold')?.textContent?.split('(+')[0]?.trim() || 'Addon', ap]);
    });
    const bdEl = document.getElementById('sum-cfg-breakdown');
    if (bdEl) {
      if (breakdown.length > 0) {
        bdEl.classList.remove('d-none');
        bdEl.innerHTML = breakdown.map(r => '<div class="d-flex justify-content-between text-secondary"><span>' + r[0].replace(/</g, '&lt;') + '</span><span>' + fmtCur(r[1]) + '</span></div>').join('');
      } else {
        bdEl.classList.add('d-none');
        bdEl.innerHTML = '';
      }
    }

    // Bundled Domain Calculation
    let domCharge = 0;
    const mode = modeInp.value;
    const domRow = document.getElementById('sum-dom-row');
    const domLbl = document.getElementById('sum-dom-label');
    const domVal = document.getElementById('sum-dom-val');
    if (mode === 'register' || mode === 'transfer') {
      const tldSel = document.getElementById('bb-dom-tld');
      const tldOpt = tldSel?.options[tldSel.selectedIndex];
      const tldStr = tldSel?.value || '.com';
      const rawDom = parseFloat(tldOpt?.dataset[mode === 'transfer' ? 'trn' : 'reg'] || '12.99');
      const freeOk = isFreeDomainEligible(opt.value, tldStr);
      domCharge = freeOk ? 0 : rawDom;
      domRow.classList.remove('d-none');
      domLbl.textContent = 'Domain ' + (mode === 'transfer' ? 'Transfer' : 'Registration') + ' (' + tldStr + ')';
      domVal.innerHTML = freeOk ? '<span class="badge bg-success">FREE</span>' : fmtCur(domCharge);
    } else {
      domRow.classList.add('d-none');
    }

    let discount = 0;
    let effSetupFee = setupFee;
    if (activePromo) {
      if (activePromo.type === 'Percentage') discount = +(base * (activePromo.value / 100)).toFixed(2);
      else if (activePromo.type === 'Fixed Amount') discount = Math.min(base, +(activePromo.value * curRate).toFixed(2));
      else if (activePromo.type === 'Free Setup') effSetupFee = 0;
    }

    const subtotal = Math.max(0, base - discount) + effSetupFee + extras + domCharge;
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
    fetch('<?= e(app_url('cart/promo-check')) ?>?code=' + encodeURIComponent(code) + '&pid=<?= (int) $product['id'] ?>&cycle=' + encodeURIComponent(cycleSel ? cycleSel.value : ''))
      .then(r => r.json())
      .then(d => {
        activePromo = d.ok ? d : null;
        msgEl.className = 'small mt-1 ' + (d.ok ? 'text-success' : 'text-danger');
        msgEl.textContent = d.message || '';
        calc();
      });
  });

  document.getElementById('bb-cycle')?.addEventListener('change', calc);
  document.getElementById('bb-dom-tld')?.addEventListener('change', calc);
  document.querySelectorAll('.bb-opt-input, .bb-opt-qty, .bb-opt-radio, .bb-opt-select, .bb-addon-check').forEach(el => {
    el.addEventListener('change', calc);
    el.addEventListener('input', calc);
  });
  calc();
})();
</script>
<?php
$content = ob_get_clean();
require \App\Core\Theme::clientLayoutPath();
