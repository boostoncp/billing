<?php
/** @var ?array $affiliate @var string $refUrl @var ?string $success @var ?string $error */
ob_start();
$minPayout = (float) ($minPayout ?? 10);
$commPct   = (float) ($commPct ?? 10);
?>
<h1 class="h4 fw-semibold mb-3">Affiliate Program</h1>

<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<?php if (!$affiliate): ?>
  <div class="card" style="max-width:600px;">
    <div class="card-body">
      <h2 class="h5 fw-semibold mb-2">Earn <?= e((string) $commPct) ?>% Commission by Referring Customers</h2>
      <p class="small text-secondary mb-3">Activate your free affiliate account to receive a unique referral link and earn commissions on every qualified signup and paid order.</p>
      <form method="post" action="<?= e(app_url('client/affiliates')) ?>">
        <?= \App\Core\Csrf::field() ?>
        <input type="hidden" name="action" value="activate">
        <button type="submit" class="btn btn-primary">Activate Affiliate Account</button>
      </form>
    </div>
  </div>
<?php else:
  $availBal = (float) ($affiliate['balance'] ?? 0);
  $canWithdraw = $availBal >= $minPayout;
?>
  <div class="card mb-3">
    <div class="card-body">
      <div class="d-flex flex-wrap justify-content-between align-items-center mb-1">
        <label class="form-label small fw-semibold mb-0">Your Unique Referral Link (<?= e((string) $commPct) ?>% Default Commission)</label>
        <span class="small text-secondary">Min Payout: <?= e(format_currency($minPayout)) ?></span>
      </div>
      <div class="input-group input-group-sm">
        <input type="text" id="bb-aff-url" class="form-control" value="<?= e($refUrl) ?>" readonly onclick="this.select()">
        <button type="button" class="btn btn-outline-primary" onclick="navigator.clipboard?.writeText(document.getElementById('bb-aff-url').value);this.textContent='Copied!';">Copy Link</button>
      </div>
    </div>
  </div>

  <div class="row g-3 mb-3">
    <div class="col-6 col-md-3"><div class="card"><div class="card-body"><div class="fs-4 fw-semibold"><?= (int) $affiliate['visitors'] ?></div><div class="small text-secondary">Clicks / Visitors</div></div></div></div>
    <div class="col-6 col-md-3"><div class="card"><div class="card-body"><div class="fs-4 fw-semibold"><?= (int) $affiliate['signups'] ?></div><div class="small text-secondary">Signups</div></div></div></div>
    <div class="col-6 col-md-3"><div class="card"><div class="card-body"><div class="fs-4 fw-semibold text-success"><?= e(format_currency($availBal)) ?></div><div class="small text-secondary">Available Balance<?= ($pendingMaturation ?? 0) > 0 ? ' (+' . e(format_currency($pendingMaturation)) . ' pending)' : '' ?></div></div></div></div>
    <div class="col-6 col-md-3"><div class="card"><div class="card-body"><div class="fs-4 fw-semibold"><?= e(format_currency($affiliate['withdrawn'])) ?></div><div class="small text-secondary">Total Withdrawn</div></div></div></div>
  </div>

  <div class="row g-3">
    <div class="col-lg-5">
      <div class="card mb-3">
        <div class="card-header fw-semibold">Request Withdrawal</div>
        <div class="card-body small">
          <?php if (!$canWithdraw): ?>
            <div class="alert alert-info py-2 mb-0">You need at least <strong><?= e(format_currency($minPayout)) ?></strong> available balance to request a payout. Current balance: <strong><?= e(format_currency($availBal)) ?></strong>.</div>
          <?php else: ?>
            <form method="post" action="<?= e(app_url('client/affiliates')) ?>">
              <?= \App\Core\Csrf::field() ?>
              <input type="hidden" name="action" value="withdraw">
              <div class="mb-2">
                <label class="form-label">Amount</label>
                <input type="number" step="0.01" min="<?= e((string) $minPayout) ?>" max="<?= e((string) $availBal) ?>" name="amount" class="form-control form-control-sm" value="<?= e(number_format($availBal, 2, '.', '')) ?>" required>
              </div>
              <div class="mb-3">
                <label class="form-label">Payout Method &amp; Account Details</label>
                <input type="text" name="payment_details" class="form-control form-control-sm" placeholder="e.g. bKash Personal: 017..., or Add to Account Credit" required>
              </div>
              <button type="submit" class="btn btn-primary btn-sm w-100">Submit Withdrawal Request</button>
            </form>
          <?php endif; ?>
        </div>
      </div>

      <div class="card">
        <div class="card-header fw-semibold">Withdrawal History</div>
        <div class="table-responsive">
          <table class="table table-sm mb-0 small align-middle">
            <thead><tr><th>Date</th><th>Amount</th><th>Details</th><th>Status</th></tr></thead>
            <tbody>
              <?php foreach (($withdrawals ?? []) as $wd): ?>
                <tr>
                  <td><?= e(substr((string) $wd['created_at'], 0, 10)) ?></td>
                  <td class="fw-medium"><?= e(format_currency((float) $wd['amount'])) ?></td>
                  <td><?= e($wd['payment_details']) ?><?php if (!empty($wd['admin_note'])): ?><div class="text-secondary" style="font-size:.72rem;"><?= e($wd['admin_note']) ?></div><?php endif; ?></td>
                  <td><span class="badge bg-<?= $wd['status'] === 'Paid' ? 'success' : ($wd['status'] === 'Rejected' ? 'danger' : 'warning') ?>"><?= e($wd['status']) ?></span></td>
                </tr>
              <?php endforeach; ?>
              <?php if (empty($withdrawals)): ?><tr><td colspan="4" class="text-center text-secondary py-3">No payout requests yet.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="col-lg-7">
      <div class="card">
        <div class="card-header fw-semibold">Referral Commissions</div>
        <div class="table-responsive">
          <table class="table table-sm mb-0 small align-middle">
            <thead><tr><th>Date</th><th>Client / Service</th><th>Order Amt</th><th>Commission</th><th>Status</th></tr></thead>
            <tbody>
              <?php foreach (($referrals ?? []) as $rf): ?>
                <tr>
                  <td><?= e(substr((string) $rf['created_at'], 0, 10)) ?></td>
                  <td><?= e(trim(($rf['first_name'] ?? '') . ' ' . ($rf['last_name'] ?? '')) ?: 'Referred Client') ?><?php if (!empty($rf['product_name'])): ?><div class="text-secondary" style="font-size:.75rem;"><?= e($rf['product_name']) ?><?= !empty($rf['domain']) ? ' (' . e($rf['domain']) . ')' : '' ?></div><?php endif; ?></td>
                  <td><?= e(format_currency((float) $rf['amount'])) ?></td>
                  <td class="fw-semibold text-success"><?= e(format_currency((float) $rf['commission'])) ?></td>
                  <td><span class="badge bg-<?= $rf['status'] === 'Completed' ? 'success' : ($rf['status'] === 'Reversed' ? 'danger' : 'warning') ?>"><?= e($rf['status']) ?></span></td>
                </tr>
              <?php endforeach; ?>
              <?php if (empty($referrals)): ?><tr><td colspan="5" class="text-center text-secondary py-3">No referrals recorded yet. Share your referral link to start earning!</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
<?php endif; ?>
<?php
$content = ob_get_clean();
require \App\Core\Theme::clientLayoutPath();
