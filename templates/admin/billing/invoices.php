<?php
ob_start();
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
  <h1 class="h5 fw-semibold mb-0">Invoices <?= $status ? '(' . e($status) . ')' : '' ?></h1>
  <a href="<?= e(admin_url('billing/invoices/new')) ?>" class="btn btn-primary btn-sm">+ Create Invoice</a>
</div>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>

<div class="card mb-3">
  <div class="card-body py-2 d-flex flex-wrap gap-2">
    <?php foreach (['' => 'All', 'Unpaid' => 'Unpaid', 'Paid' => 'Paid', 'Overdue' => 'Overdue', 'Cancelled' => 'Cancelled'] as $st => $label): ?>
      <a href="<?= e(admin_url('billing/invoices' . ($st ? '?status=' . $st : ''))) ?>" class="btn btn-sm <?= ($status ?? '') === $st ? 'btn-primary' : 'btn-outline-secondary' ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
  </div>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead><tr><th>Invoice #</th><th>Client</th><th>Invoice Date</th><th>Due Date</th><th>Total</th><th>Payment Method</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach (($invoices ?? []) as $inv): ?>
          <tr>
            <td><a href="<?= e(admin_url('billing/invoices/' . $inv['id'])) ?>" class="fw-medium">#<?= e($inv['invoice_num'] ?: $inv['id']) ?></a></td>
            <td><a href="<?= e(admin_url('clients/' . $inv['client_id'])) ?>"><?= e($inv['first_name'] . ' ' . $inv['last_name']) ?></a></td>
            <td><?= e($inv['date_created']) ?></td>
            <td><?= e($inv['due_date']) ?></td>
            <td><?= e(format_currency($inv['total'])) ?></td>
            <td><?= e($inv['payment_method']) ?></td>
            <td><span class="badge text-bg-light border"><?= e($inv['status']) ?></span></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($invoices)): ?><tr><td colspan="7" class="text-center text-secondary py-4">No invoices found.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
