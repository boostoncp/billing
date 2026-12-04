<?php
ob_start();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h5 fw-semibold mb-0">Open Support Ticket</h1>
  <a href="<?= e(app_url('client/tickets')) ?>" class="btn btn-sm btn-outline-secondary">&larr; Tickets</a>
</div>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>
<div class="card">
  <div class="card-body">
    <form method="post" action="<?= e(app_url('client/tickets/open')) ?>">
      <?= \App\Core\Csrf::field() ?>
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Department</label>
          <select name="department_id" class="form-select">
            <?php foreach ($depts as $d): ?><option value="<?= (int) $d['id'] ?>"><?= e($d['name']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label">Priority</label>
          <select name="priority" class="form-select"><option value="Low">Low</option><option value="Medium" selected>Medium</option><option value="High">High</option></select>
        </div>
        <div class="col-12"><label class="form-label">Subject *</label><input type="text" name="subject" class="form-control" required></div>
        <div class="col-12"><label class="form-label">Message *</label><textarea name="message" rows="6" class="form-control" required></textarea></div>
      </div>
      <div class="mt-3"><button type="submit" class="btn btn-primary">Submit Ticket</button></div>
    </form>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/client/layouts/main.php');
