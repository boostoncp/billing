<?php
ob_start();
?>
<h1 class="h5 fw-semibold mb-3">Downloads</h1>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<div class="row g-3">
  <div class="col-md-5">
    <div class="card"><div class="card-header"><h3 class="card-title">Add Download Item</h3></div>
      <div class="card-body">
        <form method="post" action="<?= e(admin_url('support/downloads')) ?>">
          <?= \App\Core\Csrf::field() ?>
          <div class="mb-2"><label class="form-label">Title *</label><input type="text" name="title" class="form-control" required></div>
          <div class="mb-2"><label class="form-label">Category</label><input type="text" name="category" class="form-control" value="General"></div>
          <div class="mb-2"><label class="form-label">File URL / Path *</label><input type="text" name="file_url" class="form-control" placeholder="https://..." required></div>
          <div class="mb-3"><label class="form-label">Description</label><textarea name="description" rows="3" class="form-control"></textarea></div>
          <button type="submit" class="btn btn-primary btn-sm">Add Download</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-md-7">
    <div class="card"><div class="card-header"><h3 class="card-title">Available Downloads</h3></div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead><tr><th>Title</th><th>Category</th><th>URL</th></tr></thead>
          <tbody>
            <?php foreach ($items as $it): ?>
              <tr><td class="fw-medium"><?= e($it['title']) ?></td><td><?= e($it['category']) ?></td><td class="small text-truncate" style="max-width:220px;"><a href="<?= e($it['file_url']) ?>" target="_blank"><?= e($it['file_url']) ?></a></td></tr>
            <?php endforeach; ?>
            <?php if (empty($items)): ?><tr><td colspan="3" class="text-center text-secondary py-4">No downloads added yet.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
