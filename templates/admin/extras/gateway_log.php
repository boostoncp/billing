<?php
ob_start();
$curPage    = (int) ($pg['page'] ?? 1);
$totalPages = (int) ($pg['totalPages'] ?? 1);
$perPageVal = (int) ($pg['perPage'] ?? 25);
$totalCount = (int) ($pg['total'] ?? count($logs ?? []));
$filterQuery = ['gateway' => $gw ?? '', 'result' => $res ?? '', 'q' => $q ?? ''];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">Gateway Log</h1>
    <div class="small text-secondary"><?= $totalCount ?> Record(s) Found, Page <?= $curPage ?> of <?= $totalPages ?></div>
  </div>
  <div class="d-flex flex-wrap gap-1">
    <form method="post" action="<?= e(admin_url('billing/gateway-log')) ?>" class="d-inline m-0">
      <?= \App\Core\Csrf::field() ?>
      <input type="hidden" name="act" value="prune_old">
      <button type="submit" class="btn btn-sm btn-outline-secondary" onclick="return confirm('Delete gateway logs older than 30 days?')">Prune 30d+</button>
    </form>
    <form method="post" action="<?= e(admin_url('billing/gateway-log')) ?>" class="d-inline m-0">
      <?= \App\Core\Csrf::field() ?>
      <input type="hidden" name="act" value="clear_all">
      <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Clear ALL gateway callback logs?')">Clear All</button>
    </form>
  </div>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<div class="card mb-3">
  <div class="card-body py-2">
    <form method="get" action="<?= e(admin_url('billing/gateway-log')) ?>" class="row g-2 align-items-end small">
      <div class="col-md-3">
        <label class="form-label mb-1">Search Payload</label>
        <input type="text" name="q" class="form-control form-control-sm" value="<?= e((string) ($q ?? '')) ?>" placeholder="Keyword in payload/data...">
      </div>
      <div class="col-md-3">
        <label class="form-label mb-1">Gateway</label>
        <select name="gateway" class="form-select form-select-sm">
          <option value="">All Gateways</option>
          <?php foreach (($gateways ?? []) as $gOpt): ?>
            <option value="<?= e($gOpt) ?>" <?= ($gw ?? '') === $gOpt ? 'selected' : '' ?>><?= e(ucfirst($gOpt)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label mb-1">Result</label>
        <input type="text" name="result" class="form-control form-control-sm" value="<?= e((string) ($res ?? '')) ?>" placeholder="Received / Failed">
      </div>
      <div class="col-md-4 d-flex flex-wrap gap-1 align-items-center">
        <select name="per_page" class="form-select form-select-sm" style="width:auto;">
          <?php foreach ([25, 50, 100, 200] as $pp): ?>
            <option value="<?= $pp ?>" <?= $perPageVal === $pp ? 'selected' : '' ?>><?= $pp ?> / p</option>
          <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary btn-sm">Filter</button>
        <a href="<?= e(admin_url('billing/gateway-log')) ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
      </div>
    </form>
  </div>
</div>

<form id="bb-gl-bulk-form" method="post" action="<?= e(admin_url('billing/gateway-log')) ?>">
  <?= \App\Core\Csrf::field() ?>
  <input type="hidden" name="act" value="bulk_delete">
  <input type="hidden" name="gateway" value="<?= e((string) ($gw ?? '')) ?>">
  <input type="hidden" name="result" value="<?= e((string) ($res ?? '')) ?>">
  <input type="hidden" name="q" value="<?= e((string) ($q ?? '')) ?>">
  <input type="hidden" name="page" value="<?= $curPage ?>">
  <input type="hidden" name="per_page" value="<?= $perPageVal ?>">
  <div class="card">
    <div class="table-responsive">
      <table class="table table-sm table-hover align-middle mb-0 small">
        <thead>
          <tr>
            <th style="width:36px;"><input type="checkbox" id="bb-gl-all" class="form-check-input"></th>
            <th>ID</th>
            <th>Date</th>
            <th>Gateway</th>
            <th>Payload</th>
            <th>Result</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach (($logs ?? []) as $r): ?>
            <?php
              $raw = (string) ($r['data'] ?? '');
              $dec = json_decode($raw, true);
              $pretty = is_array($dec) ? json_encode($dec, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) : $raw;
            ?>
            <tr>
              <td><input type="checkbox" name="glog_ids[]" value="<?= (int) $r['id'] ?>" class="form-check-input bb-gl-chk"></td>
              <td>#<?= (int) $r['id'] ?></td>
              <td class="text-nowrap text-secondary"><?= e($r['created_at']) ?></td>
              <td class="fw-medium"><?= e($r['gateway']) ?></td>
              <td style="max-width:460px;">
                <details>
                  <summary class="text-truncate" style="cursor:pointer;max-width:440px;"><code><?= e(substr($raw, 0, 100)) ?><?= strlen($raw) > 100 ? '...' : '' ?></code></summary>
                  <pre class="small mt-2 mb-0 p-2 rounded border bg-body-tertiary" style="max-height:240px;overflow:auto;white-space:pre-wrap;"><?= e((string) $pretty) ?></pre>
                </details>
              </td>
              <td><span class="badge text-bg-light border"><?= e($r['result']) ?></span></td>
            </tr>
          <?php endforeach; ?>
          <?php if (empty($logs)): ?>
            <tr><td colspan="6" class="text-center text-secondary py-4">No gateway callback logs yet.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
    <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 small">
      <div>
        <?php if (!empty($logs)): ?>
          <button type="submit" class="btn btn-danger btn-sm"
            data-danger-confirm="Bulk Delete Gateway Logs"
            data-danger-impact="All selected gateway callback logs will be permanently deleted."
            data-danger-count-selector=".bb-gl-chk:checked">Delete Selected</button>
        <?php endif; ?>
      </div>
      <?= admin_pagination_html('billing/gateway-log', $curPage, $totalPages, $perPageVal, $filterQuery) ?>
    </div>
  </div>
</form>
<script>
document.getElementById('bb-gl-all')?.addEventListener('change', function () {
  document.querySelectorAll('.bb-gl-chk').forEach(c => c.checked = this.checked);
});
</script>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
