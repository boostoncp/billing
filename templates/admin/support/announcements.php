<?php
ob_start();
$ed = $editItem ?? null;
?>
<h1 class="h5 fw-semibold mb-3">Announcements</h1>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<div class="row g-3">
  <div class="col-md-5">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title mb-0"><?= $ed ? 'Edit Announcement #' . (int) $ed['id'] : 'Publish Announcement' ?></h3>
        <?php if ($ed): ?><a href="<?= e(admin_url('support/announcements')) ?>" class="small text-decoration-none">Cancel</a><?php endif; ?>
      </div>
      <div class="card-body">
        <form method="post" action="<?= e(admin_url('support/announcements')) ?>">
          <?= \App\Core\Csrf::field() ?>
          <input type="hidden" name="id" value="<?= (int) ($ed['id'] ?? 0) ?>">
          <div class="mb-2"><label class="form-label">Title</label><input type="text" name="title" class="form-control" value="<?= e((string) ($ed['title'] ?? '')) ?>" required></div>
          <div class="mb-2"><label class="form-label">Body</label><textarea name="body" rows="4" class="form-control" required><?= e((string) ($ed['body'] ?? '')) ?></textarea></div>
          <div class="mb-3">
            <label class="form-label">Visibility</label>
            <select name="published" class="form-select">
              <option value="1" <?= ((int) ($ed['published'] ?? 1)) === 1 ? 'selected' : '' ?>>Published</option>
              <option value="0" <?= isset($ed['published']) && (int) $ed['published'] === 0 ? 'selected' : '' ?>>Hidden / Draft</option>
            </select>
          </div>
          <button type="submit" class="btn btn-primary btn-sm"><?= $ed ? 'Update Announcement' : 'Publish' ?></button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-md-7">
    <div class="card"><div class="card-header"><h3 class="card-title">All Announcements</h3></div>
      <ul class="list-group list-group-flush small">
        <?php foreach ($items as $it): ?>
          <?php $aid = (int) $it['id']; $isPub = (int) ($it['published'] ?? 1) === 1; ?>
          <li class="list-group-item d-flex justify-content-between align-items-start gap-2">
            <div>
              <strong><?= e($it['title']) ?></strong>
              <span class="badge <?= $isPub ? 'bg-success' : 'bg-secondary' ?> ms-1"><?= $isPub ? 'Published' : 'Hidden' ?></span>
              <span class="text-secondary ms-1">(<?= e((string) $it['published_at']) ?>)</span>
              <div class="text-secondary mt-1"><?= nl2br(e($it['body'])) ?></div>
            </div>
            <div class="d-inline-flex gap-1 flex-shrink-0">
              <form method="post" action="<?= e(admin_url('support/announcements')) ?>" class="d-inline m-0">
                <?= \App\Core\Csrf::field() ?>
                <input type="hidden" name="act" value="toggle">
                <input type="hidden" name="id" value="<?= $aid ?>">
                <button type="submit" class="btn btn-sm btn-outline-secondary py-0 px-2"><?= $isPub ? 'Hide' : 'Publish' ?></button>
              </form>
              <a href="<?= e(admin_url('support/announcements?edit=' . $aid)) ?>" class="btn btn-sm btn-outline-primary py-0 px-2">Edit</a>
              <form method="post" action="<?= e(admin_url('support/announcements')) ?>" class="d-inline m-0">
                <?= \App\Core\Csrf::field() ?>
                <input type="hidden" name="act" value="delete">
                <input type="hidden" name="id" value="<?= $aid ?>">
                <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="return confirm('Delete announcement #<?= $aid ?>?')">Delete</button>
              </form>
            </div>
          </li>
        <?php endforeach; ?>
        <?php if (empty($items)): ?><li class="list-group-item text-secondary">No announcements published.</li><?php endif; ?>
      </ul>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
