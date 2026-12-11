<?php
ob_start();
$curStatus  = (string) ($status ?? '');
$curPage    = (int) ($pg['page'] ?? 1);
$totalPages = (int) ($pg['totalPages'] ?? 1);
$perPageVal = (int) ($pg['perPage'] ?? 25);
$totalCount = (int) ($pg['total'] ?? count($disputes ?? []));
$filterQuery = ['status' => $curStatus, 'q' => $q ?? ''];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">Payment Disputes <?= $curStatus !== '' ? '(' . e($curStatus) . ')' : '' ?></h1>
    <div class="small text-secondary"><?= $totalCount ?> Record(s) Found, Page <?= $curPage ?> of <?= $totalPages ?></div>
  </div>
  <form method="get" action="<?= e(admin_url('billing/disputes')) ?>" class="d-flex flex-wrap gap-2 align-items-center">
    <input type="text" name="q" class="form-control form-control-sm" style="width:200px;" value="<?= e($q ?? '') ?>" placeholder="Txn ID, gateway, reason or client...">
    <select name="status" class="form-select form-select-sm" style="width:auto;">
      <option value="">All Status</option>
      <?php foreach (['Open', 'Under Review', 'Won', 'Lost', 'Closed'] as $opt): ?>
        <option value="<?= e($opt) ?>" <?= $curStatus === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="per_page" class="form-select form-select-sm" style="width:auto;">
      <?php foreach ([25, 50, 100, 200] as $pp): ?>
        <option value="<?= $pp ?>" <?= $perPageVal === $pp ? 'selected' : '' ?>><?= $pp ?> / p</option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-primary btn-sm">Filter</button>
    <a href="<?= e(admin_url('billing/disputes')) ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
  </form>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<div class="card mb-3">
  <div class="card-header py-2"><h3 class="card-title mb-0">Record New Dispute</h3></div>
  <div class="card-body">
    <form method="post" action="<?= e(admin_url('billing/disputes')) ?>" class="row g-2 align-items-end small">
      <?= \App\Core\Csrf::field() ?>
      <input type="hidden" name="act" value="add">
      <div class="col-md-2">
        <label class="form-label mb-1">Client</label>
        <select name="client_id" class="form-select form-select-sm">
          <option value="0">Optional...</option>
          <?php foreach (($clients ?? []) as $c): ?>
            <option value="<?= (int) $c['id'] ?>">#<?= (int) $c['id'] ?> — <?= e($c['first_name'] . ' ' . $c['last_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label mb-1">Gateway *</label>
        <input type="text" name="gateway" list="bb-gw-list" class="form-control form-control-sm" placeholder="stripe / sslcommerz" required>
        <datalist id="bb-gw-list">
          <?php foreach (($gateways ?? []) as $gw): ?>
            <option value="<?= e((string) $gw) ?>">
          <?php endforeach; ?>
        </datalist>
      </div>
      <div class="col-md-2">
        <label class="form-label mb-1">Transaction ID *</label>
        <input type="text" name="transaction_id" class="form-control form-control-sm" required>
      </div>
      <div class="col-md-1">
        <label class="form-label mb-1">Invoice #</label>
        <input type="number" min="0" name="invoice_id" class="form-control form-control-sm" value="0">
      </div>
      <div class="col-md-1">
        <label class="form-label mb-1">Amount</label>
        <input type="number" step="0.01" min="0" name="amount" class="form-control form-control-sm" value="0.00">
      </div>
      <div class="col-md-3">
        <label class="form-label mb-1">Reason / Notes</label>
        <input type="text" name="reason" class="form-control form-control-sm" placeholder="Chargeback / unauthorized">
      </div>
      <div class="col-md-1 d-grid">
        <button type="submit" class="btn btn-primary btn-sm">Add</button>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-sm table-hover align-middle mb-0 small">
      <thead>
        <tr>
          <th style="width:36px;"><input type="checkbox" id="bb-dp-all" class="form-check-input"></th>
          <th>ID</th>
          <th>Client / Invoice</th>
          <th>Gateway</th>
          <th>Transaction</th>
          <th>Amount</th>
          <th>Reason</th>
          <th>Status</th>
          <th class="text-end">Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach (($disputes ?? []) as $d): ?>
          <?php
            $did = (int) $d['id'];
            $st  = (string) ($d['status'] ?? 'Open');
            $badge = match ($st) {
                'Won'          => 'bg-success',
                'Lost'         => 'bg-danger',
                'Open', 'Under Review' => 'bg-warning',
                default        => 'bg-secondary',
            };
          ?>
          <tr>
            <td><input type="checkbox" form="bb-dp-bulk-form" name="dispute_ids[]" value="<?= $did ?>" class="form-check-input bb-dp-chk"></td>
            <td>#<?= $did ?></td>
            <td>
              <?php if (!empty($d['client_id'])): ?>
                <a href="<?= e(admin_url('clients/' . (int) $d['client_id'])) ?>" class="text-decoration-none fw-medium"><?= e(trim(($d['first_name'] ?? '') . ' ' . ($d['last_name'] ?? ''))) ?></a>
              <?php else: ?>
                <span class="text-secondary">-</span>
              <?php endif; ?>
              <?php if (!empty($d['invoice_id'])): ?>
                <div class="text-secondary" style="font-size:.75rem;"><a href="<?= e(admin_url('billing/invoices/' . (int) $d['invoice_id'])) ?>" class="text-decoration-none">Invoice #<?= (int) $d['invoice_id'] ?></a></div>
              <?php endif; ?>
            </td>
            <td><?= e((string) $d['gateway']) ?></td>
            <td><code class="small"><?= e((string) $d['transaction_id']) ?></code></td>
            <td class="fw-medium"><?= e(format_currency((float) ($d['amount'] ?? 0))) ?></td>
            <td><?= e((string) ($d['reason'] ?: '-')) ?></td>
            <td><span class="badge <?= $badge ?>"><?= e($st) ?></span></td>
            <td class="text-end text-nowrap">
              <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                <form method="post" action="<?= e(admin_url('billing/disputes')) ?>" class="d-inline-flex gap-1 m-0">
                  <?= \App\Core\Csrf::field() ?>
                  <input type="hidden" name="dispute_id" value="<?= $did ?>">
                  <input type="hidden" name="act" value="update_status">
                  <input type="hidden" name="filter_status" value="<?= e($curStatus) ?>">
                  <input type="hidden" name="q" value="<?= e($q ?? '') ?>">
                  <input type="hidden" name="page" value="<?= $curPage ?>">
                  <input type="hidden" name="per_page" value="<?= $perPageVal ?>">
                  <select name="status" class="form-select form-select-sm py-0" style="width:auto;">
                    <?php foreach (['Open', 'Under Review', 'Won', 'Lost', 'Closed'] as $opt): ?>
                      <option value="<?= e($opt) ?>" <?= $st === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <button type="submit" class="btn btn-sm btn-outline-primary py-0 px-2">Update</button>
                </form>
                <form method="post" action="<?= e(admin_url('billing/disputes')) ?>" class="d-inline m-0">
                  <?= \App\Core\Csrf::field() ?>
                  <input type="hidden" name="dispute_id" value="<?= $did ?>">
                  <input type="hidden" name="act" value="delete">
                  <input type="hidden" name="filter_status" value="<?= e($curStatus) ?>">
                  <input type="hidden" name="q" value="<?= e($q ?? '') ?>">
                  <input type="hidden" name="page" value="<?= $curPage ?>">
                  <input type="hidden" name="per_page" value="<?= $perPageVal ?>">
                  <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="return confirm('Delete Dispute #<?= $did ?>?')">Delete</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($disputes)): ?>
          <tr><td colspan="9" class="text-center text-secondary py-4">No payment disputes recorded.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
  <form id="bb-dp-bulk-form" method="post" action="<?= e(admin_url('billing/disputes')) ?>">
    <?= \App\Core\Csrf::field() ?>
    <input type="hidden" name="act" value="bulk_delete">
    <input type="hidden" name="filter_status" value="<?= e($curStatus) ?>">
    <input type="hidden" name="q" value="<?= e($q ?? '') ?>">
    <input type="hidden" name="page" value="<?= $curPage ?>">
    <input type="hidden" name="per_page" value="<?= $perPageVal ?>">
    <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 small">
      <div>
        <?php if (!empty($disputes)): ?>
          <button type="submit" class="btn btn-danger btn-sm"
            data-danger-confirm="Bulk Delete Disputes"
            data-danger-impact="All selected dispute records will be permanently removed."
            data-danger-count-selector=".bb-dp-chk:checked">Delete Selected</button>
        <?php endif; ?>
      </div>
      <?= admin_pagination_html('billing/disputes', $curPage, $totalPages, $perPageVal, $filterQuery) ?>
    </div>
  </form>
</div>
<script>
document.getElementById('bb-dp-all')?.addEventListener('change', function () {
  document.querySelectorAll('.bb-dp-chk').forEach(c => c.checked = this.checked);
});
</script>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
