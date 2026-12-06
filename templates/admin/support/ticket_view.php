<?php
ob_start();
$id = (int) $ticket['id'];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">#<?= e($ticket['tid']) ?> — <?= e($ticket['subject']) ?></h1>
    <div class="small text-secondary"><?= e($ticket['dept_name'] ?? 'Support') ?> | Priority: <strong><?= e($ticket['priority']) ?></strong> | Status: <span class="badge text-bg-light border"><?= e($ticket['status']) ?></span></div>
  </div>
  <a href="<?= e(admin_url('support/tickets')) ?>" class="btn btn-sm btn-outline-secondary">&larr; Back to Tickets</a>
</div>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>

<!-- WHMCS 1:1 Ticket Tabs: Add Reply | Add Note | Options -->
<div class="card mb-3">
  <div class="card-header p-0 px-3 pt-2">
    <ul class="nav nav-tabs border-bottom-0" role="tablist">
      <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-reply" type="button">Add Reply</button></li>
      <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-note" type="button">Add Note (<?= count($notes ?? []) ?>)</button></li>
      <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-options" type="button">Options</button></li>
    </ul>
  </div>
  <div class="card-body tab-content">
    <!-- Add Reply Tab -->
    <div class="tab-pane fade show active" id="tab-reply">
      <form method="post" action="<?= e(admin_url("support/tickets/{$id}/reply")) ?>">
        <?= \App\Core\Csrf::field() ?>
        <?php $editorId = 'bb-ticket-msg'; $editorName = 'message'; $editorValue = ''; require base_path('templates/admin/partials/markdown_editor.php'); ?>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
          <select name="status" class="form-select form-select-sm" style="max-width:220px;">
            <?php foreach (['Answered', 'Open', 'Customer-Reply', 'On Hold', 'In Progress', 'Closed'] as $st): ?>
              <option value="<?= e($st) ?>" <?= $st === 'Answered' ? 'selected' : '' ?>>Set Status: <?= e($st) ?></option>
            <?php endforeach; ?>
          </select>
          <button type="submit" class="btn btn-primary btn-sm">Add Response</button>
        </div>
      </form>
    </div>

    <!-- Add Note Tab -->
    <div class="tab-pane fade" id="tab-note">
      <form method="post" action="<?= e(admin_url("support/tickets/{$id}/note")) ?>">
        <?= \App\Core\Csrf::field() ?>
        <textarea name="note_message" rows="4" class="form-control mb-2" placeholder="Internal staff note (not visible to client)..." required></textarea>
        <button type="submit" class="btn btn-primary btn-sm">Add Note</button>
      </form>
      <?php if (!empty($notes)): ?>
        <hr>
        <?php foreach ($notes as $n): ?>
          <div class="p-2 mb-2 rounded border small" style="background:var(--bb-primary-soft);">
            <div class="d-flex justify-content-between fw-medium"><span>Note by <?= e($n['admin_user'] ?? 'Staff') ?></span><span class="text-secondary"><?= e($n['created_at']) ?></span></div>
            <div class="mt-1"><?= nl2br(e($n['message'])) ?></div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <!-- Options Tab -->
    <div class="tab-pane fade" id="tab-options">
      <form method="post" action="<?= e(admin_url("support/tickets/{$id}/options")) ?>">
        <?= \App\Core\Csrf::field() ?>
        <div class="row g-3">
          <div class="col-md-6"><label class="form-label">Subject</label><input type="text" name="subject" class="form-control" value="<?= e($ticket['subject']) ?>" required></div>
          <div class="col-md-2">
            <label class="form-label">Department</label>
            <select name="department_id" class="form-select">
              <?php foreach (($depts ?? []) as $d): ?>
                <option value="<?= (int) $d['id'] ?>" <?= (int) $ticket['department_id'] === (int) $d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label">Priority</label>
            <select name="priority" class="form-select">
              <?php foreach (['Low', 'Medium', 'High'] as $pr): ?>
                <option value="<?= e($pr) ?>" <?= $ticket['priority'] === $pr ? 'selected' : '' ?>><?= e($pr) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label">Status</label>
            <select name="status" class="form-select">
              <?php foreach (['Open', 'Answered', 'Customer-Reply', 'On Hold', 'In Progress', 'Closed'] as $st): ?>
                <option value="<?= e($st) ?>" <?= $ticket['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="mt-3"><button type="submit" class="btn btn-primary btn-sm">Save Options</button></div>
      </form>
    </div>
  </div>
</div>

<?php foreach ($replies as $r): ?>
  <div class="card mb-2">
    <div class="card-header d-flex justify-content-between small">
      <strong><?= e($r['admin_user'] ? ('Staff: ' . $r['admin_user']) : ($r['client_first'] . ' ' . $r['client_last'])) ?></strong>
      <span class="text-secondary"><?= e($r['created_at']) ?></span>
    </div>
    <div class="card-body small">
      <?php
        $safeMsg = nl2br(e($r['message']));
        $safeMsg = preg_replace_callback('/\[Attachment:\s*([^|\]]+)\|(uploads\/tickets\/[a-zA-Z0-9_.-]+)\]/', static function (array $m): string {
            return '<a href="' . e(app_url($m[2])) . '" target="_blank" rel="noopener" class="badge text-bg-light border text-decoration-none me-1"><i class="bi bi-paperclip me-1"></i>' . $m[1] . '</a>';
        }, $safeMsg);
        echo $safeMsg;
      ?>
    </div>
  </div>
<?php endforeach; ?>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
