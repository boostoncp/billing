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
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h4 fw-semibold mb-0"><?= e($activeGroupRow['headline'] ?? 'Select Your Perfect Plan') ?></h1>
    <div class="small text-secondary"><?= e($activeGroupRow['tagline'] ?? 'Transparent pricing with instant setup and 24/7 support.') ?></div>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <?php $cartCnt = is_array($_SESSION['_bb_cart'] ?? null) ? count($_SESSION['_bb_cart']) : 0; if ($cartCnt > 0): ?>
      <a href="<?= e(app_url('cart/view')) ?>" class="btn btn-primary btn-sm"><i class="bi bi-cart3 me-1"></i> View Cart (<?= $cartCnt ?>)</a>
    <?php endif; ?>
    <a href="<?= e(app_url('cart/domains')) ?>" class="btn btn-outline-primary btn-sm"><i class="bi bi-globe me-1"></i> Register / Transfer Domain</a>
  </div>
</div>

<?php $orderStep = 1; require base_path('templates/orderforms/standard_cart/_stepper.php'); ?>

<?php require base_path('templates/orderforms/standard_cart/_domain_bar.php'); ?>

<?php if (!empty($groups)): ?>
  <ul class="nav nav-pills mb-4 gap-2">
    <?php foreach ($groups as $g): ?>
      <li class="nav-item">
        <a class="nav-link <?= (int) $activeGroup === (int) $g['id'] ? 'active' : 'border' ?>" href="<?= e(app_url('cart?group=' . $g['id'])) ?>">
          <?= e($g['name']) ?>
        </a>
      </li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>

<div class="row g-3 align-items-stretch justify-content-center mb-4">
  <?php foreach ($products as $p):
    $payType = (string) ($p['pay_type'] ?? 'recurring');
    $resolve = static function (string $col) use ($p, $curId): float {
        $cv = $p['c_' . $col] ?? null;
        if ($curId !== 1 && $cv !== null && (float) $cv >= 0) return (float) $cv;
        $bv = $p[$col] ?? -1;
        return (float) $bv >= 0 ? convert_currency((float) $bv) : -1.0;
    };
    $dispPrice = 0.0; $dispUnit = '/mo';
    if ($payType === 'free') { $dispUnit = 'Free'; }
    elseif ($payType === 'onetime') { $m = $resolve('monthly'); $dispPrice = $m >= 0 ? $m : 0.0; $dispUnit = 'One Time'; }
    else {
        foreach ($cycleList as $cy) {
            $pv = $resolve($cy['col']);
            if ($pv >= 0) { $dispPrice = $pv; $dispUnit = $cy['label']; break; }
        }
    }
    $isFeatured = !empty($p['featured']);
    $outOfStock = !empty($p['stock_control']) && (int) ($p['qty'] ?? 0) <= 0;
    $descLines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) ($p['short_description'] ?: $p['description'])))));
  ?>
    <div class="col-md-4">
      <div class="card h-100 overflow-hidden <?= $isFeatured ? 'border-primary shadow' : '' ?>">
        <div class="p-4 text-center text-white" style="background:<?= $isFeatured ? 'linear-gradient(135deg,#0f2c59,#1d4ed8)' : 'linear-gradient(135deg,#1e3a8a,#2563eb)' ?>;">
          <?php if ($isFeatured): ?><span class="badge bg-warning text-dark mb-2">Most Popular</span><?php endif; ?>
          <h3 class="h5 fw-bold mb-1"><?= e($p['name']) ?></h3>
          <?php if (!empty($p['tagline'])): ?><div class="small opacity-75 mb-2"><?= e($p['tagline']) ?></div><?php endif; ?>
          <div class="display-6 fw-bold my-2">
            <?= $payType === 'free' ? 'Free' : e(format_currency($dispPrice, $curPre, $curSuf)) ?>
            <span class="fs-6 fw-normal opacity-75"><?= $payType === 'free' ? '' : e($dispUnit) ?></span>
          </div>
          <?php if ($outOfStock): ?>
            <button type="button" class="btn btn-light btn-sm w-100 mt-2 disabled">Out of Stock</button>
          <?php else: ?>
            <a href="<?= e(app_url('cart/configure/' . $p['id'] . ($preDomain !== '' ? '?domain=' . urlencode($preDomain) : ''))) ?>" class="btn btn-light btn-sm fw-semibold w-100 mt-2">Order Now &rarr;</a>
          <?php endif; ?>
        </div>
        <div class="card-body">
          <ul class="list-unstyled small mb-0 d-flex flex-column gap-2">
            <?php if (empty($descLines)): ?>
              <li><i class="bi bi-check2-circle text-success me-2"></i>High-performance NVMe SSD</li>
              <li><i class="bi bi-check2-circle text-success me-2"></i>99.9% Uptime Guarantee</li>
              <li><i class="bi bi-check2-circle text-success me-2"></i>24/7 Expert Support</li>
            <?php else: foreach ($descLines as $line): ?>
              <li class="border-bottom pb-1"><i class="bi bi-check2-circle text-success me-2"></i><?= e(strip_tags($line)) ?></li>
            <?php endforeach; endif; ?>
          </ul>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
  <?php if (empty($products)): ?>
    <div class="col-12"><div class="card"><div class="card-body text-center text-secondary py-5">No products available in this category yet.</div></div></div>
  <?php endif; ?>
</div>
<?php
$content = ob_get_clean();
require \App\Core\Theme::clientLayoutPath();
