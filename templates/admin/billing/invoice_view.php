<?php
ob_start();
$iid = (int) $invoice['id'];
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">Invoice #<?= e($invoice['invoice_num'] ?: $iid) ?></h1>
    <div class="small text-secondary">Client: <a href="<?= e(admin_url('clients/' . $invoice['client_id'])) ?>"><?= e($invoice['first_name'] . ' ' . $invoice['last_name']) ?></a></div>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <form method="post" action="<?= e(admin_url("billing/invoices/{$iid}/update")) ?>" class="d-flex flex-wrap gap-1 m-0">
      <?= \App\Core\Csrf::field() ?>
      <button type="submit" name="action" value="mark_paid" class="btn btn-sm btn-outline-success">Mark Paid</button>
      <button type="submit" name="action" value="mark_unpaid" class="btn btn-sm btn-outline-secondary">Mark Unpaid</button>
      <button type="submit" name="action" value="mark_cancelled" class="btn btn-sm btn-outline-danger">Mark Cancelled</button>
      <select name="email_template" class="form-select form-select-sm" style="width:auto;">
        <option value="Invoice Created">Invoice Created</option>
        <option value="Invoice Payment Reminder">Invoice Payment Reminder</option>
        <option value="First Invoice Overdue Notice">First Overdue Notice</option>
        <option value="Second Invoice Overdue Notice">Second Overdue Notice</option>
        <option value="Third Invoice Overdue Notice">Third Overdue Notice</option>
        <option value="Invoice Payment Confirmation">Invoice Payment Confirmation</option>
      </select>
      <button type="submit" name="action" value="send_email" class="btn btn-sm btn-outline-primary">Send Email</button>
    </form>
    <a href="<?= e(app_url("client/invoices/{$iid}/print")) ?>" target="_blank" class="btn btn-sm btn-outline-secondary">View as Client</a>
    <a href="<?= e(admin_url("billing/invoices/{$iid}/print")) ?>" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-printer me-1"></i> Print / PDF</a>
    <a href="<?= e(admin_url('billing/invoices')) ?>" class="btn btn-sm btn-outline-secondary">&larr; Invoices</a>
  </div>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<!-- WHMCS 1:1 Invoice Tabs -->
