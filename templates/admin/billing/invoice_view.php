<?php
ob_start();
$iid = (int) $invoice['id'];
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
  <h1 class="h5 fw-semibold mb-0">Invoice #<?= e($invoice['invoice_num'] ?: $iid) ?></h1>
  <div class="d-flex gap-2">
    <button type="button" onclick="window.print()" class="btn btn-sm btn-outline-secondary"><i class="bi bi-printer me-1"></i> Print</button>
    <a href="<?= e(admin_url('billing/invoices')) ?>" class="btn btn-sm btn-outline-secondary">&larr; Invoices</a>
  </div>
</div>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<div class="row g-3 mb-3">
  <div class="col-lg-7">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-2">
          <img src="<?= e(app_url('public/assets/img/brand/logo-horizontal.svg')) ?>" alt="BoostonBilling" height="28" class="bb-logo-light" style="width:auto;">
          <img src="<?= e(app_url('public/assets/img/brand/logo-horizontal-dark.svg')) ?>" alt="BoostonBilling" height="28" class="bb-logo-dark" style="width:auto;">
        </div>
        <span class="badge <?= $invoice['status'] === 'Paid' ? 'bg-success-lt' : 'bg-danger-subtle text-danger' ?>"><?= e($invoice['status']) ?></span>
      </div>
      <div class="card-body small position-relative">
        <?php if ($invoice['status'] === 'Paid'): ?>
          <img src="<?= e(app_url('public/assets/img/brand/seal-stamp.svg')) ?>" alt="Paid Seal" width="76" height="76" class="position-absolute end-0 bottom-0 m-3 opacity-25">
        <?php endif; ?>
        <div class="mb-2"><strong>Invoiced To:</strong> <a href="<?= e(admin_url('clients/' . $invoice['client_id'])) ?>"><?= e($invoice['first_name'] . ' ' . $invoice['last_name']) ?></a> (<?= e($invoice['email']) ?>)</div>
        <div class="mb-3"><strong>Invoice Date:</strong> <?= e($invoice['date_created']) ?> | <strong>Due Date:</strong> <?= e($invoice['due_date']) ?></div>
        <table class="table table-sm mb-0">
          <thead><tr><th>Description</th><th class="text-end">Amount</th></tr></thead>
          <tbody>
            <?php foreach (($items ?? []) as $it): ?>
              <tr><td><?= e($it['description']) ?></td><td class="text-end"><?= e(format_currency($it['amount'])) ?></td></tr>
            <?php endforeach; ?>
            <tr class="fw-semibold"><td>Total</td><td class="text-end"><?= e(format_currency($invoice['total'])) ?></td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card h-100">
      <div class="card-header"><h3 class="card-title">Add Payment</h3></div>
      <div class="card-body">
        <form method="post" action="<?= e(admin_url("billing/invoices/{$iid}/payment")) ?>">
          <?= \App\Core\Csrf::field() ?>
          <div class="mb-2">
            <label class="form-label">Payment Method</label>
            <select name="gateway" class="form-select form-select-sm">
              <option value="banktransfer">Bank Transfer</option>
              <option value="bkash">bKash</option>
              <option value="nagad">Nagad</option>
              <option value="sslcommerz">SSLCommerz</option>
              <option value="stripe">Stripe</option>
            </select>
          </div>
          <div class="mb-2"><label class="form-label">Transaction ID</label><input type="text" name="trans_id" class="form-control form-control-sm" placeholder="Auto if blank"></div>
          <div class="mb-3"><label class="form-label">Amount</label><input type="number" step="0.01" name="amount" class="form-control form-control-sm" value="<?= e((string) $invoice['total']) ?>" required></div>
          <button type="submit" class="btn btn-primary btn-sm w-100">Record Payment</button>
        </form>
      </div>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header"><h3 class="card-title">Transactions</h3></div>
  <div class="table-responsive">
    <table class="table table-sm mb-0">
      <thead><tr><th>Date</th><th>Gateway</th><th>Transaction ID</th><th>Amount</th></tr></thead>
      <tbody>
        <?php foreach (($transactions ?? []) as $tx): ?>
          <tr><td><?= e($tx['date']) ?></td><td><?= e($tx['gateway']) ?></td><td><?= e($tx['trans_id']) ?></td><td class="text-success"><?= e(format_currency($tx['amount_in'])) ?></td></tr>
        <?php endforeach; ?>
        <?php if (empty($transactions)): ?><tr><td colspan="4" class="text-center text-secondary py-3">No transactions recorded.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
