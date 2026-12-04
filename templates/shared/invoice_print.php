<?php
/**
 * Standalone Printable / Save-as-PDF Invoice Sheet (Shared by Client & Admin).
 * @var string $companyName
 * @var string $companyEmail
 * @var array $invoice
 * @var array $items
 * @var array $transactions
 * @var string $backUrl
 */
$iid = (int) $invoice['id'];
$invNum = $invoice['invoice_num'] ?: (string) $iid;
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Invoice #<?= e($invNum) ?> — <?= e($companyName) ?></title>
  <style>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 24px; background: #f1f5f9; font-family: Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; color: #0f172a; }
    .toolbar { max-width: 820px; margin: 0 auto 16px; display: flex; justify-content: space-between; align-items: center; gap: 12px; }
    .btn { display: inline-block; padding: 8px 16px; border-radius: 6px; font-size: 13px; font-weight: 500; text-decoration: none; cursor: pointer; border: 1px solid #cbd5e1; background: #fff; color: #0f172a; }
    .btn-primary { background: #1858a8; border-color: #1858a8; color: #fff; }
    .sheet { max-width: 820px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 40px; position: relative; }
    .header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #0f2c59; padding-bottom: 20px; margin-bottom: 28px; }
    .status-badge { display: inline-block; padding: 4px 12px; border-radius: 4px; font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: .5px; }
    .status-paid { background: #dcfce7; color: #166534; border: 1px solid #86efac; }
    .status-unpaid { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
    .status-other { background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; }
    .grid-2 { display: flex; justify-content: space-between; gap: 24px; margin-bottom: 28px; font-size: 13px; line-height: 1.6; }
    table { width: 100%; border-collapse: collapse; margin-bottom: 24px; font-size: 13px; }
    th { background: #f8fafc; color: #475569; text-align: left; padding: 10px 12px; border-bottom: 1px solid #cbd5e1; font-weight: 600; }
    td { padding: 10px 12px; border-bottom: 1px solid #e2e8f0; }
    .text-end { text-align: right; }
    .total-row td { font-weight: 600; font-size: 15px; background: #f8fafc; border-top: 2px solid #cbd5e1; }
    .seal { position: absolute; right: 44px; top: 120px; opacity: 0.2; width: 90px; height: 90px; }
    @page { size: <?= e(\App\Core\Settings::get('pdf_paper_size', 'A4')) ?>; margin: 14mm; }
    @media print {
      body { background: #ffffff; padding: 0; }
      .toolbar { display: none !important; }
      .sheet { border: none; border-radius: 0; padding: 12px; max-width: 100%; }
    }
  </style>
</head>
<body>
  <div class="toolbar">
    <a href="<?= e($backUrl) ?>" class="btn">&larr; Back to Invoice</a>
    <button type="button" onclick="window.print()" class="btn btn-primary">Print / Save as PDF</button>
  </div>

  <div class="sheet">
    <?php if ($invoice['status'] === 'Paid'): ?>
      <img src="<?= e(app_url('public/assets/img/brand/seal-stamp.svg')) ?>" alt="Paid" class="seal">
    <?php endif; ?>

    <div class="header">
      <div>
        <?php $logoUrl = trim(\App\Core\Settings::get('logo_url', '')); $payTo = trim(\App\Core\Settings::get('pay_to_text', '')); ?>
        <img src="<?= e($logoUrl !== '' ? $logoUrl : app_url('public/assets/img/brand/logo-horizontal.svg')) ?>" alt="<?= e($companyName) ?>" height="32" style="width:auto;margin-bottom:8px;">
        <div style="font-size:13px;color:#475569;"><?= e($companyName) ?><?= $companyEmail !== '' ? ' &bull; ' . e($companyEmail) : '' ?></div>
        <?php if ($payTo !== ''): ?><div style="font-size:12px;color:#64748b;margin-top:4px;white-space:pre-line;"><?= e($payTo) ?></div><?php endif; ?>
      </div>
      <div class="text-end">
        <div style="font-size:22px;font-weight:600;color:#0f2c59;">INVOICE #<?= e($invNum) ?></div>
        <div style="margin-top:6px;">
          <span class="status-badge <?= $invoice['status'] === 'Paid' ? 'status-paid' : (in_array($invoice['status'], ['Unpaid', 'Overdue'], true) ? 'status-unpaid' : 'status-other') ?>">
            <?= e($invoice['status']) ?>
          </span>
        </div>
      </div>
    </div>

    <div class="grid-2">
      <div>
        <div style="font-weight:600;color:#475569;margin-bottom:4px;">INVOICED TO</div>
        <div style="font-weight:600;"><?= e(trim(($invoice['first_name'] ?? '') . ' ' . ($invoice['last_name'] ?? ''))) ?></div>
        <?php if (!empty($invoice['company_name'])): ?><div><?= e($invoice['company_name']) ?></div><?php endif; ?>
        <?php if (!empty($invoice['address1'])): ?><div><?= e($invoice['address1']) ?></div><?php endif; ?>
        <?php if (!empty($invoice['city']) || !empty($invoice['country'])): ?>
          <div><?= e(trim(($invoice['city'] ?? '') . ' ' . ($invoice['postcode'] ?? '') . ', ' . ($invoice['country'] ?? ''), ' ,')) ?></div>
        <?php endif; ?>
        <div><?= e($invoice['email'] ?? '') ?></div>
      </div>
      <div class="text-end">
        <div><strong>Invoice Date:</strong> <?= e(format_date($invoice['date_created'] ?? $invoice['created_at'], true)) ?></div>
        <div><strong>Due Date:</strong> <?= e(format_date($invoice['due_date'] ?? '', true)) ?></div>
        <?php if (!empty($invoice['date_paid'])): ?>
          <div><strong>Date Paid:</strong> <?= e(format_date($invoice['date_paid'], true)) ?></div>
        <?php endif; ?>
        <div><strong>Payment Method:</strong> <?= e(ucfirst((string) ($invoice['payment_method'] ?: 'Banktransfer'))) ?></div>
      </div>
    </div>

    <table>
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
        <?php if ((float) ($invoice['tax'] ?? 0) > 0): ?>
          <tr>
            <td style="color:#475569;">Tax (<?= e((string) ($invoice['tax_rate'] ?? '0')) ?>%)</td>
            <td class="text-end"><?= e(format_currency($invoice['tax'])) ?></td>
          </tr>
        <?php endif; ?>
        <?php if ((float) ($invoice['credit'] ?? 0) > 0): ?>
          <tr>
            <td style="color:#166534;">Credit Applied</td>
            <td class="text-end" style="color:#166534;">-<?= e(format_currency($invoice['credit'])) ?></td>
          </tr>
        <?php endif; ?>
        <tr class="total-row">
          <td class="text-end">Total</td>
          <td class="text-end"><?= e(format_currency($invoice['total'])) ?></td>
        </tr>
      </tbody>
    </table>

    <?php if (!empty($transactions)): ?>
      <div style="font-size:13px;font-weight:600;color:#475569;margin-bottom:8px;">TRANSACTIONS</div>
      <table>
        <thead>
          <tr>
            <th>Date</th>
            <th>Gateway</th>
            <th>Transaction ID</th>
            <th class="text-end">Amount</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($transactions as $tx): ?>
            <tr>
              <td><?= e(substr((string) ($tx['date'] ?? ''), 0, 16)) ?></td>
              <td><?= e(ucfirst((string) ($tx['gateway'] ?? '—'))) ?></td>
              <td><?= e($tx['trans_id'] ?: ('TX-' . $tx['id'])) ?></td>
              <td class="text-end"><?= e(format_currency($tx['amount_in'])) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>

    <div style="font-size:12px;color:#64748b;text-align:center;margin-top:32px;padding-top:16px;border-top:1px solid #e2e8f0;">
      Thank you for choosing <?= e($companyName) ?>. Generated on <?= date('Y-m-d H:i') ?>.
    </div>
  </div>
</body>
</html>
