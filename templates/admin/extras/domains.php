<?php
ob_start();
$curFilter  = (string) ($filter ?? 'all');
$curPage    = (int) ($pg['page'] ?? 1);
$totalPages = (int) ($pg['totalPages'] ?? 1);
$perPageVal = (int) ($pg['perPage'] ?? 25);
$totalCount = (int) ($pg['total'] ?? count($domains ?? []));
$filterQuery = ['status' => $curFilter !== 'all' ? $curFilter : '', 'q' => $q ?? ''];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">Domain Registrations <?= $curFilter !== 'all' ? '(' . e($curFilter) . ')' : '' ?></h1>
    <div class="small text-secondary"><?= $totalCount ?> Record(s) Found, Page <?= $curPage ?> of <?= $totalPages ?></div>
  </div>
  <div class="d-flex flex-wrap align-items-center gap-2">
    <div class="btn-group btn-group-sm" role="group" aria-label="Filter domains">
      <?php foreach (['all' => 'All', 'Active' => 'Active', 'Pending' => 'Pending', 'Expired' => 'Expired', 'Cancelled' => 'Cancelled'] as $k => $lbl): ?>
        <a href="<?= e(admin_pagination_url('domains', 1, ['status' => $k === 'all' ? '' : $k, 'q' => $q ?? ''], $perPageVal)) ?>" class="btn <?= $curFilter === $k ? 'btn-primary' : 'btn-outline-secondary' ?>"><?= e($lbl) ?></a>
      <?php endforeach; ?>
    </div>
    <a href="<?= e(admin_url('utilities/tld-sync')) ?>" class="btn btn-sm btn-outline-secondary">TLD &amp; Registrar Sync</a>
  </div>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<div class="card mb-3">
  <div class="card-body py-2">
    <form method="get" action="<?= e(admin_url('domains')) ?>" class="row g-2 align-items-center">
      <?php if ($curFilter !== 'all'): ?><input type="hidden" name="status" value="<?= e($curFilter) ?>"><?php endif; ?>
      <div class="col-md-5">
        <input type="text" name="q" class="form-control form-control-sm" value="<?= e($q ?? '') ?>" placeholder="Domain name, registrar or client...">
      </div>
      <div class="col-md-7 d-flex flex-wrap gap-2 align-items-center">
        <select name="per_page" class="form-select form-select-sm" style="width:auto;">
          <?php foreach ([25, 50, 100, 200] as $pp): ?>
            <option value="<?= $pp ?>" <?= $perPageVal === $pp ? 'selected' : '' ?>><?= $pp ?> / page</option>
          <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary btn-sm">Search/Filter</button>
        <a href="<?= e(admin_url('domains')) ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
        <div class="ms-auto d-flex align-items-center gap-1 small">
          <span class="text-secondary text-nowrap">Page:</span>
          <select class="form-select form-select-sm" style="width:auto;" onchange="location.href=this.value">
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
              <option value="<?= e(admin_pagination_url('domains', $i, $filterQuery, $perPageVal)) ?>" <?= $i === $curPage ? 'selected' : '' ?>><?= $i ?></option>
            <?php endfor; ?>
          </select>
        </div>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-sm table-hover align-middle mb-0 small">
      <thead>
        <tr>
          <th style="width:36px;"><input type="checkbox" id="bb-dom-all" class="form-check-input"></th>
          <th>ID</th>
          <th>Domain</th>
          <th>Client</th>
          <th>Registrar</th>
          <th>Recurring</th>
          <th>Expiry</th>
          <th>Status</th>
          <th class="text-end">Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach (($domains ?? []) as $d): ?>
          <?php
            $did = (int) $d['id'];
            $cid = (int) ($d['client_id'] ?? 0);
            $st  = (string) ($d['status'] ?? 'Pending');
            $reg = (string) ($d['registrar'] ?: 'manual');
            $badge = match ($st) {
                'Active'  => 'bg-success',
                'Pending' => 'bg-warning',
                'Expired' => 'bg-danger',
                default   => 'bg-secondary',
            };
          ?>
          <tr>
            <td><input type="checkbox" form="bb-dom-bulk-form" name="domain_ids[]" value="<?= $did ?>" class="form-check-input bb-dom-chk"></td>
            <td>#<?= $did ?></td>
            <td class="fw-medium">
              <a href="<?= e(admin_url("clients/{$cid}?tab=domains&domain_id={$did}")) ?>" class="text-decoration-none"><?= e((string) $d['domain']) ?></a>
            </td>
            <td>
              <a href="<?= e(admin_url("clients/{$cid}?tab=domains")) ?>" class="text-decoration-none"><?= e(trim(($d['first_name'] ?? '') . ' ' . ($d['last_name'] ?? ''))) ?></a>
            </td>
            <td><?= e($reg) ?></td>
            <td><?= e(format_currency((float) ($d['recurring_amount'] ?? 0))) ?></td>
            <td><?= e((string) ($d['expiry_date'] ?: '-')) ?></td>
            <td><span class="badge <?= $badge ?>"><?= e($st) ?></span></td>
            <td class="text-end text-nowrap">
              <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                <a href="<?= e(admin_url("clients/{$cid}?tab=domains&domain_id={$did}")) ?>" class="btn btn-sm btn-outline-primary py-0 px-2">Manage</a>
                <?php if ($reg !== 'manual' && $reg !== ''): ?>
                  <form method="post" action="<?= e(admin_url('domains')) ?>" class="d-inline m-0">
                    <?= \App\Core\Csrf::field() ?>
                    <input type="hidden" name="domain_id" value="<?= $did ?>">
                    <input type="hidden" name="act" value="sync">
                    <input type="hidden" name="filter_status" value="<?= e($curFilter) ?>">
                    <input type="hidden" name="q" value="<?= e($q ?? '') ?>">
                    <input type="hidden" name="page" value="<?= $curPage ?>">
                    <input type="hidden" name="per_page" value="<?= $perPageVal ?>">
                    <button type="submit" class="btn btn-sm btn-outline-secondary py-0 px-2">Sync</button>
                  </form>
                  <form method="post" action="<?= e(admin_url('domains')) ?>" class="d-inline m-0">
                    <?= \App\Core\Csrf::field() ?>
                    <input type="hidden" name="domain_id" value="<?= $did ?>">
                    <input type="hidden" name="act" value="renew">
                    <input type="hidden" name="filter_status" value="<?= e($curFilter) ?>">
                    <input type="hidden" name="q" value="<?= e($q ?? '') ?>">
                    <input type="hidden" name="page" value="<?= $curPage ?>">
                    <input type="hidden" name="per_page" value="<?= $perPageVal ?>">
                    <button type="submit" class="btn btn-sm btn-success py-0 px-2" onclick="return confirm('Renew domain <?= e((string) $d['domain']) ?> with registrar <?= e($reg) ?>?')">Renew</button>
                  </form>
                <?php endif; ?>
                <form method="post" action="<?= e(admin_url('domains')) ?>" class="d-inline-flex gap-1 m-0">
                  <?= \App\Core\Csrf::field() ?>
                  <input type="hidden" name="domain_id" value="<?= $did ?>">
                  <input type="hidden" name="act" value="set_status">
                  <input type="hidden" name="filter_status" value="<?= e($curFilter) ?>">
                  <input type="hidden" name="q" value="<?= e($q ?? '') ?>">
                  <input type="hidden" name="page" value="<?= $curPage ?>">
                  <input type="hidden" name="per_page" value="<?= $perPageVal ?>">
                  <select name="status" class="form-select form-select-sm py-0" style="width:auto;" onchange="this.form.submit()" aria-label="Change domain status">
                    <?php foreach (['Pending', 'Active', 'Expired', 'Cancelled', 'Transferred Away', 'Fraud'] as $opt): ?>
                      <option value="<?= e($opt) ?>" <?= $st === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
                    <?php endforeach; ?>
                  </select>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($domains)): ?>
          <tr><td colspan="9" class="text-center text-secondary py-4">No domains registered yet.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
  <form id="bb-dom-bulk-form" method="post" action="<?= e(admin_url('domains')) ?>">
    <?= \App\Core\Csrf::field() ?>
    <input type="hidden" name="act" value="bulk">
    <input type="hidden" name="filter_status" value="<?= e($curFilter) ?>">
    <input type="hidden" name="q" value="<?= e($q ?? '') ?>">
    <input type="hidden" name="page" value="<?= $curPage ?>">
    <input type="hidden" name="per_page" value="<?= $perPageVal ?>">
    <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 small">
      <div class="d-flex flex-wrap align-items-center gap-2">
        <?php if (!empty($domains)): ?>
          <span class="text-secondary">With Selected:</span>
          <button type="submit" name="bulk_action" value="Active" class="btn btn-outline-success btn-sm">Set Active</button>
          <button type="submit" name="bulk_action" value="Expired" class="btn btn-outline-warning btn-sm">Set Expired</button>
          <button type="submit" name="bulk_action" value="Cancelled" class="btn btn-outline-secondary btn-sm">Set Cancelled</button>
          <button type="submit" name="bulk_action" value="sync" class="btn btn-outline-primary btn-sm">Sync Registrar</button>
          <button type="submit" name="bulk_action" value="delete" class="btn btn-danger btn-sm"
            data-danger-confirm="Bulk Delete Domains"
            data-danger-impact="All selected domain records will be permanently removed from billing."
            data-danger-count-selector=".bb-dom-chk:checked">Delete</button>
        <?php else: ?>
          <span class="text-secondary">Showing 0 records</span>
        <?php endif; ?>
      </div>
      <?= admin_pagination_html('domains', $curPage, $totalPages, $perPageVal, $filterQuery) ?>
    </div>
  </form>
</div>
<script>
document.getElementById('bb-dom-all')?.addEventListener('change', function () {
  document.querySelectorAll('.bb-dom-chk').forEach(c => c.checked = this.checked);
});
</script>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