<div class="card mb-3">
  <div class="card-header p-0 px-3 pt-2">
    <ul class="nav nav-tabs border-bottom-0" role="tablist">
      <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#inv-summary" type="button">Summary</button></li>
      <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#inv-payment" type="button">Add Payment</button></li>
      <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#inv-options" type="button">Options</button></li>
      <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#inv-credit" type="button">Credit</button></li>
      <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#inv-refund" type="button">Refund</button></li>
      <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#inv-notes" type="button">Notes</button></li>
    </ul>
  </div>
  <div class="card-body tab-content">
    <!-- Summary -->
    <div class="tab-pane fade show active position-relative" id="inv-summary">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <div class="d-flex align-items-center gap-2">
          <?php
            $invLogoLight = brand_logo_url('invoice') ?: app_url('public/assets/img/brand/logo-horizontal.svg');
            $invLogoDark  = brand_logo_url('invoice_dark') ?: app_url('public/assets/img/brand/logo-horizontal-dark.svg');
          ?>
          <?php if ($invLogoLight === $invLogoDark): ?>
            <img src="<?= e($invLogoLight) ?>" alt="<?= e($companyName ?? 'Invoice') ?>" height="28" style="width:auto;max-height:34px;">
          <?php else: ?>
            <img src="<?= e($invLogoLight) ?>" alt="<?= e($companyName ?? 'Invoice') ?>" height="28" class="bb-logo-light" style="width:auto;max-height:34px;">
            <img src="<?= e($invLogoDark) ?>" alt="<?= e($companyName ?? 'Invoice') ?>" height="28" class="bb-logo-dark" style="width:auto;max-height:34px;">
          <?php endif; ?>
        </div>
        <span class="badge <?= $invoice['status'] === 'Paid' ? 'bg-success-lt' : 'bg-danger-subtle text-danger' ?>"><?= e($invoice['status']) ?></span>
      </div>
      <?php if ($invoice['status'] === 'Paid'): ?>
        <img src="<?= e(app_url('public/assets/img/brand/seal-stamp.svg')) ?>" alt="Paid Seal" width="76" height="76" class="position-absolute end-0 bottom-0 m-3 opacity-25">
      <?php endif; ?>
      <div class="small mb-3">
        <strong>Invoiced To:</strong> <?= e($invoice['first_name'] . ' ' . $invoice['last_name']) ?> (<?= e($invoice['email']) ?>) |
        <strong>Date:</strong> <?= e($invoice['date_created']) ?> |
        <strong>Due Date:</strong> <?= e($invoice['due_date']) ?>
      </div>
      <form method="post" action="<?= e(admin_url("billing/invoices/{$iid}/update")) ?>">
        <?= \App\Core\Csrf::field() ?>
        <input type="hidden" name="action" value="delete_items">
        <div class="table-responsive mb-2">
          <table class="table table-sm mb-0">
            <thead><tr><th style="width:32px;"></th><th>Description</th><th class="text-end">Amount</th></tr></thead>
            <tbody>
              <?php foreach (($items ?? []) as $it): ?>
                <tr>
                  <td><input type="checkbox" name="item_ids[]" value="<?= (int) $it['id'] ?>" class="form-check-input"></td>
                  <td><?= e($it['description']) ?></td>
                  <td class="text-end"><?= e(format_currency($it['amount'])) ?></td>
                </tr>
              <?php endforeach; ?>
              <?php if ((float) $invoice['credit'] > 0): ?>
                <tr><td></td><td class="text-secondary">Credit Applied</td><td class="text-end text-success">-<?= e(format_currency($invoice['credit'])) ?></td></tr>
              <?php endif; ?>
              <tr class="fw-semibold"><td></td><td>Total</td><td class="text-end"><?= e(format_currency($invoice['total'])) ?></td></tr>
            </tbody>
          </table>
        </div>
        <?php if (!empty($items)): ?>
          <div class="mb-3"><button type="submit" class="btn btn-outline-danger btn-sm py-0" onclick="return confirm('Delete selected line items?')">Delete Selected Items</button></div>
        <?php endif; ?>
      </form>
      <form method="post" action="<?= e(admin_url("billing/invoices/{$iid}/update")) ?>" class="row g-2 align-items-end">
        <?= \App\Core\Csrf::field() ?>
        <input type="hidden" name="action" value="add_item">
        <div class="col-md-7"><label class="form-label small">Add Line Item Description</label><input type="text" name="description" class="form-control form-control-sm" required></div>
        <div class="col-md-3"><label class="form-label small">Amount</label><input type="number" step="0.01" name="amount" class="form-control form-control-sm" required></div>
        <div class="col-md-2"><button type="submit" class="btn btn-outline-primary btn-sm w-100">Add Item</button></div>
      </form>
    </div>

    <!-- Add Payment -->
    <div class="tab-pane fade" id="inv-payment">
      <form method="post" action="<?= e(admin_url("billing/invoices/{$iid}/payment")) ?>" class="row g-3" style="max-width:520px;">
        <?= \App\Core\Csrf::field() ?>
        <div class="col-md-6">
          <label class="form-label">Payment Method</label>
          <select name="gateway" class="form-select form-select-sm">
            <option value="banktransfer">Bank Transfer</option><option value="bkash">bKash</option><option value="nagad">Nagad</option><option value="sslcommerz">SSLCommerz</option><option value="stripe">Stripe</option>
          </select>
        </div>
        <div class="col-md-6"><label class="form-label">Transaction ID</label><input type="text" name="trans_id" class="form-control form-control-sm" placeholder="Auto if blank"></div>
        <div class="col-md-6"><label class="form-label">Amount</label><input type="number" step="0.01" name="amount" class="form-control form-control-sm" value="<?= e((string) $invoice['total']) ?>" required></div>
        <div class="col-12"><button type="submit" class="btn btn-primary btn-sm">Add Payment</button></div>
      </form>
    </div>

    <!-- Options -->
    <div class="tab-pane fade" id="inv-options">
      <form method="post" action="<?= e(admin_url("billing/invoices/{$iid}/update")) ?>" class="row g-3" style="max-width:560px;">
        <?= \App\Core\Csrf::field() ?>
        <input type="hidden" name="action" value="update_options">
        <div class="col-md-4"><label class="form-label">Invoice Date</label><input type="date" name="date_created" class="form-control form-control-sm" value="<?= e($invoice['date_created']) ?>"></div>
        <div class="col-md-4"><label class="form-label">Due Date</label><input type="date" name="due_date" class="form-control form-control-sm" value="<?= e($invoice['due_date']) ?>"></div>
        <div class="col-md-4"><label class="form-label">Payment Method</label><input type="text" name="payment_method" class="form-control form-control-sm" value="<?= e($invoice['payment_method']) ?>"></div>
        <div class="col-12"><button type="submit" class="btn btn-primary btn-sm">Save Changes</button></div>
      </form>
    </div>

    <!-- Credit -->
    <div class="tab-pane fade" id="inv-credit">
      <div class="small mb-2">Available Client Credit: <strong><?= e(format_currency($invoice['client_credit'] ?? 0)) ?></strong></div>
      <form method="post" action="<?= e(admin_url("billing/invoices/{$iid}/update")) ?>" class="d-flex gap-2" style="max-width:340px;">
        <?= \App\Core\Csrf::field() ?>
        <input type="hidden" name="action" value="apply_credit">
        <input type="number" step="0.01" name="credit_amount" class="form-control form-control-sm" placeholder="Amount">
        <button type="submit" class="btn btn-primary btn-sm">Apply Credit</button>
      </form>
    </div>

    <!-- Refund -->
    <div class="tab-pane fade" id="inv-refund">
      <form method="post" action="<?= e(admin_url("billing/invoices/{$iid}/update")) ?>" class="d-flex gap-2" style="max-width:340px;">
        <?= \App\Core\Csrf::field() ?>
        <input type="hidden" name="action" value="refund">
        <input type="number" step="0.01" name="refund_amount" class="form-control form-control-sm" value="<?= e((string) $invoice['total']) ?>">
        <button type="submit" class="btn btn-danger btn-sm">Record Refund</button>
      </form>
    </div>

    <!-- Notes -->
    <div class="tab-pane fade" id="inv-notes">
      <form method="post" action="<?= e(admin_url("billing/invoices/{$iid}/update")) ?>">
        <?= \App\Core\Csrf::field() ?>
        <input type="hidden" name="action" value="save_notes">
        <textarea name="notes" rows="4" class="form-control mb-2"><?= e($invoice['notes'] ?? '') ?></textarea>
        <button type="submit" class="btn btn-primary btn-sm">Save Notes</button>
      </form>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header"><h3 class="card-title">Transactions</h3></div>
  <div class="table-responsive">
    <table class="table table-sm mb-0">
      <thead><tr><th>Date</th><th>Gateway</th><th>Transaction ID</th><th>Amount In</th><th>Amount Out</th></tr></thead>
      <tbody>
        <?php foreach (($transactions ?? []) as $tx): ?>
          <tr><td><?= e($tx['date']) ?></td><td><?= e($tx['gateway']) ?></td><td><?= e($tx['trans_id']) ?></td><td class="text-success"><?= e(format_currency($tx['amount_in'])) ?></td><td class="text-danger"><?= e(format_currency($tx['amount_out'])) ?></td></tr>
        <?php endforeach; ?>
        <?php if (empty($transactions)): ?><tr><td colspan="5" class="text-center text-secondary py-3">No transactions recorded.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
