<?php
ob_start();
?>
<h1 class="h5 fw-semibold mb-3">Tax Configuration</h1>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<div class="row g-3">
  <div class="col-md-4">
    <div class="card"><div class="card-header"><h3 class="card-title">Add Tax Rule</h3></div>
      <div class="card-body">
        <form method="post" action="<?= e(admin_url('setup/tax')) ?>">
          <?= \App\Core\Csrf::field() ?>
          <div class="mb-2"><label class="form-label">Name *</label><input type="text" name="name" class="form-control" placeholder="VAT" required></div>
          <div class="mb-2"><label class="form-label">Country (ISO2, blank=All)</label><input type="text" name="country" class="form-control" maxlength="2" placeholder="BD"></div>
          <div class="mb-3"><label class="form-label">Rate (%)</label><input type="number" step="0.01" name="rate" class="form-control" value="15.00" required></div>
          <button type="submit" class="btn btn-primary btn-sm">Add Rule</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-md-8">
    <div class="card"><div class="card-header"><h3 class="card-title">Tax Rules</h3></div>
      <div class="table-responsive">
        <table class="table table-sm mb-0">
          <thead><tr><th>Name</th><th>Country</th><th>Rate</th></tr></thead>
          <tbody>
            <?php foreach ($items as $t): ?><tr><td><?= e($t['name']) ?></td><td><?= e($t['country'] ?: 'All') ?></td><td><?= e((string) $t['rate']) ?>%</td></tr><?php endforeach; ?>
            <?php if (empty($items)): ?><tr><td colspan="3" class="text-center text-secondary py-4">No tax rules configured.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
