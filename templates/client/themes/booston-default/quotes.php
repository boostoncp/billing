<?php
/** @var array $quotes */
ob_start();
?>
<h1 class="h4 fw-semibold mb-3">My Quotes</h1>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead>
        <tr>
          <th>Quote #</th>
          <th>Subject &amp; Proposal</th>
          <th>Total</th>
          <th>Valid Until</th>
          <th>Stage</th>
          <th class="text-end">Action</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($quotes)): ?>
          <tr><td colspan="6" class="text-center text-secondary py-4">No quotes available.</td></tr>
        <?php else: foreach ($quotes as $q): ?>
          <tr>
            <td class="fw-medium">#<?= (int) $q['id'] ?></td>
            <td>
              <div class="fw-medium"><?= e($q['subject']) ?></div>
              <?php if (!empty($q['proposal'])): ?>
                <div class="small text-secondary"><?= nl2br(e(substr((string) $q['proposal'], 0, 200))) ?></div>
              <?php endif; ?>
            </td>
            <td><?= e(format_currency($q['total'])) ?></td>
            <td><?= e(substr((string) ($q['valid_until'] ?? '—'), 0, 10)) ?></td>
            <td><span class="badge bg-<?= $q['stage'] === 'Accepted' ? 'success' : ($q['stage'] === 'Delivered' ? 'primary' : 'secondary') ?>"><?= e($q['stage']) ?></span></td>
            <td class="text-end text-nowrap">
              <a href="<?= e(app_url('client/quotes/' . (int) $q['id'] . '/print')) ?>" target="_blank" class="btn btn-outline-secondary btn-sm">Print / PDF</a>
              <?php if (in_array($q['stage'], ['Draft', 'Delivered', 'On Hold'], true)): ?>
                <form method="post" action="<?= e(app_url('client/quotes/' . (int) $q['id'] . '/accept')) ?>" class="d-inline m-0">
                  <?= \App\Core\Csrf::field() ?>
                  <button type="submit" class="btn btn-sm btn-primary" onclick="return confirm('Accept this quote and generate an invoice?')">Accept Quote</button>
                </form>
              <?php else: ?>
                <span class="small text-secondary">—</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
$content = ob_get_clean();
require \App\Core\Theme::clientLayoutPath();
