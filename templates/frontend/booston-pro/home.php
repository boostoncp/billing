<?php
ob_start();
$cur    = active_currency();
$curPre = (string) ($cur['prefix'] ?? '$');
$curSuf = (string) ($cur['suffix'] ?? ' USD');
$curId  = (int) ($cur['id'] ?? 1);
?>
<section class="rounded-3 p-4 p-md-5 mb-4 text-white position-relative overflow-hidden" style="background-color:#0f2c59;background:linear-gradient(135deg,#0f2c59 0%,#1858a8 60%,#2563eb 100%);">
  <div class="row align-items-center g-4">
    <div class="col-lg-8 mx-auto text-center">
      <span class="badge bg-white bg-opacity-10 text-white border border-white border-opacity-25 fw-medium px-3 py-1 mb-3">
        NVMe Cloud Hosting &amp; Instant Domain Registration
      </span>
      <h1 class="h2 fw-semibold mb-2"><?= e($companyName) ?> &mdash; Cloud &amp; Domain Store</h1>
      <p class="text-white-50 mb-4 mx-auto" style="max-width:600px;">
        Search and register domains, compare high-speed NVMe hosting plans, and manage your services with automated provisioning.
      </p>

      <form method="get" action="<?= e(app_url('cart/domains')) ?>" class="mx-auto mb-3" style="max-width:600px;">
        <div class="d-flex justify-content-center gap-2 mb-2">
          <label class="btn btn-sm btn-light fw-medium py-1 px-3" style="color:#0f2c59;">
            <input type="radio" name="mode" value="register" class="form-check-input me-1" checked> Register Domain
          </label>
          <label class="btn btn-sm btn-outline-light fw-medium py-1 px-3">
            <input type="radio" name="mode" value="transfer" class="form-check-input me-1"> Transfer Domain
          </label>
        </div>
        <div class="input-group input-group-lg">
          <input type="text" name="domain" class="form-control fs-6" placeholder="Search domain name (e.g. mybrand.com)...">
          <button type="submit" class="btn btn-warning fw-semibold text-dark px-3 px-sm-4 fs-6">Check &rarr;</button>
        </div>
      </form>

      <?php if (!empty($tlds)): ?>
        <div class="d-flex flex-wrap justify-content-center gap-2 mb-3 small">
          <?php foreach ($tlds as $tl): ?>
            <a href="<?= e(app_url('cart/domains?tld=' . urlencode($tl['tld']))) ?>" class="badge bg-white bg-opacity-10 text-white border border-white border-opacity-25 text-decoration-none py-1 px-2 fw-medium">
              <?= e($tl['tld']) ?> <?= e(format_price($tl['register_price'])) ?>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <div class="d-flex flex-wrap justify-content-center gap-2 mt-2">
        <a href="<?= e(app_url('cart')) ?>" class="btn btn-light btn-sm fw-semibold px-3" style="color:#0f2c59;">Browse Hosting Store</a>
        <a href="<?= e(app_url('login')) ?>" class="btn btn-outline-light btn-sm px-3">Client Login</a>
        <a href="<?= e(app_url('register')) ?>" class="btn btn-outline-light btn-sm px-3">Create Account</a>
      </div>
    </div>
  </div>
</section>

<section class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="card h-100">
      <div class="card-body d-flex align-items-start gap-3">
        <div class="rounded-2 p-2 bg-primary-subtle text-primary"><i class="bi bi-lightning-charge fs-5"></i></div>
        <div>
          <h3 class="h6 fw-semibold mb-1">Instant Provisioning</h3>
          <p class="small text-secondary mb-0">Hosting accounts and domains activate automatically right after payment.</p>
        </div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card h-100">
      <div class="card-body d-flex align-items-start gap-3">
        <div class="rounded-2 p-2 bg-success-subtle text-success"><i class="bi bi-shield-check fs-5"></i></div>
        <div>
          <h3 class="h6 fw-semibold mb-1">99.9% Uptime SLA</h3>
          <p class="small text-secondary mb-0">Enterprise NVMe SSD storage, free SSL certificates, and daily backups.</p>
        </div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card h-100">
      <div class="card-body d-flex align-items-start gap-3">
        <div class="rounded-2 p-2 bg-warning-subtle text-warning"><i class="bi bi-headset fs-5"></i></div>
        <div>
          <h3 class="h6 fw-semibold mb-1">24x7 Expert Support</h3>
          <p class="small text-secondary mb-0">Dedicated technical engineers ready via ticket and direct support.</p>
        </div>
      </div>
    </div>
  </div>
