<?php
/** @var array $invoice @var array $items @var array $gateways @var ?string $success */
ob_start();
$iid = (int) $invoice['id'];
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h4 fw-semibold mb-0">Invoice #<?= e($invoice['invoice_num'] ?: (string) $iid) ?></h1>
  <div class="d-flex gap-2">
    <a href="<?= e(app_url("client/invoices/{$iid}/print")) ?>" target="_blank" class="btn btn-outline-primary btn-sm"><i class="bi bi-printer me-1"></i>Print / PDF</a>
    <a href="<?= e(app_url('client/invoices')) ?>" class="btn btn-outline-secondary btn-sm">Back to Invoices</a>
  </div>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>

<div class="card mb-3">
  <div class="card-body">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 pb-3 border-bottom">
      <div>
        <div class="small text-secondary">Invoice Date: <?= e(substr((string) ($invoice['date_created'] ?? $invoice['created_at']), 0, 10)) ?></div>
        <div class="small text-secondary">Due Date: <?= e(substr((string) ($invoice['due_date'] ?? '—'), 0, 10)) ?></div>
      </div>
      <div class="text-end">
        <span class="badge fs-6 bg-<?= $invoice['status'] === 'Paid' ? 'success' : ($invoice['status'] === 'Unpaid' ? 'danger' : 'secondary') ?>"><?= e($invoice['status']) ?></span>
      </div>
    </div>

    <div class="table-responsive">
      <table class="table align-middle">
        <thead>
          <tr>
            <th>Description</th>
            <th class="text-end">Amount</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($items as $it): ?>
            <tr>
              <td><?= e($it['description']) ?></td>
              <td class="text-end"><?= e(format_currency($it['amount'])) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr>
            <th class="text-end">Total</th>
            <th class="text-end fs-5"><?= e(format_currency($invoice['total'])) ?></th>
          </tr>
        </tfoot>
      </table>
    </div>

    <?php if (in_array($invoice['status'], ['Unpaid', 'Overdue'], true) && !empty($gateways)): ?>
      <div class="mt-3 pt-3 border-top">
        <form method="post" action="<?= e(app_url("gateway/pay/{$iid}")) ?>">
          <?= \App\Core\Csrf::field() ?>
          <label class="form-label small fw-semibold mb-2">Choose Payment Method</label>
          <div class="row g-2 mb-3">
            <?php
              $gwNames = [
                  'bkash'            => 'bKash',
                  'nagad'            => 'Nagad',
                  'rocket'           => 'DBBL Rocket',
                  'sslcommerz'       => 'SSLCommerz',
                  'uddoktapay'       => 'UddoktaPay',
                  'stripe'           => 'Credit / Debit Card (Stripe)',
                  'paypal'           => 'PayPal',
                  'paypalcheckout'   => 'PayPal Express',
                  'banktransfer'     => 'Bank Transfer',
                  'blockonomics'     => 'Bitcoin (BTC)',
                  'coinbasecommerce' => 'Crypto (Coinbase)',
                  'payeer'           => 'Payeer',
              ];
              $selectedGw = (string) ($invoice['payment_method'] ?? '');
              $firstGw = true;
              foreach ($gateways as $gw):
                $g = is_array($gw) ? (string) ($gw['module_name'] ?? '') : (string) $gw;
                if ($g === '') continue;
                $isSel = ($selectedGw === $g) || ($selectedGw === '' && $firstGw);
                $firstGw = false;
                $feeInfo = function_exists('gateway_fee_for') ? gateway_fee_for($g, (float) $invoice['total']) : ['enabled' => false, 'fee' => 0.0];
            ?>
              <div class="col-sm-6 col-md-4">
                <label class="d-flex align-items-center justify-content-between gap-2 border rounded p-2 px-3 bg-body-tertiary" style="cursor:pointer;">
                  <span class="d-flex align-items-center gap-2">
                    <input type="radio" name="gateway" value="<?= e($g) ?>" class="form-check-input mt-0" <?= $isSel ? 'checked' : '' ?> required>
                    <span class="fw-medium small"><?= e($gwNames[$g] ?? ucfirst($g)) ?></span>
                  </span>
                  <?php if (!empty($feeInfo['enabled']) && (float) ($feeInfo['fee'] ?? 0) > 0): ?>
                    <span class="badge text-bg-warning-subtle text-warning border border-warning-subtle" style="font-size:10px;">+<?= e(format_currency($feeInfo['fee'])) ?></span>
                  <?php endif; ?>
                </label>
              </div>
            <?php endforeach; ?>
          </div>
          <button type="submit" class="btn btn-primary">Pay Now (<?= e(format_currency($invoice['total'])) ?>) &rarr;</button>
        </form>
      </div>
    <?php endif; ?>
  </div>
</div>
<?php
$content = ob_get_clean();
require \App\Core\Theme::clientLayoutPath();
