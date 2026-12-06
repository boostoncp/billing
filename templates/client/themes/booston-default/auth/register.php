<?php
ob_start();
$defCountry = \App\Core\Settings::get('default_country', 'BD');
?>
<div class="mx-auto my-3" style="max-width:660px;">
  <?php require __DIR__ . '/_brand_logo.php'; ?>
  <div class="card">
    <div class="card-header"><h1 class="card-title mb-0">Create Client Account</h1></div>
    <div class="card-body p-4">
      <?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>
      <form method="post" action="<?= e(app_url('register')) ?>">
        <?= \App\Core\Csrf::field() ?>
        <div class="fw-semibold small text-secondary text-uppercase mb-2">Personal Information</div>
        <div class="row g-3 mb-4">
          <div class="col-md-6"><label class="form-label small fw-medium">First Name *</label><input type="text" name="first_name" class="form-control" required></div>
          <div class="col-md-6"><label class="form-label small fw-medium">Last Name</label><input type="text" name="last_name" class="form-control"></div>
          <div class="col-md-6"><label class="form-label small fw-medium">Email Address *</label><input type="email" name="email" class="form-control" required></div>
          <div class="col-md-6"><label class="form-label small fw-medium">Phone Number *</label><input type="text" name="phone" class="form-control" placeholder="+8801..." required></div>
        </div>

        <div class="fw-semibold small text-secondary text-uppercase mb-2">Billing Address</div>
        <div class="row g-3 mb-4">
          <div class="col-12"><label class="form-label small fw-medium">Company Name (Optional)</label><input type="text" name="company_name" class="form-control"></div>
          <div class="col-md-6"><label class="form-label small fw-medium">Street Address *</label><input type="text" name="address1" class="form-control" placeholder="House, Road / Street" required></div>
          <div class="col-md-6"><label class="form-label small fw-medium">Address 2 (Optional)</label><input type="text" name="address2" class="form-control" placeholder="Apartment, suite, floor"></div>
          <div class="col-md-4"><label class="form-label small fw-medium">City *</label><input type="text" name="city" class="form-control" required></div>
          <div class="col-md-4"><label class="form-label small fw-medium">State / Region</label><input type="text" name="state" class="form-control"></div>
          <div class="col-md-4"><label class="form-label small fw-medium">Postcode / ZIP *</label><input type="text" name="postcode" class="form-control" required></div>
          <div class="col-12">
            <label class="form-label small fw-medium">Country *</label>
            <select name="country" class="form-select" required>
              <?php foreach (billing_countries() as $cc => $cn): ?>
                <option value="<?= e($cc) ?>" <?= $defCountry === $cc ? 'selected' : '' ?>><?= e($cn) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="fw-semibold small text-secondary text-uppercase mb-2">Account Security</div>
        <div class="row g-3">
          <div class="col-md-6"><label class="form-label small fw-medium">Password *</label><input type="password" name="password" class="form-control" minlength="<?= max(6, (int) \App\Core\Settings::get('password_min_length', '8')) ?>" required></div>
          <div class="col-md-6"><label class="form-label small fw-medium">Confirm Password *</label><input type="password" name="password_confirm" class="form-control" minlength="<?= max(6, (int) \App\Core\Settings::get('password_min_length', '8')) ?>" required></div>
          <?php if (\App\Core\Settings::get('marketing_emails_optin', '1') === '1'): ?>
            <div class="col-12">
              <label class="form-check small"><input type="checkbox" name="marketing_opt_in" value="1" class="form-check-input" checked><span class="form-check-label">Receive occasional product updates &amp; offers</span></label>
            </div>
          <?php endif; ?>
        </div>
        <div class="mt-3"><?= render_captcha_widget() ?></div>
        <button type="submit" class="btn btn-primary w-100 mt-3">Register Account</button>
      </form>
      <div class="text-center mt-3 small">Already registered? <a href="<?= e(app_url('login')) ?>">Sign In</a></div>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require \App\Core\Theme::clientLayoutPath();
