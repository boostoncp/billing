<?php
/** WHMCS 1:1 Domains Tab inside Client Profile */
$domains    = $tabData['domains'] ?? [];
$selDom     = $tabData['selectedDomain'] ?? null;
$registrars = $tabData['registrars'] ?? ['manual', 'resellerclub'];
$eppCode    = $tabData['eppCode'] ?? null;
$nsLive     = !empty($tabData['nsLive']);
$nsError    = (string) ($tabData['nsError'] ?? '');
?>
<div class="row g-3 mb-3">
  <div class="col-lg-8">
    <?php if ($selDom): $did = (int) $selDom['id']; ?>
      <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
          <div class="d-flex align-items-center gap-2">
            <span class="fw-semibold">Domain:</span>
            <select class="form-select form-select-sm" style="width:auto;" onchange="if(this.value) location.href=this.value;">
              <?php foreach ($domains as $dm): ?>
                <option value="<?= e(admin_url("clients/{$cid}?tab=domains&domain_id=" . $dm['id'])) ?>" <?= (int) $dm['id'] === $did ? 'selected' : '' ?>>
                  <?= e($dm['domain']) ?> [<?= e($dm['status']) ?>]
                </option>
              <?php endforeach; ?>
            </select>
            <?php if ($nsLive): ?>
              <span class="badge text-bg-success-subtle text-success border border-success-subtle">Live from <?= e(ucfirst($selDom['registrar'])) ?></span>
            <?php endif; ?>
          </div>
          <div class="d-flex gap-2">
            <a href="<?= e(admin_url("clients/{$cid}?tab=domains&domain_id={$did}")) ?>" class="btn btn-sm btn-outline-primary">Sync Registrar NS</a>
            <a href="<?= e(admin_url("clients/{$cid}?tab=domains&domain_id={$did}&epp=1")) ?>" class="btn btn-sm btn-outline-secondary">Get EPP Code</a>
          </div>
        </div>
        <div class="card-body">
          <?php if ($nsError !== ''): ?>
            <div class="alert alert-warning py-2 small">Registrar Sync Warning (<?= e(ucfirst($selDom['registrar'] ?: 'manual')) ?>): <?= e($nsError) ?></div>
          <?php endif; ?>
          <?php if ($eppCode !== null): ?>
            <div class="alert alert-info py-2 small">EPP / Auth Code: <code><?= e((string) $eppCode) ?></code></div>
          <?php endif; ?>
          <form method="post" action="<?= e(admin_url("clients/{$cid}/action")) ?>">
            <?= \App\Core\Csrf::field() ?>
            <input type="hidden" name="action" value="save_domain">
            <input type="hidden" name="domain_id" value="<?= $did ?>">
            <div class="row g-3 small">
              <div class="col-md-6"><label class="form-label">Domain</label><input type="text" name="domain" class="form-control form-control-sm" value="<?= e($selDom['domain']) ?>" required></div>
              <div class="col-md-3">
                <label class="form-label">Registrar</label>
                <select name="registrar" class="form-select form-select-sm">
                  <?php foreach ($registrars as $rg): ?>
                    <option value="<?= e($rg) ?>" <?= ($selDom['registrar'] ?: 'manual') === $rg ? 'selected' : '' ?>><?= e(ucfirst($rg)) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-3"><label class="form-label">Period (Years)</label><input type="number" min="1" max="10" name="registration_period" class="form-control form-control-sm" value="<?= (int) $selDom['registration_period'] ?>"></div>
              <div class="col-md-4"><label class="form-label">Registration Date</label><input type="date" name="registration_date" class="form-control form-control-sm" value="<?= e(substr((string) ($selDom['registration_date'] ?? ''), 0, 10)) ?>"></div>
              <div class="col-md-4"><label class="form-label">Expiry Date</label><input type="date" name="expiry_date" class="form-control form-control-sm" value="<?= e(substr((string) ($selDom['expiry_date'] ?? ''), 0, 10)) ?>"></div>
              <div class="col-md-4"><label class="form-label">Next Due Date</label><input type="date" name="next_due_date" class="form-control form-control-sm" value="<?= e(substr((string) ($selDom['next_due_date'] ?? ''), 0, 10)) ?>"></div>
              <div class="col-md-6"><label class="form-label">Recurring Amount</label><input type="number" step="0.01" name="recurring_amount" class="form-control form-control-sm" value="<?= e((string) $selDom['recurring_amount']) ?>"></div>
              <div class="col-md-6">
                <label class="form-label">Status</label>
                <select name="status" class="form-select form-select-sm">
                  <?php foreach (['Pending', 'Active', 'Expired', 'Transferred Away', 'Cancelled', 'Fraud'] as $dst): ?>
                    <option value="<?= e($dst) ?>" <?= $selDom['status'] === $dst ? 'selected' : '' ?>><?= e($dst) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <?php for ($n = 1; $n <= 4; $n++): $nk = "ns{$n}"; ?>
                <div class="col-md-6"><label class="form-label">Nameserver <?= $n ?></label><input type="text" name="<?= $nk ?>" class="form-control form-control-sm" value="<?= e($selDom[$nk] ?? '') ?>" placeholder="ns<?= $n ?>.example.com"></div>
              <?php endfor; ?>
              <div class="col-md-4">
                <label class="form-check"><input type="checkbox" name="registrar_lock" class="form-check-input" <?= !empty($selDom['registrar_lock']) ? 'checked' : '' ?>><span class="form-check-label">Registrar Lock Enabled</span></label>
              </div>
              <div class="col-md-4">
                <label class="form-check"><input type="checkbox" name="do_not_renew" class="form-check-input" <?= !empty($selDom['do_not_renew']) ? 'checked' : '' ?>><span class="form-check-label">Disable Auto-Renew</span></label>
              </div>
              <div class="col-md-4">
                <label class="form-check"><input type="checkbox" name="sync_to_registrar" value="1" class="form-check-input" checked><span class="form-check-label">Push NS &amp; Lock to Registrar</span></label>
              </div>
            </div>
            <div class="mt-3 d-flex justify-content-between">
              <button type="submit" class="btn btn-primary btn-sm">Save Changes</button>
              <button type="submit" name="action" value="delete_domain" class="btn btn-outline-danger btn-sm" onclick="return confirm('Delete this domain?')">Delete Domain</button>
            </div>
          </form>
        </div>
      </div>
    <?php else: ?>
      <div class="card"><div class="card-body text-secondary small py-4 text-center">No domains registered for this client yet. Add a domain on the right.</div></div>
    <?php endif; ?>
  </div>

  <div class="col-lg-4">
    <div class="card">
      <div class="card-header"><h3 class="card-title mb-0">Register / Add Domain</h3></div>
      <div class="card-body">
        <form method="post" action="<?= e(admin_url("clients/{$cid}/action")) ?>">
          <?= \App\Core\Csrf::field() ?>
          <input type="hidden" name="action" value="add_domain">
          <div class="mb-2"><label class="form-label small">Domain Name *</label><input type="text" name="domain" class="form-control form-control-sm" placeholder="example.com" required></div>
          <div class="mb-2">
            <label class="form-label small">Registrar</label>
            <select name="registrar" class="form-select form-select-sm">
              <?php foreach ($registrars as $rg): ?>
                <option value="<?= e($rg) ?>"><?= e(ucfirst($rg)) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="row g-2 mb-3">
            <div class="col-6"><label class="form-label small">Years</label><input type="number" min="1" max="10" name="period" class="form-control form-control-sm" value="1"></div>
            <div class="col-6"><label class="form-label small">Amount</label><input type="number" step="0.01" name="amount" class="form-control form-control-sm" value="12.99"></div>
          </div>
          <button type="submit" class="btn btn-primary btn-sm w-100">Add Domain</button>
        </form>
      </div>
    </div>
  </div>
</div>
