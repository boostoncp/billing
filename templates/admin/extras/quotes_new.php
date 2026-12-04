<?php
ob_start();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h5 fw-semibold mb-0">Create New Quote</h1>
  <a href="<?= e(admin_url('billing/quotes')) ?>" class="btn btn-sm btn-outline-secondary">&larr; Quotes</a>
</div>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>
<div class="card">
  <div class="card-body">
    <form method="post" action="<?= e(admin_url('billing/quotes/new')) ?>">
      <?= \App\Core\Csrf::field() ?>
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Client</label>
          <select name="client_id" class="form-select">
            <option value="0">General / Prospect</option>
            <?php foreach ($clients as $c): ?>
              <option value="<?= (int) $c['id'] ?>" <?= (int) $selectedClientId === (int) $c['id'] ? 'selected' : '' ?>>#<?= (int) $c['id'] ?> — <?= e($c['first_name'] . ' ' . $c['last_name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6"><label class="form-label">Subject *</label><input type="text" name="subject" class="form-control" required></div>
        <div class="col-md-4"><label class="form-label">Total ($)</label><input type="number" step="0.01" name="total" class="form-control" value="0.00"></div>
        <div class="col-md-4"><label class="form-label">Valid Until</label><input type="date" name="valid_until" class="form-control" value="<?= e(date('Y-m-d', strtotime('+14 days'))) ?>"></div>
        <div class="col-md-4">
          <label class="form-label">Stage</label>
          <select name="stage" class="form-select"><option value="Draft">Draft</option><option value="Delivered">Delivered</option><option value="Accepted">Accepted</option></select>
        </div>
        <div class="col-12"><label class="form-label">Proposal Notes</label><textarea name="proposal" rows="4" class="form-control"></textarea></div>
      </div>
      <div class="mt-3 d-flex justify-content-end"><button type="submit" class="btn btn-primary">Save Quote</button></div>
    </form>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
