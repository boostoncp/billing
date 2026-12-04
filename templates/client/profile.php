<?php
ob_start();
?>
<h1 class="h5 fw-semibold mb-3">My Account Details</h1>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<div class="card">
  <div class="card-body">
    <form method="post" action="<?= e(app_url('client/profile')) ?>">
      <?= \App\Core\Csrf::field() ?>
      <div class="row g-3">
        <div class="col-md-6"><label class="form-label">First Name</label><input type="text" name="first_name" class="form-control" value="<?= e($client['first_name']) ?>" required></div>
        <div class="col-md-6"><label class="form-label">Last Name</label><input type="text" name="last_name" class="form-control" value="<?= e($client['last_name']) ?>"></div>
        <div class="col-md-6"><label class="form-label">Company Name</label><input type="text" name="company_name" class="form-control" value="<?= e($client['company_name']) ?>"></div>
        <div class="col-md-6"><label class="form-label">Phone</label><input type="text" name="phone" class="form-control" value="<?= e($client['phone']) ?>"></div>
        <div class="col-md-6"><label class="form-label">Address 1</label><input type="text" name="address1" class="form-control" value="<?= e($client['address1']) ?>"></div>
        <div class="col-md-3"><label class="form-label">City</label><input type="text" name="city" class="form-control" value="<?= e($client['city']) ?>"></div>
        <div class="col-md-3"><label class="form-label">Postcode</label><input type="text" name="postcode" class="form-control" value="<?= e($client['postcode']) ?>"></div>
      </div>
      <div class="mt-3"><button type="submit" class="btn btn-primary btn-sm">Save Changes</button></div>
    </form>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/client/layouts/main.php');
