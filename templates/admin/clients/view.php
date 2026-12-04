<?php
ob_start();
$cid = (int) $client['id'];
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
  <h1 class="h5 fw-semibold mb-0">Client Profile</h1>
  <div class="d-flex align-items-center gap-2">
    <select class="form-select form-select-sm" style="min-width:220px;" onchange="if(this.value) location.href=this.value;">
      <?php foreach (($allClients ?? []) as $ac): ?>
        <option value="<?= e(admin_url('clients/' . $ac['id'] . '?tab=' . $activeTab)) ?>" <?= (int) $ac['id'] === $cid ? 'selected' : '' ?>>
          <?= e($ac['first_name'] . ' ' . $ac['last_name'] . ' - #' . $ac['id']) ?>
        </option>
      <?php endforeach; ?>
    </select>
    <a href="<?= e(admin_url('orders/add?client_id=' . $cid)) ?>" class="btn btn-primary btn-sm text-nowrap">+ New Order</a>
  </div>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<!-- WHMCS 1:1 14 Client Profile Tabs (Priority-Plus, Zero Scrollbar) -->
<div class="bb-tabs-wrap">
  <ul class="nav nav-tabs">
    <?php foreach ($tabs as $key => $label): ?>
      <li class="nav-item">
        <a class="nav-link <?= $activeTab === $key ? 'active fw-medium' : '' ?>" href="<?= e(admin_url("clients/{$cid}?tab={$key}")) ?>">
          <?= e($label) ?>
        </a>
      </li>
    <?php endforeach; ?>
  </ul>
  <div class="dropdown bb-tabs-more d-none pb-1">
    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-label="More Tabs"></button>
    <ul class="dropdown-menu dropdown-menu-end bb-tabs-more-menu"></ul>
  </div>
</div>

<?php if ($activeTab === 'summary'): ?>
  <?php require base_path('templates/admin/clients/tabs/summary.php'); ?>

