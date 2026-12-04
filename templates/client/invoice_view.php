<?php
ob_start();
$iid = (int) $invoice['id'];
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h5 fw-semibold mb-0">Invoice #<?= e($invoice['invoice_num'] ?: $iid) ?></h1>
  <div class="d-flex gap-2">
    <button type="button" onclick="window.print()" class="btn btn-sm btn-outline-secondary">Print</button>
    <a href="<?= e(app_url('client/invoices')) ?>" class="btn btn-sm btn-outline-secondary">&larr; Invoices</a>
  </div>
</div>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>

<div class="card position-relative">
  <div class="card-header d-flex justify-content-between align-items-center">
    <img src="<?= e(app_url('public/assets/img/brand/logo-horizontal.svg')) ?>" alt="BoostonBilling" height="28" class="bb-logo-light" style="width:auto;">
    <img src="<?= e(app_url('public/assets/img/brand/logo-horizontal-dark.svg')) ?>" alt="BoostonBilling" height="28" class="bb-logo-dark" style="width:auto;">
    <span class="badge <?= $invoice['status'] === 'Paid' ? 'bg-success-lt' : 'bg-danger-subtle text-danger' ?>"><?= e($invoice['status']) ?></span>
  </div>
  <div class="card-body">
    <?php if ($invoice['status'] === 'Paid'): ?>
      <img src="<?= e(app_url('public/assets/img/brand/seal-stamp.svg')) ?>" alt="Paid Seal" width="76" height="76" class="position-absolute end-0 bottom-0 m-3 opacity-25">
    <?php endif; ?>
    <div class="small mb-3"><strong>Invoice Date:</strong> <?= e($invoice['date_created']) ?> | <strong>Due Date:</strong> <?= e($invoice['due_date']) ?></div>
    <table class="table table-sm mb-4">
      <thead><tr><th>Description</th><th class="text-end">Amount</th></tr></thead>
      <tbody>
        <?php foreach ($items as $it): ?><tr><td><?= e($it['description']) ?></td><td class="text-end"><?= e(format_currency($it['amount'])) ?></td></tr><?php endforeach; ?>
        <tr class="fw-semibold"><td>Total</td><td class="text-end"><?= e(format_currency($invoice['total'])) ?></td></tr>
      </tbody>
    </table>

    <?php if ($invoice['status'] !== 'Paid'): ?>
      <form method="post" action="<?= e(app_url("gateway/pay/{$iid}")) ?>" class="row g-2 align-items-end">
        <?= \App\Core\Csrf::field() ?>
        <div class="col-md-5">
          <label class="form-label small fw-medium">Select Payment Method</label>
          <select name="gateway" class="form-select">
            <?php foreach ($gateways as $gw): ?>
              <option value="<?= e($gw['module_name']) ?>"><?= e(ucfirst($gw['module_name'])) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-3"><button type="submit" class="btn btn-primary w-100">Pay Now (<?= e(format_currency($invoice['total'])) ?>)</button></div>
      </form>
    <?php endif; ?>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/client/layouts/main.php');
