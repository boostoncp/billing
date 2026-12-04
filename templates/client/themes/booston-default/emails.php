<?php
/** @var array $emails */
ob_start();
?>
<h1 class="h4 fw-semibold mb-3">Email History</h1>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead>
        <tr>
          <th>Date</th>
          <th>Subject</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($emails)): ?>
          <tr><td colspan="3" class="text-center text-secondary py-4">No emails recorded yet.</td></tr>
        <?php else: foreach ($emails as $em): ?>
          <tr>
            <td><?= e(substr((string) ($em['created_at'] ?? ''), 0, 16)) ?></td>
            <td class="fw-medium"><?= e($em['subject']) ?></td>
            <td><span class="badge bg-<?= ($em['status'] ?? '') === 'sent' ? 'success' : 'danger' ?>"><?= e($em['status'] ?: 'sent') ?></span></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
$content = ob_get_clean();
require \App\Core\Theme::clientLayoutPath();
