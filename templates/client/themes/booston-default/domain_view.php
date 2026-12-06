<?php
/** @var array $domain @var array $caps @var string $activeTab @var array $defaultNs @var array $nameservers @var bool $locked @var ?string $eppCode @var ?string $eppError @var array $dnsRecords @var string $dnsError @var array $emailForwarders @var string $emailError @var array $contactDetails @var string $contactError @var ?string $success @var ?string $error */
ob_start();
$id = (int) $domain['id'];
$regName = ucfirst($domain['registrar'] ?: 'manual');

$domainTabs = [
    'nameservers' => 'Nameservers & Lock',
];
if (!empty($caps['PrivateNameservers'])) {
    $domainTabs['privatens'] = 'Private Nameservers (Glue)';
}
if (!empty($caps['DNSManagement'])) {
    $domainTabs['dns'] = 'DNS Management';
}
if (!empty($caps['EmailForwarding'])) {
    $domainTabs['email'] = 'Email Forwarding';
}
if (!empty($caps['ContactDetails'])) {
    $domainTabs['contacts'] = 'WHOIS Contacts';
}
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h4 fw-semibold mb-0"><?= e($domain['domain']) ?></h1>
    <div class="small text-secondary">
      Registrar: <strong><?= e($regName) ?></strong> &bull;
      Status: <span class="text-success fw-medium"><?= e($domain['status']) ?></span>
      <?php if (!empty($domain['expiry_date'])): ?>
        &bull; Expires: <?= e(format_date($domain['expiry_date'], true)) ?>
      <?php endif; ?>
    </div>
    <div class="d-flex flex-wrap gap-1 mt-2">
      <span class="badge border <?= !empty($domain['dns_management']) ? 'bg-success-subtle text-success border-success-subtle' : 'text-bg-light text-secondary' ?>">
        DNS Management: <?= !empty($domain['dns_management']) ? 'Active' : 'Off' ?>
      </span>
      <span class="badge border <?= !empty($domain['email_forwarding']) ? 'bg-success-subtle text-success border-success-subtle' : 'text-bg-light text-secondary' ?>">
        Email Forwarding: <?= !empty($domain['email_forwarding']) ? 'Active' : 'Off' ?>
      </span>
      <span class="badge border <?= !empty($domain['id_protection']) ? 'bg-primary-subtle text-primary border-primary-subtle' : 'text-bg-light text-secondary' ?>">
        ID Protection: <?= !empty($domain['id_protection']) ? 'Enabled' : 'Disabled' ?>
      </span>
      <?php if (!empty($domain['id_protection']) && !empty($caps['IDProtectToggle'])): ?>
        <form method="post" action="<?= e(app_url("client/domains/{$id}")) ?>" class="d-inline m-0">
          <?= \App\Core\Csrf::field() ?>
          <input type="hidden" name="action" value="toggle_idprotect">
          <button type="submit" class="badge border bg-body-tertiary text-body" style="cursor:pointer;">Sync Privacy</button>
        </form>
      <?php endif; ?>
    </div>
  </div>
  <a href="<?= e(app_url('client/domains')) ?>" class="btn btn-outline-secondary btn-sm">&larr; Back to Domains</a>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<!-- WHMCS Domain Management Tabs (Priority-Plus) -->
<div class="bb-tabs-wrap">
  <ul class="nav nav-tabs">
    <?php foreach ($domainTabs as $tk => $tl): ?>
      <li class="nav-item">
        <a class="nav-link <?= $activeTab === $tk ? 'active fw-medium' : '' ?>" href="<?= e(app_url("client/domains/{$id}?tab={$tk}")) ?>"><?= e($tl) ?></a>
      </li>
    <?php endforeach; ?>
  </ul>
  <div class="dropdown bb-tabs-more d-none pb-1">
    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-label="More Domain Tabs"></button>
    <ul class="dropdown-menu dropdown-menu-end bb-tabs-more-menu"></ul>
  </div>
</div>

