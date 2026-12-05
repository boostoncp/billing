<?php
ob_start();
$curPage = max(1, (int) ($page ?? 1));
$totalPages = max(1, (int) ($totalPages ?? 1));
$qsBase = http_build_query(array_filter(['status' => $status ?? '', 'q' => $q ?? '', 'gateway' => $gw ?? '']));
$pageUrl = static fn(int $p): string => admin_url('billing/invoices?' . ($qsBase !== '' ? $qsBase . '&' : '') . 'page=' . $p);
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">Invoices <?= $status ? '(' . e($status) . ')' : '' ?></h1>
    <div class="small text-secondary"><?= (int) ($total ?? 0) ?> Record(s) Found, Page <?= $curPage ?> of <?= $totalPages ?></div>
  </div>
  <a href="<?= e(admin_url('billing/invoices/new')) ?>" class="btn btn-primary btn-sm">+ Create Invoice</a>
</div>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<!-- Currency Totals Strip (WHMCS Style) -->
<?php if (!empty($curTotals)): ?>
  <div class="card mb-3 bg-body-tertiary">
    <div class="card-body py-2 text-center small d-flex flex-column gap-1">
      <?php foreach ($curTotals as $ct): ?>
        <div>
          <strong><?= e($ct['code']) ?></strong>
          Paid: <span class="text-success fw-semibold"><?= e(format_currency((float) $ct['paid_sum'], (string) $ct['prefix'], (string) $ct['suffix'])) ?></span>
          &nbsp; Unpaid: <span class="text-danger fw-semibold"><?= e(format_currency((float) $ct['unpaid_sum'], (string) $ct['prefix'], (string) $ct['suffix'])) ?></span>
          &nbsp; Overdue: <span class="fw-semibold"><?= e(format_currency((float) $ct['overdue_sum'], (string) $ct['prefix'], (string) $ct['suffix'])) ?></span>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
<?php endif; ?>

