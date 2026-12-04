<?php
ob_start();
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h1 class="h5 fw-semibold mb-0"><?= e($pageTitle) ?></h1>
  <?php if (!empty($actionBtn)): ?>
    <a href="<?= e($actionBtn['url']) ?>" class="btn btn-primary btn-sm"><?= e($actionBtn['label']) ?></a>
  <?php endif; ?>
</div>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead>
        <tr>
          <?php foreach ($headers as $h): ?><th><?= e($h) ?></th><?php endforeach; ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $row): ?>
          <tr>
            <?php foreach ($row as $cell): ?><td><?= $cell ?></td><?php endforeach; ?>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($rows)): ?>
          <tr><td colspan="<?= count($headers) ?>" class="text-center text-secondary py-4"><?= e($empty ?? 'No records found.') ?></td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
