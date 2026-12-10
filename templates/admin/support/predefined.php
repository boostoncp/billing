<?php
ob_start();
$ed = $editItem ?? null;
?>
<h1 class="h5 fw-semibold mb-3">Predefined Replies</h1>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<div class="row g-3">
  <div class="col-md-5">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title mb-0"><?= $ed ? 'Edit Reply #' . (int) $ed['id'] : 'Add Predefined Reply' ?></h3>
        <?php if ($ed): ?><a href="<?= e(admin_url('support/predefined-replies')) ?>" class="small text-decoration-none">Cancel</a><?php endif; ?>
      </div>
      <div class="card-body">
        <form method="post" action="<?= e(admin_url('support/predefined-replies')) ?>">
          <?= \App\Core\Csrf::field() ?>
          <input type="hidden" name="id" value="<?= (int) ($ed['id'] ?? 0) ?>">
          <div class="mb-2"><label class="form-label">Title</label><input type="text" name="title" class="form-control" value="<?= e((string) ($ed['title'] ?? '')) ?>" required></div>
          <div class="mb-3"><label class="form-label">Reply Text</label><textarea name="reply" rows="5" class="form-control" required><?= e((string) ($ed['reply'] ?? '')) ?></textarea></div>
          <button type="submit" class="btn btn-primary btn-sm"><?= $ed ? 'Update Reply' : 'Save Reply' ?></button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-md-7">
    <div class="card"><div class="card-header"><h3 class="card-title">Saved Replies</h3></div>
      <ul class="list-group list-group-flush small">
        <?php foreach ($items as $it): ?>
          <?php $rid = (int) $it['id']; ?>
          <li class="list-group-item d-flex justify-content-between align-items-start gap-2">
            <div>
              <strong><?= e($it['title']) ?></strong>
              <div class="text-secondary mt-1"><?= nl2br(e($it['reply'])) ?></div>
            </div>
            <div class="d-inline-flex gap-1 flex-shrink-0">
              <a href="<?= e(admin_url('support/predefined-replies?edit=' . $rid)) ?>" class="btn btn-sm btn-outline-primary py-0 px-2">Edit</a>
              <form method="post" action="<?= e(admin_url('support/predefined-replies')) ?>" class="d-inline m-0">
                <?= \App\Core\Csrf::field() ?>
                <input type="hidden" name="act" value="delete">
                <input type="hidden" name="id" value="<?= $rid ?>">
                <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="return confirm('Delete this predefined reply?')">Delete</button>
              </form>
            </div>
          </li>
        <?php endforeach; ?>
        <?php if (empty($items)): ?><li class="list-group-item text-secondary">No predefined replies yet.</li><?php endif; ?>
      </ul>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
