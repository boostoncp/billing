<?php
ob_start();
$ed = $editItem ?? null;
?>
<h1 class="h5 fw-semibold mb-3">Network Issues</h1>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<div class="row g-3">
  <div class="col-md-5">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title mb-0"><?= $ed ? 'Edit Issue #' . (int) $ed['id'] : 'Report Network Issue' ?></h3>
        <?php if ($ed): ?><a href="<?= e(admin_url('support/network-issues')) ?>" class="small text-decoration-none">Cancel</a><?php endif; ?>
      </div>
      <div class="card-body">
        <form method="post" action="<?= e(admin_url('support/network-issues')) ?>">
          <?= \App\Core\Csrf::field() ?>
          <input type="hidden" name="id" value="<?= (int) ($ed['id'] ?? 0) ?>">
          <div class="mb-2"><label class="form-label">Title</label><input type="text" name="title" class="form-control" value="<?= e((string) ($ed['title'] ?? '')) ?>" required></div>
          <div class="mb-2">
            <label class="form-label">Priority</label>
            <select name="priority" class="form-select">
              <?php foreach (['Low', 'Medium', 'High', 'Critical'] as $pr): ?>
                <option value="<?= e($pr) ?>" <?= ($ed['priority'] ?? 'Medium') === $pr ? 'selected' : '' ?>><?= e($pr) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-2">
            <label class="form-label">Status</label>
            <select name="status" class="form-select">
              <?php foreach (['Reported', 'Investigating', 'In Progress', 'Outage', 'Scheduled', 'Resolved'] as $st): ?>
                <option value="<?= e($st) ?>" <?= ($ed['status'] ?? 'Investigating') === $st ? 'selected' : '' ?>><?= e($st) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3"><label class="form-label">Description</label><textarea name="description" rows="4" class="form-control" required><?= e((string) ($ed['description'] ?? '')) ?></textarea></div>
          <button type="submit" class="btn btn-primary btn-sm"><?= $ed ? 'Update Issue' : 'Save Issue' ?></button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-md-7">
    <div class="card"><div class="card-header"><h3 class="card-title">Active &amp; Past Issues</h3></div>
      <ul class="list-group list-group-flush small">
        <?php foreach ($items as $it): ?>
          <?php $nid = (int) $it['id']; $st = (string) ($it['status'] ?? 'Investigating'); ?>
          <li class="list-group-item d-flex flex-wrap justify-content-between align-items-start gap-2">
            <div>
              <strong><?= e($it['title']) ?></strong>
              <span class="badge <?= $st === 'Resolved' ? 'bg-success' : 'bg-warning' ?> ms-1"><?= e($st) ?></span>
              <span class="badge text-bg-light border ms-1"><?= e((string) ($it['priority'] ?? 'Medium')) ?></span>
              <div class="text-secondary mt-1"><?= nl2br(e($it['description'])) ?></div>
            </div>
            <div class="d-inline-flex gap-1 flex-shrink-0">
              <?php if ($st !== 'Resolved'): ?>
                <form method="post" action="<?= e(admin_url('support/network-issues')) ?>" class="d-inline m-0">
                  <?= \App\Core\Csrf::field() ?>
                  <input type="hidden" name="act" value="resolve">
                  <input type="hidden" name="id" value="<?= $nid ?>">
                  <button type="submit" class="btn btn-sm btn-success py-0 px-2">Resolve</button>
                </form>
              <?php endif; ?>
              <a href="<?= e(admin_url('support/network-issues?edit=' . $nid)) ?>" class="btn btn-sm btn-outline-primary py-0 px-2">Edit</a>
              <form method="post" action="<?= e(admin_url('support/network-issues')) ?>" class="d-inline m-0">
                <?= \App\Core\Csrf::field() ?>
                <input type="hidden" name="act" value="delete">
                <input type="hidden" name="id" value="<?= $nid ?>">
                <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="return confirm('Delete issue #<?= $nid ?>?')">Delete</button>
              </form>
            </div>
          </li>
        <?php endforeach; ?>
        <?php if (empty($items)): ?><li class="list-group-item text-secondary">No network issues reported.</li><?php endif; ?>
      </ul>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