<?php if ($activeTab === 'privatens' && !empty($caps['PrivateNameservers'])): ?>
  <div class="row g-3">
    <div class="col-lg-4">
      <div class="card h-100">
        <div class="card-header fw-semibold">Register a Nameserver (Glue Record)</div>
        <div class="card-body">
          <form method="post" action="<?= e(app_url("client/domains/{$id}")) ?>">
            <?= \App\Core\Csrf::field() ?>
            <input type="hidden" name="action" value="register_ns">
            <input type="hidden" name="tab" value="privatens">
            <div class="mb-2">
              <label class="form-label small">Nameserver</label>
              <div class="input-group input-group-sm">
                <input type="text" name="ns_host" class="form-control" placeholder="ns1" required>
                <span class="input-group-text">.<?= e($domain['domain']) ?></span>
              </div>
            </div>
            <div class="mb-3">
              <label class="form-label small">IP Address</label>
              <input type="text" name="ns_ip" class="form-control form-control-sm" placeholder="192.0.2.10" required>
            </div>
            <button type="submit" class="btn btn-primary btn-sm">Register Nameserver</button>
          </form>
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="card h-100">
        <div class="card-header fw-semibold">Modify a Nameserver IP</div>
        <div class="card-body">
          <form method="post" action="<?= e(app_url("client/domains/{$id}")) ?>">
            <?= \App\Core\Csrf::field() ?>
            <input type="hidden" name="action" value="modify_ns">
            <input type="hidden" name="tab" value="privatens">
            <div class="mb-2">
              <label class="form-label small">Nameserver</label>
              <div class="input-group input-group-sm">
                <input type="text" name="ns_host" class="form-control" placeholder="ns1" required>
                <span class="input-group-text">.<?= e($domain['domain']) ?></span>
              </div>
            </div>
            <div class="mb-2">
              <label class="form-label small">Current IP Address</label>
              <input type="text" name="current_ip" class="form-control form-control-sm" placeholder="Old IPv4" required>
            </div>
            <div class="mb-3">
              <label class="form-label small">New IP Address</label>
              <input type="text" name="new_ip" class="form-control form-control-sm" placeholder="New IPv4" required>
            </div>
            <button type="submit" class="btn btn-outline-primary btn-sm">Modify Nameserver</button>
          </form>
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="card h-100">
        <div class="card-header fw-semibold">Delete a Nameserver</div>
        <div class="card-body">
          <form method="post" action="<?= e(app_url("client/domains/{$id}")) ?>">
            <?= \App\Core\Csrf::field() ?>
            <input type="hidden" name="action" value="delete_ns">
            <input type="hidden" name="tab" value="privatens">
            <div class="mb-3">
              <label class="form-label small">Nameserver to Delete</label>
              <div class="input-group input-group-sm">
                <input type="text" name="ns_host" class="form-control" placeholder="ns1" required>
                <span class="input-group-text">.<?= e($domain['domain']) ?></span>
              </div>
              <div class="form-text">Removes child glue record from <?= e($regName) ?> registry.</div>
            </div>
            <button type="submit" class="btn btn-outline-danger btn-sm" onclick="return confirm('Delete this private nameserver?')">Delete Nameserver</button>
          </form>
        </div>
      </div>
    </div>
  </div>

