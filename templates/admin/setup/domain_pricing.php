<?php
ob_start();
?>
<h1 class="h5 fw-semibold mb-3">Domain TLD Pricing</h1>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<div class="row g-3">
  <div class="col-md-4">
    <div class="card"><div class="card-header"><h3 class="card-title">Add / Update TLD</h3></div>
      <div class="card-body">
        <form method="post" action="<?= e(admin_url('setup/domain-pricing')) ?>">
          <?= \App\Core\Csrf::field() ?>
          <div class="mb-2"><label class="form-label">TLD *</label><input type="text" name="tld" class="form-control" placeholder=".com" required></div>
          <div class="mb-2"><label class="form-label">Registrar</label><input type="text" name="registrar" class="form-control" value="resellerclub"></div>
          <div class="mb-2"><label class="form-label">Register ($)</label><input type="number" step="0.01" name="register_price" class="form-control" value="12.99"></div>
          <div class="mb-2"><label class="form-label">Transfer ($)</label><input type="number" step="0.01" name="transfer_price" class="form-control" value="12.99"></div>
          <div class="mb-3"><label class="form-label">Renew ($)</label><input type="number" step="0.01" name="renew_price" class="form-control" value="13.99"></div>
          <button type="submit" class="btn btn-primary btn-sm">Save TLD Pricing</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-md-8">
    <div class="card"><div class="card-header"><h3 class="card-title">Configured TLDs</h3></div>
      <div class="table-responsive">
        <table class="table table-sm mb-0">
          <thead><tr><th>TLD</th><th>Registrar</th><th>Register</th><th>Transfer</th><th>Renew</th></tr></thead>
          <tbody>
            <?php foreach ($items as $it): ?><tr><td class="fw-semibold"><?= e($it['tld']) ?></td><td><?= e($it['registrar']) ?></td><td><?= e(format_currency($it['register_price'])) ?></td><td><?= e(format_currency($it['transfer_price'])) ?></td><td><?= e(format_currency($it['renew_price'])) ?></td></tr><?php endforeach; ?>
            <?php if (empty($items)): ?><tr><td colspan="5" class="text-center text-secondary py-4">No TLD pricing configured yet.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
