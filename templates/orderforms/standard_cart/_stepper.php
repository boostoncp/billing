<?php
$curStep = (int) ($orderStep ?? 1);
$steps = [
    1 => ['label' => 'Choose Plan / Domain', 'url' => app_url('cart')],
    2 => ['label' => 'Configure', 'url' => app_url('cart/domains')],
    3 => ['label' => 'Review Cart', 'url' => app_url('cart/view')],
    4 => ['label' => 'Invoice & Payment', 'url' => '#'],
];
?>
<div class="bb-order-stepper mb-3">
  <?php foreach ($steps as $n => $st):
    $cls = $n < $curStep ? 'is-done' : ($n === $curStep ? 'is-active' : '');
    $tag = ($st['url'] !== '#' && $n < $curStep) ? 'a' : 'div';
    $href = $tag === 'a' ? ' href="' . e($st['url']) . '"' : '';
  ?>
    <<?= $tag . $href ?> class="bb-step-pill <?= $cls ?>">
      <span class="bb-step-num"><?= $n < $curStep ? '<i class="bi bi-check-lg"></i>' : $n ?></span>
      <span class="text-truncate"><?= e($st['label']) ?></span>
    </<?= $tag ?>>
  <?php endforeach; ?>
</div>
