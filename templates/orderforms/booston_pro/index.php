<?php
ob_start();
$preDomain = trim((string) ($_GET['domain'] ?? ''));
$cur = active_currency();
$curPre = (string) ($cur['prefix'] ?? '$');
$curSuf = (string) ($cur['suffix'] ?? ' USD');
$curId  = (int) ($cur['id'] ?? 1);
$cycleList = [
    ['col' => 'monthly',      'label' => '/mo'],
    ['col' => 'quarterly',    'label' => '/qtr'],
    ['col' => 'semiannually', 'label' => '/6mo'],
    ['col' => 'annually',     'label' => '/yr'],
    ['col' => 'biennially',   'label' => '/2yr'],
    ['col' => 'triennially',  'label' => '/3yr'],
];
?>
<div class="rounded-3 p-4 mb-4 border" style="background:var(--bb-surface);">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
    <div>
      <h1 class="h4 fw-semibold mb-1">Order Hosting &amp; Cloud Services</h1>
      <div class="small text-secondary">Choose a category, check your domain, and launch with instant provisioning.</div>
    </div>
    <div class="d-flex flex-wrap gap-2">
      <?php $cartCnt = is_array($_SESSION['_bb_cart'] ?? null) ? count($_SESSION['_bb_cart']) : 0; if ($cartCnt > 0): ?>
        <a href="<?= e(app_url('cart/view')) ?>" class="btn btn-primary btn-sm"><i class="bi bi-cart3 me-1"></i> View Cart (<?= $cartCnt ?>)</a>
      <?php endif; ?>
      <a href="<?= e(app_url('cart/domains')) ?>" class="btn btn-outline-primary btn-sm"><i class="bi bi-globe me-1"></i> Register / Transfer Domain</a>
    </div>
  </div>

  <form id="bb-domain-check-form" class="row g-2 align-items-center">
    <div class="col-md-9">
      <input type="text" id="bb-domain-input" class="form-control" value="<?= e($preDomain) ?>" placeholder="Search domain availability (e.g. mybrand.com)...">
    </div>
    <div class="col-md-3 d-grid">
      <button type="submit" class="btn btn-primary"><i class="bi bi-search me-1"></i> Check Domain</button>
    </div>
  </form>
  <div id="bb-domain-result" class="mt-3 d-none"></div>
  <?php if (!empty($tlds)): ?>
    <div class="d-flex flex-wrap gap-2 mt-3 pt-2 border-top small">
      <?php foreach ($tlds as $tl): ?>
        <a href="<?= e(app_url('cart/domains?tld=' . urlencode($tl['tld']))) ?>" class="badge text-bg-light border text-decoration-none py-1 px-2 fw-medium">
          <?= e($tl['tld']) ?> &middot; <?= e(format_price($tl['register_price'])) ?>/yr
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<?php $orderStep = 1; require base_path('templates/orderforms/standard_cart/_stepper.php'); ?>

<?php if (!empty($groups)): ?>
  <div class="d-flex flex-wrap gap-2 mb-3">
    <?php foreach ($groups as $g): ?>
      <a class="btn btn-sm <?= (int) $activeGroup === (int) $g['id'] ? 'btn-primary' : 'btn-outline-secondary' ?>" href="<?= e(app_url('cart?group=' . $g['id'])) ?>">
        <?= e($g['name']) ?>
      </a>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php if (!empty($activeGroupRow) && (!empty($activeGroupRow['headline']) || !empty($activeGroupRow['tagline']))): ?>
  <div class="mb-3">
    <?php if (!empty($activeGroupRow['headline'])): ?><h2 class="h5 fw-semibold mb-0"><?= e($activeGroupRow['headline']) ?></h2><?php endif; ?>
    <?php if (!empty($activeGroupRow['tagline'])): ?><div class="small text-secondary"><?= e($activeGroupRow['tagline']) ?></div><?php endif; ?>
  </div>
<?php endif; ?>

