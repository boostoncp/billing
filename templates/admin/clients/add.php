<?php
ob_start();
?>
<div class="d-flex align-items-center justify-content-between mb-3">
  <h1 class="h5 fw-semibold mb-0">Add New Client</h1>
  <a href="<?= e(admin_url('clients')) ?>" class="btn btn-sm btn-outline-secondary">&larr; Back to Clients</a>
</div>

<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<div class="card">
  <div class="card-body">
    <form method="post" action="<?= e(admin_url('clients/add')) ?>">
      <?= \App\Core\Csrf::field() ?>
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">First Name *</label>
          <input type="text" name="first_name" class="form-control" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">Last Name</label>
          <input type="text" name="last_name" class="form-control">
        </div>
        <div class="col-md-6">
          <label class="form-label">Company Name</label>
          <input type="text" name="company_name" class="form-control">
        </div>
        <div class="col-md-6">
          <label class="form-label">Email Address *</label>
          <input type="email" name="email" class="form-control" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">Password (leave blank to auto-generate)</label>
          <input type="password" name="password" class="form-control">
        </div>
        <div class="col-md-6">
          <label class="form-label">Phone Number</label>
          <input type="text" name="phone" class="form-control" placeholder="+880...">
        </div>
        <div class="col-md-6">
          <label class="form-label">Address 1</label>
          <input type="text" name="address1" class="form-control">
        </div>
        <div class="col-md-6">
          <label class="form-label">Address 2</label>
          <input type="text" name="address2" class="form-control">
        </div>
        <div class="col-md-4">
          <label class="form-label">City</label>
          <input type="text" name="city" class="form-control">
        </div>
        <div class="col-md-4">
          <label class="form-label">State/Region</label>
          <input type="text" name="state" class="form-control">
        </div>
        <div class="col-md-4">
          <label class="form-label">Postcode</label>
          <input type="text" name="postcode" class="form-control">
        </div>
        <div class="col-md-4">
          <label class="form-label">Country (ISO2)</label>
          <input type="text" name="country" class="form-control" value="BD" maxlength="2">
        </div>
        <div class="col-md-4">
          <label class="form-label">Currency</label>
          <select name="currency_id" class="form-select">
            <?php foreach (($currencies ?? []) as $cur): ?>
              <option value="<?= (int) $cur['id'] ?>"><?= e($cur['code']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label">Status</label>
          <select name="status" class="form-select">
            <option value="Active">Active</option>
            <option value="Inactive">Inactive</option>
            <option value="Closed">Closed</option>
          </select>
        </div>
      </div>
      <div class="mt-4 d-flex justify-content-end gap-2">
        <a href="<?= e(admin_url('clients')) ?>" class="btn btn-outline-secondary">Cancel</a>
        <button type="submit" class="btn btn-primary">Add Client</button>
      </div>
    </form>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
