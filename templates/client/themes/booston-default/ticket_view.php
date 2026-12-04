<?php
/** @var array $ticket @var array $replies @var ?string $success */
ob_start();
$id = (int) $ticket['id'];
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h1 class="h4 fw-semibold mb-0">#<?= e($ticket['tid']) ?> — <?= e($ticket['subject']) ?></h1>
    <div class="small text-secondary">Department: <?= e($ticket['dept_name'] ?: 'General') ?> &bull; Priority: <?= e($ticket['priority']) ?> &bull; Status: <span class="fw-medium"><?= e($ticket['status']) ?></span></div>
  </div>
  <a href="<?= e(app_url('client/tickets')) ?>" class="btn btn-outline-secondary btn-sm">Back to Tickets</a>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>

<div class="d-flex flex-column gap-3 mb-4">
  <?php foreach ($replies as $r): $isStaff = !empty($r['admin_id']); ?>
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center py-2">
        <span class="fw-medium">
          <?php if ($isStaff): ?>
            <span class="badge bg-primary me-1">Staff</span> <?= e($r['admin_user'] ?: 'Support Team') ?>
          <?php else: ?>
            <span class="badge bg-secondary me-1">Client</span> <?= e($ticket['name']) ?>
          <?php endif; ?>
        </span>
        <span class="small text-secondary"><?= e(substr((string) ($r['created_at'] ?? ''), 0, 16)) ?></span>
      </div>
      <div class="card-body"><?= nl2br(e($r['message'])) ?></div>
    </div>
  <?php endforeach; ?>
</div>

<?php if ($ticket['status'] !== 'Closed'): ?>
  <div class="card">
    <div class="card-header fw-semibold">Post Reply</div>
    <div class="card-body">
      <form method="post" action="<?= e(app_url("client/tickets/{$id}/reply")) ?>">
        <?= \App\Core\Csrf::field() ?>
        <div class="mb-3">
          <textarea name="message" class="form-control" rows="4" placeholder="Write your reply..." required></textarea>
        </div>
        <button type="submit" class="btn btn-primary btn-sm">Send Reply</button>
      </form>
    </div>
  </div>
<?php endif; ?>
<?php
$content = ob_get_clean();
require \App\Core\Theme::clientLayoutPath();
