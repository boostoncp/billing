<?php
/** @var array $quotes */
ob_start();
?>
<h1 class="h4 fw-semibold mb-3">My Quotes</h1>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead>
        <tr>
          <th>Quote #</th>
          <th>Subject</th>
          <th>Total</th>
          <th>Valid Until</th>
          <th>Stage</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($quotes)): ?>
          <tr><td colspan="5" class="text-center text-secondary py-4">No quotes available.</td></tr>
        <?php else: foreach ($quotes as $q): ?>
          <tr>
            <td class="fw-medium">#<?= (int) $q['id'] ?></td>
            <td><?= e($q['subject']) ?></td>
            <td><?= e(format_currency($q['total'])) ?></td>
            <td><?= e(substr((string) ($q['valid_until'] ?? '—'), 0, 10)) ?></td>
            <td><span class="badge bg-<?= $q['stage'] === 'Accepted' ? 'success' : ($q['stage'] === 'Delivered' ? 'primary' : 'secondary') ?>"><?= e($q['stage']) ?></span></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
$content = ob_get_clean();
require \App\Core\Theme::clientLayoutPath();
