<?php
ob_start();
?>
<div class="card mb-4 border-0" style="background:linear-gradient(135deg,#0f2c59 0%,#1858a8 100%);color:#fff;">
  <div class="card-body p-4 p-md-5 text-center">
    <h1 class="h2 fw-semibold mb-2"><?= e($companyName) ?> — Cloud &amp; Hosting Portal</h1>
    <p class="opacity-75 mb-4 mx-auto" style="max-width:620px;">Instant provisioning, domain registration, and self-service billing powered by Booston Billing.</p>
    <form method="get" action="<?= e(app_url('cart')) ?>" class="d-flex flex-column flex-sm-row justify-content-center gap-2 mx-auto mb-3" style="max-width:520px;">
      <input type="text" name="domain" class="form-control" placeholder="Find your perfect domain name (e.g. mybrand.com)...">
      <button type="submit" class="btn btn-light fw-semibold px-4" style="color:#0f2c59;">Search</button>
    </form>
    <div class="d-flex flex-wrap justify-content-center gap-2 mt-3">
      <a href="<?= e(app_url('cart')) ?>" class="btn btn-outline-light btn-sm px-3">Browse Hosting Plans</a>
      <a href="<?= e(app_url('login')) ?>" class="btn btn-outline-light btn-sm px-3">Client Login</a>
      <a href="<?= e(app_url('register')) ?>" class="btn btn-outline-light btn-sm px-3">Create Account</a>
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
require \App\Core\Theme::clientLayoutPath();
