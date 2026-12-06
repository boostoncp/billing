<?php
/** @var array $service @var array $sso @var ?string $success @var ?string $error */
ob_start();
$id = (int) $service['id'];
$cur = $currency ?? active_currency();
$curPre = (string) ($cur['prefix'] ?? '$');
$curSuf = (string) ($cur['suffix'] ?? ' USD');
$cyc = (string) ($service['billing_cycle'] ?? 'Monthly');
$cycCol = \App\Services\ConfigOptionsService::cycleColumn($cyc)['col'];
$curRecConv = round(convert_currency((float) $service['amount']), 2);
$curCfgConv = (float) ($currentConfigTotal ?? 0);
$basePkgConv = (float) ($baseProductPrice ?? 0);
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h1 class="h4 fw-semibold mb-0"><?= e($service['product_name'] ?: 'Service #' . $id) ?></h1>
    <div class="small text-secondary"><?= e($service['domain'] ?: 'No domain assigned') ?> &bull; Module: <?= e($service['server_module'] ?: 'manual') ?></div>
  </div>
  <a href="<?= e(app_url('client/services')) ?>" class="btn btn-outline-secondary btn-sm">Back to Services</a>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="card mb-3">
      <div class="card-header fw-semibold d-flex justify-content-between align-items-center">
        <span>Service &amp; Server Information</span>
        <?php if (!empty($vpsStats['status'])): ?>
          <span class="badge <?= $vpsStats['status'] === 'Online' ? 'bg-success' : 'bg-danger' ?>"><?= e($vpsStats['status']) ?></span>
        <?php endif; ?>
      </div>
      <div class="card-body">
        <div class="row g-2 small">
          <div class="col-sm-4 text-secondary">Status</div>
          <div class="col-sm-8"><span class="badge bg-<?= $service['status'] === 'Active' ? 'success' : ($service['status'] === 'Pending' ? 'warning' : 'secondary') ?>"><?= e($service['status']) ?></span></div>
          <div class="col-sm-4 text-secondary">Domain / Hostname</div>
          <div class="col-sm-8 fw-medium"><?= e($service['domain'] ?: '—') ?></div>
          <?php if (!empty($service['dedicated_ip']) || !empty($vpsStats['ips'])): ?>
            <div class="col-sm-4 text-secondary">IP Address(es)</div>
            <div class="col-sm-8"><code><?= e($vpsStats['ips'] ?: $service['dedicated_ip']) ?></code></div>
          <?php endif; ?>
          <div class="col-sm-4 text-secondary">Username</div>
          <div class="col-sm-8"><code><?= e($service['username'] ?: '—') ?></code></div>
          <div class="col-sm-4 text-secondary">Server Hostname</div>
          <div class="col-sm-8"><?= e($service['hostname'] ?: '—') ?></div>
          <div class="col-sm-4 text-secondary">Nameservers</div>
          <div class="col-sm-8"><?= e(trim(($service['nameserver1'] ?? '') . ' / ' . ($service['nameserver2'] ?? ''), ' /') ?: '—') ?></div>
          <div class="col-sm-4 text-secondary">Billing Amount</div>
          <div class="col-sm-8"><?= e(format_currency($service['amount'])) ?> (<?= e($cyc) ?>)</div>
          <div class="col-sm-4 text-secondary">Next Due Date</div>
          <div class="col-sm-8"><?= e(substr((string) ($service['next_due_date'] ?? '—'), 0, 10)) ?></div>
        </div>

        <?php if (!empty($vpsStats)): ?>
          <div class="row g-2 mt-2 pt-2 border-top small text-center">
            <div class="col-3"><div class="p-2 rounded bg-body-tertiary"><div class="text-secondary">CPU</div><div class="fw-semibold"><?= (int) ($vpsStats['cores'] ?? 0) ?> vCPU</div></div></div>
            <div class="col-3"><div class="p-2 rounded bg-body-tertiary"><div class="text-secondary">RAM</div><div class="fw-semibold"><?= (int) ($vpsStats['ram_mb'] ?? 0) ?> MB</div></div></div>
            <div class="col-3"><div class="p-2 rounded bg-body-tertiary"><div class="text-secondary">Disk</div><div class="fw-semibold"><?= (int) ($vpsStats['disk_gb'] ?? 0) ?> GB</div></div></div>
            <div class="col-3"><div class="p-2 rounded bg-body-tertiary"><div class="text-secondary">Bandwidth</div><div class="fw-semibold"><?= e((string) ($vpsStats['bw_used'] ?? 0)) ?> / <?= e((string) ($vpsStats['bw_limit'] ?? 0)) ?> GB</div></div></div>
          </div>
        <?php endif; ?>

        <?php if ((!empty($sso['ok']) && !empty($sso['data']['url'])) || !empty($customButtons)): ?>
          <div class="mt-3 pt-3 border-top d-flex flex-wrap gap-2">
            <?php if (!empty($sso['ok']) && !empty($sso['data']['url'])): ?>
              <a href="<?= e($sso['data']['url']) ?>" target="_blank" rel="noopener" class="btn btn-primary btn-sm">
                <i class="bi bi-box-arrow-up-right me-1"></i><?= e($sso['data']['label'] ?? 'Login to Control Panel') ?>
              </a>
            <?php endif; ?>
            <?php foreach (($customButtons ?? []) as $btnLbl => $btnAct):
              $isDanger = stripos((string) $btnAct, 'stop') !== false || stripos((string) $btnAct, 'poweroff') !== false;
            ?>
              <form method="post" action="<?= e(app_url("client/services/{$id}/action")) ?>" class="d-inline m-0" onsubmit="<?= $isDanger ? "return confirm('Run " . e((string) $btnLbl) . "?')" : 'return true' ?>">
                <?= \App\Core\Csrf::field() ?>
                <input type="hidden" name="module_action" value="<?= e((string) $btnAct) ?>">
                <button type="submit" class="btn btn-sm <?= $isDanger ? 'btn-outline-danger' : 'btn-outline-secondary' ?>">
                  <i class="bi bi-power me-1"></i><?= e((string) $btnLbl) ?>
                </button>
              </form>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <?php if (!empty($serviceConfigRows) || !empty($productConfigOptions)): ?>
      <div class="card mb-3">
        <div class="card-header fw-semibold">Configurable Options</div>
        <div class="card-body small">
          <?php if (!empty($serviceConfigRows)): ?>
            <div class="row g-2 mb-3">
              <?php foreach ($serviceConfigRows as $cr): ?>
                <div class="col-sm-6">
                  <div class="d-flex justify-content-between border rounded px-2 py-1 bg-body-tertiary">
                    <span class="text-secondary"><?= e($cr['option_name']) ?></span>
                    <span class="fw-semibold"><?= e($cr['display_value']) ?></span>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

          <?php if (!empty($upgradeConfigOpts) && !empty($productConfigOptions)):
            $curMap = [];
            foreach ($serviceConfigRows as $cr) {
                $curMap[(int) $cr['config_id']] = $cr;
            }
          ?>
            <hr class="my-2">
            <form method="post" action="<?= e(app_url("client/services/{$id}/upgrade-options")) ?>" id="bb-cfg-upg-form">
              <?= \App\Core\Csrf::field() ?>
              <div class="fw-semibold mb-2">Modify / Upgrade Resources</div>
              <div class="row g-2 mb-3">
                <?php foreach ($productConfigOptions as $opt):
                  $oid = (int) $opt['id'];
                  $oType = (string) ($opt['option_type'] ?? 'dropdown');
                  [, $optLbl] = \App\Services\ConfigOptionsService::splitNameLabel((string) $opt['option_name']);
                  $subs = is_array($opt['parsed_subs'] ?? null) ? $opt['parsed_subs'] : [];
                  $curRow = $curMap[$oid] ?? null;
                  $unitBaseM = max(0.0, (float) ($opt['monthly_price'] ?? 0));
                  $unitSub = !empty($subs) ? $subs[0] : [];
                  $uPrices = !empty($unitSub) ? \App\Services\ConfigOptionsService::subCyclePrices($unitSub, $unitBaseM) : ['monthly' => $unitBaseM, 'quarterly' => $unitBaseM * 3, 'semiannually' => $unitBaseM * 6, 'annually' => $unitBaseM * 12, 'biennially' => $unitBaseM * 24, 'triennially' => $unitBaseM * 36];
                  $uCyclePrice = round(convert_currency((float) ($uPrices[$cycCol] ?? $unitBaseM)), 2);
                ?>
                  <div class="col-md-6">
                    <label class="form-label mb-1"><?= e($optLbl) ?></label>
                    <?php if ($oType === 'yesno'): ?>
                      <label class="form-check">
                        <input type="checkbox" name="config_opt[<?= $oid ?>]" value="1" class="form-check-input bb-sv-cfg-yn" data-price="<?= $uCyclePrice ?>" <?= ($curRow && (int) $curRow['qty'] > 0) ? 'checked' : '' ?>>
                        <span class="form-check-label">Enable (<?= e(format_currency($uCyclePrice, $curPre, $curSuf)) ?>)</span>
                      </label>
                    <?php elseif ($oType === 'quantity'):
                      $qMin = max(0, (int) ($opt['qty_minimum'] ?? 0));
                      $qMax = max(0, (int) ($opt['qty_maximum'] ?? 0));
                    ?>
                      <input type="number" min="<?= $qMin ?>" <?= $qMax > 0 ? 'max="' . $qMax . '"' : '' ?> name="config_opt[<?= $oid ?>]" class="form-control form-control-sm bb-sv-cfg-qty" data-price="<?= $uCyclePrice ?>" value="<?= (int) ($curRow['qty'] ?? $qMin) ?>">
                    <?php elseif (!empty($subs)): ?>
                      <select name="config_opt[<?= $oid ?>]" class="form-select form-select-sm bb-sv-cfg-sel">
                        <option value="0" data-price="0">None (<?= e(format_currency(0, $curPre, $curSuf)) ?>)</option>
                        <?php foreach ($subs as $sv):
                          $sVal = (int) ($sv['orig_idx'] ?? 0) + 1;
                          $sp = \App\Services\ConfigOptionsService::subCyclePrices($sv, $unitBaseM);
                          $sc = round(convert_currency((float) ($sp[$cycCol] ?? $sp['monthly'])), 2);
                          [, $sLbl] = \App\Services\ConfigOptionsService::splitNameLabel((string) ($sv['name'] ?? 'Option'));
                        ?>
                          <option value="<?= $sVal ?>" data-price="<?= $sc ?>" <?= ($curRow && (int) $curRow['option_id'] === $sVal) ? 'selected' : '' ?>>
                            <?= e($sLbl) ?> (<?= e(format_currency($sc, $curPre, $curSuf)) ?>)
                          </option>
                        <?php endforeach; ?>
                      </select>
                    <?php endif; ?>
                  </div>
                <?php endforeach; ?>
              </div>
              <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 p-2 rounded bg-body-tertiary mb-2">
                <span>Current Options: <strong><?= e(format_currency($curCfgConv, $curPre, $curSuf)) ?></strong> &rarr; New: <strong id="bb-cfg-new-total"><?= e(format_currency($curCfgConv, $curPre, $curSuf)) ?></strong></span>
                <span class="badge text-bg-primary" id="bb-cfg-diff-badge">Due Today: <?= e(format_currency(0, $curPre, $curSuf)) ?></span>
              </div>
              <button type="submit" class="btn btn-primary btn-sm">Apply / Upgrade Options</button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>

    <?php if (!empty($serviceAddons) || !empty($availableAddons)): ?>
      <div class="card mb-3">
        <div class="card-header fw-semibold">Product Addons</div>
        <div class="card-body small">
          <?php if (!empty($serviceAddons)): ?>
            <div class="table-responsive mb-3">
              <table class="table table-sm mb-0 align-middle">
                <thead><tr><th>Addon</th><th>Cycle</th><th>Amount</th><th>Status</th></tr></thead>
                <tbody>
                  <?php foreach ($serviceAddons as $sa): ?>
                    <tr>
                      <td class="fw-medium"><?= e($sa['name']) ?></td>
                      <td><?= e($sa['billing_cycle']) ?></td>
                      <td><?= e(format_currency((float) $sa['recurring'], $curPre, $curSuf)) ?></td>
                      <td><span class="badge bg-<?= $sa['status'] === 'Active' ? 'success' : 'warning' ?>"><?= e($sa['status']) ?></span></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
          <?php if (!empty($availableAddons)): ?>
            <form method="post" action="<?= e(app_url("client/services/{$id}/order-addon")) ?>" class="row g-2 align-items-end">
              <?= \App\Core\Csrf::field() ?>
              <div class="col-md-8">
                <label class="form-label mb-1">Order Additional Addon</label>
                <select name="addon_id" class="form-select form-select-sm" required>
                  <?php foreach ($availableAddons as $aa): ?>
                    <option value="<?= (int) $aa['id'] ?>"><?= e($aa['name']) ?> — <?= e(format_currency(convert_currency((float) $aa['price']), $curPre, $curSuf)) ?> (<?= e($aa['billing_cycle']) ?>)</option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-4"><button type="submit" class="btn btn-outline-primary btn-sm w-100">Order Addon</button></div>
            </form>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>

    <!-- Module Action: Change Panel Password -->
    <div class="card">
      <div class="card-header fw-semibold">Change Hosting Panel Password</div>
      <div class="card-body">
        <form method="post" action="<?= e(app_url("client/services/{$id}/action")) ?>">
          <?= \App\Core\Csrf::field() ?>
          <input type="hidden" name="module_action" value="ChangePassword">
          <div class="input-group">
            <input type="password" name="new_password" class="form-control" placeholder="New panel password (min 8 chars)" minlength="8" required>
            <button type="submit" class="btn btn-outline-primary">Update Password</button>
          </div>
          <div class="form-text">Sent directly to the active server module (<?= e($service['server_module'] ?: 'manual') ?>).</div>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <?php if (!empty($upgradeOptions)): ?>
      <div class="card mb-3">
        <div class="card-header fw-semibold">Upgrade / Downgrade Plan</div>
        <div class="card-body">
          <form method="post" action="<?= e(app_url("client/services/{$id}/upgrade")) ?>">
            <?= \App\Core\Csrf::field() ?>
            <div class="mb-2">
              <label class="form-label small">Select Target Package</label>
              <select name="target_product_id" id="bb-pkg-upg-sel" class="form-select form-select-sm">
                <?php foreach ($upgradeOptions as $uo):
                  $uNewRec = round((float) ($uo['cycle_price'] ?? 0) + $curCfgConv, 2);
                ?>
                  <option value="<?= (int) $uo['id'] ?>" data-pkg="<?= (float) ($uo['cycle_price'] ?? 0) ?>" data-new="<?= $uNewRec ?>"><?= e($uo['name']) ?> — <?= e(format_currency((float) ($uo['cycle_price'] ?? 0), $curPre, $curSuf)) ?>/<?= e($cyc) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="small p-2 rounded bg-body-tertiary mb-3">
              <div class="d-flex justify-content-between"><span>Current Total</span><span><?= e(format_currency($curRecConv, $curPre, $curSuf)) ?></span></div>
              <div class="d-flex justify-content-between"><span>New Recurring</span><strong id="bb-pkg-new-rec"><?= e(format_currency($curRecConv, $curPre, $curSuf)) ?></strong></div>
              <div class="d-flex justify-content-between border-top mt-1 pt-1"><span>Price Difference Due</span><strong class="text-primary" id="bb-pkg-diff"><?= e(format_currency(0, $curPre, $curSuf)) ?></strong></div>
            </div>
            <button type="submit" class="btn btn-primary btn-sm w-100">Continue Upgrade / Switch</button>
          </form>
        </div>
      </div>
    <?php endif; ?>

    <div class="card">
      <div class="card-header fw-semibold">Request Cancellation</div>
      <div class="card-body">
        <form method="post" action="<?= e(app_url("client/services/{$id}/cancel")) ?>">
          <?= \App\Core\Csrf::field() ?>
          <div class="mb-3">
            <label class="form-label small">Cancellation Type</label>
            <select name="type" class="form-select">
              <option value="End of Billing Period">End of Billing Period</option>
              <option value="Immediate">Immediate</option>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label small">Reason</label>
            <textarea name="reason" class="form-control" rows="3" placeholder="Optional reason for cancellation..."></textarea>
          </div>
          <button type="submit" class="btn btn-outline-danger btn-sm w-100">Submit Cancellation Request</button>
        </form>
      </div>
    </div>
  </div>
