<?php
ob_start();
$qid = (int) ($quote['id'] ?? 0);
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h1 class="h5 fw-semibold mb-0">Edit Quote #<?= $qid ?></h1>
  <div class="d-flex gap-2">
    <a href="<?= e(admin_url('billing/quotes')) ?>" class="btn btn-sm btn-outline-secondary">&larr; Quotes</a>
  </div>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<div class="card">
  <div class="card-body">
    <form method="post" action="<?= e(admin_url("billing/quotes/{$qid}")) ?>">
      <?= \App\Core\Csrf::field() ?>
      <input type="hidden" name="act" value="save">
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Client</label>
          <select name="client_id" class="form-select">
            <option value="0">General / Prospect</option>
            <?php foreach (($clients ?? []) as $c): ?>
              <option value="<?= (int) $c['id'] ?>" <?= (int) ($quote['client_id'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>>#<?= (int) $c['id'] ?> — <?= e($c['first_name'] . ' ' . $c['last_name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label">Subject *</label>
          <input type="text" name="subject" class="form-control" value="<?= e((string) ($quote['subject'] ?? '')) ?>" required>
        </div>
        <div class="col-md-4">
          <label class="form-label">Total</label>
          <input type="number" step="0.01" name="total" class="form-control" value="<?= e((string) ($quote['total'] ?? '0.00')) ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Valid Until</label>
          <input type="date" name="valid_until" class="form-control" value="<?= e((string) ($quote['valid_until'] ?? '')) ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Stage</label>
          <select name="stage" class="form-select">
            <?php foreach (['Draft', 'Delivered', 'On Hold', 'Accepted', 'Lost', 'Dead'] as $st): ?>
              <option value="<?= e($st) ?>" <?= ($quote['stage'] ?? 'Draft') === $st ? 'selected' : '' ?>><?= e($st) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-12">
          <label class="form-label">Proposal Notes</label>
          <textarea name="proposal" rows="4" class="form-control"><?= e((string) ($quote['proposal'] ?? '')) ?></textarea>
        </div>
        <div class="col-12">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" id="send_email" name="send_email" value="1">
            <label class="form-check-label small" for="send_email">Send Quote Delivery email to client (when stage is Delivered)</label>
          </div>
        </div>
      </div>
      <div class="mt-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex gap-2">
          <?php if (!empty($quote['client_id'])): ?>
            <button type="submit" name="act" value="convert_invoice" class="btn btn-sm btn-success" onclick="return confirm('Convert Quote #<?= $qid ?> to an Unpaid Invoice?')">Convert to Invoice</button>
          <?php endif; ?>
          <button type="submit" name="act" value="delete" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete Quote #<?= $qid ?>?')">Delete Quote</button>
        </div>
        <button type="submit" class="btn btn-primary">Save Changes</button>
      </div>
    </form>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
