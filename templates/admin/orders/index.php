<?php
ob_start();
$curPage    = (int) ($pg['page'] ?? 1);
$totalPages = (int) ($pg['totalPages'] ?? 1);
$perPageVal = (int) ($pg['perPage'] ?? 25);
$totalCount = (int) ($pg['total'] ?? count($orders ?? []));
$filterQuery = ['status' => $status ?? '', 'q' => $q ?? ''];
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">Orders <?= !empty($status) ? '(' . e($status) . ')' : '' ?></h1>
    <div class="small text-secondary"><?= $totalCount ?> Record(s) Found, Page <?= $curPage ?> of <?= $totalPages ?></div>
  </div>
  <a href="<?= e(admin_url('orders/add')) ?>" class="btn btn-primary btn-sm">+ Add New Order</a>
</div>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<div class="card mb-3">
  <div class="card-body py-2 d-flex flex-wrap gap-2">
    <?php foreach (['' => 'All', 'Pending' => 'Pending', 'Active' => 'Active', 'Fraud' => 'Fraud', 'Cancelled' => 'Cancelled'] as $st => $label): ?>
      <a href="<?= e(admin_pagination_url('orders', 1, ['status' => $st, 'q' => $q ?? ''], $perPageVal)) ?>" class="btn btn-sm <?= ($status ?? '') === $st ? 'btn-primary' : 'btn-outline-secondary' ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
  </div>
</div>

<div class="card mb-3">
  <div class="card-body py-2">
    <form method="get" action="<?= e(admin_url('orders')) ?>" class="row g-2 align-items-center">
      <?php if (!empty($status)): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
      <div class="col-md-5">
        <input type="text" name="q" class="form-control form-control-sm" value="<?= e($q ?? '') ?>" placeholder="Order #, client name/email, gateway or invoice #...">
      </div>
      <div class="col-md-7 d-flex flex-wrap gap-2 align-items-center">
        <select name="per_page" class="form-select form-select-sm" style="width:auto;">
          <?php foreach ([25, 50, 100, 200] as $pp): ?>
            <option value="<?= $pp ?>" <?= $perPageVal === $pp ? 'selected' : '' ?>><?= $pp ?> / page</option>
          <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary btn-sm">Search/Filter</button>
        <a href="<?= e(admin_url('orders')) ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
        <div class="ms-auto d-flex align-items-center gap-1 small">
          <span class="text-secondary text-nowrap">Page:</span>
          <select class="form-select form-select-sm" style="width:auto;" onchange="location.href=this.value">
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
              <option value="<?= e(admin_pagination_url('orders', $i, $filterQuery, $perPageVal)) ?>" <?= $i === $curPage ? 'selected' : '' ?>><?= $i ?></option>
            <?php endfor; ?>
          </select>
        </div>
      </div>
    </form>
  </div>
</div>

<form method="post" action="<?= e(admin_url('orders/bulk')) ?>">
  <?= \App\Core\Csrf::field() ?>
  <input type="hidden" name="status" value="<?= e($status ?? '') ?>">
  <input type="hidden" name="q" value="<?= e($q ?? '') ?>">
  <input type="hidden" name="page" value="<?= $curPage ?>">
  <input type="hidden" name="per_page" value="<?= $perPageVal ?>">
  <div class="card">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr>
            <th style="width:36px;"><input type="checkbox" id="bb-ord-all" class="form-check-input"></th>
            <th>ID</th>
            <th>Order #</th>
            <th>Date</th>
            <th>Client</th>
            <th>Payment Method</th>
            <th>Total</th>
            <th>Payment Status</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach (($orders ?? []) as $o): ?>
            <tr>
              <td><input type="checkbox" name="order_ids[]" value="<?= (int) $o['id'] ?>" class="form-check-input bb-ord-chk"></td>
              <td><a href="<?= e(admin_url('orders/' . $o['id'])) ?>">#<?= (int) $o['id'] ?></a></td>
              <td><a href="<?= e(admin_url('orders/' . $o['id'])) ?>" class="fw-medium"><?= e($o['order_num']) ?></a></td>
              <td class="small text-secondary"><?= e(substr((string) $o['created_at'], 0, 16)) ?></td>
              <td><a href="<?= e(admin_url('clients/' . $o['client_id'])) ?>"><?= e(trim(($o['first_name'] ?? '') . ' ' . ($o['last_name'] ?? ''))) ?></a></td>
              <td><?= e($o['payment_method']) ?></td>
              <td><?= e(format_currency($o['amount'])) ?></td>
              <td><span class="badge text-bg-light border"><?= e($o['invoice_status'] ?? '-') ?></span></td>
              <td><span class="badge text-bg-light border"><?= e($o['status']) ?></span></td>
            </tr>
          <?php endforeach; ?>
          <?php if (empty($orders)): ?><tr><td colspan="9" class="text-center text-secondary py-4">No orders found.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
    <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 small">
      <div class="d-flex flex-wrap align-items-center gap-2">
        <?php if (!empty($orders)): ?>
          <span class="text-secondary">With Selected:</span>
          <button type="submit" name="bulk_action" value="accept" class="btn btn-outline-success btn-sm">Accept</button>
          <button type="submit" name="bulk_action" value="pending" class="btn btn-outline-secondary btn-sm">Pending</button>
          <button type="submit" name="bulk_action" value="fraud" class="btn btn-outline-warning btn-sm">Fraud</button>
          <button type="submit" name="bulk_action" value="cancel" class="btn btn-outline-secondary btn-sm">Cancel</button>
          <button type="submit" name="bulk_action" value="delete" class="btn btn-danger btn-sm"
            data-danger-confirm="Bulk Delete Orders"
            data-danger-impact="All selected orders will be permanently deleted (linked services are unlinked cleanly)."
            data-danger-count-selector=".bb-ord-chk:checked">Delete</button>
        <?php else: ?>
          <span class="text-secondary">Showing 0 records</span>
        <?php endif; ?>
      </div>
      <?= admin_pagination_html('orders', $curPage, $totalPages, $perPageVal, $filterQuery) ?>
    </div>
  </div>
</form>

<script>
document.getElementById('bb-ord-all')?.addEventListener('change', function () {
  document.querySelectorAll('.bb-ord-chk').forEach(c => c.checked = this.checked);
});
</script>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
