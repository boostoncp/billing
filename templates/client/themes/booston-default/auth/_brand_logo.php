<?php
$authLight = brand_logo_url('auth') ?: app_url('public/assets/img/brand/logo-horizontal.svg');
$authDark  = brand_logo_url('auth_dark') ?: app_url('public/assets/img/brand/logo-horizontal-dark.svg');
$authAlt   = e($companyName ?? 'Client Portal');
?>
<div class="text-center mb-3">
  <a href="<?= e(app_url()) ?>" class="d-inline-block text-decoration-none">
    <?php if ($authLight === $authDark): ?>
      <img src="<?= e($authLight) ?>" alt="<?= $authAlt ?>" height="36" style="width:auto;max-height:42px;">
    <?php else: ?>
      <img src="<?= e($authLight) ?>" alt="<?= $authAlt ?>" height="36" class="bb-logo-light" style="width:auto;max-height:42px;">
      <img src="<?= e($authDark) ?>" alt="<?= $authAlt ?>" height="36" class="bb-logo-dark" style="width:auto;max-height:42px;">
    <?php endif; ?>
  </a>
</div>
