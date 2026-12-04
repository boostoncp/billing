<?php
ob_start();
?>
<div class="mx-auto" style="max-width:560px;">
  <div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
      <h1 class="card-title">Pay Invoice #<?= e($invoice['invoice_num'] ?: $invoice['id']) ?></h1>
      <strong><?= e(format_currency($invoice['total'])) ?></strong>
    </div>
    <div class="card-body">
      <div class="mb-3"><?= $instructions ?></div>
      <?php $isManualFlow = !preg_match('/<form\b|Proceed to/i', (string) $instructions); ?>
      <?php if ($isManualFlow): ?>
        <form method="post" action="<?= e(app_url("gateway/callback/{$gateway}")) ?>">
          <?= \App\Core\Csrf::field() ?>
          <input type="hidden" name="invoice_id" value="<?= (int) $invoice['id'] ?>">
          <div class="mb-3">
            <label class="form-label">Transaction ID / Payment Reference</label>
            <input type="text" name="trans_id" class="form-control" placeholder="Enter TrxID..." required>
          </div>
          <div class="d-flex justify-content-between">
            <a href="<?= e(app_url('client/invoices/' . $invoice['id'])) ?>" class="btn btn-outline-secondary btn-sm">&larr; Back to Invoice</a>
            <button type="submit" class="btn btn-primary btn-sm">Submit Payment Reference</button>
          </div>
        </form>
      <?php else: ?>
        <div class="text-center mt-2">
          <a href="<?= e(app_url('client/invoices/' . $invoice['id'])) ?>" class="btn btn-outline-secondary btn-sm">&larr; Back to Invoice</a>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require \App\Core\Theme::clientLayoutPath();
