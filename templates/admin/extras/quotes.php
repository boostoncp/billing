<?php
ob_start();
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">Quotes</h1>
    <div class="small text-secondary">Create, edit, deliver, and convert client quotes into invoices.</div>
  </div>
  <a href="<?= e(admin_url('billing/quotes/new')) ?>" class="btn btn-primary btn-sm">+ Create New Quote</a>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<div class="card">
  <div class="table-responsive">
    <table class="table table-sm table-hover align-middle mb-0 small">
      <thead>
        <tr>
          <th>ID</th>
          <th>Subject</th>
          <th>Client</th>
          <th>Total</th>
          <th>Valid Until</th>
          <th>Stage</th>
          <th class="text-end">Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach (($quotes ?? []) as $q): ?>
          <?php
            $qid   = (int) $q['id'];
            $stage = (string) ($q['stage'] ?? 'Draft');
            $badge = match ($stage) {
                'Accepted'  => 'bg-success',
                'Delivered' => 'bg-primary',
                'On Hold'   => 'bg-warning',
                'Lost', 'Dead' => 'bg-secondary',
                default     => 'text-bg-light border',
            };
          ?>
          <tr>
            <td>#<?= $qid ?></td>
            <td><a href="<?= e(admin_url('billing/quotes/' . $qid)) ?>" class="fw-medium text-decoration-none"><?= e((string) $q['subject']) ?></a></td>
            <td>
              <?php if (!empty($q['client_id'])): ?>
                <a href="<?= e(admin_url('clients/' . (int) $q['client_id'])) ?>" class="text-decoration-none"><?= e(trim(($q['first_name'] ?? '') . ' ' . ($q['last_name'] ?? ''))) ?></a>
              <?php else: ?>
                <span class="text-secondary">General / Prospect</span>
              <?php endif; ?>
            </td>
            <td class="fw-medium"><?= e(format_currency((float) ($q['total'] ?? 0))) ?></td>
            <td><?= e((string) ($q['valid_until'] ?: '-')) ?></td>
            <td><span class="badge <?= $badge ?>"><?= e($stage) ?></span></td>
            <td class="text-end text-nowrap">
              <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                <a href="<?= e(admin_url('billing/quotes/' . $qid)) ?>" class="btn btn-sm btn-outline-primary py-0 px-2">Edit</a>
                <?php if (!empty($q['client_id']) && $stage !== 'Accepted'): ?>
                  <form method="post" action="<?= e(admin_url('billing/quotes')) ?>" class="d-inline m-0">
                    <?= \App\Core\Csrf::field() ?>
                    <input type="hidden" name="quote_id" value="<?= $qid ?>">
                    <input type="hidden" name="act" value="convert_invoice">
                    <button type="submit" class="btn btn-sm btn-success py-0 px-2" onclick="return confirm('Convert Quote #<?= $qid ?> to an Unpaid Invoice?')">Convert to Invoice</button>
                  </form>
                <?php endif; ?>
                <form method="post" action="<?= e(admin_url('billing/quotes')) ?>" class="d-inline m-0">
                  <?= \App\Core\Csrf::field() ?>
                  <input type="hidden" name="quote_id" value="<?= $qid ?>">
                  <input type="hidden" name="act" value="delete">
                  <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="return confirm('Delete Quote #<?= $qid ?>?')">Delete</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($quotes)): ?>
          <tr><td colspan="7" class="text-center text-secondary py-4">No quotes found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
