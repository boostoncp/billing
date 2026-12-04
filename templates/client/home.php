<?php
ob_start();
?>
<div class="card mb-4" style="background:linear-gradient(135deg,#0f2c59,#1858a8);color:#fff;border:none;">
  <div class="card-body p-4 p-md-5 text-center">
    <h1 class="h3 fw-semibold mb-2"><?= e($companyName) ?> — Client &amp; Billing Portal</h1>
    <p class="opacity-75 mb-4">Fast cloud hosting, domain registration, and automated billing powered by Booston Billing.</p>
    <div class="d-flex flex-wrap justify-content-center gap-2">
      <a href="<?= e(app_url('cart')) ?>" class="btn btn-light text-primary fw-medium px-4">Order Hosting</a>
      <a href="<?= e(app_url('login')) ?>" class="btn btn-outline-light px-4">Client Login</a>
    </div>
  </div>
</div>

<?php if (!empty($groups)): ?>
  <h2 class="h6 fw-semibold mb-3">Hosting &amp; Service Categories</h2>
  <div class="row g-3 mb-4">
    <?php foreach ($groups as $g): ?>
      <div class="col-md-4">
        <a href="<?= e(app_url('cart?group=' . $g['id'])) ?>" class="card h-100 text-decoration-none text-body">
          <div class="card-body">
            <h3 class="h6 fw-semibold text-primary mb-1"><?= e($g['name']) ?></h3>
            <p class="small text-secondary mb-0"><?= e($g['headline'] ?: 'Explore plans and pricing') ?></p>
          </div>
        </a>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php if (!empty($announcements)): ?>
  <div class="card">
    <div class="card-header"><h3 class="card-title">Latest Announcements</h3></div>
    <ul class="list-group list-group-flush small">
      <?php foreach ($announcements as $a): ?>
        <li class="list-group-item"><strong><?= e($a['title']) ?></strong> <span class="text-secondary">(<?= e(substr((string) $a['published_at'], 0, 10)) ?>)</span><div class="text-secondary mt-1"><?= e($a['body']) ?></div></li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>
<?php
$content = ob_get_clean();
require base_path('templates/client/layouts/main.php');
