<?php
/** @var float $credit @var array $gateways @var ?string $error */
ob_start();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h4 fw-semibold mb-0">Add Funds</h1>
  <span class="badge bg-success fs-6">Current Credit: <?= e(format_currency($credit)) ?></span>
</div>

<?php if (!empty($error)): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

<div class="card" style="max-width:540px;">
  <div class="card-header fw-semibold">Deposit Account Credit</div>
  <div class="card-body">
    <form method="post" action="<?= e(app_url('client/add-funds')) ?>">
      <?= \App\Core\Csrf::field() ?>
      <div class="mb-3">
        <?php
        $minDep = max(0.01, (float) \App\Core\Settings::get('credit_min_deposit', '1.00'));
        $maxDep = max($minDep, (float) \App\Core\Settings::get('credit_max_deposit', '5000.00'));
        ?>
        <label class="form-label">Amount to Add</label>
        <input type="number" step="0.01" min="<?= e(number_format($minDep, 2, '.', '')) ?>" max="<?= e(number_format($maxDep, 2, '.', '')) ?>" name="amount" class="form-control" value="<?= e(number_format(max($minDep, 10.0), 2, '.', '')) ?>" required>
        <div class="form-text">Allowed: <?= e(format_currency($minDep)) ?> – <?= e(format_currency($maxDep)) ?>. An invoice will be generated for immediate payment.</div>
      </div>
      <div class="mb-3">
        <label class="form-label">Payment Method</label>
        <select name="gateway" class="form-select">
          <?php if (empty($gateways)): ?>
            <option value="banktransfer">Bank Transfer</option>
          <?php else: foreach ($gateways as $gw): ?>
            <option value="<?= e($gw) ?>"><?= e(ucfirst($gw)) ?></option>
          <?php endforeach; endif; ?>
        </select>
      </div>
      <button type="submit" class="btn btn-primary">Generate Deposit Invoice</button>
    </form>
  </div>
</div>
<?php
$content = ob_get_clean();
require \App\Core\Theme::clientLayoutPath();
