<?php
ob_start();
?>
<div class="d-flex align-items-center justify-content-between mb-3">
  <h1 class="h5 fw-semibold mb-0">General Settings</h1>
  <a href="<?= e(admin_url('setup')) ?>" class="btn btn-sm btn-outline-secondary">&larr; System Settings</a>
</div>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>

<div class="card">
  <div class="card-body">
    <form method="post" action="<?= e(admin_url('setup/general')) ?>">
      <?= \App\Core\Csrf::field() ?>
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Company Name</label>
          <input type="text" name="company_name" class="form-control" value="<?= e($settings['company_name'] ?? 'Booston Billing') ?>" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">System URL</label>
          <input type="url" name="system_url" class="form-control" value="<?= e($settings['system_url'] ?? app_url()) ?>" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">System Email</label>
          <input type="email" name="system_email" class="form-control" value="<?= e($settings['system_email'] ?? '') ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">Default Theme</label>
          <select name="default_theme" class="form-select">
            <option value="light" <?= ($settings['default_theme'] ?? 'light') === 'light' ? 'selected' : '' ?>>Light</option>
            <option value="dark" <?= ($settings['default_theme'] ?? 'light') === 'dark' ? 'selected' : '' ?>>Dark</option>
          </select>
        </div>
      </div>
      <div class="mt-4 d-flex justify-content-end"><button type="submit" class="btn btn-primary">Save Changes</button></div>
    </form>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
