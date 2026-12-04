<?php
/** @var array $client @var ?string $success */
ob_start();
?>
<h1 class="h4 fw-semibold mb-3">Edit Account Details</h1>

<?php if (!empty($success)): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<?php $canEmail = \App\Core\Settings::get('allow_client_email_change', '1') === '1'; ?>

<div class="card" style="max-width:720px;">
  <div class="card-body">
    <form method="post" action="<?= e(app_url('client/profile')) ?>">
      <?= \App\Core\Csrf::field() ?>
      <div class="row g-3">
        <div class="col-md-6"><label class="form-label small">First Name</label><input type="text" name="first_name" class="form-control" value="<?= e($client['first_name'] ?? '') ?>" required></div>
        <div class="col-md-6"><label class="form-label small">Last Name</label><input type="text" name="last_name" class="form-control" value="<?= e($client['last_name'] ?? '') ?>"></div>
        <div class="col-md-6"><label class="form-label small">Email Address</label><input type="email" name="email" class="form-control" value="<?= e($client['email'] ?? '') ?>" <?= $canEmail ? 'required' : 'readonly' ?>></div>
        <div class="col-md-6"><label class="form-label small">Company Name</label><input type="text" name="company_name" class="form-control" value="<?= e($client['company_name'] ?? '') ?>"></div>
        <div class="col-md-6"><label class="form-label small">Phone Number</label><input type="text" name="phone" class="form-control" value="<?= e($client['phone'] ?? '') ?>"></div>
        <div class="col-md-6"><label class="form-label small">Address 1</label><input type="text" name="address1" class="form-control" value="<?= e($client['address1'] ?? '') ?>"></div>
        <div class="col-md-6"><label class="form-label small">City</label><input type="text" name="city" class="form-control" value="<?= e($client['city'] ?? '') ?>"></div>
        <div class="col-md-6"><label class="form-label small">Postcode</label><input type="text" name="postcode" class="form-control" value="<?= e($client['postcode'] ?? '') ?>"></div>
      </div>
      <div class="mt-3">
        <button type="submit" class="btn btn-primary btn-sm">Save Changes</button>
      </div>
    </form>
  </div>
</div>
<?php
$content = ob_get_clean();
require \App\Core\Theme::clientLayoutPath();
