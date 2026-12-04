<?php
ob_start();
?>
<h1 class="h5 fw-semibold mb-3">System Health</h1>
<div class="card">
  <div class="list-group list-group-flush">
    <?php foreach ($checks as [$label, $ok, $val]): ?>
      <div class="list-group-item d-flex justify-content-between align-items-center">
        <span class="fw-medium"><?= e($label) ?></span>
        <span class="badge <?= $ok ? 'bg-success-lt' : 'bg-danger-subtle text-danger' ?>"><?= e($val) ?></span>
      </div>
    <?php endforeach; ?>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
