<?php
ob_start();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h5 fw-semibold mb-0">#<?= e($ticket['tid']) ?> — <?= e($ticket['subject']) ?></h1>
  <a href="<?= e(app_url('client/tickets')) ?>" class="btn btn-sm btn-outline-secondary">&larr; Back to Tickets</a>
</div>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>

<div class="card mb-3">
  <div class="card-header"><h3 class="card-title">Reply</h3></div>
  <div class="card-body">
    <form method="post" action="<?= e(app_url('client/tickets/' . $ticket['id'] . '/reply')) ?>">
      <?= \App\Core\Csrf::field() ?>
      <textarea name="message" rows="4" class="form-control mb-2" required></textarea>
      <button type="submit" class="btn btn-primary btn-sm">Send Reply</button>
    </form>
  </div>
</div>

<?php foreach ($replies as $r): ?>
  <div class="card mb-2">
    <div class="card-header d-flex justify-content-between small">
      <strong><?= e($r['admin_user'] ? ('Support Staff (' . $r['admin_user'] . ')') : 'You') ?></strong>
      <span class="text-secondary"><?= e($r['created_at']) ?></span>
    </div>
    <div class="card-body small"><?= nl2br(e($r['message'])) ?></div>
  </div>
<?php endforeach; ?>
<?php
$content = ob_get_clean();
require base_path('templates/client/layouts/main.php');
