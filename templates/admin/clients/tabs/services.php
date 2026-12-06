<?php
/** WHMCS 1:1 Products/Services Tab inside Client Profile (Module Commands + BoostonCP SSO + Full Editor) */
$services = $tabData['services'] ?? [];
$sel      = $tabData['selectedService'] ?? null;
$products = $tabData['products'] ?? [];
$servers  = $tabData['servers'] ?? [];
?>
<div class="card mb-3">
  <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2 py-2">
    <div class="d-flex align-items-center gap-2">
      <label class="small fw-semibold text-nowrap mb-0">Products / Services:</label>
      <select class="form-select form-select-sm" style="min-width:280px;" onchange="if(this.value) location.href=this.value;">
        <?php if (empty($services)): ?>
          <option value="">No services for this client</option>
        <?php else: foreach ($services as $sv): ?>
          <option value="<?= e(admin_url("clients/{$cid}?tab=services&service_id=" . $sv['id'])) ?>" <?= ($sel && (int) $sel['id'] === (int) $sv['id']) ? 'selected' : '' ?>>
            #<?= (int) $sv['id'] ?> — <?= e(($sv['product_name'] ?: 'Service') . (!empty($sv['domain']) ? ' (' . $sv['domain'] . ')' : '')) ?> [<?= e($sv['status']) ?>]
          </option>
        <?php endforeach; endif; ?>
      </select>
    </div>
    <a href="<?= e(admin_url("orders/add?client_id={$cid}")) ?>" class="btn btn-primary btn-sm">+ Add New Order</a>
  </div>
</div>

