<?php
ob_start();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h5 fw-semibold mb-0">Knowledgebase</h1>
  <a href="<?= e(admin_url('support')) ?>" class="btn btn-sm btn-outline-secondary">&larr; Support</a>
</div>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>

<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="card h-100">
      <div class="card-header"><h3 class="card-title">Add Category</h3></div>
      <div class="card-body">
        <form method="post" action="<?= e(admin_url('support/kb/category')) ?>">
          <?= \App\Core\Csrf::field() ?>
          <div class="mb-2"><label class="form-label">Category Name *</label><input type="text" name="name" class="form-control" required></div>
          <div class="mb-3"><label class="form-label">Description</label><input type="text" name="description" class="form-control"></div>
          <button type="submit" class="btn btn-primary btn-sm">Add Category</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-md-8">
    <div class="card h-100">
      <div class="card-header"><h3 class="card-title">Add Article</h3></div>
      <div class="card-body">
        <form method="post" action="<?= e(admin_url('support/kb/article')) ?>">
          <?= \App\Core\Csrf::field() ?>
          <div class="row g-2 mb-2">
            <div class="col-md-5">
              <label class="form-label">Category *</label>
              <select name="category_id" class="form-select" required>
                <?php foreach ($categories as $cat): ?>
                  <option value="<?= (int) $cat['id'] ?>"><?= e($cat['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-7"><label class="form-label">Article Title *</label><input type="text" name="title" class="form-control" required></div>
          </div>
          <div class="mb-3">
            <?php $editorId = 'bb-kb-editor'; $editorName = 'article'; $editorValue = ''; require base_path('templates/admin/partials/markdown_editor.php'); ?>
          </div>
          <button type="submit" class="btn btn-primary btn-sm">Publish Article</button>
        </form>
      </div>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header"><h3 class="card-title">Articles</h3></div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead><tr><th>ID</th><th>Category</th><th>Title</th><th>Created</th></tr></thead>
      <tbody>
        <?php foreach ($articles as $art): ?>
          <tr><td>#<?= (int) $art['id'] ?></td><td><?= e($art['category_name'] ?? 'General') ?></td><td class="fw-medium"><?= e($art['title']) ?></td><td class="small text-secondary"><?= e($art['created_at']) ?></td></tr>
        <?php endforeach; ?>
        <?php if (empty($articles)): ?><tr><td colspan="4" class="text-center text-secondary py-4">No articles published yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
