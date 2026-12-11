<?php
ob_start();
$curPage    = (int) ($pg['page'] ?? 1);
$totalPages = (int) ($pg['totalPages'] ?? 1);
$perPageVal = (int) ($pg['perPage'] ?? 25);
$totalCount = (int) ($pg['total'] ?? count($transactions ?? []));
$filterQuery = ['q' => $q ?? '', 'gateway' => $gw ?? '', 'from' => $from ?? '', 'to' => $to ?? ''];
$csvQs = http_build_query(array_filter(array_merge($filterQuery, ['export' => 'csv'])));
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">Transactions List</h1>
    <div class="small text-secondary"><?= $totalCount ?> Record(s) Found, Page <?= $curPage ?> of <?= $totalPages ?></div>
  </div>
  <a href="<?= e(admin_url('billing/transactions?' . $csvQs)) ?>" class="btn btn-sm btn-outline-primary">
    <i class="bi bi-download me-1"></i> Export CSV
  </a>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<div class="card mb-3">
  <div class="card-body py-2">
    <form method="get" action="<?= e(admin_url('billing/transactions')) ?>" class="row g-2 align-items-end small">
      <div class="col-md-3">
        <label class="form-label mb-1">Search</label>
        <input type="text" name="q" class="form-control form-control-sm" value="<?= e((string) ($q ?? '')) ?>" placeholder="Txn ID, description, client...">
      </div>
      <div class="col-md-2">
        <label class="form-label mb-1">Gateway</label>
        <select name="gateway" class="form-select form-select-sm">
          <option value="">All Gateways</option>
          <?php foreach (($gateways ?? []) as $gOpt): ?>
            <option value="<?= e($gOpt) ?>" <?= ($gw ?? '') === $gOpt ? 'selected' : '' ?>><?= e(ucfirst($gOpt)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label mb-1">From Date</label>
        <input type="date" name="from" class="form-control form-control-sm" value="<?= e((string) ($from ?? '')) ?>">
      </div>
      <div class="col-md-2">
        <label class="form-label mb-1">To Date</label>
        <input type="date" name="to" class="form-control form-control-sm" value="<?= e((string) ($to ?? '')) ?>">
      </div>
      <div class="col-md-3 d-flex flex-wrap gap-1 align-items-center">
        <select name="per_page" class="form-select form-select-sm" style="width:auto;">
          <?php foreach ([25, 50, 100, 200] as $pp): ?>
            <option value="<?= $pp ?>" <?= $perPageVal === $pp ? 'selected' : '' ?>><?= $pp ?> / p</option>
          <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary btn-sm">Filter</button>
        <a href="<?= e(admin_url('billing/transactions')) ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
      </div>
    </form>
  </div>
</div>

<div class="card mb-3">
  <div class="card-header py-2"><h3 class="card-title mb-0">Add Manual Transaction</h3></div>
  <div class="card-body">
    <form method="post" action="<?= e(admin_url('billing/transactions')) ?>" class="row g-2 align-items-end small">
      <?= \App\Core\Csrf::field() ?>
      <input type="hidden" name="act" value="add">
      <div class="col-md-2">
        <label class="form-label mb-1">Client *</label>
        <select name="client_id" class="form-select form-select-sm" required>
          <option value="">Select client...</option>
          <?php foreach (($clients ?? []) as $c): ?>
            <option value="<?= (int) $c['id'] ?>">#<?= (int) $c['id'] ?> — <?= e($c['first_name'] . ' ' . $c['last_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label mb-1">Gateway</label>
        <input type="text" name="gateway" class="form-control form-control-sm" value="manual">
      </div>
      <div class="col-md-2">
        <label class="form-label mb-1">Txn ID</label>
        <input type="text" name="trans_id" class="form-control form-control-sm" placeholder="Auto if blank">
      </div>
      <div class="col-md-1">
        <label class="form-label mb-1">Inv #</label>
        <input type="number" min="0" name="invoice_id" class="form-control form-control-sm" value="0">
      </div>
      <div class="col-md-1">
        <label class="form-label mb-1">In</label>
        <input type="number" step="0.01" min="0" name="amount_in" class="form-control form-control-sm" value="0.00">
      </div>
      <div class="col-md-1">
        <label class="form-label mb-1">Out</label>
        <input type="number" step="0.01" min="0" name="amount_out" class="form-control form-control-sm" value="0.00">
      </div>
      <div class="col-md-2">
        <label class="form-label mb-1">Description</label>
        <input type="text" name="description" class="form-control form-control-sm" placeholder="Manual payment / refund">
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
          <th style="width:36px;"><input type="checkbox" id="bb-tx-all" class="form-check-input"></th>
          <th>ID</th>
          <th>Client</th>
          <th>Date</th>
          <th>Gateway</th>
          <th>Transaction ID</th>
          <th>Description</th>
          <th>In</th>
          <th>Out</th>
          <th class="text-end">Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach (($transactions ?? []) as $tx): ?>
          <?php $tid = (int) $tx['id']; ?>
          <tr>
            <td><input type="checkbox" form="bb-tx-bulk-form" name="tx_ids[]" value="<?= $tid ?>" class="form-check-input bb-tx-chk"></td>
            <td>#<?= $tid ?></td>
            <td><a href="<?= e(admin_url('clients/' . $tx['client_id'])) ?>" class="text-decoration-none"><?= e(trim(($tx['first_name'] ?? '') . ' ' . ($tx['last_name'] ?? ''))) ?></a></td>
            <td class="text-secondary text-nowrap"><?= e($tx['date']) ?></td>
            <td><?= e($tx['gateway']) ?></td>
            <td><code><?= e($tx['trans_id']) ?></code></td>
            <td><?= e($tx['description']) ?></td>
            <td class="text-success fw-medium"><?= e(format_currency($tx['amount_in'])) ?></td>
            <td class="text-danger"><?= e(format_currency($tx['amount_out'])) ?></td>
            <td class="text-end text-nowrap">
              <form method="post" action="<?= e(admin_url('billing/transactions')) ?>" class="d-inline m-0">
                <?= \App\Core\Csrf::field() ?>
                <input type="hidden" name="act" value="delete">
                <input type="hidden" name="tx_id" value="<?= $tid ?>">
                <input type="hidden" name="q" value="<?= e((string) ($q ?? '')) ?>">
                <input type="hidden" name="gateway" value="<?= e((string) ($gw ?? '')) ?>">
                <input type="hidden" name="from" value="<?= e((string) ($from ?? '')) ?>">
                <input type="hidden" name="to" value="<?= e((string) ($to ?? '')) ?>">
                <input type="hidden" name="page" value="<?= $curPage ?>">
                <input type="hidden" name="per_page" value="<?= $perPageVal ?>">
                <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="return confirm('Delete transaction #<?= $tid ?>?')">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($transactions)): ?><tr><td colspan="10" class="text-center text-secondary py-4">No transactions found.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <form id="bb-tx-bulk-form" method="post" action="<?= e(admin_url('billing/transactions')) ?>">
    <?= \App\Core\Csrf::field() ?>
    <input type="hidden" name="act" value="bulk_delete">
    <input type="hidden" name="q" value="<?= e((string) ($q ?? '')) ?>">
    <input type="hidden" name="gateway" value="<?= e((string) ($gw ?? '')) ?>">
    <input type="hidden" name="from" value="<?= e((string) ($from ?? '')) ?>">
    <input type="hidden" name="to" value="<?= e((string) ($to ?? '')) ?>">
    <input type="hidden" name="page" value="<?= $curPage ?>">
    <input type="hidden" name="per_page" value="<?= $perPageVal ?>">
    <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 small">
      <div>
        <?php if (!empty($transactions)): ?>
          <button type="submit" class="btn btn-danger btn-sm"
            data-danger-confirm="Bulk Delete Transactions"
            data-danger-impact="All selected transaction records will be permanently removed from the ledger."
            data-danger-count-selector=".bb-tx-chk:checked">Delete Selected</button>
        <?php endif; ?>
      </div>
      <?= admin_pagination_html('billing/transactions', $curPage, $totalPages, $perPageVal, $filterQuery) ?>
    </div>
  </form>
</div>
<script>
document.getElementById('bb-tx-all')?.addEventListener('change', function () {
  document.querySelectorAll('.bb-tx-chk').forEach(c => c.checked = this.checked);
});
</script>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
