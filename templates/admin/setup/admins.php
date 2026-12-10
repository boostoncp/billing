<?php
ob_start();
$ed = $editAdmin ?? null;
$curAdminId = (int) ($admin['id'] ?? 0);
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h5 fw-semibold mb-0">Administrator Users</h1>
  <a href="<?= e(admin_url('setup')) ?>" class="btn btn-sm btn-outline-secondary">&larr; System Settings</a>
</div>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<div class="row g-3">
  <div class="col-md-5">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title mb-0"><?= $ed ? 'Edit Administrator #' . (int) $ed['id'] : 'Add Administrator' ?></h3>
        <?php if ($ed): ?><a href="<?= e(admin_url('setup/admins')) ?>" class="small text-decoration-none">Cancel</a><?php endif; ?>
      </div>
      <div class="card-body">
        <form method="post" action="<?= e(admin_url('setup/admins')) ?>">
          <?= \App\Core\Csrf::field() ?>
          <input type="hidden" name="id" value="<?= (int) ($ed['id'] ?? 0) ?>">
          <div class="mb-2"><label class="form-label">First Name *</label><input type="text" name="first_name" class="form-control" value="<?= e((string) ($ed['first_name'] ?? '')) ?>" required></div>
          <div class="mb-2"><label class="form-label">Last Name</label><input type="text" name="last_name" class="form-control" value="<?= e((string) ($ed['last_name'] ?? '')) ?>"></div>
          <div class="mb-2"><label class="form-label">Username *</label><input type="text" name="username" class="form-control" value="<?= e((string) ($ed['username'] ?? '')) ?>" required></div>
          <div class="mb-2"><label class="form-label">Email *</label><input type="email" name="email" class="form-control" value="<?= e((string) ($ed['email'] ?? '')) ?>" required></div>
          <div class="row g-2 mb-2">
            <div class="col-6">
              <label class="form-label">Role</label>
              <select name="role_id" class="form-select">
                <?php if (empty($roles)): ?>
                  <option value="1">Full Administrator</option>
                <?php else: ?>
                  <?php foreach ($roles as $rl): ?>
                    <option value="<?= (int) $rl['id'] ?>" <?= (int) ($ed['role_id'] ?? 1) === (int) $rl['id'] ? 'selected' : '' ?>><?= e($rl['name']) ?></option>
                  <?php endforeach; ?>
                <?php endif; ?>
              </select>
            </div>
            <div class="col-6">
              <label class="form-label">Status</label>
              <select name="status" class="form-select">
                <option value="active" <?= ($ed['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="disabled" <?= ($ed['status'] ?? 'active') === 'disabled' ? 'selected' : '' ?>>Disabled</option>
              </select>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label"><?= $ed ? 'New Password (leave blank to keep)' : 'Password (8+ chars) *' ?></label>
            <input type="password" name="password" class="form-control" <?= $ed ? '' : 'minlength="8" required' ?>>
          </div>
          <button type="submit" class="btn btn-primary btn-sm"><?= $ed ? 'Save Changes' : 'Add Admin' ?></button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-md-7">
    <div class="card"><div class="card-header"><h3 class="card-title">Staff Accounts</h3></div>
      <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0 small">
          <thead><tr><th>Name</th><th>Username</th><th>Role</th><th>Status</th><th>Last Login</th><th class="text-end">Action</th></tr></thead>
          <tbody>
            <?php foreach ($admins as $a): ?>
              <?php $aid = (int) $a['id']; $isSelf = $aid === $curAdminId; $isActive = ($a['status'] ?? 'active') === 'active'; ?>
              <tr>
                <td>
                  <div><?= e($a['first_name'] . ' ' . $a['last_name']) ?></div>
                  <div class="text-secondary" style="font-size:.75rem;"><?= e($a['email']) ?></div>
                </td>
                <td class="fw-medium"><?= e($a['username']) ?></td>
                <td><span class="badge text-bg-light border"><?= e($a['role_name'] ?? 'Admin') ?></span></td>
                <td><span class="badge <?= $isActive ? 'bg-success' : 'bg-secondary' ?>"><?= e(ucfirst((string) ($a['status'] ?? 'active'))) ?></span></td>
                <td class="text-secondary"><?= e($a['last_login_at'] ?: 'Never') ?></td>
                <td class="text-end text-nowrap">
                  <div class="d-inline-flex gap-1">
                    <a href="<?= e(admin_url('setup/admins?edit=' . $aid)) ?>" class="btn btn-sm btn-outline-primary py-0 px-2">Edit</a>
                    <?php if (!$isSelf): ?>
                      <form method="post" action="<?= e(admin_url('setup/admins')) ?>" class="d-inline m-0">
                        <?= \App\Core\Csrf::field() ?>
                        <input type="hidden" name="act" value="toggle_status">
                        <input type="hidden" name="id" value="<?= $aid ?>">
                        <button type="submit" class="btn btn-sm btn-outline-secondary py-0 px-2"><?= $isActive ? 'Disable' : 'Enable' ?></button>
                      </form>
                      <form method="post" action="<?= e(admin_url('setup/admins')) ?>" class="d-inline m-0">
                        <?= \App\Core\Csrf::field() ?>
                        <input type="hidden" name="act" value="delete">
                        <input type="hidden" name="id" value="<?= $aid ?>">
                        <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="return confirm('Delete administrator <?= e($a['username']) ?>?')">Delete</button>
                      </form>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
