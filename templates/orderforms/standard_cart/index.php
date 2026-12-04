<?php
ob_start();
$preDomain = trim((string) ($_GET['domain'] ?? ''));
?>
<h1 class="h4 fw-semibold mb-3">Order Hosting &amp; Services</h1>

<div class="card mb-4">
  <div class="card-body">
    <form id="bb-domain-check-form" class="row g-2 align-items-center">
      <div class="col-md-9">
        <input type="text" id="bb-domain-input" class="form-control" value="<?= e($preDomain) ?>" placeholder="Search for your domain name (e.g. mybrand.com)...">
      </div>
      <div class="col-md-3">
        <button type="submit" class="btn btn-primary w-100"><i class="bi bi-search me-1"></i> Check Domain</button>
      </div>
    </form>
    <div id="bb-domain-result" class="mt-2 small d-none"></div>
  </div>
</div>

<ul class="nav nav-pills mb-4 gap-2">
  <?php foreach ($groups as $g): ?>
    <li class="nav-item">
      <a class="nav-link <?= (int) $activeGroup === (int) $g['id'] ? 'active' : 'border' ?>" href="<?= e(app_url('cart?group=' . $g['id'])) ?>">
        <?= e($g['name']) ?>
      </a>
    </li>
  <?php endforeach; ?>
</ul>

<div class="row g-3">
  <?php foreach ($products as $p): ?>
    <div class="col-md-4">
      <div class="card h-100">
        <div class="card-header"><h3 class="card-title"><?= e($p['name']) ?></h3></div>
        <div class="card-body d-flex flex-column">
          <div class="fs-4 fw-semibold text-primary mb-2"><?= e(format_currency($p['monthly'] ?? 0)) ?> <span class="fs-6 text-secondary fw-normal">/mo</span></div>
          <?php if ((float) ($p['annually'] ?? -1) >= 0): ?>
            <div class="small text-secondary mb-3">or <?= e(format_currency($p['annually'])) ?> /yr</div>
          <?php endif; ?>
          <p class="small text-secondary flex-fill"><?= nl2br(e($p['description'] ?? 'High-performance NVMe hosting')) ?></p>
          <a href="<?= e(app_url('cart/configure/' . $p['id'] . ($preDomain !== '' ? '?domain=' . urlencode($preDomain) : ''))) ?>" class="btn btn-primary w-100 mt-2">Order Now</a>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
  <?php if (empty($products)): ?>
    <div class="col-12"><div class="card"><div class="card-body text-center text-secondary py-5">No products available in this category yet.</div></div></div>
  <?php endif; ?>
</div>

<script>
document.getElementById('bb-domain-check-form')?.addEventListener('submit', async function (e) {
  e.preventDefault();
  const dom = document.getElementById('bb-domain-input').value.trim();
  const resEl = document.getElementById('bb-domain-result');
  if (!dom) return;
  resEl.className = 'mt-2 small alert alert-secondary py-2 mb-0';
  resEl.textContent = 'Checking ' + dom + '...';
  try {
    const r = await fetch('<?= e(app_url('cart/domain-check')) ?>?domain=' + encodeURIComponent(dom));
    const data = await r.json();
    resEl.className = 'mt-2 small alert py-2 mb-0 ' + (data.available ? 'alert-success' : 'alert-warning');
    resEl.textContent = data.message || 'Checked.';
  } catch (err) {
    resEl.className = 'mt-2 small alert alert-danger py-2 mb-0';
    resEl.textContent = 'Lookup failed.';
  }
});
if (document.getElementById('bb-domain-input')?.value) {
  document.getElementById('bb-domain-check-form').dispatchEvent(new Event('submit'));
}
</script>
<?php
$content = ob_get_clean();
require \App\Core\Theme::clientLayoutPath();
