<?php
ob_start();
$ed = $editItem ?? null;
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h5 fw-semibold mb-0">Downloads</h1>
  <a href="<?= e(app_url('downloads')) ?>" target="_blank" class="btn btn-sm btn-outline-secondary">View Client Downloads &nearr;</a>
</div>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<div class="row g-3">
  <div class="col-md-5">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title mb-0"><?= $ed ? 'Edit Download #' . (int) $ed['id'] : 'Add Download Item' ?></h3>
        <?php if ($ed): ?><a href="<?= e(admin_url('support/downloads')) ?>" class="small text-decoration-none">Cancel</a><?php endif; ?>
      </div>
      <div class="card-body">
        <form method="post" action="<?= e(admin_url('support/downloads')) ?>">
          <?= \App\Core\Csrf::field() ?>
          <input type="hidden" name="id" value="<?= (int) ($ed['id'] ?? 0) ?>">
          <div class="mb-2"><label class="form-label">Title *</label><input type="text" name="title" class="form-control" value="<?= e((string) ($ed['title'] ?? '')) ?>" required></div>
          <div class="mb-2"><label class="form-label">Category</label><input type="text" name="category" class="form-control" value="<?= e((string) ($ed['category'] ?? 'General')) ?>"></div>
          <div class="mb-2"><label class="form-label">File URL / Path *</label><input type="text" name="file_url" class="form-control" value="<?= e((string) ($ed['file_url'] ?? '')) ?>" placeholder="https://..." required></div>
          <div class="mb-3"><label class="form-label">Description</label><textarea name="description" rows="3" class="form-control"><?= e((string) ($ed['description'] ?? '')) ?></textarea></div>
          <button type="submit" class="btn btn-primary btn-sm"><?= $ed ? 'Update Download' : 'Add Download' ?></button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-md-7">
    <div class="card"><div class="card-header"><h3 class="card-title">Available Downloads</h3></div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
          <thead><tr><th>Title</th><th>Category</th><th>URL</th><th>Downloads</th><th class="text-end">Action</th></tr></thead>
          <tbody>
            <?php foreach ($items as $it): ?>
              <?php $did = (int) $it['id']; ?>
              <tr>
                <td class="fw-medium"><?= e($it['title']) ?></td>
                <td><?= e($it['category']) ?></td>
                <td class="text-truncate" style="max-width:180px;"><a href="<?= e($it['file_url']) ?>" target="_blank"><?= e($it['file_url']) ?></a></td>
                <td><?= (int) ($it['downloads_count'] ?? 0) ?></td>
                <td class="text-end text-nowrap">
                  <a href="<?= e(admin_url('support/downloads?edit=' . $did)) ?>" class="btn btn-sm btn-outline-primary py-0 px-2">Edit</a>
                  <form method="post" action="<?= e(admin_url('support/downloads')) ?>" class="d-inline m-0">
                    <?= \App\Core\Csrf::field() ?>
                    <input type="hidden" name="act" value="delete">
                    <input type="hidden" name="id" value="<?= $did ?>">
                    <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="return confirm('Delete download #<?= $did ?>?')">Delete</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($items)): ?><tr><td colspan="5" class="text-center text-secondary py-4">No downloads added yet.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
