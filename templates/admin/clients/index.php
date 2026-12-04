<?php
ob_start();
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">Clients</h1>
    <div class="small text-secondary"><?= (int) ($total ?? 0) ?> record(s) found</div>
  </div>
  <a href="<?= e(admin_url('clients/add')) ?>" class="btn btn-primary btn-sm">
    <i class="bi bi-person-plus me-1"></i> Add New Client
  </a>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<div class="card mb-3">
  <div class="card-body py-2">
    <form method="get" action="<?= e(admin_url('clients')) ?>" class="row g-2 align-items-center">
      <div class="col-md-5">
        <input type="text" name="q" class="form-control form-control-sm" value="<?= e($q ?? '') ?>" placeholder="Search by name, company, or email...">
      </div>
      <div class="col-md-3">
        <select name="status" class="form-select form-select-sm">
          <option value="">All Statuses</option>
          <?php foreach (['Active', 'Inactive', 'Closed'] as $st): ?>
            <option value="<?= e($st) ?>" <?= ($status ?? '') === $st ? 'selected' : '' ?>><?= e($st) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4 d-flex gap-2">
        <button type="submit" class="btn btn-primary btn-sm">Filter</button>
        <a href="<?= e(admin_url('clients')) ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead>
        <tr>
          <th>ID</th>
          <th>First Name</th>
          <th>Last Name</th>
          <th>Company Name</th>
          <th>Email Address</th>
          <th>Services</th>
          <th>Created</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($clients)): ?>
          <tr><td colspan="8" class="text-center text-secondary py-4">No clients found.</td></tr>
        <?php else: ?>
          <?php foreach ($clients as $c): ?>
            <tr>
              <td><a href="<?= e(admin_url('clients/' . $c['id'])) ?>" class="fw-medium text-decoration-none">#<?= (int) $c['id'] ?></a></td>
              <td><a href="<?= e(admin_url('clients/' . $c['id'])) ?>" class="text-decoration-none"><?= e($c['first_name']) ?></a></td>
              <td><a href="<?= e(admin_url('clients/' . $c['id'])) ?>" class="text-decoration-none"><?= e($c['last_name']) ?></a></td>
              <td><?= e($c['company_name']) ?></td>
              <td><?= e($c['email']) ?></td>
              <td><span class="badge text-bg-light border"><?= (int) $c['active_services'] ?> Active</span></td>
              <td class="text-secondary small"><?= e(substr((string) $c['created_at'], 0, 10)) ?></td>
              <td>
                <?php $cls = $c['status'] === 'Active' ? 'bg-success-lt' : 'bg-secondary-subtle text-secondary'; ?>
                <span class="badge <?= $cls ?>"><?= e($c['status']) ?></span>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
