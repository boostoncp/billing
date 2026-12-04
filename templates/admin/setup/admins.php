<?php
ob_start();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h5 fw-semibold mb-0">Administrator Users</h1>
  <a href="<?= e(admin_url('setup')) ?>" class="btn btn-sm btn-outline-secondary">&larr; System Settings</a>
</div>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<div class="row g-3">
  <div class="col-md-5">
    <div class="card"><div class="card-header"><h3 class="card-title">Add Administrator</h3></div>
      <div class="card-body">
        <form method="post" action="<?= e(admin_url('setup/admins')) ?>">
          <?= \App\Core\Csrf::field() ?>
          <div class="mb-2"><label class="form-label">First Name *</label><input type="text" name="first_name" class="form-control" required></div>
          <div class="mb-2"><label class="form-label">Last Name</label><input type="text" name="last_name" class="form-control"></div>
          <div class="mb-2"><label class="form-label">Username *</label><input type="text" name="username" class="form-control" required></div>
          <div class="mb-2"><label class="form-label">Email *</label><input type="email" name="email" class="form-control" required></div>
          <div class="mb-3"><label class="form-label">Password (8+ chars) *</label><input type="password" name="password" class="form-control" minlength="8" required></div>
          <button type="submit" class="btn btn-primary btn-sm">Add Admin</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-md-7">
    <div class="card"><div class="card-header"><h3 class="card-title">Staff Accounts</h3></div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead><tr><th>Name</th><th>Username</th><th>Email</th><th>Role</th><th>Last Login</th></tr></thead>
          <tbody>
            <?php foreach ($admins as $a): ?>
              <tr>
                <td><?= e($a['first_name'] . ' ' . $a['last_name']) ?></td>
                <td class="fw-medium"><?= e($a['username']) ?></td>
                <td><?= e($a['email']) ?></td>
                <td><span class="badge text-bg-light border"><?= e($a['role_name'] ?? 'Admin') ?></span></td>
                <td class="small text-secondary"><?= e($a['last_login_at'] ?: 'Never') ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
