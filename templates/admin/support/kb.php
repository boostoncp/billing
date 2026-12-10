<?php
ob_start();
$eCat = $editCat ?? null;
$eArt = $editArt ?? null;
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h5 fw-semibold mb-0">Knowledgebase</h1>
  <a href="<?= e(admin_url('support')) ?>" class="btn btn-sm btn-outline-secondary">&larr; Support</a>
</div>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>

<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title mb-0"><?= $eCat ? 'Edit Category' : 'Add Category' ?></h3>
        <?php if ($eCat): ?><a href="<?= e(admin_url('support/kb')) ?>" class="small text-decoration-none">Cancel</a><?php endif; ?>
      </div>
      <div class="card-body">
        <form method="post" action="<?= e(admin_url('support/kb/category')) ?>">
          <?= \App\Core\Csrf::field() ?>
          <input type="hidden" name="id" value="<?= (int) ($eCat['id'] ?? 0) ?>">
          <div class="mb-2"><label class="form-label">Category Name *</label><input type="text" name="name" class="form-control" value="<?= e((string) ($eCat['name'] ?? '')) ?>" required></div>
          <div class="mb-3"><label class="form-label">Description</label><input type="text" name="description" class="form-control" value="<?= e((string) ($eCat['description'] ?? '')) ?>"></div>
          <button type="submit" class="btn btn-primary btn-sm"><?= $eCat ? 'Update Category' : 'Add Category' ?></button>
        </form>
        <?php if (!empty($categories)): ?>
          <hr class="my-3">
          <div class="small fw-semibold mb-2">Categories</div>
          <ul class="list-group list-group-flush small">
            <?php foreach ($categories as $cat): ?>
              <li class="list-group-item px-0 d-flex justify-content-between align-items-center gap-2">
                <span class="text-truncate"><?= e($cat['name']) ?></span>
                <div class="d-inline-flex gap-1 flex-shrink-0">
                  <a href="<?= e(admin_url('support/kb?edit_cat=' . (int) $cat['id'])) ?>" class="btn btn-sm btn-outline-primary py-0 px-2">Edit</a>
                  <form method="post" action="<?= e(admin_url('support/kb/category')) ?>" class="d-inline m-0">
                    <?= \App\Core\Csrf::field() ?>
                    <input type="hidden" name="act" value="delete">
                    <input type="hidden" name="id" value="<?= (int) $cat['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="return confirm('Delete category and its articles?')">Del</button>
                  </form>
                </div>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <div class="col-md-8">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title mb-0"><?= $eArt ? 'Edit Article #' . (int) $eArt['id'] : 'Add Article' ?></h3>
        <?php if ($eArt): ?><a href="<?= e(admin_url('support/kb')) ?>" class="small text-decoration-none">Cancel</a><?php endif; ?>
      </div>
      <div class="card-body">
        <form method="post" action="<?= e(admin_url('support/kb/article')) ?>">
          <?= \App\Core\Csrf::field() ?>
          <input type="hidden" name="id" value="<?= (int) ($eArt['id'] ?? 0) ?>">
          <div class="row g-2 mb-2">
            <div class="col-md-5">
              <label class="form-label">Category *</label>
              <select name="category_id" class="form-select" required>
                <?php foreach ($categories as $cat): ?>
                  <option value="<?= (int) $cat['id'] ?>" <?= (int) ($eArt['category_id'] ?? 0) === (int) $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-7"><label class="form-label">Article Title *</label><input type="text" name="title" class="form-control" value="<?= e((string) ($eArt['title'] ?? '')) ?>" required></div>
          </div>
          <div class="mb-3">
            <?php $editorId = 'bb-kb-editor'; $editorName = 'article'; $editorValue = (string) ($eArt['article'] ?? ''); require base_path('templates/admin/partials/markdown_editor.php'); ?>
          </div>
          <button type="submit" class="btn btn-primary btn-sm"><?= $eArt ? 'Save Article Changes' : 'Publish Article' ?></button>
        </form>
      </div>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header"><h3 class="card-title">Articles</h3></div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0 small">
      <thead><tr><th>ID</th><th>Category</th><th>Title</th><th>Created</th><th class="text-end">Action</th></tr></thead>
      <tbody>
        <?php foreach ($articles as $art): ?>
          <?php $aid = (int) $art['id']; ?>
          <tr>
            <td>#<?= $aid ?></td>
            <td><?= e($art['category_name'] ?? 'General') ?></td>
            <td class="fw-medium"><?= e($art['title']) ?></td>
            <td class="text-secondary"><?= e($art['created_at']) ?></td>
            <td class="text-end text-nowrap">
              <a href="<?= e(admin_url('support/kb?edit_art=' . $aid)) ?>" class="btn btn-sm btn-outline-primary py-0 px-2">Edit</a>
              <form method="post" action="<?= e(admin_url('support/kb/article')) ?>" class="d-inline m-0">
                <?= \App\Core\Csrf::field() ?>
                <input type="hidden" name="act" value="delete">
                <input type="hidden" name="id" value="<?= $aid ?>">
                <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="return confirm('Delete article #<?= $aid ?>?')">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($articles)): ?><tr><td colspan="5" class="text-center text-secondary py-4">No articles published yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
