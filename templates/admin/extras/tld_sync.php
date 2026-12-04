<?php
ob_start();
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">Registrar TLD &amp; Domain Sync</h1>
    <div class="small text-secondary">Sync live wholesale TLD pricing into Domain Pricing and pull real expiry dates from registrars.</div>
  </div>
  <div class="d-flex gap-2">
    <a href="<?= e(admin_url('setup/domains')) ?>" class="btn btn-sm btn-outline-secondary">Domain Pricing</a>
    <a href="<?= e(admin_url('setup/registrars')) ?>" class="btn btn-sm btn-outline-secondary">Registrars</a>
  </div>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<div class="row g-3 mb-4">
  <div class="col-lg-7">
    <div class="card h-100">
      <div class="card-header">
        <h3 class="card-title mb-0">Sync TLD Pricing (Live API)</h3>
      </div>
      <div class="card-body">
        <form method="post" action="<?= e(admin_url('utilities/tld-sync')) ?>" class="row g-3 align-items-end">
          <?= \App\Core\Csrf::field() ?>
          <input type="hidden" name="action" value="sync_tlds">
          <div class="col-sm-4">
            <label class="form-label small">TLD Scope</label>
            <select name="scope" class="form-select form-select-sm">
              <option value="popular">Popular 20 + Existing</option>
              <option value="existing">Existing TLDs Only</option>
              <option value="all">All TLDs (up to 250)</option>
            </select>
          </div>
          <div class="col-sm-4">
            <label class="form-label small">Assign Registrar</label>
            <select name="registrar" class="form-select form-select-sm">
              <?php foreach (($registrars ?? ['porkbun', 'namecheap', 'namesilo', 'resellerclub']) as $reg): ?>
                <option value="<?= e($reg) ?>" <?= $reg === 'porkbun' ? 'selected' : '' ?>><?= e(ucfirst($reg)) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-sm-4">
            <label class="form-label small">Profit Markup (%)</label>
            <input type="number" step="0.5" min="0" max="500" name="markup_percent" class="form-control form-control-sm" value="15">
          </div>
          <div class="col-12 d-flex justify-content-between align-items-center">
            <span class="small text-secondary">Pulls real USD registration, renewal &amp; transfer rates and applies markup.</span>
            <button type="submit" class="btn btn-primary btn-sm">Sync TLD Prices Now</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card h-100">
      <div class="card-header">
        <h3 class="card-title mb-0">Domain Expiry &amp; Status Sync</h3>
      </div>
      <div class="card-body d-flex flex-column justify-content-between">
        <p class="small text-secondary mb-3">
          Query active domains via their assigned WHMCS/Booston registrar module (<code>_Sync()</code>) to update real expiry dates and transfer/active status. Also runs automatically inside Daily Cron.
        </p>
        <form method="post" action="<?= e(admin_url('utilities/tld-sync')) ?>" class="m-0">
          <?= \App\Core\Csrf::field() ?>
          <input type="hidden" name="action" value="sync_domains">
          <button type="submit" class="btn btn-outline-primary btn-sm">Sync All Active Domains</button>
        </form>
      </div>
    </div>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-6">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title mb-0">Configured TLD Pricing (<?= count($tlds ?? []) ?>)</h3>
      </div>
      <div class="table-responsive" style="max-height: 440px;">
        <table class="table table-sm align-middle mb-0">
          <thead>
            <tr>
              <th>TLD</th>
              <th>Registrar</th>
              <th>Register</th>
              <th>Transfer</th>
              <th>Renew</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($tlds)): ?>
              <tr><td colspan="5" class="text-center text-secondary py-4 small">No TLDs configured yet. Run Sync TLD Prices above.</td></tr>
            <?php else: ?>
              <?php foreach ($tlds as $t): ?>
                <tr>
                  <td class="fw-semibold"><?= e($t['tld']) ?></td>
                  <td><span class="badge text-bg-secondary-subtle text-body border"><?= e($t['registrar'] ?: 'manual') ?></span></td>
                  <td><?= e(format_currency($t['register_price'])) ?></td>
                  <td><?= e(format_currency($t['transfer_price'])) ?></td>
                  <td><?= e(format_currency($t['renew_price'])) ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="card">
      <div class="card-header">
        <h3 class="card-title mb-0">Recent Domains (<?= count($domains ?? []) ?>)</h3>
      </div>
      <div class="table-responsive" style="max-height: 440px;">
        <table class="table table-sm align-middle mb-0">
          <thead>
            <tr>
              <th>Domain</th>
              <th>Registrar</th>
              <th>Expiry</th>
              <th>Status</th>
              <th class="text-end">Sync</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($domains)): ?>
              <tr><td colspan="5" class="text-center text-secondary py-4 small">No domains found.</td></tr>
            <?php else: ?>
              <?php foreach ($domains as $d): ?>
                <tr>
                  <td>
                    <div class="fw-semibold small"><?= e($d['domain']) ?></div>
                    <div class="text-secondary" style="font-size:11px;"><?= e(trim(($d['first_name'] ?? '') . ' ' . ($d['last_name'] ?? ''))) ?></div>
                  </td>
                  <td class="small"><?= e($d['registrar'] ?: 'manual') ?></td>
                  <td class="small"><?= e((string) ($d['expiry_date'] ?: '-')) ?></td>
                  <td><span class="badge text-bg-light border"><?= e($d['status']) ?></span></td>
                  <td class="text-end">
                    <form method="post" action="<?= e(admin_url('utilities/tld-sync')) ?>" class="d-inline m-0">
                      <?= \App\Core\Csrf::field() ?>
                      <input type="hidden" name="action" value="sync_domains">
                      <input type="hidden" name="domain_id" value="<?= (int) $d['id'] ?>">
                      <button type="submit" class="btn btn-sm btn-outline-secondary py-0 px-2">Sync</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
