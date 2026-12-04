<?php
ob_start();
?>
<div class="d-flex align-items-center justify-content-between mb-3">
  <h1 class="h5 fw-semibold mb-0">Create New Invoice</h1>
  <a href="<?= e(admin_url('billing/invoices')) ?>" class="btn btn-sm btn-outline-secondary">&larr; Invoices</a>
</div>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<div class="card">
  <div class="card-body">
    <form method="post" action="<?= e(admin_url('billing/invoices/new')) ?>">
      <?= \App\Core\Csrf::field() ?>
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Client *</label>
          <select name="client_id" class="form-select" required>
            <option value="">Select Client...</option>
            <?php foreach (($clients ?? []) as $c): ?>
              <option value="<?= (int) $c['id'] ?>" <?= (int) ($selectedClientId ?? 0) === (int) $c['id'] ? 'selected' : '' ?>>
                #<?= (int) $c['id'] ?> — <?= e($c['first_name'] . ' ' . $c['last_name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6"><label class="form-label">Due Date</label><input type="date" name="due_date" class="form-control" value="<?= e(date('Y-m-d', strtotime('+7 days'))) ?>"></div>
        <div class="col-md-8"><label class="form-label">Line Item Description *</label><input type="text" name="description" class="form-control" placeholder="Hosting Renewal / Custom Service" required></div>
        <div class="col-md-4"><label class="form-label">Amount ($) *</label><input type="number" step="0.01" name="amount" class="form-control" required></div>
      </div>
      <div class="mt-4 d-flex justify-content-end"><button type="submit" class="btn btn-primary">Generate Invoice</button></div>
    </form>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
