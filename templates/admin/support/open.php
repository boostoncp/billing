<?php
ob_start();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h5 fw-semibold mb-0">Open New Ticket</h1>
  <a href="<?= e(admin_url('support/tickets')) ?>" class="btn btn-sm btn-outline-secondary">&larr; Tickets</a>
</div>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<div class="card">
  <div class="card-body">
    <form method="post" action="<?= e(admin_url('support/tickets/open')) ?>">
      <?= \App\Core\Csrf::field() ?>
      <div class="row g-3">
        <div class="col-md-4">
          <label class="form-label">Client</label>
          <select name="client_id" class="form-select">
            <option value="0">General / Internal</option>
            <?php foreach ($clients as $c): ?>
              <option value="<?= (int) $c['id'] ?>">#<?= (int) $c['id'] ?> — <?= e($c['first_name'] . ' ' . $c['last_name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label">Department</label>
          <select name="department_id" class="form-select">
            <?php foreach ($depts as $d): ?>
              <option value="<?= (int) $d['id'] ?>"><?= e($d['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label">Priority</label>
          <select name="priority" class="form-select"><option value="Low">Low</option><option value="Medium" selected>Medium</option><option value="High">High</option></select>
        </div>
        <div class="col-12"><label class="form-label">Subject *</label><input type="text" name="subject" class="form-control" required></div>
        <div class="col-12">
          <label class="form-label">Message *</label>
          <?php $editorId = 'bb-open-ticket-msg'; $editorName = 'message'; $editorValue = ''; require base_path('templates/admin/partials/markdown_editor.php'); ?>
        </div>
      </div>
      <div class="mt-3 d-flex justify-content-end"><button type="submit" class="btn btn-primary">Open Ticket</button></div>
    </form>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
