<?php
ob_start();
?>
<h1 class="h5 fw-semibold mb-3">Configurable Options</h1>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<div class="row g-3">
  <div class="col-md-4">
    <div class="card"><div class="card-header"><h3 class="card-title">Add Option</h3></div>
      <div class="card-body">
        <form method="post" action="<?= e(admin_url('setup/configurable-options')) ?>">
          <?= \App\Core\Csrf::field() ?>
          <div class="mb-2"><label class="form-label">Group Name *</label><input type="text" name="group_name" class="form-control" placeholder="VPS Upgrades" required></div>
          <div class="mb-2"><label class="form-label">Option Name *</label><input type="text" name="option_name" class="form-control" placeholder="Extra 2GB RAM" required></div>
          <div class="mb-2"><label class="form-label">Type</label><select name="option_type" class="form-select"><option value="dropdown">Dropdown</option><option value="quantity">Quantity</option><option value="yesno">Yes/No</option></select></div>
          <div class="mb-3"><label class="form-label">Monthly Price ($)</label><input type="number" step="0.01" name="monthly_price" class="form-control" value="5.00"></div>
          <button type="submit" class="btn btn-primary btn-sm">Add Option</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-md-8">
    <div class="card"><div class="card-header"><h3 class="card-title">Options</h3></div>
      <div class="table-responsive">
        <table class="table table-sm mb-0">
          <thead><tr><th>Group</th><th>Option</th><th>Type</th><th>Monthly</th></tr></thead>
          <tbody>
            <?php foreach ($items as $it): ?><tr><td><?= e($it['group_name']) ?></td><td class="fw-medium"><?= e($it['option_name']) ?></td><td><?= e($it['option_type']) ?></td><td><?= e(format_currency($it['monthly_price'])) ?></td></tr><?php endforeach; ?>
            <?php if (empty($items)): ?><tr><td colspan="4" class="text-center text-secondary py-4">No configurable options yet.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