</section>

<?php if (!empty($featuredProducts)): ?>
  <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
    <h2 class="h5 fw-semibold mb-0">Popular Hosting &amp; Cloud Plans</h2>
    <a href="<?= e(app_url('cart')) ?>" class="small text-decoration-none text-nowrap flex-shrink-0">View All Plans &rarr;</a>
  </div>
  <div class="row g-3 mb-4">
    <?php foreach ($featuredProducts as $fp):
      $cVal   = $fp['c_monthly'] ?? null;
      $bVal   = (float) ($fp['monthly'] ?? -1);
      $pAmt   = ($curId !== 1 && $cVal !== null && (float) $cVal >= 0) ? (float) $cVal : ($bVal >= 0 ? convert_currency($bVal) : 0.0);
      $isFree = ($fp['pay_type'] ?? 'recurring') === 'free';
    ?>
      <div class="col-md-4">
        <div class="card h-100 <?= !empty($fp['featured']) ? 'border-primary' : '' ?>">
          <div class="card-body d-flex flex-column">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
              <div>
                <h3 class="h6 fw-semibold mb-0"><?= e($fp['name']) ?></h3>
                <?php if (!empty($fp['tagline'])): ?><div class="small text-secondary"><?= e($fp['tagline']) ?></div><?php endif; ?>
              </div>
              <?php if (!empty($fp['featured'])): ?><span class="badge text-bg-primary">Popular</span><?php endif; ?>
            </div>
            <div class="fs-4 fw-semibold text-primary mb-2">
              <?= $isFree ? 'Free' : e(format_currency($pAmt, $curPre, $curSuf)) ?>
              <span class="fs-6 text-secondary fw-normal"><?= $isFree ? '' : '/mo' ?></span>
            </div>
            <p class="small text-secondary flex-fill mb-3"><?= e($fp['short_description'] ?: ($fp['description'] ?: 'Fast, reliable cloud infrastructure with 24/7 support.')) ?></p>
            <a href="<?= e(app_url('cart/configure/' . $fp['id'])) ?>" class="btn btn-sm <?= !empty($fp['featured']) ? 'btn-primary' : 'btn-outline-primary' ?> w-100">Order Now &rarr;</a>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php if (!empty($groups)): ?>
  <h2 class="h6 fw-semibold mb-3">Browse Categories</h2>
  <div class="row g-3 mb-4">
    <?php foreach ($groups as $g): ?>
      <div class="col-md-4">
        <a href="<?= e(app_url('cart?group=' . $g['id'])) ?>" class="card h-100 text-decoration-none text-body">
          <div class="card-body d-flex justify-content-between align-items-center gap-2">
            <div>
              <h3 class="h6 fw-semibold text-primary mb-1"><?= e($g['name']) ?></h3>
              <p class="small text-secondary mb-0"><?= e($g['headline'] ?: 'Explore plans and pricing') ?></p>
            </div>
            <i class="bi bi-arrow-right text-secondary"></i>
          </div>
        </a>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php if (!empty($announcements)): ?>
  <div class="card">
    <div class="card-header"><h3 class="card-title mb-0">Latest Announcements</h3></div>
    <ul class="list-group list-group-flush small">
      <?php foreach ($announcements as $a): ?>
        <li class="list-group-item">
          <strong><?= e($a['title']) ?></strong>
          <span class="text-secondary">(<?= e(substr((string) $a['published_at'], 0, 10)) ?>)</span>
          <div class="text-secondary mt-1"><?= e($a['body']) ?></div>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>
<?php
$content = ob_get_clean();
require \App\Core\Theme::clientLayoutPath();