<?php elseif ($activeTab === 'profile'): ?>
  <div class="card">
    <div class="card-body">
      <form method="post" action="<?= e(admin_url("clients/{$cid}/profile")) ?>">
        <?= \App\Core\Csrf::field() ?>
        <div class="row g-3">
          <div class="col-md-6"><label class="form-label">First Name</label><input type="text" name="first_name" class="form-control" value="<?= e($client['first_name']) ?>" required></div>
          <div class="col-md-6"><label class="form-label">Last Name</label><input type="text" name="last_name" class="form-control" value="<?= e($client['last_name']) ?>"></div>
          <div class="col-md-6"><label class="form-label">Company Name</label><input type="text" name="company_name" class="form-control" value="<?= e($client['company_name']) ?>"></div>
          <div class="col-md-6"><label class="form-label">Email Address</label><input type="email" name="email" class="form-control" value="<?= e($client['email']) ?>" required></div>
          <div class="col-md-6"><label class="form-label">Address 1</label><input type="text" name="address1" class="form-control" value="<?= e($client['address1']) ?>"></div>
          <div class="col-md-6"><label class="form-label">Address 2</label><input type="text" name="address2" class="form-control" value="<?= e($client['address2']) ?>"></div>
          <div class="col-md-4"><label class="form-label">City</label><input type="text" name="city" class="form-control" value="<?= e($client['city']) ?>"></div>
          <div class="col-md-4"><label class="form-label">State/Region</label><input type="text" name="state" class="form-control" value="<?= e($client['state']) ?>"></div>
          <div class="col-md-4"><label class="form-label">Postcode</label><input type="text" name="postcode" class="form-control" value="<?= e($client['postcode']) ?>"></div>
          <div class="col-md-3"><label class="form-label">Country</label><input type="text" name="country" class="form-control" value="<?= e($client['country']) ?>" maxlength="2"></div>
          <div class="col-md-3"><label class="form-label">Phone</label><input type="text" name="phone" class="form-control" value="<?= e($client['phone']) ?>"></div>
          <div class="col-md-3">
            <label class="form-label">Currency</label>
            <select name="currency_id" class="form-select">
              <?php foreach (($currencies ?? []) as $cur): ?>
                <option value="<?= (int) $cur['id'] ?>" <?= (int) $client['currency_id'] === (int) $cur['id'] ? 'selected' : '' ?>><?= e($cur['code']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label">Client Group</label>
            <select name="group_id" class="form-select">
              <option value="0">None</option>
              <?php foreach (($groups ?? []) as $gr): ?>
                <option value="<?= (int) $gr['id'] ?>" <?= (int) ($client['group_id'] ?? 0) === (int) $gr['id'] ? 'selected' : '' ?>><?= e($gr['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4"><label class="form-label">Credit Balance</label><input type="number" step="0.01" name="credit" class="form-control" value="<?= e((string) $client['credit']) ?>"></div>
          <div class="col-md-4">
            <label class="form-label">Status</label>
            <select name="status" class="form-select">
              <?php foreach (['Active', 'Inactive', 'Closed'] as $st): ?>
                <option value="<?= e($st) ?>" <?= $client['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label">New Password (leave blank to keep)</label>
            <input type="password" name="new_password" class="form-control" minlength="6" placeholder="Optional password...">
          </div>

          <div class="col-12"><hr class="my-1"><div class="small fw-semibold mb-2">Billing &amp; Notification Settings</div>
            <div class="d-flex flex-wrap gap-4 small">
              <label class="form-check"><input type="checkbox" name="tax_exempt" class="form-check-input" <?= !empty($client['tax_exempt']) ? 'checked' : '' ?>><span class="form-check-label">Tax Exempt</span></label>
              <label class="form-check"><input type="checkbox" name="overdue_notices" class="form-check-input" <?= !isset($client['overdue_notices']) || !empty($client['overdue_notices']) ? 'checked' : '' ?>><span class="form-check-label">Overdue Notices</span></label>
              <label class="form-check"><input type="checkbox" name="late_fee_override" class="form-check-input" <?= !empty($client['late_fee_override']) ? 'checked' : '' ?>><span class="form-check-label">Disable Late Fees</span></label>
              <label class="form-check"><input type="checkbox" name="disable_cc_processing" class="form-check-input" <?= !empty($client['disable_cc_processing']) ? 'checked' : '' ?>><span class="form-check-label">Disable CC Processing</span></label>
              <label class="form-check"><input type="checkbox" name="separate_invoices" class="form-check-input" <?= !empty($client['separate_invoices']) ? 'checked' : '' ?>><span class="form-check-label">Separate Invoices</span></label>
            </div>
          </div>
          <div class="col-12"><label class="form-label">Admin Notes</label><textarea name="notes" rows="3" class="form-control"><?= e($client['notes'] ?? '') ?></textarea></div>
        </div>
        <div class="mt-4 d-flex justify-content-end"><button type="submit" class="btn btn-primary">Save Changes</button></div>
      </form>
    </div>
  </div>

<?php elseif ($activeTab === 'users'): ?>
  <div class="row g-3">
    <div class="col-lg-7">
      <div class="card mb-3">
        <div class="card-header"><h3 class="card-title mb-0">Associated Users</h3></div>
        <div class="table-responsive">
          <table class="table table-sm align-middle mb-0">
            <thead><tr><th>Name</th><th>Email Address</th><th>Role</th><th>2FA</th><th>Last Login</th></tr></thead>
            <tbody>
              <tr>
                <td><?= e($client['first_name'] . ' ' . $client['last_name']) ?></td>
                <td><?= e($client['email']) ?></td>
                <td><span class="badge bg-success-lt">OWNER</span></td>
                <td><span class="badge <?= !empty($client['two_factor_secret']) ? 'bg-success-lt' : 'text-bg-light border' ?>"><?= !empty($client['two_factor_secret']) ? 'Enabled' : 'Disabled' ?></span></td>
                <td class="small"><?= e($client['last_login_at'] ?: 'Never') ?></td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <div class="card">
        <div class="card-header"><h3 class="card-title mb-0">Account Security Actions</h3></div>
        <div class="card-body d-flex flex-wrap gap-2">
          <form method="post" action="<?= e(admin_url("clients/{$cid}/action")) ?>" class="m-0">
            <?= \App\Core\Csrf::field() ?>
            <button type="submit" name="action" value="send_password_reset" class="btn btn-outline-primary btn-sm">Send Password Reset Email</button>
          </form>
          <?php if (!empty($client['two_factor_secret'])): ?>
            <form method="post" action="<?= e(admin_url("clients/{$cid}/action")) ?>" class="m-0">
              <?= \App\Core\Csrf::field() ?>
              <button type="submit" name="action" value="disable_2fa" class="btn btn-outline-danger btn-sm">Disable Client 2FA</button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <div class="col-lg-5">
      <div class="card">
        <div class="card-header"><h3 class="card-title mb-0">Change Client Password</h3></div>
        <div class="card-body">
          <form method="post" action="<?= e(admin_url("clients/{$cid}/action")) ?>">
            <?= \App\Core\Csrf::field() ?>
            <input type="hidden" name="action" value="change_password">
            <div class="mb-3">
              <label class="form-label">New Password (min 6 chars)</label>
              <input type="password" name="new_password" class="form-control form-control-sm" minlength="6" required>
            </div>
            <button type="submit" class="btn btn-primary btn-sm">Update Password</button>
          </form>
        </div>
      </div>
    </div>
  </div>

<?php elseif ($activeTab === 'contacts'): ?>
  <div class="row g-3">
    <div class="col-lg-7">
      <div class="card">
        <div class="card-header"><h3 class="card-title mb-0">Contacts</h3></div>
        <div class="table-responsive">
          <table class="table table-sm align-middle mb-0">
            <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th></th></tr></thead>
            <tbody>
              <?php foreach (($tabData['contacts'] ?? []) as $ct): ?>
                <tr>
                  <td><?= e($ct['first_name'] . ' ' . $ct['last_name']) ?></td>
                  <td><?= e($ct['email']) ?></td>
                  <td><?= e($ct['phone'] ?: '—') ?></td>
                  <td class="text-end">
                    <form method="post" action="<?= e(admin_url("clients/{$cid}/action")) ?>" class="m-0" onsubmit="return confirm('Delete contact?')">
                      <?= \App\Core\Csrf::field() ?>
                      <input type="hidden" name="action" value="delete_contact">
                      <input type="hidden" name="contact_id" value="<?= (int) $ct['id'] ?>">
                      <button type="submit" class="btn btn-sm btn-outline-danger py-0">&times;</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
              <?php if (empty($tabData['contacts'])): ?><tr><td colspan="4" class="text-center text-secondary py-3">No contacts added.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
    <div class="col-lg-5">
      <div class="card">
        <div class="card-header"><h3 class="card-title mb-0">Add Contact</h3></div>
        <div class="card-body">
          <form method="post" action="<?= e(admin_url("clients/{$cid}/contacts")) ?>">
            <?= \App\Core\Csrf::field() ?>
            <div class="mb-2"><label class="form-label">First Name *</label><input type="text" name="first_name" class="form-control" required></div>
            <div class="mb-2"><label class="form-label">Last Name</label><input type="text" name="last_name" class="form-control"></div>
            <div class="mb-2"><label class="form-label">Email *</label><input type="email" name="email" class="form-control" required></div>
            <div class="mb-3"><label class="form-label">Phone</label><input type="text" name="phone" class="form-control"></div>
            <button type="submit" class="btn btn-primary btn-sm">Add Contact</button>
          </form>
        </div>
      </div>
    </div>
  </div>

<?php elseif ($activeTab === 'services'): ?>
  <?php require base_path('templates/admin/clients/tabs/services.php'); ?>
<?php elseif ($activeTab === 'domains'): ?>
  <?php require base_path('templates/admin/clients/tabs/domains.php'); ?>
<?php else: ?>
  <?php require base_path('templates/admin/clients/tabs/billing_support.php'); ?>
<?php endif; ?>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
