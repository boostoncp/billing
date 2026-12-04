<?php
ob_start();
?>
<div class="mx-auto my-3" style="max-width:540px;">
  <div class="card">
    <div class="card-header"><h1 class="card-title">Create Account</h1></div>
    <div class="card-body p-4">
      <?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>
      <form method="post" action="<?= e(app_url('register')) ?>">
        <?= \App\Core\Csrf::field() ?>
        <div class="row g-3">
          <div class="col-md-6"><label class="form-label">First Name *</label><input type="text" name="first_name" class="form-control" required></div>
          <div class="col-md-6"><label class="form-label">Last Name</label><input type="text" name="last_name" class="form-control"></div>
          <div class="col-md-6"><label class="form-label">Company Name</label><input type="text" name="company_name" class="form-control"></div>
          <div class="col-md-6"><label class="form-label">Phone Number</label><input type="text" name="phone" class="form-control"></div>
          <div class="col-12"><label class="form-label">Email Address *</label><input type="email" name="email" class="form-control" required></div>
          <div class="col-12"><label class="form-label">Password *</label><input type="password" name="password" class="form-control" minlength="<?= max(6, (int) \App\Core\Settings::get('password_min_length', '8')) ?>" required></div>
          <?php if (\App\Core\Settings::get('marketing_emails_optin', '1') === '1'): ?>
            <div class="col-12">
              <label class="form-check small"><input type="checkbox" name="marketing_opt_in" value="1" class="form-check-input" checked><span class="form-check-label">Receive occasional product updates &amp; offers</span></label>
            </div>
          <?php endif; ?>
        </div>
        <div class="mt-3"><?= render_captcha_widget() ?></div>
        <button type="submit" class="btn btn-primary w-100 mt-3">Register</button>
      </form>
      <div class="text-center mt-3 small">Already registered? <a href="<?= e(app_url('login')) ?>">Sign In</a></div>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require \App\Core\Theme::clientLayoutPath();
