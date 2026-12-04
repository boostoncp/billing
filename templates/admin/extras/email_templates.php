<?php
ob_start();
?>
<h1 class="h5 fw-semibold mb-3">Email Templates</h1>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<div class="row g-3">
  <div class="col-md-5">
    <div class="card"><div class="card-header"><h3 class="card-title">Create / Update Template</h3></div>
      <div class="card-body">
        <form method="post" action="<?= e(admin_url('setup/email-templates')) ?>">
          <?= \App\Core\Csrf::field() ?>
          <div class="mb-2"><label class="form-label">Type</label><select name="type" class="form-select"><option value="general">General</option><option value="invoice">Invoice</option><option value="product">Product/Service</option><option value="support">Support</option></select></div>
          <div class="mb-2"><label class="form-label">Template Name *</label><input type="text" name="name" class="form-control" placeholder="Invoice Created" required></div>
          <div class="mb-2"><label class="form-label">Subject *</label><input type="text" name="subject" class="form-control" required></div>
          <div class="mb-3"><label class="form-label">Message Body</label><textarea name="message" rows="5" class="form-control"></textarea></div>
          <button type="submit" class="btn btn-primary btn-sm">Save Template</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-md-7">
    <div class="card"><div class="card-header"><h3 class="card-title">Saved Templates</h3></div>
      <div class="table-responsive">
        <table class="table table-sm mb-0">
          <thead><tr><th>Type</th><th>Name</th><th>Subject</th></tr></thead>
          <tbody>
            <?php foreach ($items as $em): ?><tr><td><span class="badge text-bg-light border"><?= e($em['type']) ?></span></td><td class="fw-medium"><?= e($em['name']) ?></td><td><?= e($em['subject']) ?></td></tr><?php endforeach; ?>
            <?php if (empty($items)): ?><tr><td colspan="3" class="text-center text-secondary py-4">No custom templates yet.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