<?php elseif ($activeTab === 'dns' && !empty($caps['DNSManagement'])): ?>
  <div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
      <span class="fw-semibold">DNS Host Records</span>
      <button type="button" class="btn btn-sm btn-outline-primary" id="bb-add-dns-row">+ Add Record</button>
    </div>
    <div class="card-body">
      <?php if ($dnsError !== ''): ?>
        <div class="alert alert-warning py-2 small"><?= e($dnsError) ?> (Ensure domain uses <?= e($regName) ?> Default Nameservers to manage host records here.)</div>
      <?php endif; ?>
      <form method="post" action="<?= e(app_url("client/domains/{$id}")) ?>">
        <?= \App\Core\Csrf::field() ?>
        <input type="hidden" name="action" value="save_dns">
        <input type="hidden" name="tab" value="dns">
        <div class="table-responsive">
          <table class="table table-sm align-middle" id="bb-dns-table">
            <thead>
              <tr>
                <th>Host Name</th>
                <th style="width:140px;">Record Type</th>
                <th>Address / Value</th>
                <th style="width:95px;">Priority</th>
                <th style="width:70px;"></th>
              </tr>
            </thead>
            <tbody>
              <?php
              $rows = !empty($dnsRecords) ? $dnsRecords : [['hostname' => '@', 'type' => 'A', 'address' => '', 'priority' => '10']];
              foreach ($rows as $rec):
              ?>
                <tr>
                  <td><input type="text" name="dns_host[]" class="form-control form-control-sm" value="<?= e((string) ($rec['hostname'] ?? '@')) ?>" placeholder="@ or www"></td>
                  <td>
                    <select name="dns_type[]" class="form-select form-select-sm">
                      <?php foreach (['A', 'AAAA', 'CNAME', 'MX', 'MXE', 'TXT', 'SRV', 'NS', 'URL', 'URL301'] as $rt): ?>
                        <option value="<?= e($rt) ?>" <?= strtoupper((string) ($rec['type'] ?? 'A')) === $rt ? 'selected' : '' ?>><?= e($rt) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </td>
                  <td><input type="text" name="dns_addr[]" class="form-control form-control-sm" value="<?= e((string) ($rec['address'] ?? '')) ?>" placeholder="IP / Target / TXT value"></td>
                  <td><input type="number" name="dns_prio[]" class="form-control form-control-sm" value="<?= e((string) ($rec['priority'] ?? '10')) ?>"></td>
                  <td><button type="button" class="btn btn-sm btn-outline-danger bb-rm-row">&times;</button></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <button type="submit" class="btn btn-primary btn-sm mt-2">Save DNS Records</button>
      </form>
    </div>
  </div>
  <script>
  document.getElementById('bb-add-dns-row')?.addEventListener('click', function () {
    const tbody = document.querySelector('#bb-dns-table tbody');
    const tr = document.createElement('tr');
    tr.innerHTML = '<td><input type="text" name="dns_host[]" class="form-control form-control-sm" placeholder="@ or sub"></td>'
      + '<td><select name="dns_type[]" class="form-select form-select-sm"><option>A</option><option>AAAA</option><option>CNAME</option><option>MX</option><option>TXT</option><option>SRV</option><option>URL</option></select></td>'
      + '<td><input type="text" name="dns_addr[]" class="form-control form-control-sm" placeholder="Value"></td>'
      + '<td><input type="number" name="dns_prio[]" class="form-control form-control-sm" value="10"></td>'
      + '<td><button type="button" class="btn btn-sm btn-outline-danger bb-rm-row">&times;</button></td>';
    tbody.appendChild(tr);
  });
  document.addEventListener('click', function (e) {
    if (e.target && e.target.classList.contains('bb-rm-row')) {
      const tr = e.target.closest('tr');
      if (tr && tr.parentElement.children.length > 1) tr.remove();
    }
  });
  </script>

