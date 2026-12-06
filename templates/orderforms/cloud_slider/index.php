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
$sliderPlans = [];
foreach ($products as $p) {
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
    $sliderPlans[] = [
        'id'      => (int) $p['id'],
        'name'    => (string) $p['name'],
        'tagline' => (string) ($p['tagline'] ?? ''),
        'desc'    => trim(strip_tags((string) ($p['short_description'] ?: $p['description']))),
        'price'   => $payType === 'free' ? 'Free' : format_currency($dispPrice, $curPre, $curSuf),
        'unit'    => $payType === 'free' ? '' : $dispUnit,
        'oos'     => !empty($p['stock_control']) && (int) ($p['qty'] ?? 0) <= 0,
        'url'     => app_url('cart/configure/' . $p['id'] . ($preDomain !== '' ? '?domain=' . urlencode($preDomain) : '')),
    ];
}
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h4 fw-semibold mb-0"><?= e($activeGroupRow['headline'] ?? 'Configure Your Plan') ?></h1>
    <div class="small text-secondary"><?= e($activeGroupRow['tagline'] ?? 'Slide to choose the exact resources you need.') ?></div>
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

<?php if (empty($sliderPlans)): ?>
  <div class="card"><div class="card-body text-center text-secondary py-5">No products available in this category yet.</div></div>
<?php else: ?>
  <div class="card shadow-sm mb-4">
    <div class="card-body p-4">
      <div class="d-flex justify-content-between small fw-semibold mb-2">
        <?php foreach ($sliderPlans as $idx => $sp): ?>
          <button type="button" class="btn btn-sm btn-link text-decoration-none p-0 cs-step" data-idx="<?= $idx ?>"><?= e($sp['name']) ?></button>
        <?php endforeach; ?>
      </div>
      <input type="range" class="form-range mb-4" id="cs-range" min="0" max="<?= max(0, count($sliderPlans) - 1) ?>" step="1" value="0">

      <div class="row g-3 align-items-center border-top pt-3">
        <div class="col-md-8">
          <h3 class="h4 fw-bold mb-1" id="cs-name"><?= e($sliderPlans[0]['name']) ?></h3>
          <div class="small text-secondary mb-2" id="cs-tagline"><?= e($sliderPlans[0]['tagline']) ?></div>
          <div class="small" id="cs-desc"><?= nl2br(e($sliderPlans[0]['desc'] ?: 'High-performance NVMe hosting with instant provisioning.')) ?></div>
        </div>
        <div class="col-md-4 text-md-end">
          <div class="fs-2 fw-bold text-primary mb-2">
            <span id="cs-price"><?= e($sliderPlans[0]['price']) ?></span>
            <span class="fs-6 fw-normal text-secondary" id="cs-unit"><?= e($sliderPlans[0]['unit']) ?></span>
          </div>
          <a href="<?= e($sliderPlans[0]['url']) ?>" id="cs-btn" class="btn btn-primary w-100">Order Now &rarr;</a>
        </div>
      </div>
    </div>
  </div>
  <script>
    (() => {
      const plans = <?= json_encode($sliderPlans, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
      const rng = document.getElementById('cs-range');
      function pick(i) {
        const p = plans[i] || plans[0];
        if (!p) return;
        if (rng) rng.value = i;
        document.getElementById('cs-name').textContent = p.name;
        document.getElementById('cs-tagline').textContent = p.tagline || '';
        document.getElementById('cs-desc').textContent = p.desc || 'High-performance NVMe hosting with instant provisioning.';
        document.getElementById('cs-price').textContent = p.price;
        document.getElementById('cs-unit').textContent = p.unit || '';
        const btn = document.getElementById('cs-btn');
        btn.href = p.url;
        btn.classList.toggle('disabled', !!p.oos);
        btn.textContent = p.oos ? 'Out of Stock' : 'Order Now →';
      }
      rng?.addEventListener('input', () => pick(parseInt(rng.value, 10) || 0));
      document.querySelectorAll('.cs-step').forEach(b => b.addEventListener('click', () => pick(parseInt(b.dataset.idx, 10) || 0)));
    })();
  </script>
<?php endif; ?>
<?php
$content = ob_get_clean();
require \App\Core\Theme::clientLayoutPath();
