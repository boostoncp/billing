<?php
ob_start();
?>
<h1 class="h5 fw-semibold mb-3">Product Addons</h1>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<div class="row g-3">
  <div class="col-md-4">
    <div class="card"><div class="card-header"><h3 class="card-title">Create Addon</h3></div>
      <div class="card-body">
        <form method="post" action="<?= e(admin_url('setup/product-addons')) ?>">
          <?= \App\Core\Csrf::field() ?>
          <div class="mb-2"><label class="form-label">Addon Name *</label><input type="text" name="name" class="form-control" placeholder="Dedicated IP" required></div>
          <div class="mb-2"><label class="form-label">Billing Cycle</label><select name="billing_cycle" class="form-select"><option value="Monthly">Monthly</option><option value="Annually">Annually</option><option value="One Time">One Time</option></select></div>
          <div class="mb-2"><label class="form-label">Price ($)</label><input type="number" step="0.01" name="price" class="form-control" value="3.00"></div>
          <div class="mb-3"><label class="form-label">Description</label><textarea name="description" rows="3" class="form-control"></textarea></div>
          <button type="submit" class="btn btn-primary btn-sm">Add Product Addon</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-md-8">
    <div class="card"><div class="card-header"><h3 class="card-title">Configured Addons</h3></div>
      <div class="table-responsive">
        <table class="table table-sm mb-0">
          <thead><tr><th>Name</th><th>Cycle</th><th>Price</th></tr></thead>
          <tbody>
            <?php foreach ($items as $it): ?><tr><td class="fw-medium"><?= e($it['name']) ?></td><td><?= e($it['billing_cycle']) ?></td><td><?= e(format_currency($it['price'])) ?></td></tr><?php endforeach; ?>
            <?php if (empty($items)): ?><tr><td colspan="3" class="text-center text-secondary py-4">No product addons yet.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
