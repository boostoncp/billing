<?php
ob_start();
$totalPages = max(1, (int) ($totalPages ?? 1));
$curPage    = max(1, (int) ($page ?? 1));
$hideInact  = !empty($hideInactive);
$qsBase     = http_build_query(array_filter(['q' => $q ?? '', 'status' => $status ?? '', 'hide_inactive' => $hideInact ? '1' : '']));
$pageUrl    = static fn(int $p): string => admin_url('clients?' . ($qsBase !== '' ? $qsBase . '&' : '') . 'page=' . $p);
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">Clients</h1>
    <div class="small text-secondary"><?= (int) ($total ?? 0) ?> Record(s) Found, Page <?= $curPage ?> of <?= $totalPages ?></div>
  </div>
  <div class="d-flex flex-wrap gap-2 align-items-center">
    <a href="<?= e(admin_url('clients?' . http_build_query(array_filter(['q' => $q ?? '', 'status' => $status ?? '', 'hide_inactive' => $hideInact ? '' : '1'])))) ?>"
       class="btn btn-sm <?= $hideInact ? 'btn-primary' : 'btn-outline-secondary' ?>">
      Hide Inactive Clients (<?= (int) ($inactiveCount ?? 0) ?>): <strong><?= $hideInact ? 'ON' : 'OFF' ?></strong>
    </a>
    <a href="<?= e(admin_url('clients/add')) ?>" class="btn btn-primary btn-sm">
      <i class="bi bi-person-plus me-1"></i> Add New Client
    </a>
  </div>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<div class="card mb-3">
  <div class="card-body py-2">
    <form method="get" action="<?= e(admin_url('clients')) ?>" class="row g-2 align-items-center">
      <?php if ($hideInact): ?><input type="hidden" name="hide_inactive" value="1"><?php endif; ?>
      <div class="col-md-5">
        <input type="text" name="q" class="form-control form-control-sm" value="<?= e($q ?? '') ?>" placeholder="Search by name, company, or email...">
      </div>
      <div class="col-md-3">
        <select name="status" class="form-select form-select-sm">
          <option value="">All Statuses</option>
          <?php foreach (['Active', 'Inactive', 'Closed'] as $st): ?>
            <option value="<?= e($st) ?>" <?= ($status ?? '') === $st ? 'selected' : '' ?>><?= e($st) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4 d-flex gap-2 align-items-center">
        <button type="submit" class="btn btn-primary btn-sm">Filter</button>
        <a href="<?= e(admin_url('clients')) ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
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

