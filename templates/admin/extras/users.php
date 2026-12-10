<?php
ob_start();
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">Manage Users</h1>
    <div class="small text-secondary">Search user accounts, update status, or jump directly to client profile management.</div>
  </div>
  <a href="<?= e(admin_url('clients/add')) ?>" class="btn btn-primary btn-sm">+ Add New Client</a>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<div class="card mb-3">
  <div class="card-body py-2">
    <form method="get" action="<?= e(admin_url('users')) ?>" class="row g-2 align-items-end small">
      <div class="col-md-5">
        <label class="form-label mb-1">Search Name or Email</label>
        <input type="text" name="q" class="form-control form-control-sm" value="<?= e((string) ($q ?? '')) ?>" placeholder="Search users...">
      </div>
      <div class="col-md-3">
        <label class="form-label mb-1">Status</label>
        <select name="status" class="form-select form-select-sm">
          <?php foreach (['all' => 'All', 'Active' => 'Active', 'Inactive' => 'Inactive', 'Closed' => 'Closed'] as $k => $lbl): ?>
            <option value="<?= e($k) ?>" <?= ($status ?? 'all') === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4 d-flex gap-1">
        <button type="submit" class="btn btn-primary btn-sm">Filter</button>
        <a href="<?= e(admin_url('users')) ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-sm table-hover align-middle mb-0 small">
      <thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Status</th><th>Last Login</th><th class="text-end">Action</th></tr></thead>
      <tbody>
        <?php foreach (($users ?? []) as $u): ?>
          <?php $uid = (int) $u['id']; $st = (string) ($u['status'] ?? 'Active'); ?>
          <tr>
            <td>#<?= $uid ?></td>
            <td class="fw-medium"><a href="<?= e(admin_url('clients/' . $uid)) ?>" class="text-decoration-none"><?= e(trim(($u['first_name'] ?? '') . ' ' . ($u['last_name'] ?? ''))) ?></a></td>
            <td><?= e($u['email']) ?></td>
            <td><span class="badge <?= $st === 'Active' ? 'bg-success' : ($st === 'Closed' ? 'bg-danger' : 'bg-secondary') ?>"><?= e($st) ?></span></td>
            <td class="text-secondary"><?= e($u['last_login_at'] ?: 'Never') ?></td>
            <td class="text-end text-nowrap">
              <div class="d-inline-flex gap-1">
                <a href="<?= e(admin_url('clients/' . $uid)) ?>" class="btn btn-sm btn-outline-primary py-0 px-2">Profile</a>
                <form method="post" action="<?= e(admin_url('users')) ?>" class="d-inline m-0">
                  <?= \App\Core\Csrf::field() ?>
                  <input type="hidden" name="client_id" value="<?= $uid ?>">
                  <input type="hidden" name="act" value="set_status">
                  <select name="status" class="form-select form-select-sm py-0" style="width:auto;" onchange="this.form.submit()" aria-label="Change user status">
                    <?php foreach (['Active', 'Inactive', 'Closed'] as $opt): ?>
                      <option value="<?= e($opt) ?>" <?= $st === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
                    <?php endforeach; ?>
                  </select>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($users)): ?><tr><td colspan="6" class="text-center text-secondary py-4">No users found.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
