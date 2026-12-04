<?php
ob_start();
?>
<h1 class="h5 fw-semibold mb-3">Currencies</h1>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<div class="row g-3">
  <div class="col-md-4">
    <div class="card"><div class="card-header"><h3 class="card-title">Add Currency</h3></div>
      <div class="card-body">
        <form method="post" action="<?= e(admin_url('setup/currencies')) ?>">
          <?= \App\Core\Csrf::field() ?>
          <div class="mb-2"><label class="form-label">Code (3-letter) *</label><input type="text" name="code" class="form-control" placeholder="BDT" maxlength="3" required></div>
          <div class="mb-2"><label class="form-label">Prefix</label><input type="text" name="prefix" class="form-control" placeholder="৳"></div>
          <div class="mb-2"><label class="form-label">Suffix</label><input type="text" name="suffix" class="form-control" placeholder=" BDT"></div>
          <div class="mb-3"><label class="form-label">Rate (vs Default)</label><input type="number" step="0.000001" name="rate" class="form-control" value="120.000000"></div>
          <button type="submit" class="btn btn-primary btn-sm">Add Currency</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-md-8">
    <div class="card"><div class="card-header"><h3 class="card-title">Configured Currencies</h3></div>
      <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
          <thead><tr><th>Code</th><th>Prefix</th><th>Suffix</th><th>Rate</th><th>Default</th><th class="text-end">Actions</th></tr></thead>
          <tbody>
            <?php foreach ($items as $c): ?>
              <tr>
                <form method="post" action="<?= e(admin_url('setup/currencies')) ?>">
                  <?= \App\Core\Csrf::field() ?>
                  <input type="hidden" name="action" value="update_rate">
                  <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                  <td class="fw-semibold"><?= e($c['code']) ?></td>
                  <td style="max-width:90px;"><input type="text" name="prefix" class="form-control form-control-sm" value="<?= e($c['prefix']) ?>"></td>
                  <td style="max-width:100px;"><input type="text" name="suffix" class="form-control form-control-sm" value="<?= e($c['suffix']) ?>"></td>
                  <td style="max-width:120px;"><input type="number" step="0.000001" name="rate" class="form-control form-control-sm" value="<?= e((string) $c['rate']) ?>" <?= !empty($c['is_default']) ? 'readonly' : '' ?>></td>
                  <td><?= !empty($c['is_default']) ? '<span class="badge text-bg-success-subtle text-success border border-success-subtle">Default</span>' : '-' ?></td>
                  <td class="text-end text-nowrap">
                    <button type="submit" class="btn btn-sm btn-outline-primary">Update</button>
                    <?php if (empty($c['is_default'])): ?>
                      <button type="submit" name="action" value="make_default" class="btn btn-sm btn-outline-secondary">Set Default</button>
                      <button type="submit" name="action" value="delete" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete currency <?= e($c['code']) ?>?')">&times;</button>
                    <?php endif; ?>
                  </td>
                </form>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
