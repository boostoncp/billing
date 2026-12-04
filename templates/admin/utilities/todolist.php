<?php
ob_start();
?>
<h1 class="h5 fw-semibold mb-3">To-Do List</h1>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<div class="row g-3">
  <div class="col-md-4">
    <div class="card"><div class="card-header"><h3 class="card-title">Add To-Do Item</h3></div>
      <div class="card-body">
        <form method="post" action="<?= e(admin_url('utilities/todolist')) ?>">
          <?= \App\Core\Csrf::field() ?>
          <div class="mb-2"><label class="form-label">Title *</label><input type="text" name="title" class="form-control" required></div>
          <div class="mb-2"><label class="form-label">Due Date</label><input type="date" name="due_date" class="form-control"></div>
          <div class="mb-3"><label class="form-label">Description</label><textarea name="description" rows="3" class="form-control"></textarea></div>
          <button type="submit" class="btn btn-primary btn-sm">Add Item</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-md-8">
    <div class="card"><div class="card-header"><h3 class="card-title">Items</h3></div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead><tr><th>Title</th><th>Due Date</th><th>Status</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($todos as $td): ?>
              <tr>
                <td><div class="fw-medium"><?= e($td['title']) ?></div><div class="small text-secondary"><?= e($td['description'] ?? '') ?></div></td>
                <td class="small"><?= e($td['due_date'] ?? '-') ?></td>
                <td><span class="badge text-bg-light border"><?= e($td['status']) ?></span></td>
                <td class="text-end">
                  <?php if ($td['status'] !== 'Completed'): ?>
                    <form method="post" action="<?= e(admin_url('utilities/todolist/' . $td['id'] . '/complete')) ?>" class="m-0">
                      <?= \App\Core\Csrf::field() ?>
                      <button type="submit" class="btn btn-sm btn-outline-success">Done</button>
                    </form>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($todos)): ?><tr><td colspan="4" class="text-center text-secondary py-4">No to-do items yet.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
