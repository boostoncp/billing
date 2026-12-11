<?php
ob_start();
$curPage    = (int) ($pg['page'] ?? 1);
$totalPages = (int) ($pg['totalPages'] ?? 1);
$perPageVal = (int) ($pg['perPage'] ?? 25);
$totalCount = (int) ($pg['total'] ?? count($referrals ?? []));
$filterQuery = ['q' => $q ?? ''];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">Manage Affiliates &amp; Payouts</h1>
    <div class="small text-secondary">Track referral clicks, signups, delayed commissions, and process withdrawal requests.</div>
  </div>
  <div class="d-flex flex-wrap gap-2 align-items-center">
    <form method="get" action="<?= e(admin_url('affiliates')) ?>" class="d-flex flex-wrap gap-2 align-items-center">
      <input type="text" name="q" class="form-control form-control-sm" style="width:200px;" value="<?= e($q ?? '') ?>" placeholder="Affiliate / client name or email...">
      <select name="per_page" class="form-select form-select-sm" style="width:auto;">
        <?php foreach ([25, 50, 100, 200] as $pp): ?>
          <option value="<?= $pp ?>" <?= $perPageVal === $pp ? 'selected' : '' ?>><?= $pp ?> / p</option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-primary btn-sm">Filter</button>
      <a href="<?= e(admin_url('affiliates')) ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
    </form>
    <a href="<?= e(admin_url('setup/general?tab=affiliates')) ?>" class="btn btn-sm btn-outline-secondary">Affiliate Settings</a>
  </div>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<div class="card mb-3">
  <div class="card-header py-2"><h3 class="card-title mb-0">Withdrawal / Payout Requests</h3></div>
  <div class="table-responsive">
    <table class="table table-sm table-hover align-middle mb-0 small">
      <thead><tr><th>ID</th><th>Affiliate Client</th><th>Amount</th><th>Payout Details</th><th>Date</th><th>Status</th><th class="text-end">Action</th></tr></thead>
      <tbody>
        <?php foreach (($withdrawals ?? []) as $wd): ?>
          <tr>
            <td>#<?= (int) $wd['id'] ?></td>
            <td><a href="<?= e(admin_url('clients/' . (int) $wd['client_id'])) ?>" class="text-decoration-none fw-medium"><?= e(($wd['first_name'] ?? '') . ' ' . ($wd['last_name'] ?? '')) ?></a><div class="text-secondary" style="font-size:.75rem;"><?= e($wd['email'] ?? '') ?></div></td>
            <td class="fw-semibold"><?= e(format_currency((float) $wd['amount'])) ?></td>
            <td><?= e($wd['payment_details']) ?><?php if (!empty($wd['admin_note'])): ?><div class="text-secondary" style="font-size:.75rem;">Note: <?= e($wd['admin_note']) ?></div><?php endif; ?></td>
            <td><?= e(substr((string) $wd['created_at'], 0, 16)) ?></td>
            <td><span class="badge bg-<?= $wd['status'] === 'Paid' ? 'success' : ($wd['status'] === 'Rejected' ? 'danger' : 'warning') ?>"><?= e($wd['status']) ?></span></td>
            <td class="text-end text-nowrap">
              <?php if ($wd['status'] === 'Pending'): ?>
                <form method="post" action="<?= e(admin_url('affiliates')) ?>" class="d-inline-flex gap-1 m-0">
                  <?= \App\Core\Csrf::field() ?>
                  <input type="hidden" name="act" value="process_withdrawal">
                  <input type="hidden" name="withdrawal_id" value="<?= (int) $wd['id'] ?>">
                  <input type="text" name="admin_note" class="form-control form-control-sm" placeholder="Txn ID / Note" style="width:130px;">
                  <button type="submit" name="decision" value="approve" class="btn btn-sm btn-success py-0 px-2" onclick="return confirm('Mark this payout as Paid?')">Approve &amp; Pay</button>
                  <button type="submit" name="decision" value="reject" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="return confirm('Reject and refund balance?')">Reject</button>
                </form>
              <?php else: ?>
                <span class="text-secondary"><?= e($wd['processed_at'] ? substr((string) $wd['processed_at'], 0, 10) : 'Processed') ?></span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($withdrawals)): ?><tr><td colspan="7" class="text-center text-secondary py-3">No withdrawal requests yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="card mb-3">
  <div class="card-header py-2"><h3 class="card-title mb-0">Active Affiliates (<?= count($affiliates ?? []) ?>)</h3></div>
  <div class="table-responsive">
    <table class="table table-sm table-hover align-middle mb-0 small">
      <thead><tr><th>ID</th><th>Client</th><th>Visitors</th><th>Signups</th><th>Balance</th><th>Withdrawn</th></tr></thead>
      <tbody>
        <?php foreach (($affiliates ?? []) as $af): ?>
          <tr>
            <td>#<?= (int) $af['id'] ?></td>
            <td><a href="<?= e(admin_url('clients/' . (int) $af['client_id'])) ?>" class="text-decoration-none fw-medium"><?= e(($af['first_name'] ?? '') . ' ' . ($af['last_name'] ?? '')) ?></a></td>
            <td><?= (int) $af['visitors'] ?></td>
            <td><?= (int) $af['signups'] ?></td>
            <td class="fw-semibold text-success"><?= e(format_currency((float) $af['balance'])) ?></td>
            <td><?= e(format_currency((float) $af['withdrawn'])) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($affiliates)): ?><tr><td colspan="6" class="text-center text-secondary py-3">No affiliates activated yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="card">
  <div class="card-header py-2 d-flex justify-content-between align-items-center">
    <h3 class="card-title mb-0">Referral Commissions Log</h3>
    <span class="small text-secondary"><?= $totalCount ?> Record(s), Page <?= $curPage ?> of <?= $totalPages ?></span>
  </div>
  <div class="table-responsive">
    <table class="table table-sm table-hover align-middle mb-0 small">
      <thead><tr><th>ID</th><th>Affiliate</th><th>Referred Client</th><th>Invoice</th><th>Order Amt</th><th>Commission</th><th>Clear Date</th><th>Status</th><th class="text-end">Action</th></tr></thead>
      <tbody>
        <?php foreach (($referrals ?? []) as $rf): ?>
          <tr>
            <td>#<?= (int) $rf['id'] ?></td>
            <td><?= e(trim(($rf['aff_first'] ?? '') . ' ' . ($rf['aff_last'] ?? '')) ?: ('Aff #' . $rf['affiliate_id'])) ?></td>
            <td><?= e(trim(($rf['ref_first'] ?? '') . ' ' . ($rf['ref_last'] ?? '')) ?: ('Client #' . $rf['client_id'])) ?></td>
            <td><a href="<?= e(admin_url('billing/invoices/' . (int) $rf['invoice_id'])) ?>">#<?= (int) $rf['invoice_id'] ?></a></td>
            <td><?= e(format_currency((float) $rf['amount'])) ?></td>
            <td class="fw-semibold"><?= e(format_currency((float) $rf['commission'])) ?></td>
            <td><?= e((string) ($rf['clear_date'] ?? '-')) ?></td>
            <td><span class="badge bg-<?= $rf['status'] === 'Completed' ? 'success' : ($rf['status'] === 'Reversed' ? 'danger' : 'warning') ?>"><?= e($rf['status']) ?></span></td>
            <td class="text-end text-nowrap">
              <?php if ($rf['status'] === 'Pending'): ?>
                <form method="post" action="<?= e(admin_url('affiliates')) ?>" class="d-inline m-0">
                  <?= \App\Core\Csrf::field() ?>
                  <input type="hidden" name="act" value="clear_referral">
                  <input type="hidden" name="referral_id" value="<?= (int) $rf['id'] ?>">
                  <button type="submit" class="btn btn-sm btn-outline-success py-0 px-2">Approve Now</button>
                </form>
              <?php endif; ?>
              <?php if ($rf['status'] !== 'Reversed'): ?>
                <form method="post" action="<?= e(admin_url('affiliates')) ?>" class="d-inline m-0">
                  <?= \App\Core\Csrf::field() ?>
                  <input type="hidden" name="act" value="reverse_referral">
                  <input type="hidden" name="referral_id" value="<?= (int) $rf['id'] ?>">
                  <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="return confirm('Reverse this commission?')">Reverse</button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($referrals)): ?><tr><td colspan="9" class="text-center text-secondary py-3">No referrals logged yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <?php if ($totalPages > 1): ?>
    <div class="card-footer d-flex justify-content-end py-2">
      <?= admin_pagination_html('affiliates', $curPage, $totalPages, $perPageVal, $filterQuery) ?>
    </div>
  <?php endif; ?>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
