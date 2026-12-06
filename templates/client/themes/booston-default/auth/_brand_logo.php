<?php $authLogoUrl = brand_logo_url(); ?>
<div class="text-center mb-3">
  <a href="<?= e(app_url()) ?>" class="d-inline-block text-decoration-none">
    <?php if ($authLogoUrl !== ''): ?>
      <img src="<?= e($authLogoUrl) ?>" alt="<?= e($companyName ?? 'Client Portal') ?>" height="36" style="width:auto;max-height:42px;">
    <?php else: ?>
      <img src="<?= e(app_url('public/assets/img/brand/logo-horizontal.svg')) ?>" alt="<?= e($companyName ?? 'Client Portal') ?>" height="34" class="bb-logo-light" style="width:auto;">
      <img src="<?= e(app_url('public/assets/img/brand/logo-horizontal-dark.svg')) ?>" alt="<?= e($companyName ?? 'Client Portal') ?>" height="34" class="bb-logo-dark" style="width:auto;">
    <?php endif; ?>
  </a>
</div>
