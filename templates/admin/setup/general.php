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
          <label class="form-label">Default UI Mode</label>
          <select name="default_theme" class="form-select">
            <option value="light" <?= ($settings['default_theme'] ?? 'light') === 'light' ? 'selected' : '' ?>>Light</option>
            <option value="dark" <?= ($settings['default_theme'] ?? 'light') === 'dark' ? 'selected' : '' ?>>Dark</option>
          </select>
        </div>

        <div class="col-12"><hr class="my-1"><h4 class="h6 fw-semibold mt-2 mb-0">Modular Templates &amp; Themes</h4></div>
        <div class="col-md-4">
          <label class="form-label">Frontend Theme (<code>templates/frontend/</code>)</label>
          <select name="frontend_theme" class="form-select">
            <?php foreach (($frontendThemes ?? ['default']) as $ft): ?>
              <option value="<?= e($ft) ?>" <?= ($settings['frontend_theme'] ?? 'default') === $ft ? 'selected' : '' ?>><?= e($ft) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label">Client Area Theme (<code>templates/client/themes/</code>)</label>
          <select name="client_theme" class="form-select">
            <?php foreach (($clientThemes ?? ['booston-default']) as $ct): ?>
              <option value="<?= e($ct) ?>" <?= ($settings['client_theme'] ?? 'booston-default') === $ct ? 'selected' : '' ?>><?= e($ct) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label">Order Form Template (<code>templates/orderforms/</code>)</label>
          <select name="orderform_template" class="form-select">
            <?php foreach (($orderForms ?? ['standard_cart']) as $of): ?>
              <option value="<?= e($of) ?>" <?= ($settings['orderform_template'] ?? 'standard_cart') === $of ? 'selected' : '' ?>><?= e($of) ?></option>
            <?php endforeach; ?>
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
