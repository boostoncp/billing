<?php
/** @var array $domain @var array $nameservers @var bool $locked @var ?string $eppCode @var ?string $success @var ?string $error */
ob_start();
$id = (int) $domain['id'];
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h1 class="h4 fw-semibold mb-0"><?= e($domain['domain']) ?></h1>
    <div class="small text-secondary">Registrar Module: <?= e($domain['registrar'] ?: 'manual') ?> &bull; Status: <?= e($domain['status']) ?></div>
  </div>
  <a href="<?= e(app_url('client/domains')) ?>" class="btn btn-outline-secondary btn-sm">Back to Domains</a>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

<div class="row g-3">
  <!-- Nameservers -->
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header fw-semibold">Nameservers</div>
      <div class="card-body">
        <form method="post" action="<?= e(app_url("client/domains/{$id}")) ?>">
          <?= \App\Core\Csrf::field() ?>
          <input type="hidden" name="action" value="save_ns">
          <?php for ($i = 1; $i <= 4; $i++): $k = "ns{$i}"; ?>
            <div class="mb-2">
              <label class="form-label small">Nameserver <?= $i ?></label>
              <input type="text" name="<?= $k ?>" class="form-control" value="<?= e($nameservers[$k] ?? ($domain[$k] ?? '')) ?>" placeholder="ns<?= $i ?>.example.com">
            </div>
          <?php endfor; ?>
          <button type="submit" class="btn btn-primary btn-sm mt-2">Change Nameservers</button>
        </form>
      </div>
    </div>
  </div>

  <!-- Lock, Auto-Renew & EPP -->
  <div class="col-lg-6">
    <div class="card mb-3">
      <div class="card-header fw-semibold">Registrar Lock &amp; Auto-Renew</div>
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3 pb-3 border-bottom">
          <div>
            <div class="fw-medium">Registrar Transfer Lock</div>
            <div class="small text-secondary">Current state: <?= $locked ? '<span class="text-success fw-medium">Locked</span>' : '<span class="text-danger fw-medium">Unlocked</span>' ?></div>
          </div>
          <form method="post" action="<?= e(app_url("client/domains/{$id}")) ?>" class="m-0">
            <?= \App\Core\Csrf::field() ?>
            <input type="hidden" name="action" value="toggle_lock">
            <input type="hidden" name="lock" value="<?= $locked ? '0' : '1' ?>">
            <button type="submit" class="btn btn-sm btn-outline-<?= $locked ? 'warning' : 'success' ?>">
              <?= $locked ? 'Disable Lock' : 'Enable Lock' ?>
            </button>
          </form>
        </div>

        <div class="d-flex justify-content-between align-items-center">
          <div>
            <div class="fw-medium">Auto-Renew</div>
            <div class="small text-secondary">Current state: <?= empty($domain['do_not_renew']) ? '<span class="text-success fw-medium">Enabled</span>' : '<span class="text-secondary">Disabled</span>' ?></div>
          </div>
          <form method="post" action="<?= e(app_url("client/domains/{$id}")) ?>" class="m-0">
            <?= \App\Core\Csrf::field() ?>
            <input type="hidden" name="action" value="toggle_renew">
            <button type="submit" class="btn btn-sm btn-outline-primary">
              <?= empty($domain['do_not_renew']) ? 'Disable Auto-Renew' : 'Enable Auto-Renew' ?>
            </button>
          </form>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-header fw-semibold">EPP / Auth Transfer Code</div>
      <div class="card-body">
        <?php if ($eppCode !== null): ?>
          <div class="alert alert-info mb-0">EPP Code: <code class="fw-semibold"><?= e($eppCode) ?></code></div>
        <?php else: ?>
          <p class="small text-secondary mb-2">Need to transfer this domain away? Request the EPP authorization code from your registrar module.</p>
          <a href="<?= e(app_url("client/domains/{$id}?epp=1")) ?>" class="btn btn-sm btn-outline-secondary">Get EPP Code</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require \App\Core\Theme::clientLayoutPath();
