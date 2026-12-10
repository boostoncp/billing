<?php
ob_start();
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">Calendar &amp; Upcoming Schedule</h1>
    <div class="small text-secondary">Scheduled to-do items and upcoming unpaid invoice due dates.</div>
  </div>
  <a href="<?= e(admin_url('utilities/todolist')) ?>" class="btn btn-sm btn-outline-secondary">Full To-Do List</a>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>

<div class="card mb-3">
  <div class="card-header py-2"><h3 class="card-title mb-0">Quick Schedule Task</h3></div>
  <div class="card-body">
    <form method="post" action="<?= e(admin_url('utilities/calendar')) ?>" class="row g-2 align-items-end small">
      <?= \App\Core\Csrf::field() ?>
      <input type="hidden" name="act" value="add">
      <div class="col-md-4"><label class="form-label mb-1">Task Title *</label><input type="text" name="title" class="form-control form-control-sm" required></div>
      <div class="col-md-2"><label class="form-label mb-1">Due Date *</label><input type="date" name="due_date" class="form-control form-control-sm" value="<?= e(date('Y-m-d')) ?>" required></div>
      <div class="col-md-5"><label class="form-label mb-1">Description</label><input type="text" name="description" class="form-control form-control-sm" placeholder="Optional details..."></div>
      <div class="col-md-1 d-grid"><button type="submit" class="btn btn-primary btn-sm">Add</button></div>
    </form>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="card h-100">
      <div class="card-header"><h3 class="card-title mb-0">Scheduled Tasks</h3></div>
      <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0 small">
          <thead><tr><th>Due Date</th><th>Task</th><th>Status</th><th class="text-end">Action</th></tr></thead>
          <tbody>
            <?php foreach (($todos ?? []) as $t): ?>
              <?php $tid = (int) $t['id']; ?>
              <tr>
                <td class="text-nowrap"><?= e((string) $t['due_date']) ?></td>
                <td><div class="fw-medium"><?= e($t['title']) ?></div><div class="text-secondary"><?= e((string) ($t['description'] ?? '')) ?></div></td>
                <td><span class="badge <?= $t['status'] === 'Completed' ? 'bg-success' : 'bg-warning' ?>"><?= e($t['status']) ?></span></td>
                <td class="text-end text-nowrap">
                  <?php if ($t['status'] !== 'Completed'): ?>
                    <form method="post" action="<?= e(admin_url('utilities/calendar')) ?>" class="d-inline m-0">
                      <?= \App\Core\Csrf::field() ?>
                      <input type="hidden" name="act" value="complete">
                      <input type="hidden" name="todo_id" value="<?= $tid ?>">
                      <button type="submit" class="btn btn-sm btn-outline-success py-0 px-2">Done</button>
                    </form>
                  <?php endif; ?>
                  <form method="post" action="<?= e(admin_url('utilities/calendar')) ?>" class="d-inline m-0">
                    <?= \App\Core\Csrf::field() ?>
                    <input type="hidden" name="act" value="delete">
                    <input type="hidden" name="todo_id" value="<?= $tid ?>">
                    <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="return confirm('Delete task #<?= $tid ?>?')">Del</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($todos)): ?><tr><td colspan="4" class="text-center text-secondary py-4">No scheduled tasks.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="card h-100">
      <div class="card-header"><h3 class="card-title mb-0">Upcoming Due Invoices</h3></div>
      <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0 small">
          <thead><tr><th>Due Date</th><th>Invoice</th><th>Client</th><th>Amount</th></tr></thead>
          <tbody>
            <?php foreach (($dueInvoices ?? []) as $inv): ?>
              <tr>
                <td class="text-nowrap"><?= e(substr((string) $inv['due_date'], 0, 10)) ?></td>
                <td><a href="<?= e(admin_url('billing/invoices/' . (int) $inv['id'])) ?>" class="text-decoration-none fw-medium"><?= e($inv['invoice_num']) ?></a></td>
                <td><?= e(trim(($inv['first_name'] ?? '') . ' ' . ($inv['last_name'] ?? ''))) ?></td>
                <td class="fw-medium"><?= e(format_currency((float) $inv['total'])) ?></td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($dueInvoices)): ?><tr><td colspan="4" class="text-center text-secondary py-4">No unpaid invoices due.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
