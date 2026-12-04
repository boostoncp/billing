<?php
ob_start();
?>
<h1 class="h5 fw-semibold mb-3">Support Departments</h1>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<div class="row g-3">
  <div class="col-md-5">
    <div class="card"><div class="card-header"><h3 class="card-title">Add Department</h3></div>
      <div class="card-body">
        <form method="post" action="<?= e(admin_url('setup/departments')) ?>">
          <?= \App\Core\Csrf::field() ?>
          <div class="mb-2"><label class="form-label">Department Name *</label><input type="text" name="name" class="form-control" required></div>
          <div class="mb-3"><label class="form-label">Email Address</label><input type="email" name="email" class="form-control"></div>
          <button type="submit" class="btn btn-primary btn-sm">Add Department</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-md-7">
    <div class="card"><div class="card-header"><h3 class="card-title">Departments</h3></div>
      <div class="table-responsive">
        <table class="table table-sm mb-0">
          <thead><tr><th>ID</th><th>Name</th><th>Email</th></tr></thead>
          <tbody>
            <?php foreach ($items as $d): ?><tr><td>#<?= (int) $d['id'] ?></td><td class="fw-medium"><?= e($d['name']) ?></td><td><?= e($d['email'] ?: '-') ?></td></tr><?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
