<?php
ob_start();
?>
<h1 class="h5 fw-semibold mb-3">My Invoices</h1>
<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead><tr><th>Invoice #</th><th>Invoice Date</th><th>Due Date</th><th>Total</th><th>Status</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($invoices as $inv): ?>
          <tr>
            <td class="fw-medium">#<?= e($inv['invoice_num'] ?: $inv['id']) ?></td>
            <td><?= e($inv['date_created']) ?></td>
            <td><?= e($inv['due_date']) ?></td>
            <td><?= e(format_currency($inv['total'])) ?></td>
            <td><span class="badge text-bg-light border"><?= e($inv['status']) ?></span></td>
            <td class="text-end"><a href="<?= e(app_url('client/invoices/' . $inv['id'])) ?>" class="btn btn-sm btn-primary"><?= $inv['status'] === 'Paid' ? 'View' : 'Pay Now' ?></a></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($invoices)): ?><tr><td colspan="6" class="text-center text-secondary py-4">No invoices found.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/client/layouts/main.php');