<div class="row g-3">
  <?php foreach ($products as $p):
    $payType = (string) ($p['pay_type'] ?? 'recurring');
    $resolve = static function (string $col) use ($p, $curId): float {
        $cv = $p['c_' . $col] ?? null;
        if ($curId !== 1 && $cv !== null && (float) $cv >= 0) {
            return (float) $cv;
        }
        $bv = $p[$col] ?? -1;
        return (float) $bv >= 0 ? convert_currency((float) $bv) : -1.0;
    };
    $dispPrice = 0.0;
    $dispUnit  = '/mo';
    $altPrice  = null;
    $altUnit   = '/yr';
    if ($payType === 'free') {
        $dispPrice = 0.0;
        $dispUnit  = 'Free';
    } elseif ($payType === 'onetime') {
        $mVal      = $resolve('monthly');
        $dispPrice = $mVal >= 0 ? $mVal : 0.0;
        $dispUnit  = 'One Time';
    } else {
        $found = false;
        foreach ($cycleList as $cy) {
            $pv = $resolve($cy['col']);
            if ($pv >= 0) {
                if (!$found) {
                    $dispPrice = $pv;
                    $dispUnit  = $cy['label'];
                    $found     = true;
                } elseif ($cy['col'] === 'annually') {
                    $altPrice = $pv;
                    $altUnit  = '/yr';
                }
            }
        }
    }
    $isFeatured  = !empty($p['featured']);
    $outOfStock  = !empty($p['stock_control']) && (int) ($p['qty'] ?? 0) <= 0;
    $accentColor = preg_match('/^#[0-9a-f]{3,6}$/i', (string) ($p['product_color'] ?? '')) ? (string) $p['product_color'] : '';
    $fallbackByType = match ((string) ($p['type'] ?? 'hostingaccount')) {
        'server'          => 'Dedicated cloud compute, full root access & instant OS provisioning.',
        'reselleraccount' => 'White-label multi-account hosting with WHM / Reseller control.',
        'other'           => 'Automated instant provisioning, license activation & priority support.',
        default           => 'High-performance NVMe hosting with 99.9% uptime & free SSL.',
    };
    $typeLabel = match ((string) ($p['type'] ?? 'hostingaccount')) {
        'server'          => 'Server / VPS',
        'reselleraccount' => 'Reseller',
        'other'           => 'License / Addon',
        default           => 'Hosting',
    };
    $descText = trim((string) ($p['short_description'] ?? '')) !== '' ? (string) $p['short_description'] : (string) ($p['description'] ?? '');
  ?>
    <div class="col-md-4">
      <div class="card h-100 <?= $isFeatured ? 'border-primary shadow-sm' : '' ?>" <?= $accentColor !== '' ? 'style="border-top:3px solid ' . e($accentColor) . ';"' : '' ?>>
        <div class="card-body d-flex flex-column p-4">
          <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
            <div>
              <h3 class="h6 fw-semibold mb-0"><?= e($p['name']) ?></h3>
              <?php if (!empty($p['tagline'])): ?><div class="small text-secondary"><?= e($p['tagline']) ?></div><?php endif; ?>
            </div>
            <div class="d-flex gap-1">
              <?php if ($isFeatured): ?><span class="badge text-bg-primary">Popular</span><?php endif; ?>
              <span class="badge text-bg-light border"><?= e($typeLabel) ?></span>
            </div>
          </div>

          <div class="py-2 my-2 border-top border-bottom">
            <div class="fs-4 fw-semibold text-primary">
              <?php if ($payType === 'free'): ?>
                Free <span class="fs-6 text-secondary fw-normal">Forever</span>
              <?php else: ?>
                <?= e(format_currency($dispPrice, $curPre, $curSuf)) ?> <span class="fs-6 text-secondary fw-normal"><?= e($dispUnit) ?></span>
              <?php endif; ?>
            </div>
            <?php if ($altPrice !== null): ?>
              <div class="small text-secondary">or <?= e(format_currency($altPrice, $curPre, $curSuf)) ?> <?= e($altUnit) ?></div>
            <?php endif; ?>
          </div>

          <div class="small text-secondary flex-fill mb-3" style="line-height:1.6;">
            <?= $descText !== '' ? nl2br(e($descText)) : e($fallbackByType) ?>
          </div>

          <?php if (!empty($p['stock_control'])): ?>
            <div class="small mb-2 <?= $outOfStock ? 'text-danger fw-semibold' : 'text-secondary' ?>">
              <?= $outOfStock ? 'Out of Stock' : ((int) $p['qty'] . ' available in stock') ?>
            </div>
          <?php endif; ?>

          <?php if ($outOfStock): ?>
            <button type="button" class="btn btn-secondary w-100 mt-auto" disabled>Out of Stock</button>
          <?php else: ?>
            <a href="<?= e(app_url('cart/configure/' . $p['id'] . ($preDomain !== '' ? '?domain=' . urlencode($preDomain) : ''))) ?>" class="btn <?= $isFeatured ? 'btn-primary' : 'btn-outline-primary' ?> w-100 mt-auto fw-medium">Order Now &rarr;</a>
          <?php endif; ?>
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
  const esc = s => String(s || '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  resEl.className = 'mt-3 small alert alert-secondary py-2 mb-0';
  resEl.textContent = 'Checking ' + dom + '...';
  try {
    const r = await fetch('<?= e(app_url('cart/domain-check')) ?>?domain=' + encodeURIComponent(dom));
    const data = await r.json();
    if (!data.ok) {
      resEl.className = 'mt-3 small alert alert-danger py-2 mb-0';
      resEl.textContent = data.message || 'Invalid domain.';
      return;
    }
    const domUrl = '<?= e(app_url('cart/domains')) ?>?domain=' + encodeURIComponent(data.domain) + '&mode=' + (data.available ? 'register' : 'transfer');
    const actionLabel = data.available ? 'Register (' + data.register_price + ')' : 'Transfer (' + data.transfer_price + ')';
    const sugs = (data.suggestions || []).filter(s => s.available).slice(0, 4).map(s =>
      '<a href="<?= e(app_url('cart/domains')) ?>?domain=' + encodeURIComponent(s.domain) + '&mode=register" class="badge text-bg-light border text-decoration-none py-1 px-2">' + esc(s.domain) + ' &middot; ' + esc(s.register_price) + '</a>'
    ).join(' ');
    resEl.className = 'mt-3 small alert py-2 px-3 mb-0 ' + (data.available ? 'alert-success' : 'alert-warning');
    resEl.innerHTML =
      '<div class="d-flex flex-wrap justify-content-between align-items-center gap-2">' +
        '<div><strong>' + esc(data.message) + '</strong></div>' +
        '<a href="' + domUrl + '" class="btn btn-sm ' + (data.available ? 'btn-success' : 'btn-primary') + '">' + esc(actionLabel) + ' &rarr;</a>' +
      '</div>' +
      (sugs ? '<div class="d-flex flex-wrap align-items-center gap-1 mt-2 pt-2 border-top"><span class="text-secondary me-1">Suggestions:</span>' + sugs + '</div>' : '');
  } catch (err) {
    resEl.className = 'mt-3 small alert alert-danger py-2 mb-0';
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
