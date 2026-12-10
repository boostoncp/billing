<?php
ob_start();
$ed = $editTodo ?? null;
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h5 fw-semibold mb-0">To-Do List</h1>
  <a href="<?= e(admin_url('utilities/calendar')) ?>" class="btn btn-sm btn-outline-secondary">Calendar View</a>
</div>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<div class="row g-3">
  <div class="col-md-4">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title mb-0"><?= $ed ? 'Edit To-Do #' . (int) $ed['id'] : 'Add To-Do Item' ?></h3>
        <?php if ($ed): ?><a href="<?= e(admin_url('utilities/todolist')) ?>" class="small text-decoration-none">Cancel</a><?php endif; ?>
      </div>
      <div class="card-body">
        <form method="post" action="<?= e(admin_url('utilities/todolist')) ?>">
          <?= \App\Core\Csrf::field() ?>
          <input type="hidden" name="id" value="<?= (int) ($ed['id'] ?? 0) ?>">
          <div class="mb-2"><label class="form-label">Title *</label><input type="text" name="title" class="form-control" value="<?= e((string) ($ed['title'] ?? '')) ?>" required></div>
          <div class="mb-2"><label class="form-label">Due Date</label><input type="date" name="due_date" class="form-control" value="<?= e((string) ($ed['due_date'] ?? '')) ?>"></div>
          <div class="mb-2">
            <label class="form-label">Status</label>
            <select name="status" class="form-select">
              <?php foreach (['New', 'Pending', 'In Progress', 'Postponed', 'Completed'] as $st): ?>
                <option value="<?= e($st) ?>" <?= ($ed['status'] ?? 'New') === $st ? 'selected' : '' ?>><?= e($st) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3"><label class="form-label">Description</label><textarea name="description" rows="3" class="form-control"><?= e((string) ($ed['description'] ?? '')) ?></textarea></div>
          <button type="submit" class="btn btn-primary btn-sm"><?= $ed ? 'Update Item' : 'Add Item' ?></button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-md-8">
    <div class="card"><div class="card-header"><h3 class="card-title">Items</h3></div>
      <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0 small">
          <thead><tr><th>Title</th><th>Due Date</th><th>Status</th><th class="text-end">Action</th></tr></thead>
          <tbody>
            <?php foreach ($todos as $td): ?>
              <?php $tid = (int) $td['id']; ?>
              <tr>
                <td><div class="fw-medium"><?= e($td['title']) ?></div><div class="text-secondary"><?= e($td['description'] ?? '') ?></div></td>
                <td><?= e($td['due_date'] ?? '-') ?></td>
                <td><span class="badge <?= $td['status'] === 'Completed' ? 'bg-success' : 'bg-warning' ?>"><?= e($td['status']) ?></span></td>
                <td class="text-end text-nowrap">
                  <div class="d-inline-flex gap-1">
                    <?php if ($td['status'] !== 'Completed'): ?>
                      <form method="post" action="<?= e(admin_url('utilities/todolist/' . $tid . '/complete')) ?>" class="d-inline m-0">
                        <?= \App\Core\Csrf::field() ?>
                        <button type="submit" class="btn btn-sm btn-outline-success py-0 px-2">Done</button>
                      </form>
                    <?php endif; ?>
                    <a href="<?= e(admin_url('utilities/todolist?edit=' . $tid)) ?>" class="btn btn-sm btn-outline-primary py-0 px-2">Edit</a>
                    <form method="post" action="<?= e(admin_url('utilities/todolist')) ?>" class="d-inline m-0">
                      <?= \App\Core\Csrf::field() ?>
                      <input type="hidden" name="act" value="delete">
                      <input type="hidden" name="id" value="<?= $tid ?>">
                      <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="return confirm('Delete to-do #<?= $tid ?>?')">Delete</button>
                    </form>
                  </div>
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
