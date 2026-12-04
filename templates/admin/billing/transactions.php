<?php
ob_start();
?>
<div class="d-flex align-items-center justify-content-between mb-3">
  <h1 class="h5 fw-semibold mb-0">Transactions List</h1>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead><tr><th>ID</th><th>Client</th><th>Date</th><th>Gateway</th><th>Transaction ID</th><th>Description</th><th>Amount In</th><th>Amount Out</th></tr></thead>
      <tbody>
        <?php foreach (($transactions ?? []) as $tx): ?>
          <tr>
            <td>#<?= (int) $tx['id'] ?></td>
            <td><a href="<?= e(admin_url('clients/' . $tx['client_id'])) ?>"><?= e($tx['first_name'] . ' ' . $tx['last_name']) ?></a></td>
            <td class="small text-secondary"><?= e($tx['date']) ?></td>
            <td><?= e($tx['gateway']) ?></td>
            <td><?= e($tx['trans_id']) ?></td>
            <td><?= e($tx['description']) ?></td>
            <td class="text-success fw-medium"><?= e(format_currency($tx['amount_in'])) ?></td>
            <td class="text-danger"><?= e(format_currency($tx['amount_out'])) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($transactions)): ?><tr><td colspan="8" class="text-center text-secondary py-4">No transactions found.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
