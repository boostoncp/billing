<?php
ob_start();
?>
<h1 class="h5 fw-semibold mb-3">Email Campaigns / Mass Mail</h1>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<div class="card">
  <div class="card-body">
    <form method="post" action="<?= e(admin_url('utilities/email-campaigns')) ?>">
      <?= \App\Core\Csrf::field() ?>
      <div class="mb-3"><label class="form-label">Subject *</label><input type="text" name="subject" class="form-control" required></div>
      <div class="mb-3">
        <label class="form-label">Message to All Active Clients *</label>
        <?php $editorId = 'bb-massmail-msg'; $editorName = 'body'; $editorValue = ''; require base_path('templates/admin/partials/markdown_editor.php'); ?>
      </div>
      <button type="submit" class="btn btn-primary btn-sm">Send Mass Email</button>
    </form>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
