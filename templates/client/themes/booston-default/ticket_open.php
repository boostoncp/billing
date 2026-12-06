<?php
/** @var array $depts @var ?string $error */
ob_start();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h4 fw-semibold mb-0">Open Support Ticket</h1>
  <a href="<?= e(app_url('client/tickets')) ?>" class="btn btn-outline-secondary btn-sm">Back to Tickets</a>
</div>

<?php if (!empty($error)): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

<div class="card" style="max-width:720px;">
  <div class="card-body">
    <form method="post" action="<?= e(app_url('client/tickets/open')) ?>" enctype="multipart/form-data">
      <?= \App\Core\Csrf::field() ?>
      <div class="row g-3 mb-3">
        <div class="col-md-6">
          <label class="form-label small">Department</label>
          <select name="department_id" class="form-select">
            <?php if (empty($depts)): ?>
              <option value="1">General Support</option>
            <?php else: foreach ($depts as $d): ?>
              <option value="<?= (int) $d['id'] ?>"><?= e($d['name']) ?></option>
            <?php endforeach; endif; ?>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label small">Priority</label>
          <select name="priority" class="form-select">
            <option value="Low">Low</option>
            <option value="Medium" selected>Medium</option>
            <option value="High">High</option>
          </select>
        </div>
      </div>
      <div class="mb-3">
        <label class="form-label small">Subject *</label>
        <input type="text" name="subject" class="form-control" required>
      </div>
      <div class="mb-3">
        <label class="form-label small">Message *</label>
        <textarea name="message" class="form-control" rows="6" required></textarea>
      </div>
      <div class="mb-3">
        <label class="form-label small">Attachments (optional — max 3 files, 5MB each: jpg, png, pdf, txt, log, zip)</label>
        <input type="file" name="attachments[]" class="form-control form-control-sm" multiple accept=".jpg,.jpeg,.png,.gif,.webp,.pdf,.txt,.log,.zip">
      </div>
      <button type="submit" class="btn btn-primary">Submit Ticket</button>
    </form>
  </div>
</div>

<?php if (!empty($kbSuggestions)): ?>
  <div class="card mt-3" style="max-width:720px;">
    <div class="card-header fw-semibold small">Knowledgebase Suggestions</div>
    <div class="list-group list-group-flush small">
      <?php foreach ($kbSuggestions as $ka): ?>
        <a href="<?= e(app_url('kb')) ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
          <span><?= e($ka['title']) ?></span>
          <span class="text-secondary">&rarr;</span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
<?php endif; ?>
<?php
$content = ob_get_clean();
require \App\Core\Theme::clientLayoutPath();
