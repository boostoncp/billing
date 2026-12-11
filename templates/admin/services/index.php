<?php
ob_start();
$curPage    = (int) ($pg['page'] ?? 1);
$totalPages = (int) ($pg['totalPages'] ?? 1);
$perPageVal = (int) ($pg['perPage'] ?? 25);
$totalCount = (int) ($pg['total'] ?? count($services ?? []));
$filterQuery = [
    'status'     => $status ?? '',
    'product_id' => (int) ($productId ?? 0),
    'server_id'  => (int) ($serverId ?? 0),
    'q'          => $q ?? '',
];
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">Products / Services <?= !empty($status) ? '(' . e($status) . ')' : '' ?></h1>
    <div class="small text-secondary"><?= $totalCount ?> Record(s) Found, Page <?= $curPage ?> of <?= $totalPages ?></div>
  </div>
  <a href="<?= e(admin_url('orders/add')) ?>" class="btn btn-primary btn-sm">+ Add New Order</a>
</div>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<div class="card mb-3">
  <div class="card-body py-2 d-flex flex-wrap gap-2">
    <?php foreach (['' => 'All', 'Active' => 'Active', 'Pending' => 'Pending', 'Suspended' => 'Suspended', 'Terminated' => 'Terminated', 'Cancelled' => 'Cancelled', 'Fraud' => 'Fraud'] as $st => $lbl): ?>
      <a href="<?= e(admin_pagination_url('services', 1, array_merge($filterQuery, ['status' => $st]), $perPageVal)) ?>" class="btn btn-sm <?= ($status ?? '') === $st ? 'btn-primary' : 'btn-outline-secondary' ?>"><?= e($lbl) ?></a>
    <?php endforeach; ?>
  </div>
</div>

<div class="card mb-3">
  <div class="card-body py-2">
    <form method="get" action="<?= e(admin_url('services')) ?>" class="row g-2 align-items-center">
      <?php if (!empty($status)): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
      <div class="col-md-4">
        <input type="text" name="q" class="form-control form-control-sm" value="<?= e($q ?? '') ?>" placeholder="Domain, username, client or product...">
      </div>
      <div class="col-md-2">
        <select name="product_id" class="form-select form-select-sm">
          <option value="">All Products</option>
          <?php foreach (($products ?? []) as $pr): ?>
            <option value="<?= (int) $pr['id'] ?>" <?= (int) ($productId ?? 0) === (int) $pr['id'] ? 'selected' : '' ?>><?= e($pr['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <select name="server_id" class="form-select form-select-sm">
          <option value="">All Servers</option>
          <?php foreach (($servers ?? []) as $sr): ?>
            <option value="<?= (int) $sr['id'] ?>" <?= (int) ($serverId ?? 0) === (int) $sr['id'] ? 'selected' : '' ?>><?= e($sr['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4 d-flex flex-wrap gap-2 align-items-center">
        <select name="per_page" class="form-select form-select-sm" style="width:auto;">
          <?php foreach ([25, 50, 100, 200] as $pp): ?>
            <option value="<?= $pp ?>" <?= $perPageVal === $pp ? 'selected' : '' ?>><?= $pp ?> / page</option>
          <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary btn-sm">Filter</button>
        <a href="<?= e(admin_url('services')) ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
        <div class="ms-auto d-flex align-items-center gap-1 small">
          <span class="text-secondary text-nowrap">Page:</span>
          <select class="form-select form-select-sm" style="width:auto;" onchange="location.href=this.value">
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
              <option value="<?= e(admin_pagination_url('services', $i, $filterQuery, $perPageVal)) ?>" <?= $i === $curPage ? 'selected' : '' ?>><?= $i ?></option>
            <?php endfor; ?>
          </select>
        </div>
      </div>
    </form>
  </div>
</div>

<form method="post" action="<?= e(admin_url('services/bulk')) ?>">
  <?= \App\Core\Csrf::field() ?>
  <input type="hidden" name="status" value="<?= e($status ?? '') ?>">
  <input type="hidden" name="product_id" value="<?= (int) ($productId ?? 0) ?>">
  <input type="hidden" name="server_id" value="<?= (int) ($serverId ?? 0) ?>">
  <input type="hidden" name="q" value="<?= e($q ?? '') ?>">
  <input type="hidden" name="page" value="<?= $curPage ?>">
  <input type="hidden" name="per_page" value="<?= $perPageVal ?>">
  <div class="card">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr>
            <th style="width:36px;"><input type="checkbox" id="bb-svc-all" class="form-check-input"></th>
            <th>ID</th>
            <th>Client</th>
            <th>Product</th>
            <th>Domain</th>
            <th>Server</th>
            <th>Amount</th>
            <th>Next Due</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach (($services ?? []) as $s): ?>
            <tr>
              <td><input type="checkbox" name="service_ids[]" value="<?= (int) $s['id'] ?>" class="form-check-input bb-svc-chk"></td>
              <td><a href="<?= e(admin_url('services/' . $s['id'])) ?>">#<?= (int) $s['id'] ?></a></td>
              <td><a href="<?= e(admin_url('clients/' . $s['client_id'])) ?>"><?= e(trim(($s['first_name'] ?? '') . ' ' . ($s['last_name'] ?? ''))) ?></a></td>
              <td><?= e($s['product_name'] ?? 'Service') ?></td>
              <td><a href="<?= e(admin_url('services/' . $s['id'])) ?>" class="text-decoration-none"><?= e($s['domain']) ?></a></td>
              <td><?= e($s['server_name'] ?? '-') ?></td>
              <td><?= e(format_currency($s['amount'])) ?></td>
              <td><?= e((string) $s['next_due_date']) ?></td>
              <td><span class="badge text-bg-light border"><?= e($s['status']) ?></span></td>
            </tr>
          <?php endforeach; ?>
          <?php if (empty($services)): ?><tr><td colspan="9" class="text-center text-secondary py-4">No services found.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
    <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 small">
      <div class="d-flex flex-wrap align-items-center gap-2">
        <?php if (!empty($services)): ?>
          <span class="text-secondary">With Selected:</span>
          <button type="submit" name="bulk_action" value="activate" class="btn btn-outline-success btn-sm">Mark Active</button>
          <button type="submit" name="bulk_action" value="suspend" class="btn btn-outline-warning btn-sm">Suspend</button>
          <button type="submit" name="bulk_action" value="unsuspend" class="btn btn-outline-primary btn-sm">Unsuspend</button>
          <button type="submit" name="bulk_action" value="terminate" class="btn btn-outline-danger btn-sm" onclick="return confirm('Run TerminateAccount module command on selected services?')">Terminate</button>
          <button type="submit" name="bulk_action" value="cancel" class="btn btn-outline-secondary btn-sm">Mark Cancelled</button>
          <button type="submit" name="bulk_action" value="delete" class="btn btn-danger btn-sm"
            data-danger-confirm="Bulk Delete Services"
            data-danger-impact="All selected service records, addons, and cancellation requests will be permanently deleted from billing."
            data-danger-count-selector=".bb-svc-chk:checked">Delete</button>
        <?php else: ?>
          <span class="text-secondary">Showing 0 records</span>
        <?php endif; ?>
      </div>
      <?= admin_pagination_html('services', $curPage, $totalPages, $perPageVal, $filterQuery) ?>
    </div>
  </div>
</form>

<script>
document.getElementById('bb-svc-all')?.addEventListener('change', function () {
  document.querySelectorAll('.bb-svc-chk').forEach(c => c.checked = this.checked);
});
</script>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
