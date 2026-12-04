<?php
ob_start();
?>
<h1 class="h4 fw-semibold mb-3">Order Hosting &amp; Services</h1>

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
          <a href="<?= e(app_url('cart/configure/' . $p['id'])) ?>" class="btn btn-primary w-100 mt-2">Order Now</a>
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
require base_path('templates/client/layouts/main.php');
