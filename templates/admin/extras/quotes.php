<?php
ob_start();
$curStage   = (string) ($stage ?? '');
$curPage    = (int) ($pg['page'] ?? 1);
$totalPages = (int) ($pg['totalPages'] ?? 1);
$perPageVal = (int) ($pg['perPage'] ?? 25);
$totalCount = (int) ($pg['total'] ?? count($quotes ?? []));
$searchQ    = (string) ($q ?? '');
$filterQuery = ['stage' => $curStage, 'q' => $searchQ];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">Quotes <?= $curStage !== '' ? '(' . e($curStage) . ')' : '' ?></h1>
    <div class="small text-secondary"><?= $totalCount ?> Record(s) Found, Page <?= $curPage ?> of <?= $totalPages ?></div>
  </div>
  <a href="<?= e(admin_url('billing/quotes/new')) ?>" class="btn btn-primary btn-sm">+ Create New Quote</a>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<div class="card mb-3">
  <div class="card-body py-2">
    <form method="get" action="<?= e(admin_url('billing/quotes')) ?>" class="row g-2 align-items-center">
      <div class="col-md-5"><input type="text" name="q" class="form-control form-control-sm" value="<?= e($q ?? '') ?>" placeholder="Subject, client name or email..."></div>
      <div class="col-md-3">
        <select name="stage" class="form-select form-select-sm">
          <option value="">All Stages</option>
          <?php foreach (['Draft', 'Delivered', 'On Hold', 'Accepted', 'Lost', 'Dead'] as $stg): ?>
            <option value="<?= e($stg) ?>" <?= $curStage === $stg ? 'selected' : '' ?>><?= e($stg) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4 d-flex flex-wrap gap-2 align-items-center">
        <select name="per_page" class="form-select form-select-sm" style="width:auto;">
          <?php foreach ([25, 50, 100, 200] as $pp): ?>
            <option value="<?= $pp ?>" <?= $perPageVal === $pp ? 'selected' : '' ?>><?= $pp ?> / p</option>
          <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary btn-sm">Filter</button>
        <a href="<?= e(admin_url('billing/quotes')) ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-sm table-hover align-middle mb-0 small">
      <thead>
        <tr>
          <th style="width:36px;"><input type="checkbox" id="bb-qt-all" class="form-check-input"></th>
          <th>ID</th>
          <th>Subject</th>
          <th>Client</th>
          <th>Total</th>
          <th>Valid Until</th>
          <th>Stage</th>
          <th class="text-end">Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach (($quotes ?? []) as $qt): ?>
          <?php
            $qid   = (int) $qt['id'];
            $stage = (string) ($qt['stage'] ?? 'Draft');
            $badge = match ($stage) {
                'Accepted'  => 'bg-success',
                'Delivered' => 'bg-primary',
                'On Hold'   => 'bg-warning',
                'Lost', 'Dead' => 'bg-secondary',
                default     => 'text-bg-light border',
            };
          ?>
          <tr>
            <td><input type="checkbox" form="bb-qt-bulk-form" name="quote_ids[]" value="<?= $qid ?>" class="form-check-input bb-qt-chk"></td>
            <td>#<?= $qid ?></td>
            <td><a href="<?= e(admin_url('billing/quotes/' . $qid)) ?>" class="fw-medium text-decoration-none"><?= e((string) $qt['subject']) ?></a></td>
            <td>
              <?php if (!empty($qt['client_id'])): ?>
                <a href="<?= e(admin_url('clients/' . (int) $qt['client_id'])) ?>" class="text-decoration-none"><?= e(trim(($qt['first_name'] ?? '') . ' ' . ($qt['last_name'] ?? ''))) ?></a>
              <?php else: ?>
                <span class="text-secondary">General / Prospect</span>
              <?php endif; ?>
            </td>
            <td class="fw-medium"><?= e(format_currency((float) ($qt['total'] ?? 0))) ?></td>
            <td><?= e((string) ($qt['valid_until'] ?: '-')) ?></td>
            <td><span class="badge <?= $badge ?>"><?= e($stage) ?></span></td>
            <td class="text-end text-nowrap">
              <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                <a href="<?= e(admin_url('billing/quotes/' . $qid)) ?>" class="btn btn-sm btn-outline-primary py-0 px-2">Edit</a>
                <?php if (!empty($qt['client_id']) && $stage !== 'Accepted'): ?>
                  <form method="post" action="<?= e(admin_url('billing/quotes')) ?>" class="d-inline m-0">
                    <?= \App\Core\Csrf::field() ?>
                    <input type="hidden" name="quote_id" value="<?= $qid ?>">
                    <input type="hidden" name="act" value="convert_invoice">
                    <button type="submit" class="btn btn-sm btn-success py-0 px-2" onclick="return confirm('Convert Quote #<?= $qid ?> to an Unpaid Invoice?')">Convert to Invoice</button>
                  </form>
                <?php endif; ?>
                <form method="post" action="<?= e(admin_url('billing/quotes')) ?>" class="d-inline m-0">
                  <?= \App\Core\Csrf::field() ?>
                  <input type="hidden" name="quote_id" value="<?= $qid ?>">
                  <input type="hidden" name="act" value="delete">
                  <input type="hidden" name="filter_stage" value="<?= e($curStage) ?>">
                  <input type="hidden" name="q" value="<?= e($searchQ) ?>">
                  <input type="hidden" name="page" value="<?= $curPage ?>">
                  <input type="hidden" name="per_page" value="<?= $perPageVal ?>">
                  <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="return confirm('Delete Quote #<?= $qid ?>?')">Delete</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($quotes)): ?>
          <tr><td colspan="8" class="text-center text-secondary py-4">No quotes found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
  <form id="bb-qt-bulk-form" method="post" action="<?= e(admin_url('billing/quotes')) ?>">
    <?= \App\Core\Csrf::field() ?>
    <input type="hidden" name="act" value="bulk_delete">
    <input type="hidden" name="filter_stage" value="<?= e($curStage) ?>">
    <input type="hidden" name="q" value="<?= e($filterQuery['q']) ?>">
    <input type="hidden" name="page" value="<?= $curPage ?>">
    <input type="hidden" name="per_page" value="<?= $perPageVal ?>">
    <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 small">
      <div>
        <?php if (!empty($quotes)): ?>
          <button type="submit" class="btn btn-danger btn-sm"
            data-danger-confirm="Bulk Delete Quotes"
            data-danger-impact="All selected quotes will be permanently deleted."
            data-danger-count-selector=".bb-qt-chk:checked">Delete Selected</button>
        <?php endif; ?>
      </div>
      <?= admin_pagination_html('billing/quotes', $curPage, $totalPages, $perPageVal, $filterQuery) ?>
    </div>
  </form>
</div>
<script>
document.getElementById('bb-qt-all')?.addEventListener('change', function () {
  document.querySelectorAll('.bb-qt-chk').forEach(c => c.checked = this.checked);
});
</script>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
