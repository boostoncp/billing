<?php
ob_start();
?>
<h1 class="h5 fw-semibold mb-3">My Domains</h1>
<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead><tr><th>Domain</th><th>Registration Date</th><th>Next Due Date</th><th>Expiry Date</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach ($domains as $d): ?>
          <tr><td class="fw-medium"><?= e($d['domain']) ?></td><td><?= e((string) $d['registration_date']) ?></td><td><?= e((string) $d['next_due_date']) ?></td><td><?= e((string) $d['expiry_date']) ?></td><td><span class="badge text-bg-light border"><?= e($d['status']) ?></span></td></tr>
        <?php endforeach; ?>
        <?php if (empty($domains)): ?><tr><td colspan="5" class="text-center text-secondary py-4">No domains registered.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/client/layouts/main.php');
