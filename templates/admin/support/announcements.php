<?php
ob_start();
?>
<h1 class="h5 fw-semibold mb-3">Announcements</h1>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<div class="row g-3">
  <div class="col-md-5">
    <div class="card"><div class="card-header"><h3 class="card-title">Publish Announcement</h3></div>
      <div class="card-body">
        <form method="post" action="<?= e(admin_url('support/announcements')) ?>">
          <?= \App\Core\Csrf::field() ?>
          <div class="mb-2"><label class="form-label">Title</label><input type="text" name="title" class="form-control" required></div>
          <div class="mb-3"><label class="form-label">Body</label><textarea name="body" rows="4" class="form-control" required></textarea></div>
          <button type="submit" class="btn btn-primary btn-sm">Publish</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-md-7">
    <div class="card"><div class="card-header"><h3 class="card-title">All Announcements</h3></div>
      <ul class="list-group list-group-flush small">
        <?php foreach ($items as $it): ?><li class="list-group-item"><strong><?= e($it['title']) ?></strong> <span class="text-secondary">(<?= e($it['published_at']) ?>)</span><div class="text-secondary mt-1"><?= e($it['body']) ?></div></li><?php endforeach; ?>
        <?php if (empty($items)): ?><li class="list-group-item text-secondary">No announcements published.</li><?php endif; ?>
      </ul>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