<?php if ($sel): $sid = (int) $sel['id']; ?>
  <div class="row g-3 mb-3">
    <div class="col-lg-8">
      <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h3 class="card-title mb-0">Service #<?= $sid ?> &mdash; <?= e($sel['product_name'] ?: 'Hosting') ?></h3>
          <span class="badge <?= $sel['status'] === 'Active' ? 'bg-success-lt' : 'bg-secondary' ?>"><?= e($sel['status']) ?></span>
        </div>
        <div class="card-body">
          <form method="post" action="<?= e(admin_url("clients/{$cid}/action")) ?>">
            <?= \App\Core\Csrf::field() ?>
            <input type="hidden" name="action" value="save_service">
            <input type="hidden" name="service_id" value="<?= $sid ?>">
            <div class="row g-3 small">
              <div class="col-md-6">
                <label class="form-label">Order #</label>
                <div class="form-control form-control-sm bg-body-tertiary">
                  <?php if (!empty($sel['order_id'])): ?>
                    #<?= e($sel['order_num'] ?: $sel['order_id']) ?> &mdash; <a href="<?= e(admin_url('orders/' . (int) $sel['order_id'])) ?>" class="text-decoration-none">View Order</a>
                  <?php else: ?>
                    <span class="text-secondary">Manual / N/A</span>
                  <?php endif; ?>
                </div>
              </div>
              <div class="col-md-6"><label class="form-label">Registration Date</label><input type="text" class="form-control form-control-sm bg-body-tertiary" value="<?= e(substr((string) ($sel['created_at'] ?? ''), 0, 10)) ?>" readonly></div>
              <div class="col-md-6">
                <label class="form-label">Product / Service</label>
                <select name="product_id" class="form-select form-select-sm">
                  <?php foreach ($products as $pr): ?>
                    <option value="<?= (int) $pr['id'] ?>" <?= (int) $sel['product_id'] === (int) $pr['id'] ? 'selected' : '' ?>><?= e($pr['name']) ?> (<?= e($pr['server_module']) ?>)</option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label">Server</label>
                <select name="server_id" class="form-select form-select-sm">
                  <option value="0">-- None / Auto --</option>
                  <?php foreach ($servers as $srv): ?>
                    <option value="<?= (int) $srv['id'] ?>" <?= (int) ($sel['server_id'] ?? 0) === (int) $srv['id'] ? 'selected' : '' ?>>
                      <?= e($srv['name']) ?> (<?= (int) $srv['active_accounts'] ?>/<?= (int) $srv['max_accounts'] ?>)
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-6"><label class="form-label">Domain</label><input type="text" name="domain" class="form-control form-control-sm" value="<?= e($sel['domain']) ?>"></div>
              <div class="col-md-6"><label class="form-label">Dedicated IP</label><input type="text" name="dedicated_ip" class="form-control form-control-sm" value="<?= e($sel['dedicated_ip'] ?? '') ?>"></div>
              <div class="col-md-6"><label class="form-label">Username</label><input type="text" name="username" class="form-control form-control-sm" value="<?= e($sel['username'] ?? '') ?>"></div>
              <div class="col-md-6">
                <label class="form-label">Password</label>
                <div class="input-group input-group-sm">
                  <input type="text" name="service_password" id="bb-svc-pw" class="form-control font-monospace" value="<?= e($sel['decrypted_password'] ?? '') ?>" placeholder="No password saved — enter to set">
                  <button type="button" class="btn btn-outline-secondary" title="Copy Password" onclick="navigator.clipboard?.writeText(document.getElementById('bb-svc-pw').value);"><i class="bi bi-clipboard"></i></button>
                  <button type="button" class="btn btn-outline-secondary" title="Generate Random Password" onclick="document.getElementById('bb-svc-pw').value=Math.random().toString(36).slice(2,10)+'A1!';"><i class="bi bi-shuffle"></i></button>
                </div>
              </div>
              <div class="col-md-4">
                <label class="form-label">Billing Cycle</label>
                <select name="billing_cycle" class="form-select form-select-sm">
                  <?php foreach (['Free Account', 'One Time', 'Monthly', 'Quarterly', 'Semi-Annually', 'Annually', 'Biennially', 'Triennially'] as $cyc): ?>
                    <option value="<?= e($cyc) ?>" <?= ($sel['billing_cycle'] ?? '') === $cyc ? 'selected' : '' ?>><?= e($cyc) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-4"><label class="form-label">First Payment Amount</label><input type="number" step="0.01" name="first_payment_amount" class="form-control form-control-sm" value="<?= e((string) ($sel['first_payment_amount'] > 0 ? $sel['first_payment_amount'] : $sel['amount'])) ?>"></div>
              <div class="col-md-4"><label class="form-label">Recurring Amount</label><input type="number" step="0.01" name="amount" class="form-control form-control-sm" value="<?= e((string) $sel['amount']) ?>"></div>
              <div class="col-md-4"><label class="form-label">Next Due Date</label><input type="date" name="next_due_date" class="form-control form-control-sm" value="<?= e(substr((string) ($sel['next_due_date'] ?? ''), 0, 10)) ?>"></div>
              <div class="col-md-4">
                <label class="form-label">Payment Method</label>
                <select name="payment_method" class="form-select form-select-sm">
                  <?php $curPm = $sel['payment_method'] ?: ($sel['order_pm'] ?? 'banktransfer'); foreach (($tabData['gateways'] ?? ['banktransfer']) as $gw): ?>
                    <option value="<?= e($gw) ?>" <?= $curPm === $gw ? 'selected' : '' ?>><?= e(ucfirst($gw)) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label">Promotion Code</label>
                <select name="promo_code" class="form-select form-select-sm">
                  <option value="">None</option>
                  <?php $curPr = $sel['promo_code'] ?: ($sel['order_promo'] ?? ''); foreach (($tabData['promotions'] ?? []) as $prRow): ?>
                    <option value="<?= e($prRow['code']) ?>" <?= $curPr === $prRow['code'] ? 'selected' : '' ?>><?= e($prRow['code']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label">Status</label>
                <select name="status" class="form-select form-select-sm">
                  <?php foreach (['Pending', 'Active', 'Suspended', 'Terminated', 'Cancelled', 'Fraud'] as $st): ?>
                    <option value="<?= e($st) ?>" <?= $sel['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-4"><label class="form-label">Subscription ID</label><input type="text" name="subscription_id" class="form-control form-control-sm" value="<?= e($sel['subscription_id'] ?? '') ?>"></div>
              <div class="col-md-4"><label class="form-label">Suspend Reason</label><input type="text" name="suspend_reason" class="form-control form-control-sm" value="<?= e($sel['suspend_reason'] ?? '') ?>"></div>
              <div class="col-md-6">
                <label class="form-check mt-1">
                  <input type="checkbox" name="override_autosuspend" value="1" class="form-check-input" <?= !empty($sel['override_autosuspend']) ? 'checked' : '' ?>>
                  <span class="form-check-label">Override Auto-Suspend (Do not suspend until)</span>
                </label>
                <input type="date" name="override_suspend_until" class="form-control form-control-sm mt-1" value="<?= e(substr((string) ($sel['override_suspend_until'] ?? ''), 0, 10)) ?>">
              </div>
              <div class="col-md-6">
                <label class="form-check mt-1">
                  <input type="checkbox" name="auto_terminate_end" value="1" class="form-check-input" <?= !empty($sel['auto_terminate_end']) ? 'checked' : '' ?>>
                  <span class="form-check-label">Auto-Terminate End of Cycle</span>
                </label>
              </div>
              <?php if (!empty($sel['server_name'])): ?>
                <div class="col-12">
                  <div class="border rounded p-2 bg-body-tertiary d-flex flex-wrap gap-3">
                    <span><strong>Server Statistics:</strong> <?= e($sel['server_name']) ?> (<?= e($sel['server_hostname']) ?>)</span>
                    <span>Total/Active Accounts: <strong><?= (int) ($sel['srv_active'] ?? 0) ?> / <?= (int) ($sel['srv_max'] ?? 200) ?></strong></span>
                  </div>
                </div>
              <?php endif; ?>
              <?php
                $svcOptsAvail = $tabData['serviceConfigOpts'] ?? [];
                $svcOptsSaved = [];
                foreach (($tabData['serviceConfigRows'] ?? []) as $scr) {
                    $svcOptsSaved[(int) $scr['config_id']] = $scr;
                }
                if (!empty($svcOptsAvail)):
              ?>
                <div class="col-12">
                  <div class="border rounded p-2 bg-body-tertiary">
                    <div class="fw-semibold mb-2">Configurable Options</div>
                    <div class="row g-2">
                      <?php foreach ($svcOptsAvail as $co):
                        $coid = (int) $co['id'];
                        $coType = (string) ($co['option_type'] ?? 'dropdown');
                        [, $coLbl] = \App\Services\ConfigOptionsService::splitNameLabel((string) $co['option_name']);
                        $curRow = $svcOptsSaved[$coid] ?? null;
                        $subs = is_array($co['parsed_subs'] ?? null) ? $co['parsed_subs'] : [];
                      ?>
                        <div class="col-md-6">
                          <label class="form-label mb-1"><?= e($coLbl) ?></label>
                          <?php if ($coType === 'yesno'): ?>
                            <div class="form-check">
                              <input type="checkbox" name="config_opt[<?= $coid ?>]" value="1" class="form-check-input" <?= ($curRow && (int) $curRow['qty'] > 0) ? 'checked' : '' ?>>
                              <span class="form-check-label">Enabled</span>
                            </div>
                          <?php elseif ($coType === 'quantity'): ?>
                            <input type="number" min="<?= max(0, (int) ($co['qty_minimum'] ?? 0)) ?>" <?= (int) ($co['qty_maximum'] ?? 0) > 0 ? 'max="' . (int) $co['qty_maximum'] . '"' : '' ?> name="config_opt[<?= $coid ?>]" class="form-control form-control-sm" value="<?= (int) ($curRow['qty'] ?? 0) ?>">
                          <?php elseif (!empty($subs)): ?>
                            <select name="config_opt[<?= $coid ?>]" class="form-select form-select-sm">
                              <option value="0">None</option>
                              <?php foreach ($subs as $sv):
                                $sVal = (int) ($sv['orig_idx'] ?? 0) + 1;
                                [, $svLbl] = \App\Services\ConfigOptionsService::splitNameLabel((string) ($sv['name'] ?? 'Option'));
                              ?>
                                <option value="<?= $sVal ?>" <?= ($curRow && (int) $curRow['option_id'] === $sVal) ? 'selected' : '' ?>><?= e($svLbl) ?></option>
                              <?php endforeach; ?>
                            </select>
                          <?php else: ?>
                            <input type="number" min="0" name="config_opt[<?= $coid ?>]" class="form-control form-control-sm" value="<?= (int) ($curRow['qty'] ?? 0) ?>">
                          <?php endif; ?>
                        </div>
                      <?php endforeach; ?>
                    </div>
                  </div>
                </div>
              <?php endif; ?>
              <div class="col-12"><label class="form-label">Admin Notes</label><textarea name="notes" rows="2" class="form-control form-control-sm"><?= e($sel['notes'] ?? '') ?></textarea></div>
            </div>
            <div class="mt-3 d-flex justify-content-between align-items-center">
              <button type="submit" class="btn btn-primary btn-sm">Save Changes</button>
              <a href="<?= e(admin_url('services/' . $sid)) ?>" class="small text-decoration-none">Open Full Service View &rarr;</a>
            </div>
          </form>
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="card mb-3">
        <div class="card-header"><h3 class="card-title mb-0">Module Commands (<?= e($sel['server_module'] ?: 'boostoncp') ?>)</h3></div>
        <div class="card-body">
          <form method="post" action="<?= e(admin_url("clients/{$cid}/action")) ?>" class="d-grid gap-2">
            <?= \App\Core\Csrf::field() ?>
            <input type="hidden" name="action" value="service_module">
            <input type="hidden" name="service_id" value="<?= $sid ?>">
            <button type="submit" name="module_cmd" value="CreateAccount" class="btn btn-success btn-sm">Create Account</button>
            <div class="row g-2">
              <div class="col-6"><button type="submit" name="module_cmd" value="SuspendAccount" class="btn btn-outline-warning btn-sm w-100">Suspend</button></div>
              <div class="col-6"><button type="submit" name="module_cmd" value="UnsuspendAccount" class="btn btn-outline-info btn-sm w-100">Unsuspend</button></div>
            </div>
            <button type="submit" name="module_cmd" value="ChangePackage" class="btn btn-outline-primary btn-sm">Change Package</button>
            <button type="submit" name="module_cmd" value="TerminateAccount" class="btn btn-outline-danger btn-sm" onclick="return confirm('Terminate account on server?')">Terminate</button>
          </form>

          <hr class="my-3">
          <form method="post" action="<?= e(admin_url("clients/{$cid}/action")) ?>" target="_blank" class="d-grid gap-2">
            <?= \App\Core\Csrf::field() ?>
            <input type="hidden" name="action" value="service_sso">
            <input type="hidden" name="service_id" value="<?= $sid ?>">
            <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-box-arrow-up-right me-1"></i>Login to Panel (User SSO)</button>
            <?php if (!empty($sel['server_id'])): ?>
              <a href="<?= e(admin_url('setup/servers/' . (int) $sel['server_id'] . '/sso')) ?>" target="_blank" class="btn btn-outline-secondary btn-sm">Master Admin Panel SSO</a>
            <?php endif; ?>
          </form>
        </div>
      </div>

      <div class="card border-danger border-opacity-25">
        <div class="card-body">
          <form method="post" action="<?= e(admin_url("clients/{$cid}/action")) ?>" onsubmit="return confirm('Delete this service record?')">
            <?= \App\Core\Csrf::field() ?>
            <input type="hidden" name="action" value="delete_service">
            <input type="hidden" name="service_id" value="<?= $sid ?>">
            <button type="submit" class="btn btn-outline-danger btn-sm w-100">Delete Service Record</button>
          </form>
        </div>
      </div>
    </div>
  </div>
<?php endif; ?>

<div class="card">
  <div class="card-header"><h3 class="card-title mb-0">All Client Services</h3></div>
  <div class="table-responsive">
    <table class="table table-hover table-sm align-middle mb-0">
      <thead><tr><th>ID</th><th>Product</th><th>Domain</th><th>Server</th><th>Amount</th><th>Next Due</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach ($services as $s): ?>
          <tr class="<?= ($sel && (int) $sel['id'] === (int) $s['id']) ? 'table-active' : '' ?>">
            <td><a href="<?= e(admin_url("clients/{$cid}?tab=services&service_id=" . $s['id'])) ?>">#<?= (int) $s['id'] ?></a></td>
            <td><?= e($s['product_name'] ?? 'Service') ?></td>
            <td><?= e($s['domain']) ?></td>
            <td><?= e($s['server_name'] ?? '-') ?></td>
            <td><?= e(format_currency($s['amount'])) ?> (<?= e($s['billing_cycle']) ?>)</td>
            <td><?= e(substr((string) ($s['next_due_date'] ?? '—'), 0, 10)) ?></td>
            <td><span class="badge text-bg-light border"><?= e($s['status']) ?></span></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($services)): ?><tr><td colspan="7" class="text-center text-secondary py-3">No services found.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
