<?php
ob_start();
?>
<h1 class="h5 fw-semibold mb-3">My Account</h1>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>
<div class="card" style="max-width: 540px;">
  <div class="card-body">
    <form method="post" action="<?= e(admin_url('my-account')) ?>">
      <?= \App\Core\Csrf::field() ?>
      <div class="mb-2"><label class="form-label">Username</label><input type="text" class="form-control" value="<?= e($admin['username']) ?>" disabled></div>
      <div class="mb-2"><label class="form-label">First Name</label><input type="text" name="first_name" class="form-control" value="<?= e($admin['first_name']) ?>" required></div>
      <div class="mb-2"><label class="form-label">Last Name</label><input type="text" name="last_name" class="form-control" value="<?= e($admin['last_name']) ?>"></div>
      <div class="mb-3"><label class="form-label">New Password (optional, 8+ chars)</label><input type="password" name="new_password" class="form-control" minlength="8"></div>
      <button type="submit" class="btn btn-primary btn-sm">Update Account</button>
    </form>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
