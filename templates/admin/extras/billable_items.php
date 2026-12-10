<?php
ob_start();
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">Billable Items</h1>
    <div class="small text-secondary">Add one-time or recurring billable charges, invoice immediately, or remove items.</div>
  </div>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<div class="card mb-3">
  <div class="card-header py-2"><h3 class="card-title mb-0">Add Billable Item</h3></div>
  <div class="card-body">
    <form method="post" action="<?= e(admin_url('billing/billable-items')) ?>" class="row g-2 align-items-end small">
      <?= \App\Core\Csrf::field() ?>
      <input type="hidden" name="act" value="add">
      <div class="col-md-3">
        <label class="form-label mb-1">Client *</label>
        <select name="client_id" class="form-select form-select-sm" required>
          <option value="">Select client...</option>
          <?php foreach (($clients ?? []) as $c): ?>
            <option value="<?= (int) $c['id'] ?>">#<?= (int) $c['id'] ?> — <?= e($c['first_name'] . ' ' . $c['last_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label mb-1">Description *</label>
        <input type="text" name="description" class="form-control form-control-sm" placeholder="Custom setup / migration fee" required>
      </div>
      <div class="col-md-2">
        <label class="form-label mb-1">Amount</label>
        <input type="number" step="0.01" min="0" name="amount" class="form-control form-control-sm" value="0.00">
      </div>
      <div class="col-md-2">
        <label class="form-label mb-1">Invoice Action</label>
        <select name="invoice_action" class="form-select form-select-sm">
          <option value="no_invoice">Don't Invoice</option>
          <option value="next_cron">Next Cron Run</option>
        </select>
      </div>
      <div class="col-md-1 d-grid">
        <button type="submit" class="btn btn-primary btn-sm">Add</button>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-sm table-hover align-middle mb-0 small">
      <thead>
        <tr>
          <th>ID</th>
          <th>Client</th>
          <th>Description</th>
          <th>Amount</th>
          <th>Status</th>
          <th class="text-end">Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach (($items ?? []) as $r): ?>
          <?php
            $bid = (int) $r['id'];
            $ia  = (string) ($r['invoice_action'] ?? 'no_invoice');
            $badge = match ($ia) {
                'invoiced'  => 'bg-success',
                'next_cron' => 'bg-warning',
                default     => 'text-bg-light border',
            };
          ?>
          <tr>
            <td>#<?= $bid ?></td>
            <td><a href="<?= e(admin_url('clients/' . (int) $r['client_id'] . '?tab=billable')) ?>" class="text-decoration-none fw-medium"><?= e(trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? ''))) ?></a></td>
            <td><?= e((string) $r['description']) ?></td>
            <td class="fw-medium"><?= e(format_currency((float) $r['amount'])) ?></td>
            <td><span class="badge <?= $badge ?>"><?= e($ia) ?></span></td>
            <td class="text-end text-nowrap">
              <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                <?php if ($ia !== 'invoiced'): ?>
                  <form method="post" action="<?= e(admin_url('billing/billable-items')) ?>" class="d-inline m-0">
                    <?= \App\Core\Csrf::field() ?>
                    <input type="hidden" name="billable_id" value="<?= $bid ?>">
                    <input type="hidden" name="act" value="invoice_now">
                    <button type="submit" class="btn btn-sm btn-success py-0 px-2" onclick="return confirm('Generate an Unpaid Invoice for Billable Item #<?= $bid ?>?')">Invoice Now</button>
                  </form>
                <?php endif; ?>
                <form method="post" action="<?= e(admin_url('billing/billable-items')) ?>" class="d-inline m-0">
                  <?= \App\Core\Csrf::field() ?>
                  <input type="hidden" name="billable_id" value="<?= $bid ?>">
                  <input type="hidden" name="act" value="delete">
                  <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="return confirm('Delete billable item #<?= $bid ?>?')">Delete</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($items)): ?>
          <tr><td colspan="6" class="text-center text-secondary py-4">No billable items found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