<?php elseif ($activeTab === 'email' && !empty($caps['EmailForwarding'])): ?>
  <div class="card" style="max-width:760px;">
    <div class="card-header d-flex justify-content-between align-items-center">
      <span class="fw-semibold">Email Forwarding</span>
      <button type="button" class="btn btn-sm btn-outline-primary" id="bb-add-fwd-row">+ Add Forwarder</button>
    </div>
    <div class="card-body">
      <?php if ($emailError !== ''): ?><div class="alert alert-warning py-2 small"><?= e($emailError) ?></div><?php endif; ?>
      <form method="post" action="<?= e(app_url("client/domains/{$id}")) ?>">
        <?= \App\Core\Csrf::field() ?>
        <input type="hidden" name="action" value="save_email">
        <input type="hidden" name="tab" value="email">
        <div id="bb-fwd-list">
          <?php $fwdRows = !empty($emailForwarders) ? $emailForwarders : [['prefix' => '', 'forwardto' => '']]; ?>
          <?php foreach ($fwdRows as $fr): ?>
            <div class="row g-2 align-items-center mb-2 bb-fwd-item">
              <div class="col-md-5">
                <div class="input-group input-group-sm">
                  <input type="text" name="prefix[]" class="form-control" value="<?= e((string) ($fr['prefix'] ?? '')) ?>" placeholder="info">
                  <span class="input-group-text">@<?= e($domain['domain']) ?></span>
                </div>
              </div>
              <div class="col-md-6">
                <input type="email" name="forwardto[]" class="form-control form-control-sm" value="<?= e((string) ($fr['forwardto'] ?? '')) ?>" placeholder="destination@gmail.com">
              </div>
              <div class="col-md-1">
                <button type="button" class="btn btn-sm btn-outline-danger bb-rm-fwd">&times;</button>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
        <button type="submit" class="btn btn-primary btn-sm mt-2">Save Email Forwarding</button>
      </form>
    </div>
  </div>
  <script>
  document.getElementById('bb-add-fwd-row')?.addEventListener('click', function () {
    const wrap = document.getElementById('bb-fwd-list');
    const div = document.createElement('div');
    div.className = 'row g-2 align-items-center mb-2 bb-fwd-item';
    div.innerHTML = '<div class="col-md-5"><div class="input-group input-group-sm"><input type="text" name="prefix[]" class="form-control" placeholder="support"><span class="input-group-text">@<?= e($domain['domain']) ?></span></div></div>'
      + '<div class="col-md-6"><input type="email" name="forwardto[]" class="form-control form-control-sm" placeholder="target@example.com"></div>'
      + '<div class="col-md-1"><button type="button" class="btn btn-sm btn-outline-danger bb-rm-fwd">&times;</button></div>';
    wrap.appendChild(div);
  });
  document.addEventListener('click', function (e) {
    if (e.target && e.target.classList.contains('bb-rm-fwd')) {
      const item = e.target.closest('.bb-fwd-item');
      if (item && item.parentElement.children.length > 1) item.remove();
    }
  });
  </script>

<?php elseif ($activeTab === 'contacts' && !empty($caps['ContactDetails'])): ?>
  <div class="card">
    <div class="card-header fw-semibold">WHOIS Contact Information</div>
    <div class="card-body">
      <div class="alert alert-warning py-2 small">
        <strong>ICANN Verification Notice:</strong> Changing Registrant First/Last Name, Organization, or Email triggers a mandatory confirmation email from <?= e($regName) ?>. Failing to confirm within 15 days will temporarily suspend/lock the domain.
      </div>
      <?php if ($contactError !== ''): ?><div class="alert alert-warning py-2 small"><?= e($contactError) ?></div><?php endif; ?>
      <?php if (!empty($contactDetails)): ?>
        <form method="post" action="<?= e(app_url("client/domains/{$id}")) ?>" onsubmit="return confirm('Updating WHOIS Registrant details triggers an ICANN confirmation email from the registrar. Continue?');">
          <?= \App\Core\Csrf::field() ?>
          <input type="hidden" name="action" value="save_contacts">
          <input type="hidden" name="tab" value="contacts">
          <div class="row g-3">
            <?php foreach ($contactDetails as $cType => $cFields): if (!is_array($cFields)) continue; ?>
              <div class="col-md-6">
                <div class="border rounded p-3 h-100">
                  <div class="fw-semibold mb-2 pb-1 border-bottom"><?= e($cType) ?> Contact</div>
                  <?php foreach ($cFields as $fk => $fv): ?>
                    <div class="mb-2">
                      <label class="form-label small mb-0"><?= e($fk) ?></label>
                      <input type="text" name="contactdetails[<?= e($cType) ?>][<?= e($fk) ?>]" class="form-control form-control-sm" value="<?= e((string) $fv) ?>">
                    </div>
                  <?php endforeach; ?>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
          <button type="submit" class="btn btn-primary btn-sm mt-3">Save Contact Details</button>
        </form>
      <?php else: ?>
        <div class="small text-secondary">No contact fields returned from <?= e($regName) ?>.</div>
      <?php endif; ?>
    </div>
  </div>