<form method="post" action="<?= e(admin_url('clients/bulk-message')) ?>" id="bb-clients-bulk-form">
  <?= \App\Core\Csrf::field() ?>
  <div class="card">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr>
            <th style="width:36px;"><input type="checkbox" id="bb-check-all" class="form-check-input"></th>
            <th>ID</th>
            <th>First Name</th>
            <th>Last Name</th>
            <th>Company Name</th>
            <th>Email Address</th>
            <th>Services</th>
            <th>Created</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($clients)): ?>
            <tr><td colspan="9" class="text-center text-secondary py-4">No clients found.</td></tr>
          <?php else: ?>
            <?php foreach ($clients as $c): ?>
              <tr>
                <td><input type="checkbox" name="client_ids[]" value="<?= (int) $c['id'] ?>" class="form-check-input bb-cli-chk"></td>
                <td><a href="<?= e(admin_url('clients/' . $c['id'])) ?>" class="fw-medium text-decoration-none">#<?= (int) $c['id'] ?></a></td>
                <td><a href="<?= e(admin_url('clients/' . $c['id'])) ?>" class="text-decoration-none"><?= e($c['first_name']) ?></a></td>
                <td><a href="<?= e(admin_url('clients/' . $c['id'])) ?>" class="text-decoration-none"><?= e($c['last_name']) ?></a></td>
                <td><?= e($c['company_name']) ?></td>
                <td><?= e($c['email']) ?></td>
                <td><span class="badge text-bg-light border"><?= (int) $c['active_services'] ?> (<?= (int) ($c['total_services'] ?? $c['active_services']) ?>)</span></td>
                <td class="text-secondary small"><?= e(substr((string) $c['created_at'], 0, 10)) ?></td>
                <td>
                  <?php $cls = $c['status'] === 'Active' ? 'bg-success-lt' : 'bg-secondary-subtle text-secondary'; ?>
                  <span class="badge <?= $cls ?>"><?= e($c['status']) ?></span>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
    <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2 py-2">
      <div class="d-flex flex-wrap align-items-center gap-1 small">
        <span class="text-secondary me-1">With Selected (<span id="bb-sel-count">0</span>):</span>
        <button type="submit" formaction="<?= e(admin_url('clients/bulk')) ?>" name="bulk_action" value="set_active" class="btn btn-sm btn-outline-success bb-cli-bulk-btn" disabled>Set Active</button>
        <button type="submit" formaction="<?= e(admin_url('clients/bulk')) ?>" name="bulk_action" value="set_inactive" class="btn btn-sm btn-outline-secondary bb-cli-bulk-btn" disabled>Set Inactive</button>
        <button type="submit" formaction="<?= e(admin_url('clients/bulk')) ?>" name="bulk_action" value="set_closed" class="btn btn-sm btn-outline-warning bb-cli-bulk-btn" disabled>Mark Closed</button>
        <button type="button" class="btn btn-sm btn-outline-primary bb-cli-bulk-btn" id="bb-open-msg-modal" disabled>
          <i class="bi bi-envelope me-1"></i>Send Message
        </button>
        <button type="submit" formaction="<?= e(admin_url('clients/bulk')) ?>" name="bulk_action" value="delete" class="btn btn-sm btn-danger bb-cli-bulk-btn" disabled
          data-danger-confirm="Bulk Delete Clients"
          data-danger-impact="All selected clients AND all of their hosting services, domains, orders, invoices, transactions, and tickets will be permanently deleted!"
          data-danger-count-selector=".bb-cli-chk:checked">
          <i class="bi bi-trash3 me-1"></i>Delete Selected
        </button>
      </div>
      <div class="btn-group btn-group-sm">
        <a href="<?= e($pageUrl(max(1, $curPage - 1))) ?>" class="btn btn-outline-secondary <?= $curPage <= 1 ? 'disabled' : '' ?>">&laquo; Previous Page</a>
        <span class="btn btn-primary disabled"><?= $curPage ?></span>
        <a href="<?= e($pageUrl(min($totalPages, $curPage + 1))) ?>" class="btn btn-outline-secondary <?= $curPage >= $totalPages ? 'disabled' : '' ?>">Next Page &raquo;</a>
      </div>
    </div>
  </div>

  <!-- Bulk Send Message Modal -->
  <div class="modal fade" id="bbBulkMsgModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <div class="modal-header py-2">
          <h5 class="modal-title h6 fw-semibold">Send Message to Selected Clients</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-2">
            <label class="form-label small fw-medium">Subject *</label>
            <input type="text" name="subject" id="bb-msg-subj" class="form-control form-control-sm" placeholder="Important Account Update">
          </div>
          <div class="mb-2">
            <label class="form-label small fw-medium">Message *</label>
            <textarea name="message" id="bb-msg-body" rows="6" class="form-control form-control-sm" placeholder="Dear {$client_name}, ..."></textarea>
            <div class="form-text">Supports merge fields: <code>{$client_name}</code>, <code>{$first_name}</code>, <code>{$company_name}</code></div>
          </div>
        </div>
        <div class="modal-footer py-2">
          <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" id="bb-send-msg-submit" class="btn btn-sm btn-primary">Send Message Now</button>
        </div>
      </div>
    </div>
  </div>
</form>

<script>
(function(){
  const all = document.getElementById('bb-check-all');
  const chks = () => Array.from(document.querySelectorAll('.bb-cli-chk'));
  const btns = () => Array.from(document.querySelectorAll('.bb-cli-bulk-btn'));
  const btn = document.getElementById('bb-open-msg-modal');
  const cnt = document.getElementById('bb-sel-count');
  function sync() {
    const n = chks().filter(c => c.checked).length;
    cnt.textContent = n;
    btns().forEach(b => b.disabled = n === 0);
  }
  all?.addEventListener('change', () => { chks().forEach(c => c.checked = all.checked); sync(); });
  chks().forEach(c => c.addEventListener('change', sync));
  btn?.addEventListener('click', () => {
    if (window.bootstrap) new bootstrap.Modal(document.getElementById('bbBulkMsgModal')).show();
  });
  document.getElementById('bb-send-msg-submit')?.addEventListener('click', (e) => {
    const subj = (document.getElementById('bb-msg-subj')?.value || '').trim();
    const body = (document.getElementById('bb-msg-body')?.value || '').trim();
    if (!subj || !body) {
      e.preventDefault();
      alert('Please enter both Subject and Message.');
    }
  });
})();
</script>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
