<?php
/** @var array $service @var array $sso @var ?string $success @var ?string $error */
ob_start();
$id = (int) $service['id'];
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h1 class="h4 fw-semibold mb-0"><?= e($service['product_name'] ?: 'Service #' . $id) ?></h1>
    <div class="small text-secondary"><?= e($service['domain'] ?: 'No domain assigned') ?> &bull; Module: <?= e($service['server_module'] ?: 'manual') ?></div>
  </div>
  <a href="<?= e(app_url('client/services')) ?>" class="btn btn-outline-secondary btn-sm">Back to Services</a>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="card mb-3">
      <div class="card-header fw-semibold">Service &amp; Server Information</div>
      <div class="card-body">
        <div class="row g-2 small">
          <div class="col-sm-4 text-secondary">Status</div>
          <div class="col-sm-8"><span class="badge bg-<?= $service['status'] === 'Active' ? 'success' : ($service['status'] === 'Pending' ? 'warning' : 'secondary') ?>"><?= e($service['status']) ?></span></div>
          <div class="col-sm-4 text-secondary">Domain</div>
          <div class="col-sm-8 fw-medium"><?= e($service['domain'] ?: '—') ?></div>
          <div class="col-sm-4 text-secondary">Username</div>
          <div class="col-sm-8"><code><?= e($service['username'] ?: '—') ?></code></div>
          <div class="col-sm-4 text-secondary">Server Hostname</div>
          <div class="col-sm-8"><?= e($service['hostname'] ?: '—') ?></div>
          <div class="col-sm-4 text-secondary">Nameservers</div>
          <div class="col-sm-8"><?= e(trim(($service['nameserver1'] ?? '') . ' / ' . ($service['nameserver2'] ?? ''), ' /') ?: '—') ?></div>
          <div class="col-sm-4 text-secondary">Billing Amount</div>
          <div class="col-sm-8"><?= e(format_currency($service['amount'])) ?> (<?= e($service['billing_cycle']) ?>)</div>
          <div class="col-sm-4 text-secondary">Next Due Date</div>
          <div class="col-sm-8"><?= e(substr((string) ($service['next_due_date'] ?? '—'), 0, 10)) ?></div>
        </div>

        <?php if (!empty($sso['ok']) && !empty($sso['data']['url'])): ?>
          <div class="mt-3 pt-3 border-top">
            <a href="<?= e($sso['data']['url']) ?>" target="_blank" rel="noopener" class="btn btn-primary btn-sm">
              <i class="bi bi-box-arrow-up-right me-1"></i><?= e($sso['data']['label'] ?? 'Login to Control Panel') ?>
            </a>
          </div>
        <?php endif; ?>
      </div>
    </div>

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
              <select name="target_product_id" class="form-select form-select-sm">
                <?php foreach ($upgradeOptions as $uo): ?>
                  <option value="<?= (int) $uo['id'] ?>"><?= e($uo['name']) ?> — <?= e(format_currency((float) ($uo['cycle_price'] ?? 0))) ?>/<?= e($service['billing_cycle']) ?></option>
                <?php endforeach; ?>
              </select>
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
<?php
$content = ob_get_clean();
require \App\Core\Theme::clientLayoutPath();