</div>
<script>
(function () {
  const pre = <?= json_encode($curPre) ?>;
  const suf = <?= json_encode($curSuf) ?>;
  const curRec = <?= json_encode($curRecConv) ?>;
  const curCfg = <?= json_encode($curCfgConv) ?>;
  const fmt = v => pre + Number(v).toFixed(2) + suf;

  const pkgSel = document.getElementById('bb-pkg-upg-sel');
  function updatePkgPreview() {
    if (!pkgSel) return;
    const o = pkgSel.options[pkgSel.selectedIndex];
    const newRec = parseFloat(o?.dataset.new || '0');
    const diff = Math.max(0, newRec - curRec);
    const nr = document.getElementById('bb-pkg-new-rec');
    const df = document.getElementById('bb-pkg-diff');
    if (nr) nr.textContent = fmt(newRec);
    if (df) df.textContent = fmt(diff);
  }
  pkgSel?.addEventListener('change', updatePkgPreview);
  updatePkgPreview();

  const cfgForm = document.getElementById('bb-cfg-upg-form');
  function updateCfgPreview() {
    if (!cfgForm) return;
    let total = 0;
    cfgForm.querySelectorAll('.bb-sv-cfg-yn:checked').forEach(el => { total += parseFloat(el.dataset.price || '0'); });
    cfgForm.querySelectorAll('.bb-sv-cfg-qty').forEach(el => { total += parseFloat(el.dataset.price || '0') * Math.max(0, parseInt(el.value || '0', 10)); });
    cfgForm.querySelectorAll('.bb-sv-cfg-sel').forEach(el => { total += parseFloat(el.options[el.selectedIndex]?.dataset.price || '0'); });
    const diff = Math.max(0, total - curCfg);
    const nt = document.getElementById('bb-cfg-new-total');
    const bd = document.getElementById('bb-cfg-diff-badge');
    if (nt) nt.textContent = fmt(total);
    if (bd) bd.textContent = 'Due Today: ' + fmt(diff);
  }
  cfgForm?.querySelectorAll('input, select').forEach(el => {
    el.addEventListener('change', updateCfgPreview);
    el.addEventListener('input', updateCfgPreview);
  });
  updateCfgPreview();
})();
</script>
<?php
$content = ob_get_clean();
require \App\Core\Theme::clientLayoutPath();
