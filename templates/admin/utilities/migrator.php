<?php
ob_start();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h5 fw-semibold mb-0">1-Click WHMCS Migrator</h1>
  <a href="<?= e(admin_url('utilities/automation')) ?>" class="btn btn-sm btn-outline-secondary">&larr; Utilities</a>
</div>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<div class="card" style="max-width: 640px;">
  <div class="card-header"><h3 class="card-title">Import from Existing WHMCS MySQL Database (Read-Only Source)</h3></div>
  <div class="card-body">
    <p class="small text-secondary">Safely imports Clients, Product Groups, Products, Hosting Services, and Invoices from a WHMCS database (`tblclients`, `tblproducts`, `tblhosting`, `tblinvoices`). Duplicate client emails are skipped automatically.</p>
    <form method="post" action="<?= e(admin_url('utilities/whmcs-migrator')) ?>">
      <?= \App\Core\Csrf::field() ?>
      <div class="row g-3">
        <div class="col-md-8"><label class="form-label">WHMCS MySQL Host</label><input type="text" name="host" class="form-control" value="127.0.0.1" required></div>
        <div class="col-md-4"><label class="form-label">Port</label><input type="number" name="port" class="form-control" value="3306" required></div>
        <div class="col-md-12"><label class="form-label">WHMCS Database Name *</label><input type="text" name="database" class="form-control" required></div>
        <div class="col-md-6"><label class="form-label">Database Username *</label><input type="text" name="username" class="form-control" required></div>
        <div class="col-md-6"><label class="form-label">Database Password</label><input type="password" name="password" class="form-control"></div>
      </div>
      <div class="mt-4"><button type="submit" class="btn btn-primary">Start 1-Click Import</button></div>
    </form>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
