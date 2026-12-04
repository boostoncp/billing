<?php
/** @var array $transactions */
ob_start();
?>
<h1 class="h4 fw-semibold mb-3">Transaction History</h1>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead>
        <tr>
          <th>Date</th>
          <th>Gateway</th>
          <th>Transaction ID</th>
          <th>Description</th>
          <th class="text-end">Amount In</th>
          <th class="text-end">Amount Out</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($transactions)): ?>
          <tr><td colspan="6" class="text-center text-secondary py-4">No transactions recorded yet.</td></tr>
        <?php else: foreach ($transactions as $t): ?>
          <tr>
            <td><?= e(substr((string) ($t['date'] ?? ''), 0, 16)) ?></td>
            <td><?= e(ucfirst((string) ($t['gateway'] ?? '—'))) ?></td>
            <td><code><?= e($t['trans_id'] ?: ('TX-' . $t['id'])) ?></code></td>
            <td><?= e($t['description'] ?: '—') ?></td>
            <td class="text-end text-success"><?= e(format_currency($t['amount_in'])) ?></td>
            <td class="text-end text-danger"><?= e(format_currency($t['amount_out'])) ?></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
$content = ob_get_clean();
require \App\Core\Theme::clientLayoutPath();