<?php else: ?>
  <?php
  $curNs1 = (string) ($nameservers['ns1'] ?? ($domain['ns1'] ?? ''));
  $curNs2 = (string) ($nameservers['ns2'] ?? ($domain['ns2'] ?? ''));
  $isDefaultSelected = (!empty($defaultNs) && strtolower($curNs1) === strtolower($defaultNs[0] ?? ''));
  ?>
  <div class="row g-3">
    <!-- Nameservers (Default vs Custom) -->
    <div class="col-lg-6">
      <div class="card h-100">
        <div class="card-header fw-semibold">Nameservers</div>
        <div class="card-body">
          <form method="post" action="<?= e(app_url("client/domains/{$id}")) ?>">
            <?= \App\Core\Csrf::field() ?>
            <input type="hidden" name="action" value="save_ns">
            <input type="hidden" name="tab" value="nameservers">

            <div class="mb-3 p-2 border rounded small">
              <label class="form-check mb-1">
                <input type="radio" name="ns_mode" value="default" class="form-check-input bb-ns-mode" <?= $isDefaultSelected ? 'checked' : '' ?>>
                <span class="form-check-label fw-medium">Use default nameservers</span>
              </label>
              <?php if (!empty($defaultNs)): ?>
                <div class="text-secondary ps-4 mb-2"><code><?= e(implode(', ', $defaultNs)) ?></code></div>
              <?php endif; ?>
              <label class="form-check">
                <input type="radio" name="ns_mode" value="custom" class="form-check-input bb-ns-mode" <?= !$isDefaultSelected ? 'checked' : '' ?>>
                <span class="form-check-label fw-medium">Use custom nameservers (enter below)</span>
              </label>
            </div>

            <div id="bb-custom-ns-fields">
              <?php for ($i = 1; $i <= 5; $i++): $k = "ns{$i}"; $val = (string) ($nameservers[$k] ?? ($domain[$k] ?? '')); ?>
                <div class="mb-2">
                  <label class="form-label small mb-1">Nameserver <?= $i ?><?= $i <= 2 ? ' *' : ' (optional)' ?></label>
                  <input type="text" name="<?= $k ?>" class="form-control form-control-sm bb-ns-input" value="<?= e($val) ?>" placeholder="ns<?= $i ?>.example.com">
                </div>
              <?php endfor; ?>
            </div>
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
              <input type="hidden" name="tab" value="nameservers">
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
              <input type="hidden" name="tab" value="nameservers">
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
          <?php if ($eppCode !== null && $eppCode !== ''): ?>
            <div class="alert alert-info mb-0 small">EPP Code: <code class="fw-semibold"><?= e((string) $eppCode) ?></code></div>
          <?php else: ?>
            <?php if (!empty($eppError)): ?><div class="alert alert-warning py-2 small"><?= e((string) $eppError) ?></div><?php endif; ?>
            <p class="small text-secondary mb-2">Need to transfer this domain away? Request the EPP authorization code from your registrar module.</p>
            <a href="<?= e(app_url("client/domains/{$id}?tab=nameservers&epp=1")) ?>" class="btn btn-sm btn-outline-secondary">Get EPP Code</a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
  <script>
  (function () {
    function syncNsMode() {
      const def = document.querySelector('.bb-ns-mode[value="default"]')?.checked;
      document.querySelectorAll('.bb-ns-input').forEach(el => { el.disabled = !!def; });
    }
    document.querySelectorAll('.bb-ns-mode').forEach(r => r.addEventListener('change', syncNsMode));
    syncNsMode();
  })();
  </script>
<?php endif; ?>
<?php
$content = ob_get_clean();
require \App\Core\Theme::clientLayoutPath();
