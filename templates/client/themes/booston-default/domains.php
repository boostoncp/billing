<?php
/** @var array $domains */
ob_start();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h4 fw-semibold mb-0">My Domains</h1>
  <a href="<?= e(app_url('cart')) ?>" class="btn btn-primary btn-sm"><i class="bi bi-globe me-1"></i>Register Domain</a>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead>
        <tr>
          <th>Domain</th>
          <th>Registration Date</th>
          <th>Expiry Date</th>
          <th>Auto Renew</th>
          <th>Status</th>
          <th class="text-end">Action</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($domains)): ?>
          <tr><td colspan="6" class="text-center text-secondary py-4">No domains registered yet.</td></tr>
        <?php else: foreach ($domains as $d): ?>
          <tr>
            <td class="fw-medium"><?= e($d['domain']) ?></td>
            <td><?= e(substr((string) ($d['registration_date'] ?? '—'), 0, 10)) ?></td>
            <td><?= e(substr((string) ($d['expiry_date'] ?? '—'), 0, 10)) ?></td>
            <td><?= !empty($d['do_not_renew']) ? '<span class="badge bg-secondary">Off</span>' : '<span class="badge bg-success">On</span>' ?></td>
            <td><span class="badge bg-<?= $d['status'] === 'Active' ? 'success' : ($d['status'] === 'Pending' ? 'warning' : 'secondary') ?>"><?= e($d['status']) ?></span></td>
            <td class="text-end">
              <a href="<?= e(app_url('client/domains/' . $d['id'])) ?>" class="btn btn-sm btn-outline-primary">Manage</a>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
$content = ob_get_clean();
require \App\Core\Theme::clientLayoutPath();
