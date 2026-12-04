<?php
ob_start();
?>
<h1 class="h5 fw-semibold mb-3">Promotions &amp; Coupons</h1>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<div class="row g-3">
  <div class="col-md-4">
    <div class="card"><div class="card-header"><h3 class="card-title">Create Coupon</h3></div>
      <div class="card-body">
        <form method="post" action="<?= e(admin_url('setup/promotions')) ?>">
          <?= \App\Core\Csrf::field() ?>
          <div class="mb-2"><label class="form-label">Code *</label><input type="text" name="code" class="form-control" placeholder="SAVE20" required></div>
          <div class="mb-2"><label class="form-label">Type</label><select name="type" class="form-select"><option value="Percentage">Percentage</option><option value="Fixed Amount">Fixed Amount</option><option value="Free Setup">Free Setup</option></select></div>
          <div class="mb-2"><label class="form-label">Value</label><input type="number" step="0.01" name="value" class="form-control" value="20"></div>
          <div class="mb-2"><label class="form-label">Max Uses (0=unlimited)</label><input type="number" name="max_uses" class="form-control" value="0"></div>
          <div class="mb-3"><label class="form-label">Expiry Date</label><input type="date" name="expires_at" class="form-control"></div>
          <button type="submit" class="btn btn-primary btn-sm">Create Promotion</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-md-8">
    <div class="card"><div class="card-header"><h3 class="card-title">Active Promotions</h3></div>
      <div class="table-responsive">
        <table class="table table-sm mb-0">
          <thead><tr><th>Code</th><th>Type</th><th>Value</th><th>Uses</th><th>Expires</th></tr></thead>
          <tbody>
            <?php foreach ($items as $p): ?>
              <tr><td class="fw-semibold"><?= e($p['code']) ?></td><td><?= e($p['type']) ?></td><td><?= e((string) $p['value']) ?></td><td><?= (int) $p['uses'] ?> / <?= (int) $p['max_uses'] ?></td><td><?= e((string) ($p['expires_at'] ?: 'Never')) ?></td></tr>
            <?php endforeach; ?>
            <?php if (empty($items)): ?><tr><td colspan="5" class="text-center text-secondary py-4">No promotions yet.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
