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
    <h1 class="h4 fw-semibold mb-0"><?= e($activeGroupRow['headline'] ?? 'Compare Plans') ?></h1>
    <div class="small text-secondary"><?= e($activeGroupRow['tagline'] ?? 'Side-by-side plan comparison.') ?></div>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <?php $cartCnt = is_array($_SESSION['_bb_cart'] ?? null) ? count($_SESSION['_bb_cart']) : 0; if ($cartCnt > 0): ?>
      <a href="<?= e(app_url('cart/view')) ?>" class="btn btn-primary btn-sm"><i class="bi bi-cart3 me-1"></i> View Cart (<?= $cartCnt ?>)</a>
    <?php endif; ?>
    <a href="<?= e(app_url('cart/domains')) ?>" class="btn btn-outline-primary btn-sm"><i class="bi bi-globe me-1"></i> Domains</a>
  </div>
</div>

<?php $orderStep = 1; require base_path('templates/orderforms/standard_cart/_stepper.php'); ?>

<?php require base_path('templates/orderforms/standard_cart/_domain_bar.php'); ?>

<?php if (!empty($groups)): ?>
  <ul class="nav nav-pills mb-4 gap-2">
    <?php foreach ($groups as $g): ?>
      <li class="nav-item">
        <a class="nav-link <?= (int) $activeGroup === (int) $g['id'] ? 'active' : 'border' ?>" href="<?= e(app_url('cart?group=' . $g['id'])) ?>"><?= e($g['name']) ?></a>
      </li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>

<div class="row g-0 border rounded overflow-hidden shadow-sm mb-4">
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
    <div class="col-md border-end d-flex flex-column <?= $isFeatured ? 'bg-primary-subtle bg-opacity-10' : 'bg-body' ?>">
      <?php if ($isFeatured): ?>
        <div class="bg-danger text-white text-center small fw-semibold py-1">MOST POPULAR</div>
      <?php else: ?>
        <div class="bg-body-tertiary text-center small text-secondary py-1">&nbsp;</div>
      <?php endif; ?>
      <div class="p-3 text-center border-bottom">
        <h3 class="h6 fw-bold mb-1"><?= e($p['name']) ?></h3>
        <?php if (!empty($p['tagline'])): ?><div class="small text-secondary"><?= e($p['tagline']) ?></div><?php endif; ?>
      </div>
      <div class="p-3 flex-fill small">
        <ul class="list-unstyled mb-0 d-flex flex-column gap-2 text-center">
          <?php if (empty($descLines)): ?>
            <li class="border-bottom pb-1">NVMe SSD Storage</li>
            <li class="border-bottom pb-1">Free SSL Certificate</li>
            <li class="border-bottom pb-1">24/7 Support</li>
          <?php else: foreach ($descLines as $line): ?>
            <li class="border-bottom pb-1"><?= e(strip_tags($line)) ?></li>
          <?php endforeach; endif; ?>
        </ul>
      </div>
      <div class="p-3 text-center border-top bg-body-tertiary">
        <div class="fs-4 fw-bold text-primary mb-2">
          <?= $payType === 'free' ? 'Free' : e(format_currency($dispPrice, $curPre, $curSuf)) ?>
          <span class="fs-6 fw-normal text-secondary"><?= $payType === 'free' ? '' : e($dispUnit) ?></span>
        </div>
        <?php if ($outOfStock): ?>
          <button type="button" class="btn btn-secondary btn-sm w-100" disabled>Out of Stock</button>
        <?php else: ?>
          <a href="<?= e(app_url('cart/configure/' . $p['id'] . ($preDomain !== '' ? '?domain=' . urlencode($preDomain) : ''))) ?>" class="btn btn-sm w-100 <?= $isFeatured ? 'btn-danger' : 'btn-primary' ?>">Order Now</a>
        <?php endif; ?>
      </div>
    </div>
  <?php endforeach; ?>
  <?php if (empty($products)): ?>
    <div class="p-5 text-center text-secondary w-100">No products available in this category yet.</div>
  <?php endif; ?>
</div>
<?php
$content = ob_get_clean();
require \App\Core\Theme::clientLayoutPath();
