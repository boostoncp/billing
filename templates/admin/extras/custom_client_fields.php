<?php
ob_start();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">Custom Client Fields</h1>
    <div class="small text-secondary">Add custom profile fields displayed on client registration, profile, and invoices.</div>
  </div>
  <a href="<?= e(admin_url('setup')) ?>" class="btn btn-outline-secondary btn-sm">&larr; System Settings</a>
</div>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>

<div class="row g-3">
  <div class="col-md-5">
    <div class="card">
      <div class="card-header"><h3 class="card-title">Add Custom Field</h3></div>
      <div class="card-body">
        <form method="post" action="<?= e(admin_url('setup/custom-fields')) ?>">
          <?= \App\Core\Csrf::field() ?>
          <div class="row g-2">
            <div class="col-8"><label class="form-label small fw-medium">Field Name *</label><input type="text" name="field_name" class="form-control form-control-sm" required placeholder="NID / Tax ID"></div>
            <div class="col-4"><label class="form-label small fw-medium">Order</label><input type="number" name="sort_order" class="form-control form-control-sm" value="0"></div>
            <div class="col-12">
              <label class="form-label small fw-medium">Field Type</label>
              <select name="field_type" class="form-select form-select-sm">
                <option value="text">Text Box</option>
                <option value="dropdown">Dropdown</option>
                <option value="tickbox">Tick Box</option>
                <option value="textarea">Text Area</option>
                <option value="password">Password</option>
              </select>
            </div>
            <div class="col-12"><label class="form-label small fw-medium">Description</label><input type="text" name="description" class="form-control form-control-sm"></div>
            <div class="col-12"><label class="form-label small fw-medium">Select Options (comma-separated)</label><input type="text" name="field_options" class="form-control form-control-sm"></div>
            <div class="col-12"><label class="form-label small fw-medium">Validation Regex</label><input type="text" name="reg_expr" class="form-control form-control-sm"></div>
            <div class="col-12 small d-flex flex-wrap gap-3 mt-1">
              <label class="form-check"><input type="checkbox" name="required" value="1" class="form-check-input"> Required</label>
              <label class="form-check"><input type="checkbox" name="show_order" value="1" class="form-check-input" checked> Show on Order Form</label>
              <label class="form-check"><input type="checkbox" name="show_invoice" value="1" class="form-check-input"> Show on Invoice</label>
              <label class="form-check"><input type="checkbox" name="admin_only" value="1" class="form-check-input"> Admin Only</label>
            </div>
          </div>
          <button type="submit" class="btn btn-primary btn-sm mt-3">Save Field</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-md-7">
    <div class="card">
      <div class="card-header"><h3 class="card-title">Configured Client Fields</h3></div>
      <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
          <thead><tr><th>Field</th><th>Type</th><th>Flags</th><th class="text-end">Action</th></tr></thead>
          <tbody>
            <?php foreach (($items ?? []) as $it): ?>
              <tr>
                <td class="fw-medium"><?= e($it['field_name']) ?><div class="small text-secondary"><?= e($it['description']) ?></div></td>
                <td><?= e($it['field_type']) ?></td>
                <td class="small">
                  <?php if (!empty($it['required'])): ?><span class="badge bg-danger-subtle text-danger">Required</span><?php endif; ?>
                  <?php if (!empty($it['show_order'])): ?><span class="badge bg-primary-subtle text-primary">Order</span><?php endif; ?>
                  <?php if (!empty($it['show_invoice'])): ?><span class="badge bg-success-lt">Invoice</span><?php endif; ?>
                  <?php if (!empty($it['admin_only'])): ?><span class="badge bg-secondary-subtle text-secondary">Admin Only</span><?php endif; ?>
                </td>
                <td class="text-end">
                  <form method="post" action="<?= e(admin_url('setup/custom-fields')) ?>" class="d-inline" onsubmit="return confirm('Delete field?')">
                    <?= \App\Core\Csrf::field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int) $it['id'] ?>">
                    <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2">&times;</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($items)): ?><tr><td colspan="4" class="text-center text-secondary py-4">No custom client fields yet.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
