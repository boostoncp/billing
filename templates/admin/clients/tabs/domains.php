<?php
/** WHMCS 1:1 Domains Tab inside Client Profile */
$domains    = $tabData['domains'] ?? [];
$selDom     = $tabData['selectedDomain'] ?? null;
$registrars = $tabData['registrars'] ?? ['manual', 'resellerclub'];
$eppCode    = $tabData['eppCode'] ?? null;
$nsLive     = !empty($tabData['nsLive']);
$nsError    = (string) ($tabData['nsError'] ?? '');
$caps       = $tabData['caps'] ?? [];
$defaultNs  = $tabData['defaultNs'] ?? ['dns1.registrar-servers.com', 'dns2.registrar-servers.com'];
$dnsRecords = $tabData['dnsRecords'] ?? [];
?>
<div class="row g-3 mb-3">
  <div class="col-lg-8">
    <?php if ($selDom): $did = (int) $selDom['id']; ?>
      <div class="card mb-3">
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
          <div class="d-flex flex-wrap gap-2">
            <a href="<?= e(admin_url("clients/{$cid}?tab=domains&domain_id={$did}")) ?>" class="btn btn-sm btn-outline-primary">Sync Registrar NS</a>
            <?php if (!empty($caps['DNSManagement'])): ?>
              <a href="<?= e(admin_url("clients/{$cid}?tab=domains&domain_id={$did}&dns=1")) ?>" class="btn btn-sm btn-outline-secondary">View DNS Records</a>
            <?php endif; ?>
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
          <form method="post" action="<?= e(admin_url("clients/{$cid}/action")) ?>" id="bb-admin-domain-form">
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
              <div class="col-12 d-flex justify-content-between align-items-center pt-1">
                <span class="fw-semibold">Nameservers</span>
                <button type="button" class="btn btn-sm btn-outline-secondary" id="bb-fill-default-ns">Use Default Nameservers</button>
              </div>
              <?php for ($n = 1; $n <= 5; $n++): $nk = "ns{$n}"; ?>
                <div class="col-md-<?= $n === 5 ? '12' : '6' ?>">
                  <label class="form-label">Nameserver <?= $n ?></label>
                  <input type="text" name="<?= $nk ?>" id="bb-admin-<?= $nk ?>" class="form-control form-control-sm" value="<?= e($selDom[$nk] ?? '') ?>" placeholder="ns<?= $n ?>.example.com">
                </div>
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
              <div class="col-12 pt-1"><span class="fw-semibold">Active Domain Addons</span></div>
              <div class="col-md-4">
                <label class="form-check"><input type="checkbox" name="dns_management" value="1" class="form-check-input" <?= !empty($selDom['dns_management']) ? 'checked' : '' ?>><span class="form-check-label">DNS Management</span></label>
              </div>
              <div class="col-md-4">
                <label class="form-check"><input type="checkbox" name="email_forwarding" value="1" class="form-check-input" <?= !empty($selDom['email_forwarding']) ? 'checked' : '' ?>><span class="form-check-label">Email Forwarding</span></label>
              </div>
              <div class="col-md-4">
                <label class="form-check"><input type="checkbox" name="id_protection" value="1" class="form-check-input" <?= !empty($selDom['id_protection']) ? 'checked' : '' ?>><span class="form-check-label">ID Protection (WHOIS Privacy)</span></label>
              </div>
            </div>
            <div class="mt-3 d-flex justify-content-between">
              <button type="submit" class="btn btn-primary btn-sm">Save Changes</button>
              <button type="submit" name="action" value="delete_domain" class="btn btn-outline-danger btn-sm" onclick="return confirm('Delete this domain?')">Delete Domain</button>
            </div>
          </form>
        </div>
      </div>

      <!-- WHMCS Registrar Commands -->
      <div class="card mb-3">
        <div class="card-header fw-semibold">Registrar Commands (<?= e(ucfirst($selDom['registrar'] ?: 'manual')) ?>)</div>
        <div class="card-body">
          <div class="d-flex flex-wrap gap-2 align-items-center">
            <form method="post" action="<?= e(admin_url("clients/{$cid}/action")) ?>" class="m-0">
              <?= \App\Core\Csrf::field() ?>
              <input type="hidden" name="action" value="domain_cmd"><input type="hidden" name="domain_id" value="<?= $did ?>"><input type="hidden" name="cmd" value="RegisterDomain">
              <button type="submit" class="btn btn-sm btn-outline-success" onclick="return confirm('Execute RegisterDomain with live registrar API?')">Register</button>
            </form>
            <form method="post" action="<?= e(admin_url("clients/{$cid}/action")) ?>" class="d-flex gap-1 m-0">
              <?= \App\Core\Csrf::field() ?>
              <input type="hidden" name="action" value="domain_cmd"><input type="hidden" name="domain_id" value="<?= $did ?>"><input type="hidden" name="cmd" value="TransferDomain">
              <input type="text" name="epp_secret" class="form-control form-control-sm" style="width:130px;" placeholder="EPP Code...">
              <button type="submit" class="btn btn-sm btn-outline-primary" onclick="return confirm('Execute TransferDomain?')">Transfer</button>
            </form>
            <form method="post" action="<?= e(admin_url("clients/{$cid}/action")) ?>" class="m-0">
              <?= \App\Core\Csrf::field() ?>
              <input type="hidden" name="action" value="domain_cmd"><input type="hidden" name="domain_id" value="<?= $did ?>"><input type="hidden" name="cmd" value="RenewDomain">
              <button type="submit" class="btn btn-sm btn-outline-primary" onclick="return confirm('Execute RenewDomain with live registrar API?')">Renew</button>
            </form>
            <?php if (!empty($caps['Sync'])): ?>
              <form method="post" action="<?= e(admin_url("clients/{$cid}/action")) ?>" class="m-0">
                <?= \App\Core\Csrf::field() ?>
                <input type="hidden" name="action" value="domain_cmd"><input type="hidden" name="domain_id" value="<?= $did ?>"><input type="hidden" name="cmd" value="Sync">
                <button type="submit" class="btn btn-sm btn-outline-secondary">Sync Expiry</button>
              </form>
            <?php endif; ?>
            <?php if (!empty($caps['IDProtectToggle'])): ?>
              <form method="post" action="<?= e(admin_url("clients/{$cid}/action")) ?>" class="m-0">
                <?= \App\Core\Csrf::field() ?>
                <input type="hidden" name="action" value="domain_cmd"><input type="hidden" name="domain_id" value="<?= $did ?>"><input type="hidden" name="cmd" value="IDProtectToggle">
                <button type="submit" class="btn btn-sm btn-outline-info">Toggle ID Protect (<?= !empty($selDom['id_protection']) ? 'ON' : 'OFF' ?>)</button>
              </form>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <?php if (!empty($caps['PrivateNameservers'])): ?>
        <div class="card mb-3">
          <div class="card-header fw-semibold">Private Nameservers / Glue Records</div>
          <div class="card-body row g-3">
            <div class="col-md-4">
              <form method="post" action="<?= e(admin_url("clients/{$cid}/action")) ?>">
                <?= \App\Core\Csrf::field() ?>
                <input type="hidden" name="action" value="domain_glue"><input type="hidden" name="domain_id" value="<?= $did ?>"><input type="hidden" name="glue_action" value="register">
                <div class="small fw-medium mb-1">Register Child NS</div>
                <input type="text" name="ns_host" class="form-control form-control-sm mb-1" placeholder="ns1" required>
                <input type="text" name="ns_ip" class="form-control form-control-sm mb-2" placeholder="IPv4 Address" required>
                <button type="submit" class="btn btn-primary btn-sm">Register NS</button>
              </form>
            </div>
            <div class="col-md-4">
              <form method="post" action="<?= e(admin_url("clients/{$cid}/action")) ?>">
                <?= \App\Core\Csrf::field() ?>
                <input type="hidden" name="action" value="domain_glue"><input type="hidden" name="domain_id" value="<?= $did ?>"><input type="hidden" name="glue_action" value="modify">
                <div class="small fw-medium mb-1">Modify Child NS IP</div>
                <input type="text" name="ns_host" class="form-control form-control-sm mb-1" placeholder="ns1" required>
                <input type="text" name="current_ip" class="form-control form-control-sm mb-1" placeholder="Current IP" required>
                <input type="text" name="new_ip" class="form-control form-control-sm mb-2" placeholder="New IP" required>
                <button type="submit" class="btn btn-outline-primary btn-sm">Modify NS</button>
              </form>
            </div>
            <div class="col-md-4">
              <form method="post" action="<?= e(admin_url("clients/{$cid}/action")) ?>">
                <?= \App\Core\Csrf::field() ?>
                <input type="hidden" name="action" value="domain_glue"><input type="hidden" name="domain_id" value="<?= $did ?>"><input type="hidden" name="glue_action" value="delete">
                <div class="small fw-medium mb-1">Delete Child NS</div>
                <input type="text" name="ns_host" class="form-control form-control-sm mb-2" placeholder="ns1" required>
                <button type="submit" class="btn btn-outline-danger btn-sm" onclick="return confirm('Delete child nameserver?')">Delete NS</button>
              </form>
            </div>
          </div>
        </div>
      <?php endif; ?>

      <?php if (!empty($dnsRecords)): ?>
        <div class="card mb-3">
          <div class="card-header fw-semibold">Live DNS Host Records (<?= count($dnsRecords) ?>)</div>
          <div class="table-responsive">
            <table class="table table-sm mb-0 small">
              <thead><tr><th>Host</th><th>Type</th><th>Address / Value</th><th>Priority</th></tr></thead>
              <tbody>
                <?php foreach ($dnsRecords as $dr): ?>
                  <tr>
                    <td><code><?= e((string) ($dr['hostname'] ?? '')) ?></code></td>
                    <td><span class="badge text-bg-secondary"><?= e((string) ($dr['type'] ?? '')) ?></span></td>
                    <td><?= e((string) ($dr['address'] ?? '')) ?></td>
                    <td><?= e((string) ($dr['priority'] ?? '—')) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      <?php endif; ?>
    <?php else: ?>
      <div class="card"><div class="card-body text-secondary small py-4 text-center">No domains registered for this client yet. Add a domain on the right.</div></div>
    <?php endif; ?>
  </div>
  <script>
  document.getElementById('bb-fill-default-ns')?.addEventListener('click', function () {
    const defs = <?= json_encode(array_values($defaultNs)) ?>;
    for (let i = 1; i <= 5; i++) {
      const el = document.getElementById('bb-admin-ns' + i);
      if (el) el.value = defs[i - 1] || '';
    }
  });
  </script>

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
