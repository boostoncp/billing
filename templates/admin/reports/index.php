<?php
ob_start();
$rep = $report ?? 'annual_income_report';
$tabs = [
    'annual_income_report' => 'Annual Income',
    'daily_performance'    => 'Daily Performance',
    'income_forecast'      => 'Income Forecast',
    'monthly_transactions' => 'Transactions by Gateway',
    'sales_by_product'     => 'Sales by Product',
    'aging_invoices'       => 'Aging / Unpaid Invoices',
    'ticket_resolution'    => 'Support Tickets',
    'new_clients'          => 'New Clients',
];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">Reports &amp; Analytics</h1>
    <div class="small text-secondary">Financial, product sales, aging invoice, and support performance reports.</div>
  </div>
  <a href="<?= e(admin_url('reports?report=' . urlencode($rep) . '&export=csv')) ?>" class="btn btn-primary btn-sm">
    <i class="bi bi-download me-1"></i> Export CSV
  </a>
</div>

<ul class="nav nav-tabs mb-3">
  <?php foreach ($tabs as $rk => $rl): ?>
    <li class="nav-item">
      <a class="nav-link <?= $rep === $rk ? 'active fw-medium' : '' ?>" href="<?= e(admin_url('reports?report=' . urlencode($rk))) ?>"><?= e($rl) ?></a>
    </li>
  <?php endforeach; ?>
</ul>

