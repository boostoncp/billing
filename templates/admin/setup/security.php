<?php
ob_start();
?>
<h1 class="h5 fw-semibold mb-3">Security &amp; Access Control</h1>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<div class="row g-3 mb-3">
  <div class="col-md-6">
    <div class="card h-100"><div class="card-header"><h3 class="card-title">Banned IPs</h3></div>
      <div class="card-body">
        <form method="post" action="<?= e(admin_url('setup/security/ban-ip')) ?>" class="row g-2 mb-3">
          <?= \App\Core\Csrf::field() ?>
          <div class="col-5"><input type="text" name="ip_address" class="form-control form-control-sm" placeholder="IP Address" required></div>
          <div class="col-5"><input type="text" name="reason" class="form-control form-control-sm" placeholder="Reason"></div>
          <div class="col-2"><button type="submit" class="btn btn-primary btn-sm w-100">Ban</button></div>
        </form>
        <ul class="list-group list-group-flush small">
          <?php foreach ($ips as $ip): ?><li class="list-group-item d-flex justify-content-between"><code><?= e($ip['ip_address']) ?></code><span class="text-secondary"><?= e($ip['reason']) ?></span></li><?php endforeach; ?>
          <?php if (empty($ips)): ?><li class="list-group-item text-secondary">No banned IPs.</li><?php endif; ?>
        </ul>
      </div>
    </div>
  </div>
  <div class="col-md-6">
    <div class="card h-100"><div class="card-header"><h3 class="card-title">Banned Emails / Domains</h3></div>
      <div class="card-body">
        <form method="post" action="<?= e(admin_url('setup/security/ban-email')) ?>" class="row g-2 mb-3">
          <?= \App\Core\Csrf::field() ?>
          <div class="col-9"><input type="text" name="domain_or_email" class="form-control form-control-sm" placeholder="spam@example.com or tempmail.com" required></div>
          <div class="col-3"><button type="submit" class="btn btn-primary btn-sm w-100">Ban</button></div>
        </form>
        <ul class="list-group list-group-flush small">
          <?php foreach ($emails as $em): ?><li class="list-group-item"><?= e($em['domain_or_email']) ?></li><?php endforeach; ?>
          <?php if (empty($emails)): ?><li class="list-group-item text-secondary">No banned email domains.</li><?php endif; ?>
        </ul>
      </div>
    </div>
  </div>
</div>

<div class="card"><div class="card-header"><h3 class="card-title">Administrator Roles</h3></div>
  <div class="table-responsive">
    <table class="table table-sm mb-0">
      <thead><tr><th>ID</th><th>Role Name</th><th>Created</th></tr></thead>
      <tbody>
        <?php foreach ($roles as $r): ?><tr><td>#<?= (int) $r['id'] ?></td><td class="fw-medium"><?= e($r['name']) ?></td><td class="small text-secondary"><?= e($r['created_at']) ?></td></tr><?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
