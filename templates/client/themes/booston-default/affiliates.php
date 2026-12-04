<?php
/** @var ?array $affiliate @var string $refUrl @var ?string $success */
ob_start();
?>
<h1 class="h4 fw-semibold mb-3">Affiliate Program</h1>

<?php if (!empty($success)): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>

<?php if (!$affiliate): ?>
  <div class="card" style="max-width:600px;">
    <div class="card-body">
      <h2 class="h5 fw-semibold mb-2">Earn Commission by Referring Customers</h2>
      <p class="small text-secondary mb-3">Activate your free affiliate account to receive a unique referral link and earn commissions on every qualified signup.</p>
      <form method="post" action="<?= e(app_url('client/affiliates')) ?>">
        <?= \App\Core\Csrf::field() ?>
        <button type="submit" class="btn btn-primary">Activate Affiliate Account</button>
      </form>
    </div>
  </div>
<?php else: ?>
  <div class="card mb-3">
    <div class="card-body">
      <label class="form-label small fw-semibold">Your Unique Referral Link</label>
      <div class="input-group">
        <input type="text" class="form-control" value="<?= e($refUrl) ?>" readonly onclick="this.select()">
      </div>
    </div>
  </div>

  <div class="row g-3">
    <div class="col-6 col-md-3"><div class="card"><div class="card-body"><div class="fs-4 fw-semibold"><?= (int) $affiliate['visitors'] ?></div><div class="small text-secondary">Clicks / Visitors</div></div></div></div>
    <div class="col-6 col-md-3"><div class="card"><div class="card-body"><div class="fs-4 fw-semibold"><?= (int) $affiliate['signups'] ?></div><div class="small text-secondary">Signups</div></div></div></div>
    <div class="col-6 col-md-3"><div class="card"><div class="card-body"><div class="fs-4 fw-semibold text-success"><?= e(format_currency($affiliate['balance'])) ?></div><div class="small text-secondary">Available Balance</div></div></div></div>
    <div class="col-6 col-md-3"><div class="card"><div class="card-body"><div class="fs-4 fw-semibold"><?= e(format_currency($affiliate['withdrawn'])) ?></div><div class="small text-secondary">Total Withdrawn</div></div></div></div>
  </div>
<?php endif; ?>
<?php
$content = ob_get_clean();
require \App\Core\Theme::clientLayoutPath();