<?php elseif ($rep === 'daily_performance'): ?>
  <div class="card">
    <div class="card-header"><h3 class="card-title">Daily Performance (Last 30 Days)</h3></div>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead><tr><th>Date</th><th>Transactions</th><th>Gross Income</th><th>Fees</th><th>Refunds/Out</th><th>Net Income</th></tr></thead>
        <tbody>
          <?php foreach (($dailyPerformance ?? []) as $r): ?>
            <tr>
              <td class="fw-medium"><?= e($r['ymd']) ?></td>
              <td><?= (int) $r['tx_count'] ?></td>
              <td class="text-success"><?= e(format_currency($r['gross_in'])) ?></td>
              <td><?= e(format_currency($r['fees'])) ?></td>
              <td class="text-danger"><?= e(format_currency($r['amount_out'])) ?></td>
              <td class="fw-semibold"><?= e(format_currency($r['net_income'])) ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if (empty($dailyPerformance)): ?><tr><td colspan="6" class="text-center text-secondary py-4">No transactions recorded in the last 30 days.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php elseif ($rep === 'income_forecast'): ?>
  <div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
      <h3 class="card-title mb-0">Recurring Income Forecast</h3>
      <span class="badge bg-success fs-6 fw-medium">Est. Annualized: <?= e(format_currency((float) ($totalAnnualized ?? 0))) ?></span>
    </div>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead><tr><th>Source / Billing Cycle</th><th>Active Units</th><th>Cycle Total</th><th class="text-end">Annualized Forecast</th></tr></thead>
        <tbody>
          <?php foreach (($forecastRows ?? []) as $r): ?>
            <tr>
              <td class="fw-medium"><?= e($r['source']) ?></td>
              <td><?= (int) $r['units'] ?></td>
              <td><?= e(format_currency($r['cycle_amt'])) ?></td>
              <td class="text-end fw-semibold text-success"><?= e(format_currency($r['annual_est'])) ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if (empty($forecastRows)): ?><tr><td colspan="4" class="text-center text-secondary py-4">No active recurring services or domains found.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php elseif ($rep === 'monthly_transactions'): ?>
  <div class="card">
    <div class="card-header"><h3 class="card-title">Monthly Transactions by Payment Gateway</h3></div>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead><tr><th>Month</th><th>Gateway</th><th>Transactions</th><th>Gross In</th><th>Fees</th></tr></thead>
        <tbody>
          <?php foreach (($monthlyTx ?? []) as $r): ?>
            <tr><td class="fw-medium"><?= e($r['ym']) ?></td><td><?= e(ucfirst($r['gateway'])) ?></td><td><?= (int) $r['tx_count'] ?></td><td class="text-success"><?= e(format_currency($r['total_in'])) ?></td><td><?= e(format_currency($r['total_fees'])) ?></td></tr>
          <?php endforeach; ?>
          <?php if (empty($monthlyTx)): ?><tr><td colspan="5" class="text-center text-secondary py-4">No transaction data yet.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php elseif ($rep === 'sales_by_product'): ?>
  <div class="card">
    <div class="card-header"><h3 class="card-title">Sales by Product</h3></div>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead><tr><th>Product</th><th>Group</th><th>Total Services</th><th>Active</th><th>Recurring Value</th></tr></thead>
        <tbody>
          <?php foreach (($salesByProduct ?? []) as $r): ?>
            <tr><td class="fw-medium"><?= e($r['name']) ?></td><td class="small text-secondary"><?= e($r['group_name'] ?: '-') ?></td><td><?= (int) $r['total_units'] ?></td><td><span class="badge bg-success-lt"><?= (int) $r['active_units'] ?></span></td><td class="fw-semibold"><?= e(format_currency($r['mrr_value'])) ?></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php elseif ($rep === 'aging_invoices'): ?>
  <div class="card">
    <div class="card-header"><h3 class="card-title">Aging / Unpaid Invoices</h3></div>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead><tr><th>Invoice</th><th>Client</th><th>Due Date</th><th>Days Overdue</th><th>Total</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach (($agingInvoices ?? []) as $r): $d = (int) $r['days_overdue']; ?>
            <tr>
              <td><a href="<?= e(admin_url('billing/invoices/' . (int) $r['id'])) ?>" class="fw-medium text-decoration-none"><?= e($r['invoice_num']) ?></a></td>
              <td><?= e(trim($r['client_name']) ?: $r['email']) ?></td>
              <td class="small"><?= e(substr((string) $r['due_date'], 0, 10)) ?></td>
              <td><?= $d > 0 ? '<span class="badge bg-danger-subtle text-danger">' . $d . 'd overdue</span>' : '<span class="text-secondary small">Due in ' . abs($d) . 'd</span>' ?></td>
              <td class="fw-semibold"><?= e(format_currency($r['total'])) ?></td>
              <td><span class="badge <?= $r['status'] === 'Overdue' ? 'bg-danger' : 'bg-warning text-dark' ?>"><?= e($r['status']) ?></span></td>
            </tr>
          <?php endforeach; ?>
          <?php if (empty($agingInvoices)): ?><tr><td colspan="6" class="text-center text-secondary py-4">No unpaid invoices!</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php elseif ($rep === 'ticket_resolution'): ?>
  <div class="card">
    <div class="card-header"><h3 class="card-title">Support Tickets by Department &amp; Status</h3></div>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead><tr><th>Department</th><th>Status</th><th class="text-end">Tickets</th></tr></thead>
        <tbody>
          <?php foreach (($ticketStats ?? []) as $r): ?>
            <tr><td class="fw-medium"><?= e($r['dept_name']) ?></td><td><span class="badge text-bg-light border"><?= e($r['status']) ?></span></td><td class="text-end fw-semibold"><?= (int) $r['cnt'] ?></td></tr>
          <?php endforeach; ?>
          <?php if (empty($ticketStats)): ?><tr><td colspan="3" class="text-center text-secondary py-4">No support tickets logged yet.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php elseif ($rep === 'new_clients'): ?>
  <div class="card">
    <div class="card-header"><h3 class="card-title">New Customer Signups (Last 12 Months)</h3></div>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead><tr><th>Month</th><th class="text-end">New Clients</th></tr></thead>
        <tbody>
          <?php foreach (($newClients ?? []) as $nc): ?>
            <tr><td class="fw-medium"><?= e($nc['ym']) ?></td><td class="text-end fw-semibold"><?= (int) $nc['total'] ?></td></tr>
          <?php endforeach; ?>
          <?php if (empty($newClients)): ?><tr><td colspan="2" class="text-center text-secondary py-4">No client signups yet.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php else: ?>
  <div class="row g-3">
    <div class="col-lg-8">
      <div class="card">
        <div class="card-header"><h3 class="card-title">Monthly Income Report (Last 12 Months)</h3></div>
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Month</th><th>Gross Income</th><th>Fees</th><th>Refunds/Out</th><th>Net Income</th></tr></thead>
            <tbody>
              <?php foreach (($monthlyIncome ?? []) as $r): ?>
                <tr><td class="fw-medium"><?= e($r['ym']) ?></td><td class="text-success"><?= e(format_currency($r['gross_in'])) ?></td><td><?= e(format_currency($r['fees'])) ?></td><td class="text-danger"><?= e(format_currency($r['amount_out'])) ?></td><td class="fw-semibold"><?= e(format_currency($r['net_income'])) ?></td></tr>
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
              <?php foreach (($newClients ?? []) as $nc): ?>
                <tr><td><?= e($nc['ym']) ?></td><td class="text-end fw-semibold"><?= (int) $nc['total'] ?></td></tr>
              <?php endforeach; ?>
              <?php if (empty($newClients)): ?><tr><td colspan="2" class="text-center text-secondary py-4">No client signups yet.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
<?php endif; ?>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
