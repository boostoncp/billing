<?php
ob_start();
$id = (int) $ticket['id'];
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h5 fw-semibold mb-0">#<?= e($ticket['tid']) ?> — <?= e($ticket['subject']) ?></h1>
  <a href="<?= e(admin_url('support/tickets')) ?>" class="btn btn-sm btn-outline-secondary">&larr; Back to Tickets</a>
</div>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>

<div class="card mb-3">
  <div class="card-header"><h3 class="card-title">Add Reply</h3></div>
  <div class="card-body">
    <form method="post" action="<?= e(admin_url("support/tickets/{$id}/reply")) ?>">
      <?= \App\Core\Csrf::field() ?>
      <?php if (!empty($predefined)): ?>
        <div class="mb-2">
          <select class="form-select form-select-sm" onchange="if(this.value) document.getElementById('bb-ticket-msg').value += this.value;">
            <option value="">Insert Predefined Reply...</option>
            <?php foreach ($predefined as $pr): ?>
              <option value="<?= e($pr['reply']) ?>"><?= e($pr['title']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      <?php endif; ?>
      <textarea id="bb-ticket-msg" name="message" rows="5" class="form-control mb-3" placeholder="Type reply..."></textarea>
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <select name="status" class="form-select form-select-sm" style="max-width:200px;">
          <?php foreach (['Answered', 'Open', 'Customer-Reply', 'On Hold', 'In Progress', 'Closed'] as $st): ?>
            <option value="<?= e($st) ?>" <?= $st === 'Answered' ? 'selected' : '' ?>>Set Status: <?= e($st) ?></option>
          <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary btn-sm">Send Reply</button>
      </div>
    </form>
  </div>
</div>

<?php foreach ($replies as $r): ?>
  <div class="card mb-2">
    <div class="card-header d-flex justify-content-between small">
      <strong><?= e($r['admin_user'] ? ('Staff: ' . $r['admin_user']) : ($r['client_first'] . ' ' . $r['client_last'])) ?></strong>
      <span class="text-secondary"><?= e($r['created_at']) ?></span>
    </div>
    <div class="card-body small"><?= nl2br(e($r['message'])) ?></div>
  </div>
<?php endforeach; ?>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
