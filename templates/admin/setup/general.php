<?php
ob_start();
$s = $settings ?? [];
$v = static fn(string $key, string $default = ''): string => (string) ($s[$key] ?? $default);
$isOn = static fn(string $key, string $default = '0'): bool => ($s[$key] ?? $default) === '1';
$activeTab = $activeTab ?? 'general';
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">General Settings</h1>
    <div class="small text-secondary">Configure core billing, localisation, ordering, domains, mail, support, invoices, credit, affiliates, security, and integrations.</div>
  </div>
  <a href="<?= e(admin_url('setup')) ?>" class="btn btn-sm btn-outline-secondary">&larr; System Settings</a>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<form method="post" action="<?= e(admin_url('setup/general')) ?>" enctype="multipart/form-data" id="bb-general-form">
  <?= \App\Core\Csrf::field() ?>
  <input type="hidden" name="_active_tab" id="bb-active-tab-input" value="<?= e($activeTab) ?>">

  <!-- WHMCS 1:1 12-Tab Strip (Priority-Plus) -->
  <div class="bb-tabs-wrap">
    <ul class="nav nav-tabs" id="bbGeneralTabs" role="tablist">
      <?php foreach ($tabs as $tKey => $tLabel): ?>
        <li class="nav-item" role="presentation">
          <a href="#pane-<?= e($tKey) ?>"
             class="nav-link <?= $activeTab === $tKey ? 'active fw-medium' : '' ?>"
             data-bs-toggle="tab"
             data-bs-target="#pane-<?= e($tKey) ?>"
             data-tab-key="<?= e($tKey) ?>"
             role="tab">
            <?= e($tLabel) ?>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>
    <div class="dropdown bb-tabs-more d-none pb-1">
      <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-label="More Settings Tabs"></button>
      <ul class="dropdown-menu dropdown-menu-end bb-tabs-more-menu"></ul>
    </div>
  </div>

  <div class="card">
    <div class="card-body">
      <div class="tab-content" id="bbGeneralTabContent">

        <!-- 1. GENERAL -->
        <div class="tab-pane fade <?= $activeTab === 'general' ? 'show active' : '' ?>" id="pane-general" role="tabpanel">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Company Name</label>
              <input type="text" name="company_name" class="form-control" value="<?= e($v('company_name', 'Booston Billing')) ?>" required>
              <div class="form-text">Your company name as displayed throughout client emails, invoices, and titles.</div>
            </div>
            <div class="col-md-6">
              <label class="form-label">Email Address</label>
              <input type="email" name="system_email" class="form-control" value="<?= e($v('system_email')) ?>">
              <div class="form-text">Default system email address used for admin notifications and replies.</div>
            </div>
            <div class="col-md-6">
              <label class="form-label">Support Phone</label>
              <input type="text" name="support_phone" class="form-control" value="<?= e($v('support_phone')) ?>" placeholder="+880 1800-000000">
              <div class="form-text">Displayed dynamically in the header top bar &amp; footer contact block.</div>
            </div>
            <div class="col-md-6">
              <label class="form-label">Support Tagline</label>
              <input type="text" name="support_tagline" class="form-control" value="<?= e($v('support_tagline', '24x7 Technical Support')) ?>" placeholder="24x7 Technical Support">
              <div class="form-text">Short support badge shown in header/footer utility bars.</div>
            </div>
            <div class="col-md-6">
              <label class="form-label">Domain</label>
              <input type="text" name="domain" class="form-control" value="<?= e($v('domain')) ?>" placeholder="https://example.com">
              <div class="form-text">URL to your main website homepage.</div>
            </div>
            <div class="col-md-6">
              <label class="form-label">Billing System URL</label>
              <input type="url" name="system_url" class="form-control" value="<?= e($v('system_url', app_url())) ?>" required>
              <div class="form-text">URL to your Booston Billing installation (no trailing slash).</div>
            </div>
            <div class="col-md-6">
              <label class="form-label">Primary / Light-BG Logo</label>
              <div class="input-group mb-1">
                <input type="text" name="logo_url" class="form-control" value="<?= e($v('logo_url')) ?>" placeholder="https://example.com/logo-dark-text.png">
                <?php if ($v('logo_url') !== ''):
                  $previewLogo = preg_match('#^https?://#i', $v('logo_url')) ? $v('logo_url') : app_url(ltrim($v('logo_url'), '/'));
                ?>
                  <span class="input-group-text p-1 bg-white"><img src="<?= e($previewLogo) ?>" alt="Light Logo" style="max-height:24px;width:auto;"></span>
                <?php endif; ?>
              </div>
              <input type="file" name="logo_file" accept="image/png,image/jpeg,image/webp,image/svg+xml" class="form-control form-control-sm">
              <div class="form-text">Used on white/light backgrounds (Modern Light header, Light Mode &amp; fallback).</div>
            </div>
            <div class="col-md-6">
              <label class="form-label">Navbar / Dark-BG Logo</label>
              <div class="input-group mb-1">
                <input type="text" name="logo_dark_url" class="form-control" value="<?= e($v('logo_dark_url')) ?>" placeholder="https://example.com/logo-white-text.png">
                <?php if ($v('logo_dark_url') !== ''):
                  $previewDarkLogo = preg_match('#^https?://#i', $v('logo_dark_url')) ? $v('logo_dark_url') : app_url(ltrim($v('logo_dark_url'), '/'));
                ?>
                  <span class="input-group-text p-1" style="background:#0f2c59;"><img src="<?= e($previewDarkLogo) ?>" alt="Dark Logo" style="max-height:24px;width:auto;"></span>
                <?php endif; ?>
              </div>
              <input type="file" name="logo_dark_file" accept="image/png,image/jpeg,image/webp,image/svg+xml" class="form-control form-control-sm">
              <div class="form-text">Used on Dark Blue Client Navbar &amp; Dark Mode pages (white logos go here). Falls back to Primary if blank.</div>
            </div>
            <div class="col-md-6">
              <label class="form-label">Client Login &amp; Auth Logo <span class="text-secondary fw-normal small">(Optional)</span></label>
              <div class="input-group mb-1">
                <input type="text" name="auth_logo_url" class="form-control" value="<?= e($v('auth_logo_url')) ?>" placeholder="Blank = auto switch Light / Dark logo">
                <?php if ($v('auth_logo_url') !== ''):
                  $previewAuthLogo = preg_match('#^https?://#i', $v('auth_logo_url')) ? $v('auth_logo_url') : app_url(ltrim($v('auth_logo_url'), '/'));
                ?>
                  <span class="input-group-text p-1 bg-white"><img src="<?= e($previewAuthLogo) ?>" alt="Auth Logo" style="max-height:24px;width:auto;"></span>
                <?php endif; ?>
              </div>
              <input type="file" name="auth_logo_file" accept="image/png,image/jpeg,image/webp,image/svg+xml" class="form-control form-control-sm">
              <div class="form-text">Shown above Client Login, Register, Forgot Password &amp; 2FA cards. If blank, auto-picks Light/Dark logo.</div>
            </div>
            <div class="col-md-6">
              <label class="form-label">Invoice &amp; Email Logo <span class="text-secondary fw-normal small">(Optional)</span></label>
              <div class="input-group mb-1">
                <input type="text" name="invoice_logo_url" class="form-control" value="<?= e($v('invoice_logo_url')) ?>" placeholder="Blank = uses Primary Light-BG logo">
                <?php if ($v('invoice_logo_url') !== ''):
                  $previewInvLogo = preg_match('#^https?://#i', $v('invoice_logo_url')) ? $v('invoice_logo_url') : app_url(ltrim($v('invoice_logo_url'), '/'));
                ?>
                  <span class="input-group-text p-1 bg-white"><img src="<?= e($previewInvLogo) ?>" alt="Invoice Logo" style="max-height:24px;width:auto;"></span>
                <?php endif; ?>
              </div>
              <input type="file" name="invoice_logo_file" accept="image/png,image/jpeg,image/webp,image/svg+xml" class="form-control form-control-sm">
              <div class="form-text">Used on Printable Invoices (white paper), Admin Invoice View &amp; outgoing Emails.</div>
            </div>
            <div class="col-md-6">
              <label class="form-label">Favicon URL / Upload</label>
              <div class="input-group mb-1">
                <input type="text" name="favicon_url" class="form-control" value="<?= e($v('favicon_url')) ?>" placeholder="https://example.com/favicon.png">
                <?php if ($v('favicon_url') !== ''):
                  $previewFav = preg_match('#^https?://#i', $v('favicon_url')) ? $v('favicon_url') : app_url(ltrim($v('favicon_url'), '/'));
                ?>
                  <span class="input-group-text p-1 bg-white"><img src="<?= e($previewFav) ?>" alt="Favicon" style="max-height:20px;width:auto;"></span>
                <?php endif; ?>
              </div>
              <input type="file" name="favicon_file" accept="image/png,image/x-icon,image/webp,image/svg+xml" class="form-control form-control-sm">
              <div class="form-text">Browser tab favicon for Frontend &amp; Client Area (independent of Admin logo).</div>
            </div>
            <div class="col-md-6">
              <label class="form-label">Records to Display per Page</label>
              <input type="number" min="10" max="500" name="records_per_page" class="form-control" value="<?= e($v('records_per_page', '25')) ?>">
              <div class="form-text">Default table pagination limit across admin lists &amp; activity logs.</div>
            </div>
            <div class="col-12">
              <label class="form-label">Pay To Text</label>
              <textarea name="pay_to_text" rows="2" class="form-control" placeholder="Company Name, Tax ID, Bank Account / Remittance Instructions..."><?= e($v('pay_to_text')) ?></textarea>
              <div class="form-text">Text shown in the invoice header / payment details block on printable invoices.</div>
            </div>

            <div class="col-12"><hr class="my-1"><h4 class="h6 fw-semibold mb-0">Themes &amp; Appearance</h4></div>
            <div class="col-md-4">
              <label class="form-label">Frontend Theme (<code>templates/frontend/</code>)</label>
              <select name="frontend_theme" class="form-select">
                <?php foreach (($frontendThemes ?? ['default']) as $ft): ?>
                  <option value="<?= e($ft) ?>" <?= $v('frontend_theme', 'default') === $ft ? 'selected' : '' ?>><?= e($ft) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">Client Area Template (<code>templates/client/themes/</code>)</label>
              <select name="client_theme" class="form-select">
                <?php foreach (($clientThemes ?? ['booston-default']) as $ct): ?>
                  <option value="<?= e($ct) ?>" <?= $v('client_theme', 'booston-default') === $ct ? 'selected' : '' ?>><?= e($ct) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">Default UI Mode</label>
              <select name="default_theme" class="form-select">
                <option value="light" <?= $v('default_theme', 'light') === 'light' ? 'selected' : '' ?>>Light</option>
                <option value="dark" <?= $v('default_theme', 'light') === 'dark' ? 'selected' : '' ?>>Dark</option>
              </select>
            </div>

            <div class="col-12">
              <label class="form-label fw-semibold">Multi-Header Design (Client Area &amp; Order Form)</label>
              <div class="row g-2">
                <?php
                  $hdrCur = $v('header_style', 'classic');
                  $hdrOpts = [
                    'classic'      => ['title' => 'Classic Navy', 'desc' => 'Dark navy bar with crisp white nav', 'bg' => '#0f2c59', 'bar' => '#ffffff', 'top' => false, 'center' => false],
                    'modern_light' => ['title' => 'Modern Light + Topbar', 'desc' => 'Utility top strip + clean sticky white navbar', 'bg' => '#ffffff', 'bar' => '#0f2c59', 'top' => true, 'center' => false],
                    'centered_pro' => ['title' => 'Centered Brand Pro', 'desc' => 'Centered logo + balanced menu row', 'bg' => '#1e293b', 'bar' => '#ffffff', 'top' => false, 'center' => true],
                    'gradient_hero'=> ['title' => 'Gradient Indigo', 'desc' => 'Modern indigo-to-blue gradient header', 'bg' => 'linear-gradient(135deg,#1e3a8a,#4f46e5)', 'bar' => '#ffffff', 'top' => true, 'center' => false],
                  ];
                  foreach ($hdrOpts as $hk => $ho):
                    $chk = $hdrCur === $hk;
                ?>
                  <div class="col-sm-6 col-lg-3">
                    <label class="d-block border rounded p-2 h-100 <?= $chk ? 'border-primary bg-primary-subtle bg-opacity-10' : '' ?>" style="cursor:pointer;">
                      <div class="border rounded overflow-hidden mb-2" style="height:56px;background:#f8fafc;">
                        <?php if ($ho['top']): ?>
                          <div style="height:12px;background:#0f172a;opacity:.85;"></div>
                        <?php endif; ?>
                        <div class="d-flex align-items-center <?= $ho['center'] ? 'justify-content-center' : 'justify-content-between' ?> px-2" style="height:<?= $ho['top'] ? '44px' : '56px' ?>;background:<?= $ho['bg'] ?>;">
                          <span style="display:inline-block;width:34px;height:8px;border-radius:3px;background:<?= $ho['bar'] ?>;"></span>
                          <?php if (!$ho['center']): ?>
                            <span class="d-flex gap-1">
                              <span style="display:inline-block;width:16px;height:5px;border-radius:2px;background:<?= $ho['bar'] ?>;opacity:.65;"></span>
                              <span style="display:inline-block;width:16px;height:5px;border-radius:2px;background:<?= $ho['bar'] ?>;opacity:.65;"></span>
                              <span style="display:inline-block;width:16px;height:5px;border-radius:2px;background:<?= $ho['bar'] ?>;opacity:.65;"></span>
                            </span>
                          <?php endif; ?>
                        </div>
                      </div>
                      <div class="form-check mb-0">
                        <input type="radio" name="header_style" value="<?= e($hk) ?>" class="form-check-input" <?= $chk ? 'checked' : '' ?>>
                        <span class="form-check-label fw-semibold small"><?= e($ho['title']) ?></span>
                      </div>
                      <div class="text-secondary" style="font-size:11px;"><?= e($ho['desc']) ?></div>
                    </label>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>

            <div class="col-12"><hr class="my-1"><h4 class="h6 fw-semibold mb-0">Storefront Footer &amp; Promo Banner (Theme Dynamic Fields)</h4></div>
            <div class="col-md-6">
              <label class="form-label">Footer Company Description</label>
              <textarea name="footer_about" rows="2" class="form-control" placeholder="High-speed NVMe SSD Web Hosting solutions for your business..."><?= e($v('footer_about')) ?></textarea>
            </div>
            <div class="col-md-3">
              <label class="form-label">Footer Trust Badge</label>
              <input type="text" name="footer_partner_badge" class="form-control" value="<?= e($v('footer_partner_badge', 'VERIFIED PARTNER')) ?>">
            </div>
            <div class="col-md-3">
              <label class="form-label">Promo Badge</label>
              <input type="text" name="footer_promo_badge" class="form-control" value="<?= e($v('footer_promo_badge', 'EXCLUSIVE OFFER')) ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label">Promo Banner Title</label>
              <input type="text" name="footer_promo_title" class="form-control" value="<?= e($v('footer_promo_title', 'Host Your Website on Premium NVMe SSD Servers!')) ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label">Promo Banner Subtitle</label>
              <input type="text" name="footer_promo_desc" class="form-control" value="<?= e($v('footer_promo_desc', 'Fast, secure, and reliable web hosting with instant provisioning.')) ?>">
            </div>
            <div class="col-md-2">
              <label class="form-label">Promo CTA Label</label>
              <input type="text" name="footer_promo_cta" class="form-control" value="<?= e($v('footer_promo_cta', 'Get Started Now')) ?>">
            </div>
            <div class="col-md-2">
              <label class="form-label">Promo CTA URL</label>
              <input type="text" name="footer_promo_url" class="form-control" value="<?= e($v('footer_promo_url', '/cart')) ?>">
            </div>

            <div class="col-12"><hr class="my-1"><h4 class="h6 fw-semibold mb-0">Maintenance Mode</h4></div>
            <div class="col-md-4">
              <label class="form-check form-switch mt-2">
                <input type="checkbox" name="maintenance_mode" value="1" class="form-check-input" <?= $isOn('maintenance_mode', '0') ? 'checked' : '' ?>>
                <span class="form-check-label fw-medium">Enable Maintenance Mode</span>
              </label>
              <div class="form-text">Blocks public storefront &amp; client portal with HTTP 503 while Admins remain logged in.</div>
            </div>
            <div class="col-md-4">
              <label class="form-label">Maintenance Message</label>
              <textarea name="maintenance_message" rows="2" class="form-control"><?= e($v('maintenance_message', 'We are currently performing scheduled maintenance. Please check back shortly.')) ?></textarea>
            </div>
            <div class="col-md-4">
              <label class="form-label">Maintenance Redirect URL (Optional)</label>
              <input type="text" name="maintenance_redirect_url" class="form-control" value="<?= e($v('maintenance_redirect_url')) ?>" placeholder="https://status.example.com">
            </div>
          </div>
        </div>

        <!-- 2. LOCALISATION -->
        <div class="tab-pane fade <?= $activeTab === 'localisation' ? 'show active' : '' ?>" id="pane-localisation" role="tabpanel">
          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label">System Charset</label>
              <input type="text" name="charset" class="form-control" value="<?= e($v('charset', 'UTF-8')) ?>">
              <div class="form-text">Default: UTF-8. Applied via PHP default_charset header.</div>
            </div>
            <div class="col-md-4">
              <label class="form-label">Global Date Format</label>
              <select name="date_format" class="form-select">
                <?php foreach (['Y-m-d' => 'YYYY-MM-DD (2026-12-04)', 'd/m/Y' => 'DD/MM/YYYY (04/12/2026)', 'm/d/Y' => 'MM/DD/YYYY (12/04/2026)', 'd.m.Y' => 'DD.MM.YYYY (04.12.2026)', 'j M Y' => 'j M Y (4 Dec 2026)'] as $df => $dl): ?>
                  <option value="<?= e($df) ?>" <?= $v('date_format', 'Y-m-d') === $df ? 'selected' : '' ?>><?= e($dl) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">Client Date Format</label>
              <select name="client_date_format" class="form-select">
                <option value="same" <?= $v('client_date_format', 'same') === 'same' ? 'selected' : '' ?>>Same as Global Date Format</option>
                <?php foreach (['d/m/Y' => '04/12/2026 (DD/MM/YYYY)', 'm/d/Y' => '12/04/2026 (MM/DD/YYYY)', 'Y-m-d' => '2026-12-04 (YYYY-MM-DD)', 'M j, Y' => 'Dec 4, 2026'] as $cf => $cl): ?>
                  <option value="<?= e($cf) ?>" <?= $v('client_date_format', 'same') === $cf ? 'selected' : '' ?>><?= e($cl) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Default Country</label>
              <select name="default_country" class="form-select">
                <?php foreach (['BD' => 'Bangladesh (BD)', 'US' => 'United States (US)', 'GB' => 'United Kingdom (GB)', 'CA' => 'Canada (CA)', 'AU' => 'Australia (AU)', 'IN' => 'India (IN)', 'SG' => 'Singapore (SG)', 'DE' => 'Germany (DE)', 'AE' => 'United Arab Emirates (AE)'] as $cc => $cn): ?>
                  <option value="<?= e($cc) ?>" <?= $v('default_country', 'BD') === $cc ? 'selected' : '' ?>><?= e($cn) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Default Language</label>
              <select name="default_language" class="form-select">
                <option value="english" <?= $v('default_language', 'english') === 'english' ? 'selected' : '' ?>>English</option>
                <option value="bengali" <?= $v('default_language', 'english') === 'bengali' ? 'selected' : '' ?>>Bengali</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-check form-switch">
                <input type="checkbox" name="enable_language_menu" value="1" class="form-check-input" <?= $isOn('enable_language_menu', '1') ? 'checked' : '' ?>>
                <span class="form-check-label">Allow users to change language in the Client Area</span>
              </label>
            </div>
            <div class="col-md-6">
              <label class="form-check form-switch">
                <input type="checkbox" name="phone_cc_input" value="1" class="form-check-input" <?= $isOn('phone_cc_input', '1') ? 'checked' : '' ?>>
                <span class="form-check-label">Automatically format international phone numbers with country dial prefix</span>
              </label>
            </div>
          </div>
        </div>

        <!-- 3. ORDERING -->
        <div class="tab-pane fade <?= $activeTab === 'ordering' ? 'show active' : '' ?>" id="pane-ordering" role="tabpanel">
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label fw-semibold">Default Order Form Template (<code>templates/orderforms/</code>)</label>
              <div class="row g-3">
                <?php
                  $ofCur = $v('orderform_template', 'standard_cart');
                  $ofMeta = [
                    'standard_cart'     => ['title' => 'Standard Cart', 'desc' => 'Classic WHMCS product grid + domain bar'],
                    'modern_comparison' => ['title' => 'Premium Comparison', 'desc' => 'Dark header pricing columns + featured highlight'],
                    'pure_comparison'   => ['title' => 'Pure Comparison', 'desc' => 'Clean side-by-side plan comparison matrix'],
                    'cloud_slider'      => ['title' => 'Cloud Slider', 'desc' => 'Interactive slider to pick plan & specs live'],
                  ];
                  $ofList = array_unique(array_merge(['standard_cart', 'modern_comparison', 'pure_comparison', 'cloud_slider'], (array) ($orderForms ?? [])));
                  foreach ($ofList as $of):
                    $m = $ofMeta[$of] ?? ['title' => ucwords(str_replace('_', ' ', $of)), 'desc' => 'Custom order form template'];
                    $chk = $ofCur === $of;
                ?>
                  <div class="col-sm-6 col-lg-3">
                    <label class="d-block border rounded p-2 h-100 <?= $chk ? 'border-primary bg-primary-subtle bg-opacity-10' : '' ?>" style="cursor:pointer;">
                      <div class="border rounded bg-white p-2 mb-2 d-flex align-items-center justify-content-center" style="height:92px;">
                        <?php if ($of === 'modern_comparison'): ?>
                          <div class="d-flex align-items-end gap-1 w-100 justify-content-center">
                            <div class="border rounded" style="width:26%;height:56px;background:#f8fafc;"><div style="height:20px;background:#1e40af;"></div></div>
                            <div class="border border-primary rounded shadow-sm" style="width:30%;height:70px;background:#ffffff;"><div style="height:24px;background:#0f2c59;"></div></div>
                            <div class="border rounded" style="width:26%;height:56px;background:#f8fafc;"><div style="height:20px;background:#1e40af;"></div></div>
                          </div>
                        <?php elseif ($of === 'pure_comparison'): ?>
                          <div class="d-flex gap-1 w-100 justify-content-center">
                            <div class="border rounded" style="width:22%;height:64px;background:#fefce8;"></div>
                            <div class="border border-danger rounded" style="width:24%;height:68px;background:#fff1f2;"><div style="height:8px;background:#dc2626;"></div></div>
                            <div class="border rounded" style="width:22%;height:64px;background:#fefce8;"></div>
                            <div class="border rounded" style="width:22%;height:64px;background:#fefce8;"></div>
                          </div>
                        <?php elseif ($of === 'cloud_slider'): ?>
                          <div class="w-100 px-2">
                            <div style="height:6px;background:#22c55e;border-radius:4px;position:relative;margin-bottom:10px;"><span style="position:absolute;right:25%;top:-4px;width:14px;height:14px;border-radius:50%;background:#fff;border:2px solid #0f2c59;"></span></div>
                            <div class="d-flex justify-content-between gap-1"><div class="border rounded bg-light" style="height:26px;flex:1;"></div><div class="rounded" style="height:26px;width:32px;background:#0284c7;"></div></div>
                          </div>
                        <?php else: ?>
                          <div class="row g-1 w-100">
                            <div class="col-4"><div class="border rounded bg-light" style="height:62px;"><div style="height:14px;background:#0f2c59;"></div></div></div>
                            <div class="col-4"><div class="border rounded bg-light" style="height:62px;"><div style="height:14px;background:#0f2c59;"></div></div></div>
                            <div class="col-4"><div class="border rounded bg-light" style="height:62px;"><div style="height:14px;background:#0f2c59;"></div></div></div>
                          </div>
                        <?php endif; ?>
                      </div>
                      <div class="form-check mb-0">
                        <input type="radio" name="orderform_template" value="<?= e($of) ?>" class="form-check-input" <?= $chk ? 'checked' : '' ?>>
                        <span class="form-check-label fw-semibold small"><?= e($m['title']) ?></span>
                      </div>
                      <div class="text-secondary" style="font-size:11px;"><?= e($m['desc']) ?></div>
                    </label>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
            <div class="col-md-6">
              <label class="form-label">Auto Redirect on Checkout</label>
              <select name="auto_redirect_checkout" class="form-select">
                <option value="invoice" <?= $v('auto_redirect_checkout', 'invoice') === 'invoice' ? 'selected' : '' ?>>Automatically take the user to the invoice</option>
                <option value="gateway" <?= $v('auto_redirect_checkout', 'invoice') === 'gateway' ? 'selected' : '' ?>>Automatically forward the user to the payment gateway</option>
                <option value="complete" <?= $v('auto_redirect_checkout', 'invoice') === 'complete' ? 'selected' : '' ?>>Just show the order completed page</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Terms of Service URL</label>
              <input type="text" name="tos_url" class="form-control" value="<?= e($v('tos_url')) ?>" placeholder="https://example.com/terms">
            </div>
            <div class="col-md-6 d-flex align-items-end">
              <label class="form-check form-switch mb-2">
                <input type="checkbox" name="enable_tos" value="1" class="form-check-input" <?= $isOn('enable_tos', '0') ? 'checked' : '' ?>>
                <span class="form-check-label">Require Terms of Service Acceptance on Checkout</span>
              </label>
            </div>
            <div class="col-md-6">
              <label class="form-check form-switch">
                <input type="checkbox" name="allow_order_notes" value="1" class="form-check-input" <?= $isOn('allow_order_notes', '1') ? 'checked' : '' ?>>
                <span class="form-check-label">Allow Order Notes / Additional Information at Checkout</span>
              </label>
            </div>
            <div class="col-md-6">
              <label class="form-check form-switch">
                <input type="checkbox" name="block_existing_domains" value="1" class="form-check-input" <?= $isOn('block_existing_domains', '0') ? 'checked' : '' ?>>
                <span class="form-check-label">Block Existing Domains already active in system during order</span>
              </label>
            </div>
            <div class="col-md-6">
              <label class="form-check form-switch">
                <input type="checkbox" name="only_auto_provision_existing" value="1" class="form-check-input" <?= $isOn('only_auto_provision_existing', '0') ? 'checked' : '' ?>>
                <span class="form-check-label">Only Auto Provision for Existing Active Clients (require manual review for new signups)</span>
              </label>
            </div>
            <div class="col-md-6">
              <label class="form-check form-switch">
                <input type="checkbox" name="enable_cart_recommendations" value="1" class="form-check-input" <?= $isOn('enable_cart_recommendations', '1') ? 'checked' : '' ?>>
                <span class="form-check-label">Display Product Addons / Cross-Sells during Checkout</span>
              </label>
            </div>
          </div>
        </div>

        <!-- 4. DOMAINS -->
        <div class="tab-pane fade <?= $activeTab === 'domains' ? 'show active' : '' ?>" id="pane-domains" role="tabpanel">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-check form-switch">
                <input type="checkbox" name="allow_domain_register" value="1" class="form-check-input" <?= $isOn('allow_domain_register', '1') ? 'checked' : '' ?>>
                <span class="form-check-label">Allow clients to register domains with you</span>
              </label>
            </div>
            <div class="col-md-6">
              <label class="form-check form-switch">
                <input type="checkbox" name="allow_domain_transfer" value="1" class="form-check-input" <?= $isOn('allow_domain_transfer', '1') ? 'checked' : '' ?>>
                <span class="form-check-label">Allow clients to transfer a domain to you</span>
              </label>
            </div>
            <div class="col-md-6">
              <label class="form-check form-switch">
                <input type="checkbox" name="allow_own_domain" value="1" class="form-check-input" <?= $isOn('allow_own_domain', '1') ? 'checked' : '' ?>>
                <span class="form-check-label">Allow clients to use their own existing domain</span>
              </label>
            </div>
            <div class="col-md-6">
              <label class="form-check form-switch">
                <input type="checkbox" name="allow_idn_domains" value="1" class="form-check-input" <?= $isOn('allow_idn_domains', '1') ? 'checked' : '' ?>>
                <span class="form-check-label">Allow Internationalized Domain Names (IDN)</span>
              </label>
            </div>

            <div class="col-12"><hr class="my-1"><h4 class="h6 fw-semibold mb-0">Default Nameservers</h4></div>
            <div class="col-md-3"><label class="form-label">Default Nameserver 1</label><input type="text" name="default_ns1" class="form-control" value="<?= e($v('default_ns1', 'ns1.boostonserver.com')) ?>"></div>
            <div class="col-md-3"><label class="form-label">Default Nameserver 2</label><input type="text" name="default_ns2" class="form-control" value="<?= e($v('default_ns2', 'ns2.boostonserver.com')) ?>"></div>
            <div class="col-md-3"><label class="form-label">Default Nameserver 3</label><input type="text" name="default_ns3" class="form-control" value="<?= e($v('default_ns3')) ?>"></div>
            <div class="col-md-3"><label class="form-label">Default Nameserver 4</label><input type="text" name="default_ns4" class="form-control" value="<?= e($v('default_ns4')) ?>"></div>

            <div class="col-12"><hr class="my-1"><h4 class="h6 fw-semibold mb-0">Domain Addons &amp; Pricing</h4></div>
            <div class="col-md-4">
              <div class="border rounded p-2 bg-body-tertiary">
                <label class="form-check form-switch mb-2">
                  <input type="checkbox" name="domain_dns_enabled" value="1" class="form-check-input" <?= $isOn('domain_dns_enabled', '1') ? 'checked' : '' ?>>
                  <span class="form-check-label fw-medium">Offer DNS Management</span>
                </label>
                <label class="form-label small mb-1">Yearly Price (0 = Free)</label>
                <input type="number" step="0.01" min="0" name="domain_dns_price" class="form-control form-control-sm" value="<?= e($v('domain_dns_price', '0.00')) ?>">
              </div>
            </div>
            <div class="col-md-4">
              <div class="border rounded p-2 bg-body-tertiary">
                <label class="form-check form-switch mb-2">
                  <input type="checkbox" name="domain_email_enabled" value="1" class="form-check-input" <?= $isOn('domain_email_enabled', '1') ? 'checked' : '' ?>>
                  <span class="form-check-label fw-medium">Offer Email Forwarding</span>
                </label>
                <label class="form-label small mb-1">Yearly Price (0 = Free)</label>
                <input type="number" step="0.01" min="0" name="domain_email_price" class="form-control form-control-sm" value="<?= e($v('domain_email_price', '0.00')) ?>">
              </div>
            </div>
            <div class="col-md-4">
              <div class="border rounded p-2 bg-body-tertiary">
                <label class="form-check form-switch mb-2">
                  <input type="checkbox" name="domain_idprotect_enabled" value="1" class="form-check-input" <?= $isOn('domain_idprotect_enabled', '1') ? 'checked' : '' ?>>
                  <span class="form-check-label fw-medium">Offer ID Protection (WHOIS Privacy)</span>
                </label>
                <label class="form-label small mb-1">Yearly Price (0 = Free)</label>
                <input type="number" step="0.01" min="0" name="domain_idprotect_price" class="form-control form-control-sm" value="<?= e($v('domain_idprotect_price', '2.00')) ?>">
              </div>
            </div>

            <div class="col-12"><hr class="my-1"><h4 class="h6 fw-semibold mb-0">Domain Renewal &amp; Sync Automation</h4></div>
            <div class="col-md-4">
              <label class="form-check form-switch">
                <input type="checkbox" name="auto_renew_on_payment" value="1" class="form-check-input" <?= $isOn('auto_renew_on_payment', '1') ? 'checked' : '' ?>>
                <span class="form-check-label">Auto Renew on Payment (triggers registrar <code>RenewDomain</code>)</span>
              </label>
            </div>
            <div class="col-md-4">
              <label class="form-check form-switch">
                <input type="checkbox" name="domain_sync_enabled" value="1" class="form-check-input" <?= $isOn('domain_sync_enabled', '1') ? 'checked' : '' ?>>
                <span class="form-check-label">Domain Sync Enabled</span>
              </label>
            </div>
            <div class="col-md-4">
              <label class="form-check form-switch">
                <input type="checkbox" name="domain_sync_next_due" value="1" class="form-check-input" <?= $isOn('domain_sync_next_due', '1') ? 'checked' : '' ?>>
                <span class="form-check-label">Sync Next Due Date with Registrar Expiry</span>
              </label>
            </div>
            <div class="col-md-12 pt-1">
              <label class="form-check form-switch">
                <input type="checkbox" name="allow_client_whois_edit" value="1" class="form-check-input" <?= $isOn('allow_client_whois_edit', '0') ? 'checked' : '' ?>>
                <span class="form-check-label fw-medium">Allow Clients to Edit WHOIS Contacts in Client Area</span>
              </label>
              <div class="form-text">Off by default for domain safety: changing WHOIS Registrant details triggers ICANN email verification at registrars (e.g. Namecheap) and suspends the domain if unconfirmed.</div>
            </div>
          </div>
        </div>

        <!-- 5. MAIL -->
        <div class="tab-pane fade <?= $activeTab === 'mail' ? 'show active' : '' ?>" id="pane-mail" role="tabpanel">
          <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
            <div class="small text-secondary">Configure global email branding, headers/footers, BCC copies, and mail provider.</div>
            <a href="<?= e(admin_url('setup/mail')) ?>" class="btn btn-sm btn-outline-primary">Configure SMTP Credentials &amp; Send Test Email &rarr;</a>
          </div>
          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label">Mail Provider</label>
              <select name="mail_driver" class="form-select">
                <option value="mail" <?= $v('mail_driver', 'mail') === 'mail' ? 'selected' : '' ?>>PHP Mail()</option>
                <option value="smtp" <?= $v('mail_driver', 'mail') === 'smtp' ? 'selected' : '' ?>>SMTP</option>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">Mail Encoding</label>
              <select name="mail_encoding" class="form-select">
                <option value="UTF-8" <?= $v('mail_encoding', 'UTF-8') === 'UTF-8' ? 'selected' : '' ?>>UTF-8 (Recommended)</option>
                <option value="ISO-8859-1" <?= $v('mail_encoding', 'UTF-8') === 'ISO-8859-1' ? 'selected' : '' ?>>ISO-8859-1</option>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">BCC Messages</label>
              <input type="text" name="mail_bcc" class="form-control" value="<?= e($v('mail_bcc')) ?>" placeholder="audit@example.com, billing@example.com">
              <div class="form-text">Comma-separated addresses receiving hidden copies of all outgoing mail.</div>
            </div>
            <div class="col-md-6">
              <label class="form-label">System Emails From Name</label>
              <input type="text" name="smtp_from_name" class="form-control" value="<?= e($v('smtp_from_name', $v('company_name', 'Booston Billing'))) ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">System Emails From Email</label>
              <input type="email" name="smtp_from_email" class="form-control" value="<?= e($v('smtp_from_email', $v('system_email'))) ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Global Email Header Content (HTML)</label>
              <textarea name="mail_header_html" rows="3" class="form-control" placeholder="Leave blank to use default company/logo header..."><?= e($v('mail_header_html')) ?></textarea>
            </div>
            <div class="col-md-6">
              <label class="form-label">Global Email Footer Content (HTML)</label>
              <textarea name="mail_footer_html" rows="3" class="form-control" placeholder="Leave blank for default company footer..."><?= e($v('mail_footer_html')) ?></textarea>
            </div>
            <div class="col-12">
              <div class="d-flex justify-content-between align-items-center mb-1">
                <label class="form-label mb-0">Global Email Signature</label>
                <a href="<?= e(admin_url('setup/email-signatures')) ?>" class="small text-decoration-none"><i class="bi bi-brush me-1"></i>Open Visual Email Signature Builder &rarr;</a>
              </div>
              <textarea name="mail_signature" rows="2" class="form-control" placeholder="Best regards, Support Team..."><?= e($v('mail_signature')) ?></textarea>
              <div class="form-text">Synced with the <strong>Visual Email Signature Builder</strong> (<code>{$signature}</code>). Rendered once per email whether placed in a template or appended automatically.</div>
            </div>
          </div>
        </div>

        <!-- 6. SUPPORT -->
        <div class="tab-pane fade <?= $activeTab === 'support' ? 'show active' : '' ?>" id="pane-support" role="tabpanel">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Support Ticket Mask Format</label>
              <input type="text" name="support_ticket_mask" class="form-control" value="<?= e($v('support_ticket_mask', 'TKT-%n')) ?>">
              <div class="form-text">Use <code>%n</code> for 6 random digits or <code>%A</code> for 6 alphanumeric characters (e.g. <code>TKT-%n</code> or <code>BST-%A</code>).</div>
            </div>
            <div class="col-md-6">
              <label class="form-label">Allowed File Attachment Types</label>
              <input type="text" name="ticket_allowed_extensions" class="form-control" value="<?= e($v('ticket_allowed_extensions', '.jpg,.gif,.jpeg,.png,.pdf,.txt,.zip')) ?>">
              <div class="form-text">Comma-separated list of permitted extensions.</div>
            </div>
            <div class="col-md-6">
              <label class="form-check form-switch">
                <input type="checkbox" name="show_closed_tickets" value="1" class="form-check-input" <?= $isOn('show_closed_tickets', '1') ? 'checked' : '' ?>>
                <span class="form-check-label">Show Closed Tickets on Client Support Ticket List</span>
              </label>
            </div>
            <div class="col-md-6">
              <label class="form-check form-switch">
                <input type="checkbox" name="kb_suggest_on_ticket" value="1" class="form-check-input" <?= $isOn('kb_suggest_on_ticket', '1') ? 'checked' : '' ?>>
                <span class="form-check-label">Knowledgebase Suggestions when Opening Support Tickets</span>
              </label>
            </div>
            <div class="col-md-4">
              <label class="form-check form-switch">
                <input type="checkbox" name="ticket_client_only" value="1" class="form-check-input" <?= $isOn('ticket_client_only', '1') ? 'checked' : '' ?>>
                <span class="form-check-label">Require Client Login for Replies</span>
              </label>
            </div>
            <div class="col-md-4">
              <label class="form-check form-switch">
                <input type="checkbox" name="ticket_rating_enabled" value="1" class="form-check-input" <?= $isOn('ticket_rating_enabled', '1') ? 'checked' : '' ?>>
                <span class="form-check-label">Support Ticket Ratings Enabled</span>
              </label>
            </div>
            <div class="col-md-4">
              <label class="form-check form-switch">
                <input type="checkbox" name="ticket_email_all_replies" value="1" class="form-check-input" <?= $isOn('ticket_email_all_replies', '1') ? 'checked' : '' ?>>
                <span class="form-check-label">Include Reply Message in Notification Emails</span>
              </label>
            </div>
          </div>
        </div>

        <!-- 7. INVOICES -->
        <div class="tab-pane fade <?= $activeTab === 'invoices' ? 'show active' : '' ?>" id="pane-invoices" role="tabpanel">
          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label">Invoice Generation Days Before Due</label>
              <input type="number" min="1" max="90" name="cron_invoice_days" class="form-control" value="<?= e($v('cron_invoice_days', '7')) ?>">
              <div class="form-text">Days before renewal due date that cron creates invoices.</div>
            </div>
            <div class="col-md-4">
              <label class="form-label">Default Payment Due Days</label>
              <input type="number" min="0" max="90" name="invoice_due_days" class="form-control" value="<?= e($v('invoice_due_days', '7')) ?>">
              <div class="form-text">Days allowed to pay newly created order invoices.</div>
            </div>
            <div class="col-md-4">
              <label class="form-label">Invoice Starting #</label>
              <input type="number" min="1" name="invoice_start_number" class="form-control" value="<?= e($v('invoice_start_number', '1')) ?>">
              <div class="form-text">Sets next invoice AUTO_INCREMENT if higher than existing max ID.</div>
            </div>
            <div class="col-md-4">
              <label class="form-label">PDF / Print Paper Size</label>
              <select name="pdf_paper_size" class="form-select">
                <option value="A4" <?= $v('pdf_paper_size', 'A4') === 'A4' ? 'selected' : '' ?>>A4 (210 × 297 mm)</option>
                <option value="Letter" <?= $v('pdf_paper_size', 'A4') === 'Letter' ? 'selected' : '' ?>>US Letter (8.5 × 11 in)</option>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">Sequential Paid Invoice Format</label>
              <input type="text" name="sequential_paid_format" class="form-control" value="<?= e($v('sequential_paid_format', 'INV-{NUMBER}')) ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label">Next Paid Invoice Sequence #</label>
              <input type="number" min="1" name="sequential_paid_next" class="form-control" value="<?= e($v('sequential_paid_next', '1')) ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label">Late Fee Type</label>
              <select name="late_fee_type" class="form-select">
                <option value="Percentage" <?= $v('late_fee_type', 'Percentage') === 'Percentage' ? 'selected' : '' ?>>Percentage (%)</option>
                <option value="Fixed" <?= $v('late_fee_type', 'Percentage') === 'Fixed' ? 'selected' : '' ?>>Fixed Amount</option>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">Late Fee Amount (0 = Disabled)</label>
              <input type="number" step="0.01" min="0" name="late_fee_amount" class="form-control" value="<?= e($v('late_fee_amount', '0')) ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label">Add Late Fee Days After Due Date</label>
              <input type="number" min="0" max="60" name="late_fee_days" class="form-control" value="<?= e($v('late_fee_days', '3')) ?>">
            </div>
            <div class="col-md-4">
              <label class="form-check form-switch">
                <input type="checkbox" name="continuous_invoice_gen" value="1" class="form-check-input" <?= $isOn('continuous_invoice_gen', '0') ? 'checked' : '' ?>>
                <span class="form-check-label">Continuous Invoice Generation</span>
              </label>
            </div>
            <div class="col-md-4">
              <label class="form-check form-switch">
                <input type="checkbox" name="sequential_paid_numbering" value="1" class="form-check-input" <?= $isOn('sequential_paid_numbering', '0') ? 'checked' : '' ?>>
                <span class="form-check-label">Sequential Paid Invoice Numbering</span>
              </label>
            </div>
            <div class="col-md-4">
              <label class="form-check form-switch">
                <input type="checkbox" name="enable_invoice_tax" value="1" class="form-check-input" <?= $isOn('enable_invoice_tax', '1') ? 'checked' : '' ?>>
                <span class="form-check-label">Enable Tax Calculation on Orders &amp; Invoices</span>
              </label>
            </div>
          </div>
        </div>

        <!-- 8. CREDIT -->
        <div class="tab-pane fade <?= $activeTab === 'credit' ? 'show active' : '' ?>" id="pane-credit" role="tabpanel">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-check form-switch">
                <input type="checkbox" name="credit_enabled" value="1" class="form-check-input" <?= $isOn('credit_enabled', '1') ? 'checked' : '' ?>>
                <span class="form-check-label fw-medium">Enable Account Credit / Add Funds System</span>
              </label>
              <div class="form-text">Allows clients to prepay credit into their account balance via <code>/client/add-funds</code>.</div>
            </div>
            <div class="col-md-6">
              <label class="form-check form-switch">
                <input type="checkbox" name="credit_require_active_order" value="1" class="form-check-input" <?= $isOn('credit_require_active_order', '0') ? 'checked' : '' ?>>
                <span class="form-check-label">Require Active Order Before Client Can Add Funds</span>
              </label>
            </div>
            <div class="col-md-4">
              <label class="form-label">Minimum Deposit</label>
              <input type="number" step="0.01" min="0.01" name="credit_min_deposit" class="form-control" value="<?= e($v('credit_min_deposit', '1.00')) ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label">Maximum Deposit</label>
              <input type="number" step="0.01" min="1" name="credit_max_deposit" class="form-control" value="<?= e($v('credit_max_deposit', '5000.00')) ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label">Maximum Account Credit Balance</label>
              <input type="number" step="0.01" min="0" name="credit_max_balance" class="form-control" value="<?= e($v('credit_max_balance', '10000.00')) ?>">
              <div class="form-text">0 = unlimited balance.</div>
            </div>
          </div>
        </div>

        <!-- 9. AFFILIATES -->
        <div class="tab-pane fade <?= $activeTab === 'affiliates' ? 'show active' : '' ?>" id="pane-affiliates" role="tabpanel">
          <div class="row g-3">
            <div class="col-12">
              <label class="form-check form-switch">
                <input type="checkbox" name="affiliate_enabled" value="1" class="form-check-input" <?= $isOn('affiliate_enabled', '1') ? 'checked' : '' ?>>
                <span class="form-check-label fw-medium">Enable Affiliate Program</span>
              </label>
            </div>
            <div class="col-md-4">
              <label class="form-label">Affiliate Earning Percentage (%)</label>
              <input type="number" step="0.1" min="0" max="100" name="affiliate_commission_pct" class="form-control" value="<?= e($v('affiliate_commission_pct', '10')) ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label">Affiliate Bonus Deposit</label>
              <input type="number" step="0.01" min="0" name="affiliate_bonus_deposit" class="form-control" value="<?= e($v('affiliate_bonus_deposit', '0.00')) ?>">
              <div class="form-text">Starting bonus balance credited when a client activates their affiliate account.</div>
            </div>
            <div class="col-md-4">
              <label class="form-label">Affiliate Payout Minimum</label>
              <input type="number" step="0.01" min="0" name="affiliate_min_payout" class="form-control" value="<?= e($v('affiliate_min_payout', '25.00')) ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Affiliate Cookie Lifetime (Days)</label>
              <input type="number" min="1" max="3650" name="affiliate_cookie_days" class="form-control" value="<?= e($v('affiliate_cookie_days', '90')) ?>">
              <div class="form-text">Tracks referrals arriving via <code>?aff=ID</code> in cookie <code>bb_aff</code>.</div>
            </div>
            <div class="col-md-6">
              <label class="form-label">Affiliate Commission Delay (Days)</label>
              <input type="number" min="0" max="365" name="affiliate_delay_days" class="form-control" value="<?= e($v('affiliate_delay_days', '30')) ?>">
            </div>
          </div>
        </div>

        <!-- 10. SECURITY -->
        <div class="tab-pane fade <?= $activeTab === 'security' ? 'show active' : '' ?>" id="pane-security" role="tabpanel">
          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label">Captcha Form Protection</label>
              <select name="captcha_type" class="form-select">
                <option value="off" <?= $v('captcha_type', 'off') === 'off' ? 'selected' : '' ?>>Disabled (Off)</option>
                <option value="turnstile" <?= $v('captcha_type', 'off') === 'turnstile' ? 'selected' : '' ?>>Cloudflare Turnstile</option>
                <option value="recaptcha" <?= $v('captcha_type', 'off') === 'recaptcha' ? 'selected' : '' ?>>Google reCAPTCHA v2</option>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">Captcha Site Key</label>
              <input type="text" name="captcha_site_key" class="form-control" value="<?= e($v('captcha_site_key')) ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label">Captcha Secret Key</label>
              <input type="password" name="captcha_secret_key" class="form-control" placeholder="<?= $v('captcha_secret_key_enc') !== '' ? 'Saved (leave blank to keep)' : 'Enter secret key...' ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label">Minimum Client Password Length</label>
              <input type="number" min="6" max="64" name="password_min_length" class="form-control" value="<?= e($v('password_min_length', '8')) ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label">Max Failed Admin Logins (0 = Unlimited)</label>
              <input type="number" min="0" max="50" name="admin_login_max_attempts" class="form-control" value="<?= e($v('admin_login_max_attempts', '5')) ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label">Admin Lockout Duration (Minutes)</label>
              <input type="number" min="1" max="1440" name="admin_login_lockout_mins" class="form-control" value="<?= e($v('admin_login_lockout_mins', '15')) ?>">
            </div>
            <div class="col-md-6">
              <label class="form-check form-switch">
                <input type="checkbox" name="password_require_strong" value="1" class="form-check-input" <?= $isOn('password_require_strong', '0') ? 'checked' : '' ?>>
                <span class="form-check-label">Require Uppercase, Lowercase &amp; Number in Client Passwords</span>
              </label>
            </div>
            <div class="col-md-6">
              <label class="form-check form-switch">
                <input type="checkbox" name="allow_client_pw_reset" value="1" class="form-check-input" <?= $isOn('allow_client_pw_reset', '1') ? 'checked' : '' ?>>
                <span class="form-check-label">Allow Clients to Use Forgot Password / Self-Service Reset</span>
              </label>
            </div>
            <div class="col-12"><hr class="my-1"><h4 class="h6 fw-semibold mb-0">Client Email Verification (WHMCS-Parity)</h4></div>
            <div class="col-md-4">
              <label class="form-check form-switch">
                <input type="checkbox" name="enable_email_verification" value="1" class="form-check-input" <?= $isOn('enable_email_verification', '1') ? 'checked' : '' ?>>
                <span class="form-check-label fw-medium">Enable Client Email Verification</span>
              </label>
              <div class="form-text">Sends verification link on signup &amp; shows verification notice in Client Area until confirmed.</div>
            </div>
            <div class="col-md-4">
              <label class="form-check form-switch">
                <input type="checkbox" name="require_email_verify_login" value="1" class="form-check-input" <?= $isOn('require_email_verify_login', '0') ? 'checked' : '' ?>>
                <span class="form-check-label">Block Portal Login Until Verified</span>
              </label>
              <div class="form-text">Keep OFF for frictionless WHMCS-style ordering; turn ON to require email click before login.</div>
            </div>
            <div class="col-md-4">
              <label class="form-check form-switch">
                <input type="checkbox" name="require_email_verify_provision" value="1" class="form-check-input" <?= $isOn('require_email_verify_provision', '0') ? 'checked' : '' ?>>
                <span class="form-check-label">Hold Auto-Provisioning Until Verified</span>
              </label>
              <div class="form-text">Waits to auto-create servers/domains on paid invoices until client verifies email.</div>
            </div>
            <div class="col-12">
              <label class="form-label">API IP Access Allowlist (Optional)</label>
              <textarea name="api_allowed_ips" rows="2" class="form-control" placeholder="One IP per line or comma-separated (leave empty to allow all authenticated API requests)"><?= e($v('api_allowed_ips')) ?></textarea>
            </div>
          </div>
        </div>

        <!-- 11. SOCIAL -->
        <div class="tab-pane fade <?= $activeTab === 'social' ? 'show active' : '' ?>" id="pane-social" role="tabpanel">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">X / Twitter Profile URL</label>
              <input type="url" name="social_twitter" class="form-control" value="<?= e($v('social_twitter')) ?>" placeholder="https://x.com/yourbrand">
            </div>
            <div class="col-md-6">
              <label class="form-label">Facebook Page URL</label>
              <input type="url" name="social_facebook" class="form-control" value="<?= e($v('social_facebook')) ?>" placeholder="https://facebook.com/yourbrand">
            </div>
            <div class="col-md-6">
              <label class="form-label">LinkedIn Company URL</label>
              <input type="url" name="social_linkedin" class="form-control" value="<?= e($v('social_linkedin')) ?>" placeholder="https://linkedin.com/company/yourbrand">
            </div>
            <div class="col-md-6">
              <label class="form-label">YouTube Channel URL</label>
              <input type="url" name="social_youtube" class="form-control" value="<?= e($v('social_youtube')) ?>" placeholder="https://youtube.com/@yourbrand">
            </div>
            <div class="col-md-6">
              <label class="form-label">Google Analytics Measurement ID</label>
              <input type="text" name="ga_measurement_id" class="form-control" value="<?= e($v('ga_measurement_id')) ?>" placeholder="G-XXXXXXXXXX">
              <div class="form-text">Automatically injects Google Analytics <code>gtag.js</code> on client portal &amp; storefront pages.</div>
            </div>
          </div>
        </div>

        <!-- 12. OTHER -->
        <div class="tab-pane fade <?= $activeTab === 'other' ? 'show active' : '' ?>" id="pane-other" role="tabpanel">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-check form-switch">
                <input type="checkbox" name="allow_client_email_change" value="1" class="form-check-input" <?= $isOn('allow_client_email_change', '1') ? 'checked' : '' ?>>
                <span class="form-check-label">Allow Clients to Change Email Address in Profile</span>
              </label>
            </div>
            <div class="col-md-6">
              <label class="form-check form-switch">
                <input type="checkbox" name="allow_client_contacts" value="1" class="form-check-input" <?= $isOn('allow_client_contacts', '1') ? 'checked' : '' ?>>
                <span class="form-check-label">Enable Client Sub-Accounts &amp; Contacts Management</span>
              </label>
            </div>
            <div class="col-md-6">
              <label class="form-check form-switch">
                <input type="checkbox" name="allow_client_cancel" value="1" class="form-check-input" <?= $isOn('allow_client_cancel', '1') ? 'checked' : '' ?>>
                <span class="form-check-label">Allow Clients to Submit Online Cancellation Requests</span>
              </label>
            </div>
            <div class="col-md-6">
              <label class="form-check form-switch">
                <input type="checkbox" name="marketing_emails_optin" value="1" class="form-check-input" <?= $isOn('marketing_emails_optin', '1') ? 'checked' : '' ?>>
                <span class="form-check-label">Display Marketing Emails Opt-in Checkbox on Registration</span>
              </label>
            </div>
            <div class="col-md-6">
              <label class="form-check form-switch">
                <input type="checkbox" name="whmcs_bridge_enabled" value="1" class="form-check-input" <?= $isOn('whmcs_bridge_enabled', '1') ? 'checked' : '' ?>>
                <span class="form-check-label">Enable WHMCS Module Compatibility Bridge (<code>WhmcsBridge</code>)</span>
              </label>
            </div>
            <div class="col-md-6">
              <label class="form-check form-switch">
                <input type="checkbox" name="display_errors" value="1" class="form-check-input" <?= $isOn('display_errors', '0') ? 'checked' : '' ?>>
                <span class="form-check-label">Display PHP Runtime Errors (Enable only when debugging)</span>
              </label>
            </div>
            <div class="col-md-6">
              <label class="form-check form-switch">
                <input type="checkbox" name="sql_debug_mode" value="1" class="form-check-input" <?= $isOn('sql_debug_mode', '0') ? 'checked' : '' ?>>
                <span class="form-check-label">SQL Debug Mode</span>
              </label>
            </div>
          </div>
        </div>

      </div>
    </div>
    <div class="card-footer d-flex justify-content-between align-items-center">
      <span class="small text-secondary">All 12 tabs submit together — switch freely without losing edits.</span>
      <button type="submit" class="btn btn-primary px-4">Save Changes</button>
    </div>
  </div>
</form>

<script>
document.addEventListener('shown.bs.tab', function (ev) {
  const k = ev.target && ev.target.getAttribute ? ev.target.getAttribute('data-tab-key') : '';
  const hid = document.getElementById('bb-active-tab-input');
  if (k && hid) hid.value = k;
});
</script>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
