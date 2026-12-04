<?php
ob_start();
?>
<h1 class="h5 fw-semibold mb-3"><?= e($pageTitle) ?></h1>
<?php if (empty($items)): ?>
  <div class="card"><div class="card-body text-secondary small text-center py-4">No items published yet.</div></div>
<?php else: ?>
  <?php foreach ($items as $it): ?>
    <div class="card mb-3">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title"><?= e($it['title']) ?></h3>
        <?php if (!empty($it['status'])): ?><span class="badge text-bg-light border"><?= e($it['status']) ?></span><?php endif; ?>
        <?php if (!empty($it['cat_name'])): ?><span class="badge text-bg-light border"><?= e($it['cat_name']) ?></span><?php endif; ?>
      </div>
      <div class="card-body small"><?= nl2br(e($it['body'] ?? $it['article'] ?? $it['description'] ?? '')) ?></div>
    </div>
  <?php endforeach; ?>
<?php endif; ?>
<?php
$content = ob_get_clean();
require base_path('templates/client/layouts/main.php');
