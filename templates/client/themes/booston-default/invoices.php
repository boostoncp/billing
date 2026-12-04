<?php
/** @var array $invoices */
ob_start();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h4 fw-semibold mb-0">My Invoices</h1>
  <a href="<?= e(app_url('client/add-funds')) ?>" class="btn btn-outline-primary btn-sm"><i class="bi bi-wallet2 me-1"></i>Add Funds</a>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead>
        <tr>
          <th>Invoice #</th>
          <th>Invoice Date</th>
          <th>Due Date</th>
          <th>Total</th>
          <th>Status</th>
          <th class="text-end">Action</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($invoices)): ?>
          <tr><td colspan="6" class="text-center text-secondary py-4">No invoices found.</td></tr>
        <?php else: foreach ($invoices as $inv): ?>
          <tr>
            <td class="fw-medium">#<?= e($inv['invoice_num'] ?: (string) $inv['id']) ?></td>
            <td><?= e(substr((string) ($inv['date_created'] ?? $inv['created_at']), 0, 10)) ?></td>
            <td><?= e(substr((string) ($inv['due_date'] ?? '—'), 0, 10)) ?></td>
            <td class="fw-medium"><?= e(format_currency($inv['total'])) ?></td>
            <td><span class="badge bg-<?= $inv['status'] === 'Paid' ? 'success' : ($inv['status'] === 'Unpaid' ? 'danger' : 'secondary') ?>"><?= e($inv['status']) ?></span></td>
            <td class="text-end">
              <a href="<?= e(app_url('client/invoices/' . $inv['id'])) ?>" class="btn btn-sm btn-outline-primary">View Invoice</a>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
$content = ob_get_clean();
require \App\Core\Theme::clientLayoutPath();
