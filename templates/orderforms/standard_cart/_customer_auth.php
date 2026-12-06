<?php if (empty($client)): $defCountry = \App\Core\Settings::get('default_country', 'BD'); ?>
  <hr class="my-3">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h4 class="h6 fw-semibold mb-0">Customer Account &amp; Billing Details</h4>
    <div class="btn-group btn-group-sm" role="group">
      <button type="button" class="btn btn-primary bb-auth-tab" data-auth="register">Create New Account</button>
      <button type="button" class="btn btn-outline-secondary bb-auth-tab" data-auth="login">Existing Customer</button>
    </div>
  </div>
  <input type="hidden" name="auth_mode" id="bb-auth-mode" value="register">

  <div id="bb-auth-register-pane" class="row g-2">
    <div class="col-md-6"><label class="form-label small mb-1">First Name *</label><input type="text" name="first_name" class="form-control form-control-sm bb-reg-req" required></div>
    <div class="col-md-6"><label class="form-label small mb-1">Last Name</label><input type="text" name="last_name" class="form-control form-control-sm"></div>
    <div class="col-md-6"><label class="form-label small mb-1">Email Address *</label><input type="email" name="email" class="form-control form-control-sm bb-reg-req" required></div>
    <div class="col-md-6"><label class="form-label small mb-1">Phone Number *</label><input type="text" name="phone" class="form-control form-control-sm bb-reg-req" placeholder="+8801..." required></div>
    <div class="col-md-6"><label class="form-label small mb-1">Company Name (Optional)</label><input type="text" name="company_name" class="form-control form-control-sm"></div>
    <div class="col-md-6"><label class="form-label small mb-1">Street Address *</label><input type="text" name="address1" class="form-control form-control-sm bb-reg-req" placeholder="House, Road / Street" required></div>
    <div class="col-md-4"><label class="form-label small mb-1">City *</label><input type="text" name="city" class="form-control form-control-sm bb-reg-req" required></div>
    <div class="col-md-4"><label class="form-label small mb-1">State / Region</label><input type="text" name="state" class="form-control form-control-sm"></div>
    <div class="col-md-4"><label class="form-label small mb-1">Postcode *</label><input type="text" name="postcode" class="form-control form-control-sm bb-reg-req" required></div>
    <div class="col-md-6">
      <label class="form-label small mb-1">Country *</label>
      <select name="country" class="form-select form-select-sm bb-reg-req" required>
        <?php foreach (billing_countries() as $cc => $cn): ?>
          <option value="<?= e($cc) ?>" <?= $defCountry === $cc ? 'selected' : '' ?>><?= e($cn) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-6"><label class="form-label small mb-1">Password *</label><input type="password" name="password" class="form-control form-control-sm bb-reg-req" minlength="<?= max(6, (int) \App\Core\Settings::get('password_min_length', '8')) ?>" required></div>
  </div>

  <div id="bb-auth-login-pane" class="row g-2 d-none">
    <div class="col-md-6"><label class="form-label small mb-1">Account Email *</label><input type="email" name="login_email" class="form-control form-control-sm bb-log-req" placeholder="you@example.com"></div>
    <div class="col-md-6"><label class="form-label small mb-1">Password *</label><input type="password" name="login_password" class="form-control form-control-sm bb-log-req" placeholder="Your account password"></div>
    <div class="col-12 small text-secondary">
      Sign in seamlessly while completing this order. <a href="<?= e(app_url('password/reset')) ?>" target="_blank" class="text-decoration-none">Forgot password?</a>
    </div>
  </div>

  <script>
    (() => {
      const modeIn = document.getElementById('bb-auth-mode');
      const regPane = document.getElementById('bb-auth-register-pane');
      const logPane = document.getElementById('bb-auth-login-pane');
      const tabs = document.querySelectorAll('.bb-auth-tab');
      function switchAuth(mode) {
        const isLogin = mode === 'login';
        if (modeIn) modeIn.value = mode;
        regPane?.classList.toggle('d-none', isLogin);
        logPane?.classList.toggle('d-none', !isLogin);
        document.querySelectorAll('.bb-reg-req').forEach(el => { el.required = !isLogin; });
        document.querySelectorAll('.bb-log-req').forEach(el => { el.required = isLogin; });
        tabs.forEach(t => {
          const on = t.dataset.auth === mode;
          t.classList.toggle('btn-primary', on);
          t.classList.toggle('btn-outline-secondary', !on);
        });
      }
      tabs.forEach(t => t.addEventListener('click', () => switchAuth(t.dataset.auth)));
    })();
  </script>
<?php endif; ?>
