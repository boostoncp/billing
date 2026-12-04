<?php
ob_start();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0"><?= e($meta['name'] ?? $slug) ?></h1>
    <?php if (!empty($meta['description'])): ?><div class="small text-secondary"><?= e($meta['description']) ?></div><?php endif; ?>
  </div>
  <a href="<?= e(admin_url('addons')) ?>" class="btn btn-sm btn-outline-secondary">&larr; All Addon Modules</a>
</div>

<?= $outputHtml ?>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