<div class="card mb-3">
  <div class="card-body py-2">
    <form method="get" action="<?= e(admin_url('billing/invoices')) ?>" class="row g-2 align-items-center">
      <div class="col-md-4"><input type="text" name="q" class="form-control form-control-sm" value="<?= e($q ?? '') ?>" placeholder="Invoice # or client name/email..."></div>
      <div class="col-md-2">
        <select name="status" class="form-select form-select-sm">
          <option value="">All Statuses</option>
          <?php foreach (['Unpaid', 'Paid', 'Overdue', 'Cancelled', 'Refunded', 'Draft'] as $st): ?>
            <option value="<?= e($st) ?>" <?= ($status ?? '') === $st ? 'selected' : '' ?>><?= e($st) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <select name="gateway" class="form-select form-select-sm">
          <option value="">Any Gateway</option>
          <?php foreach (($gateways ?? []) as $gSlug): ?>
            <option value="<?= e($gSlug) ?>" <?= ($gw ?? '') === $gSlug ? 'selected' : '' ?>><?= e(ucfirst($gSlug)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4 d-flex gap-2 align-items-center">
        <button type="submit" class="btn btn-primary btn-sm">Search/Filter</button>
        <a href="<?= e(admin_url('billing/invoices')) ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
        <div class="ms-auto d-flex align-items-center gap-1 small">
          <span class="text-secondary text-nowrap">Jump to Page:</span>
          <select class="form-select form-select-sm" style="width:auto;" onchange="location.href=this.value">
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
              <option value="<?= e($pageUrl($i)) ?>" <?= $i === $curPage ? 'selected' : '' ?>><?= $i ?></option>
            <?php endfor; ?>
          </select>
        </div>
      </div>
    </form>
  </div>
</div>

<form method="post" action="<?= e(admin_url('billing/invoices/bulk')) ?>" id="bb-inv-bulk-form">
  <?= \App\Core\Csrf::field() ?>
  <div class="card">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr>
            <th style="width:36px;"><input type="checkbox" id="bb-inv-all" class="form-check-input"></th>
            <th>Invoice #</th>
            <th>Client Name</th>
            <th>Invoice Date</th>
            <th>Due Date</th>
            <th>Total</th>
            <th>Payment Method</th>
            <th>Status</th>
            <th class="text-end">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach (($invoices ?? []) as $inv): ?>
            <tr>
              <td><input type="checkbox" name="inv_ids[]" value="<?= (int) $inv['id'] ?>" class="form-check-input bb-inv-chk"></td>
              <td><a href="<?= e(admin_url('billing/invoices/' . $inv['id'])) ?>" class="fw-medium text-decoration-none">#<?= e($inv['invoice_num'] ?: $inv['id']) ?></a></td>
              <td><a href="<?= e(admin_url('clients/' . $inv['client_id'])) ?>" class="text-decoration-none"><?= e(trim($inv['first_name'] . ' ' . $inv['last_name'])) ?></a></td>
              <td class="small"><?= e($inv['date_created']) ?></td>
              <td class="small"><?= e($inv['due_date']) ?></td>
              <td class="fw-semibold"><?= e(format_currency($inv['total'])) ?></td>
              <td class="small"><?= e(ucfirst((string) $inv['payment_method'])) ?></td>
              <td><span class="badge <?= $inv['status'] === 'Paid' ? 'bg-success-lt' : ($inv['status'] === 'Overdue' ? 'bg-danger' : 'text-bg-light border') ?>"><?= e($inv['status']) ?></span></td>
              <td class="text-end text-nowrap">
                <a href="<?= e(admin_url('billing/invoices/' . $inv['id'])) ?>" class="btn btn-outline-primary btn-sm py-0 px-2">Edit</a>
                <a href="<?= e(admin_url('billing/invoices/' . $inv['id'] . '/print')) ?>" target="_blank" class="btn btn-outline-secondary btn-sm py-0 px-2"><i class="bi bi-printer"></i></a>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (empty($invoices)): ?><tr><td colspan="9" class="text-center text-secondary py-4">No invoices found.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
    <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2 py-2">
      <div class="d-flex flex-wrap align-items-center gap-1 small">
        <span class="text-secondary me-1">With Selected:</span>
        <button type="submit" name="bulk_action" value="mark_paid" class="btn btn-success btn-sm">Mark Paid</button>
        <button type="submit" name="bulk_action" value="mark_unpaid" class="btn btn-outline-secondary btn-sm">Mark Unpaid</button>
        <button type="submit" name="bulk_action" value="mark_cancelled" class="btn btn-outline-secondary btn-sm">Mark Cancelled</button>
        <button type="submit" name="bulk_action" value="duplicate" class="btn btn-outline-secondary btn-sm">Duplicate Invoice</button>
        <button type="submit" name="bulk_action" value="send_reminder" class="btn btn-outline-primary btn-sm">Send Reminder</button>
        <button type="submit" name="bulk_action" value="merge" class="btn btn-outline-secondary btn-sm">Merge</button>
        <button type="submit" name="bulk_action" value="delete" class="btn btn-danger btn-sm"
          data-danger-confirm="Bulk Delete Invoices"
          data-danger-impact="All selected invoices and their line items will be permanently removed from billing records."
          data-danger-count-selector=".bb-inv-chk:checked">Delete</button>
      </div>
      <div class="btn-group btn-group-sm">
        <a href="<?= e($pageUrl(max(1, $curPage - 1))) ?>" class="btn btn-outline-secondary <?= $curPage <= 1 ? 'disabled' : '' ?>">&laquo; Prev</a>
        <span class="btn btn-primary disabled"><?= $curPage ?></span>
        <a href="<?= e($pageUrl(min($totalPages, $curPage + 1))) ?>" class="btn btn-outline-secondary <?= $curPage >= $totalPages ? 'disabled' : '' ?>">Next &raquo;</a>
      </div>
    </div>
  </div>
</form>

<script>
document.getElementById('bb-inv-all')?.addEventListener('change', function () {
  document.querySelectorAll('.bb-inv-chk').forEach(c => c.checked = this.checked);
});
</script>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
