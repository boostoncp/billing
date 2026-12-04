<?php
ob_start();
?>
<h1 class="h5 fw-semibold mb-3">Network Issues</h1>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<div class="row g-3">
  <div class="col-md-5">
    <div class="card"><div class="card-header"><h3 class="card-title">Report Network Issue</h3></div>
      <div class="card-body">
        <form method="post" action="<?= e(admin_url('support/network-issues')) ?>">
          <?= \App\Core\Csrf::field() ?>
          <div class="mb-2"><label class="form-label">Title</label><input type="text" name="title" class="form-control" required></div>
          <div class="mb-2"><label class="form-label">Priority</label><select name="priority" class="form-select"><option value="Low">Low</option><option value="Medium" selected>Medium</option><option value="High">High</option><option value="Critical">Critical</option></select></div>
          <div class="mb-2"><label class="form-label">Status</label><select name="status" class="form-select"><option value="Investigating">Investigating</option><option value="In Progress">In Progress</option><option value="Scheduled">Scheduled</option><option value="Resolved">Resolved</option></select></div>
          <div class="mb-3"><label class="form-label">Description</label><textarea name="description" rows="4" class="form-control" required></textarea></div>
          <button type="submit" class="btn btn-primary btn-sm">Save Issue</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-md-7">
    <div class="card"><div class="card-header"><h3 class="card-title">Active &amp; Past Issues</h3></div>
      <ul class="list-group list-group-flush small">
        <?php foreach ($items as $it): ?><li class="list-group-item d-flex justify-content-between"><div><strong><?= e($it['title']) ?></strong><div class="text-secondary"><?= e($it['description']) ?></div></div><span class="badge text-bg-light border align-self-start"><?= e($it['status']) ?></span></li><?php endforeach; ?>
        <?php if (empty($items)): ?><li class="list-group-item text-secondary">No network issues reported.</li><?php endif; ?>
      </ul>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
