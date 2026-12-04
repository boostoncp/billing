<?php
ob_start();
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h1 class="h5 fw-semibold mb-0">Reports</h1>
  <a href="<?= e(admin_url('reports?export=csv')) ?>" class="btn btn-primary btn-sm"><i class="bi bi-download me-1"></i> Export Income CSV</a>
</div>

<div class="row g-3">
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header"><h3 class="card-title">Monthly Income Report (Last 12 Months)</h3></div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead><tr><th>Month</th><th>Gross Income</th><th>Fees</th><th>Refunds/Out</th><th>Net Income</th></tr></thead>
          <tbody>
            <?php foreach ($monthlyIncome as $r): ?>
              <tr>
                <td class="fw-medium"><?= e($r['ym']) ?></td>
                <td class="text-success"><?= e(format_currency($r['gross_in'])) ?></td>
                <td><?= e(format_currency($r['fees'])) ?></td>
                <td class="text-danger"><?= e(format_currency($r['amount_out'])) ?></td>
                <td class="fw-semibold"><?= e(format_currency($r['net_income'])) ?></td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($monthlyIncome)): ?><tr><td colspan="5" class="text-center text-secondary py-4">No transaction data yet.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header"><h3 class="card-title">New Customers</h3></div>
      <div class="table-responsive">
        <table class="table table-sm mb-0">
          <thead><tr><th>Month</th><th class="text-end">New Clients</th></tr></thead>
          <tbody>
            <?php foreach ($newClients as $nc): ?>
              <tr><td><?= e($nc['ym']) ?></td><td class="text-end fw-semibold"><?= (int) $nc['total'] ?></td></tr>
            <?php endforeach; ?>
            <?php if (empty($newClients)): ?><tr><td colspan="2" class="text-center text-secondary py-4">No client signups yet.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
