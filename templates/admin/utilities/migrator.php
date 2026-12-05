<?php
ob_start();
$cfg = is_array($savedCfg ?? null) ? $savedCfg : [];
?>
<style>
  .wiz-stepper { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: .75rem; }
  @media (max-width: 767.98px) { .wiz-stepper { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
  .wiz-step-pill {
    border: 1px solid var(--bs-border-color);
    background: var(--bs-body-bg);
    border-radius: .5rem;
    padding: .65rem .85rem;
    display: flex;
    align-items: center;
    gap: .65rem;
    transition: border-color .15s ease, background-color .15s ease;
  }
  .wiz-step-pill .wiz-num {
    width: 26px; height: 26px; border-radius: 999px;
    display: inline-flex; align-items: center; justify-content: center;
    font-size: .78rem; font-weight: 600; flex-shrink: 0;
    background: var(--bs-tertiary-bg); color: var(--bs-secondary-color);
    border: 1px solid var(--bs-border-color);
  }
  .wiz-step-pill.is-active {
    border-color: #1858a8;
    background: rgba(24, 88, 168, .06);
  }
  .wiz-step-pill.is-active .wiz-num {
    background: #1858a8; color: #fff; border-color: #1858a8;
  }
  .wiz-step-pill.is-done {
    border-color: rgba(25, 135, 84, .45);
    background: rgba(25, 135, 84, .05);
  }
  .wiz-step-pill.is-done .wiz-num {
    background: #198754; color: #fff; border-color: #198754;
  }
  .mig-console {
    background: #0f172a;
    color: #e2e8f0;
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: 12px;
    line-height: 1.55;
    height: 250px;
    overflow-y: auto;
    border-radius: .5rem;
    padding: .85rem 1rem;
    border: 1px solid rgba(148, 163, 184, .2);
  }
  .mig-log-line { margin-bottom: 2px; word-break: break-word; }
  .mig-log-time { color: #64748b; margin-right: 6px; }
  .mig-log-ok { color: #4ade80; }
  .mig-log-warn { color: #fbbf24; }
  .mig-log-err { color: #f87171; }
</style>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0"><i class="bi bi-arrow-left-right me-1 text-primary"></i> Guided WHMCS Migration Wizard</h1>
    <div class="small text-secondary">Idempotent, chunked WHMCS 7.x / 8.x database migration with bcrypt login preservation &amp; credential re-encryption.</div>
  </div>
  <a href="<?= e(admin_url('utilities/automation')) ?>" class="btn btn-sm btn-outline-secondary">&larr; Utilities</a>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<!-- 4-Step Progress Stepper -->
<div class="wiz-stepper mb-3" id="wiz-stepper">
  <div class="wiz-step-pill is-active" data-step-pill="1">
    <span class="wiz-num">1</span>
    <div class="min-w-0">
      <div class="small fw-semibold text-truncate">Source &amp; Decrypt</div>
      <div class="text-secondary" style="font-size: 11px;">MySQL &amp; Keys</div>
    </div>
  </div>
  <div class="wiz-step-pill" data-step-pill="2">
    <span class="wiz-num">2</span>
    <div class="min-w-0">
      <div class="small fw-semibold text-truncate">Select &amp; Strategy</div>
      <div class="text-secondary" style="font-size: 11px;">Pre-Flight Counts</div>
    </div>
  </div>
  <div class="wiz-step-pill" data-step-pill="3">
    <span class="wiz-num">3</span>
    <div class="min-w-0">
      <div class="small fw-semibold text-truncate">Chunked Import</div>
      <div class="text-secondary" style="font-size: 11px;">Zero-Timeout Loop</div>
    </div>
  </div>
  <div class="wiz-step-pill" data-step-pill="4">
    <span class="wiz-num">4</span>
    <div class="min-w-0">
      <div class="small fw-semibold text-truncate">Audit Report</div>
      <div class="text-secondary" style="font-size: 11px;">Verify Results</div>
    </div>
  </div>
</div>

<!-- STEP 1: Connection & Decryption Setup -->
<div id="panel-step-1">
  <div id="step1-error" class="alert alert-danger py-2 small d-none"></div>
  <form id="step1-form" autocomplete="off">
    <?= \App\Core\Csrf::field() ?>
    <div class="row g-3">
      <div class="col-lg-6">
        <div class="card h-100">
          <div class="card-header d-flex align-items-center justify-content-between">
            <h3 class="card-title mb-0"><i class="bi bi-database me-1"></i> 1. Source WHMCS Database (Read-Only)</h3>
            <span class="badge bg-body-secondary text-body border fw-normal">Non-destructive</span>
          </div>
          <div class="card-body">
            <div class="row g-3">
              <div class="col-md-8">
                <label class="form-label small fw-medium">MySQL Host *</label>
                <input type="text" name="host" class="form-control form-control-sm" value="<?= e((string) ($cfg['host'] ?? '127.0.0.1')) ?>" required>
              </div>
              <div class="col-md-4">
                <label class="form-label small fw-medium">Port *</label>
                <input type="number" name="port" class="form-control form-control-sm" value="<?= (int) ($cfg['port'] ?? 3306) ?>" required>
              </div>
              <div class="col-12">
                <label class="form-label small fw-medium">WHMCS Database Name *</label>
                <input type="text" name="database" class="form-control form-control-sm" value="<?= e((string) ($cfg['database'] ?? '')) ?>" placeholder="myhosting_billing" required>
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-medium">Database Username *</label>
                <input type="text" name="username" class="form-control form-control-sm" value="<?= e((string) ($cfg['username'] ?? '')) ?>" required>
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-medium">Database Password</label>
                <input type="password" name="password" class="form-control form-control-sm" value="<?= e((string) ($cfg['password'] ?? '')) ?>">
              </div>
            </div>
            <div class="alert alert-info py-2 px-3 small mt-3 mb-0">
              <i class="bi bi-shield-check me-1"></i>
              <strong>Login Passwords Preserved:</strong> WHMCS 8.x <code>tblusers</code> bcrypt hashes &amp; legacy salted hashes import directly so clients log in immediately with their existing passwords.
            </div>
          </div>
        </div>
      </div>

      <div class="col-lg-6">
        <div class="card h-100">
          <div class="card-header d-flex align-items-center justify-content-between">
            <h3 class="card-title mb-0"><i class="bi bi-key me-1"></i> 2. Hosting &amp; Server Password Decryption</h3>
            <span class="badge bg-primary-subtle text-primary border border-primary-subtle fw-normal">Recommended</span>
          </div>
          <div class="card-body">
            <p class="small text-secondary mb-2">
              WHMCS encrypts hosting account &amp; server passwords with a private cipher. Provide your live WHMCS API credentials (uses <code>DecryptPassword</code>) so every password re-encrypts cleanly under Booston Billing's <code>APP_KEY</code>.
            </p>
            <div class="row g-2">
              <div class="col-12">
                <label class="form-label small fw-medium">WHMCS API Endpoint URL <span class="text-secondary fw-normal">(optional)</span></label>
                <input type="url" name="api_url" class="form-control form-control-sm" value="<?= e((string) ($cfg['api_url'] ?? '')) ?>" placeholder="https://oldsite.com/includes/api.php">
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-medium">API Identifier / Admin User</label>
                <input type="text" name="api_identifier" class="form-control form-control-sm" value="<?= e((string) ($cfg['api_identifier'] ?? '')) ?>" placeholder="Identifier or username">
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-medium">API Secret / Admin Password</label>
                <input type="password" name="api_secret" class="form-control form-control-sm" value="<?= e((string) ($cfg['api_secret'] ?? '')) ?>">
              </div>
              <div class="col-12 mt-2 pt-2 border-top">
                <label class="form-label small fw-medium">Offline Fallback: <code>$cc_encryption_hash</code> <span class="text-secondary fw-normal">(from WHMCS configuration.php)</span></label>
                <input type="text" name="cc_hash" class="form-control form-control-sm font-monospace" value="<?= e((string) ($cfg['cc_hash'] ?? '')) ?>" placeholder="64-char hash if Live WHMCS API is unavailable">
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="d-flex justify-content-end mt-3">
      <button type="submit" id="btn-scan" class="btn btn-primary">
        <span class="scan-label"><i class="bi bi-plug me-1"></i> Test Connection &amp; Pre-Flight Scan &rarr;</span>
        <span class="scan-spin d-none"><span class="spinner-border spinner-border-sm me-1"></span> Scanning WHMCS Tables...</span>
      </button>
    </div>
  </form>
</div>

<!-- STEP 2: Selective Module Checklist & Migration Strategy -->
<div id="panel-step-2" class="d-none">
  <div class="card mb-3">
    <div class="card-body py-2 px-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
      <div class="d-flex flex-wrap align-items-center gap-2">
        <span class="badge bg-success-subtle text-success border border-success-subtle" id="scan-ver-badge">WHMCS Detected</span>
        <span class="badge bg-body-secondary text-body border" id="scan-users-badge">Auth Schema</span>
        <span class="small text-body" id="scan-crypto-banner">Checking crypto status...</span>
      </div>
      <div class="small text-secondary fw-medium">IDs are persisted in <code>migration_id_maps</code> for safe pause &amp; resume.</div>
    </div>
  </div>

  <div class="card mb-3">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
      <div>
        <h3 class="card-title mb-0">Select Modules &amp; Batch Strategy</h3>
      </div>
      <div class="d-flex flex-wrap align-items-center gap-2">
        <div class="input-group input-group-sm" style="width: auto;">
          <span class="input-group-text">Batch Size</span>
          <select id="cfg-batch-size" class="form-select form-select-sm">
            <option value="50">50 rows (Safest)</option>
            <option value="100" selected>100 rows (Recommended)</option>
            <option value="250">250 rows (Fast)</option>
          </select>
        </div>
        <div class="input-group input-group-sm" style="width: auto;">
          <span class="input-group-text">Duplicates</span>
          <select id="cfg-dup-mode" class="form-select form-select-sm">
            <option value="skip" selected>Skip Existing (Safe)</option>
            <option value="update">Update Matched Records</option>
          </select>
        </div>
        <div class="btn-group btn-group-sm">
          <button type="button" class="btn btn-outline-secondary" id="btn-sel-all">All</button>
          <button type="button" class="btn btn-outline-secondary" id="btn-sel-nonempty">Non-Empty</button>
          <button type="button" class="btn btn-outline-secondary" id="btn-sel-none">None</button>
        </div>
      </div>
    </div>
    <div class="table-responsive">
      <table class="table table-sm table-hover align-middle mb-0">
        <thead>
          <tr>
            <th style="width:38px;"><input type="checkbox" class="form-check-input" id="chk-master"></th>
            <th style="width:45px;">#</th>
            <th>Migration Stage &amp; Source Tables</th>
            <th style="width:120px;">Execution</th>
            <th class="text-end" style="width:120px;">WHMCS Rows</th>
          </tr>
        </thead>
        <tbody id="module-table-body"></tbody>
      </table>
    </div>
  </div>

  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
    <button type="button" class="btn btn-outline-secondary btn-sm" id="btn-back-1">&larr; Back to Connection</button>
    <div class="d-flex align-items-center gap-3">
      <span class="small text-secondary" id="selected-summary">0 modules selected</span>
      <button type="button" class="btn btn-primary" id="btn-start-migration">
        <i class="bi bi-play-fill me-1"></i> Start Guided Migration &rarr;
      </button>
    </div>
  </div>
</div>

<!-- STEP 3: Real-Time Chunked Progress & Console -->
<div id="panel-step-3" class="d-none">
  <div class="card mb-3">
    <div class="card-body">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
        <div>
          <span class="fw-semibold" id="run-active-label">Preparing migration queue...</span>
          <span class="badge bg-body-secondary text-body border ms-2 font-monospace" id="run-timer">00:00</span>
        </div>
        <div class="d-flex gap-2">
          <button type="button" class="btn btn-sm btn-outline-warning" id="btn-pause"><i class="bi bi-pause-fill me-1"></i> Pause</button>
          <button type="button" class="btn btn-sm btn-outline-danger" id="btn-abort"><i class="bi bi-stop-fill me-1"></i> Abort</button>
          <button type="button" class="btn btn-sm btn-outline-primary d-none" id="btn-back-summary"><i class="bi bi-bar-chart me-1"></i> Back to Report</button>
        </div>
      </div>
      <div class="progress" style="height: 10px;">
        <div class="progress-bar progress-bar-striped progress-bar-animated bg-primary" id="run-overall-bar" style="width: 0%;"></div>
      </div>
      <div class="d-flex justify-content-between mt-1 small text-secondary">
        <span id="run-overall-pct">0% complete</span>
        <span id="run-overall-counts">Inserted: 0 · Updated: 0 · Decrypted: 0 · Skipped: 0</span>
      </div>
    </div>
  </div>

  <div id="chunk-error-banner" class="alert alert-danger py-2 px-3 small d-none mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
    <span id="chunk-error-msg">Batch request failed.</span>
    <div class="d-flex gap-2">
      <button type="button" class="btn btn-sm btn-danger" id="btn-retry-chunk">Retry Batch</button>
      <button type="button" class="btn btn-sm btn-outline-secondary" id="btn-skip-module">Skip Module</button>
    </div>
  </div>

  <div class="card mb-3">
    <div class="card-header"><h3 class="card-title mb-0">Module Pipeline Status</h3></div>
    <div class="table-responsive">
      <table class="table table-sm align-middle mb-0">
        <thead>
          <tr>
            <th>Module</th>
            <th style="width:120px;">Status</th>
            <th style="width:180px;">Progress</th>
            <th class="text-end">Inserted</th>
            <th class="text-end">Updated</th>
            <th class="text-end">Decrypted</th>
            <th class="text-end">Skipped</th>
          </tr>
        </thead>
        <tbody id="exec-table-body"></tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
      <h3 class="card-title mb-0"><i class="bi bi-terminal me-1"></i> Live Migration Log</h3>
      <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" id="btn-copy-logs">Copy Log</button>
    </div>
    <div class="card-body p-2">
      <div class="mig-console" id="mig-log-console"></div>
    </div>
  </div>
</div>

<!-- STEP 4: Final Summary & Verification Report -->
<div id="panel-step-4" class="d-none">
  <div class="alert alert-success d-flex align-items-center gap-2 mb-3">
    <i class="bi bi-check-circle-fill fs-5"></i>
    <div>
      <div class="fw-semibold" id="final-title">WHMCS Migration Complete!</div>
      <div class="small" id="final-subtitle">All selected stages finished cleanly and ID mappings are saved.</div>
    </div>
  </div>

  <div class="row g-3 mb-3">
    <div class="col-6 col-md-3">
      <div class="card text-center py-3"><div class="small text-secondary">Total Inserted</div><div class="h4 fw-semibold mb-0 text-success" id="sum-inserted">0</div></div>
    </div>
    <div class="col-6 col-md-3">
      <div class="card text-center py-3"><div class="small text-secondary">Records Updated</div><div class="h4 fw-semibold mb-0 text-primary" id="sum-updated">0</div></div>
    </div>
    <div class="col-6 col-md-3">
      <div class="card text-center py-3"><div class="small text-secondary">Passwords Decrypted</div><div class="h4 fw-semibold mb-0 text-info" id="sum-decrypted">0</div></div>
    </div>
    <div class="col-6 col-md-3">
      <div class="card text-center py-3"><div class="small text-secondary">Skipped / Existing</div><div class="h4 fw-semibold mb-0 text-secondary" id="sum-skipped">0</div></div>
    </div>
  </div>

  <div class="card mb-3">
    <div class="card-header"><h3 class="card-title mb-0">Verify Imported Data Across Booston Billing</h3></div>
    <div class="card-body d-flex flex-wrap gap-2">
      <a href="<?= e(admin_url('clients')) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-people me-1"></i> Clients</a>
      <a href="<?= e(admin_url('services')) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-hdd-rack me-1"></i> Hosting Services</a>
      <a href="<?= e(admin_url('domains')) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-globe me-1"></i> Domains</a>
      <a href="<?= e(admin_url('setup/products')) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-box-seam me-1"></i> Products &amp; Pricing</a>
      <a href="<?= e(admin_url('setup/servers')) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-server me-1"></i> Servers &amp; Groups</a>
      <a href="<?= e(admin_url('billing/invoices')) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-receipt me-1"></i> Invoices</a>
      <a href="<?= e(admin_url('support/tickets')) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-life-preserver me-1"></i> Support Tickets</a>
      <a href="<?= e(admin_url('support/kb')) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-book me-1"></i> Knowledgebase</a>
    </div>
  </div>

  <div class="d-flex justify-content-between">
    <button type="button" class="btn btn-outline-secondary btn-sm" id="btn-view-logs-4">Inspect Execution Log</button>
    <button type="button" class="btn btn-primary btn-sm" onclick="window.location.reload()">Start New Scan / Re-Sync</button>
  </div>
</div>

<script>
(function() {
  const URL_TEST  = <?= json_encode(admin_url('utilities/whmcs-migrator/test')) ?>;
  const URL_BATCH = <?= json_encode(admin_url('utilities/whmcs-migrator/batch')) ?>;
  const csrfToken = () => document.querySelector('#step1-form input[name="_token"]').value;

  let scanModules = [];
  let queue = [];
  let totals = { inserted: 0, updated: 0, decrypted: 0, skipped: 0 };
  let paused = false;
  let aborted = false;
  let timerId = null;
  let startTimeMs = 0;
  let resumeResolver = null;
  let retryResolver = null;

  const el = (id) => document.getElementById(id);
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

  function setStep(num) {
    [1, 2, 3, 4].forEach((n) => {
      el('panel-step-' + n).classList.toggle('d-none', n !== num);
      const pill = document.querySelector('[data-step-pill="' + n + '"]');
      pill.classList.remove('is-active', 'is-done');
      if (n < num) pill.classList.add('is-done');
      else if (n === num) pill.classList.add('is-active');
    });
  }

  function addLog(msg, level = 'info') {
    const box = el('mig-log-console');
    const now = new Date().toTimeString().slice(0, 8);
    const cls = level === 'ok' ? 'mig-log-ok' : (level === 'warn' ? 'mig-log-warn' : (level === 'err' ? 'mig-log-err' : ''));
    const line = document.createElement('div');
    line.className = 'mig-log-line ' + cls;
    line.innerHTML = '<span class="mig-log-time">[' + esc(now) + ']</span>' + esc(msg);
    box.appendChild(line);
    box.scrollTop = box.scrollHeight;
  }

  function formatTimer(sec) {
    const m = String(Math.floor(sec / 60)).padStart(2, '0');
    const s = String(sec % 60).padStart(2, '0');
    return m + ':' + s;
  }

  async function postForm(url, formData) {
    const resp = await fetch(url, { method: 'POST', body: formData, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
    const text = await resp.text();
    let json = null;
    try { json = JSON.parse(text); } catch (_) {}
    if (!resp.ok || !json) {
      throw new Error((json && json.message) ? json.message : ('HTTP ' + resp.status + ': ' + text.slice(0, 180)));
    }
    return json;
  }

  // Step 1: Test Connection & Scan
  el('step1-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    const errBox = el('step1-error');
    errBox.classList.add('d-none');
    const btn = el('btn-scan');
    btn.disabled = true;
    btn.querySelector('.scan-label').classList.add('d-none');
    btn.querySelector('.scan-spin').classList.remove('d-none');

    try {
      const fd = new FormData(e.target);
      const data = await postForm(URL_TEST, fd);
      if (!data.ok) {
        throw new Error(data.message || 'Connection test failed.');
      }
      scanModules = Array.isArray(data.modules) ? data.modules : [];
      el('scan-ver-badge').textContent = 'WHMCS v' + (data.whmcs_version || 'Unknown');
      el('scan-users-badge').textContent = data.has_tblusers ? 'tblusers (bcrypt login)' : 'Legacy tblclients password';
      el('scan-crypto-banner').textContent = data.crypto_status || '';

      renderModuleTable();
      setStep(2);
    } catch (err) {
      errBox.textContent = err.message;
      errBox.classList.remove('d-none');
    } finally {
      btn.disabled = false;
      btn.querySelector('.scan-label').classList.remove('d-none');
      btn.querySelector('.scan-spin').classList.add('d-none');
    }
  });

  function renderModuleTable() {
    const tbody = el('module-table-body');
    tbody.innerHTML = '';
    scanModules.forEach((m, idx) => {
      const hasRows = Number(m.total || 0) > 0;
      const tr = document.createElement('tr');
      tr.innerHTML =
        '<td><input type="checkbox" class="form-check-input mod-chk" data-key="' + esc(m.key) + '" ' + (hasRows ? 'checked' : '') + '></td>' +
        '<td class="text-secondary small">' + (idx + 1) + '</td>' +
        '<td><div class="fw-medium small">' + esc(m.label) + '</div><div class="text-secondary font-monospace" style="font-size:11px;">' + esc(m.desc) + '</div></td>' +
        '<td>' + (m.chunked ? '<span class="badge bg-info-subtle text-info border border-info-subtle fw-normal">Chunked Batch</span>' : '<span class="badge bg-body-secondary text-body border fw-normal">Single Pass</span>') + '</td>' +
        '<td class="text-end fw-semibold font-monospace small">' + Number(m.total || 0).toLocaleString() + '</td>';
      tbody.appendChild(tr);
    });
    updateSelectedSummary();
  }

  function updateSelectedSummary() {
    const chks = Array.from(document.querySelectorAll('.mod-chk'));
    const checkedKeys = new Set(chks.filter((c) => c.checked).map((c) => c.dataset.key));
    let rows = 0;
    scanModules.forEach((m) => { if (checkedKeys.has(m.key)) rows += Number(m.total || 0); });
    el('selected-summary').textContent = checkedKeys.size + ' modules selected (' + rows.toLocaleString() + ' source records)';
    el('btn-start-migration').disabled = checkedKeys.size === 0;
    el('chk-master').checked = chks.length > 0 && checkedKeys.size === chks.length;
  }

  el('module-table-body').addEventListener('change', updateSelectedSummary);
  el('chk-master').addEventListener('change', (e) => {
    document.querySelectorAll('.mod-chk').forEach((c) => { c.checked = e.target.checked; });
    updateSelectedSummary();
  });
  el('btn-sel-all').addEventListener('click', () => {
    document.querySelectorAll('.mod-chk').forEach((c) => { c.checked = true; });
    updateSelectedSummary();
  });
  el('btn-sel-nonempty').addEventListener('click', () => {
    const nonEmpty = new Set(scanModules.filter((m) => Number(m.total || 0) > 0).map((m) => m.key));
    document.querySelectorAll('.mod-chk').forEach((c) => { c.checked = nonEmpty.has(c.dataset.key); });
    updateSelectedSummary();
  });
  el('btn-sel-none').addEventListener('click', () => {
    document.querySelectorAll('.mod-chk').forEach((c) => { c.checked = false; });
    updateSelectedSummary();
  });
  el('btn-back-1').addEventListener('click', () => setStep(1));

  // Step 3: Start Guided Chunked Migration
  el('btn-start-migration').addEventListener('click', async () => {
    const checkedKeys = new Set(Array.from(document.querySelectorAll('.mod-chk:checked')).map((c) => c.dataset.key));
    queue = scanModules
      .filter((m) => checkedKeys.has(m.key))
      .map((m) => ({ ...m, status: 'Queued', processed: 0, inserted: 0, updated: 0, decrypted: 0, skipped: 0, offset: 0 }));

    if (queue.length === 0) return;

    totals = { inserted: 0, updated: 0, decrypted: 0, skipped: 0 };
    paused = false;
    aborted = false;
    el('btn-pause').innerHTML = '<i class="bi bi-pause-fill me-1"></i> Pause';
    el('btn-pause').disabled = false;
    el('btn-abort').disabled = false;
    el('btn-pause').classList.remove('d-none');
    el('btn-abort').classList.remove('d-none');
    el('btn-back-summary').classList.add('d-none');
    el('chunk-error-banner').classList.add('d-none');
    el('mig-log-console').innerHTML = '';

    renderExecTable();
    updateOverallBar();
    setStep(3);

    startTimeMs = Date.now();
    clearInterval(timerId);
    timerId = setInterval(() => {
      el('run-timer').textContent = formatTimer(Math.floor((Date.now() - startTimeMs) / 1000));
    }, 1000);

    await executeQueue();
  });

  function renderExecTable() {
    const tbody = el('exec-table-body');
    tbody.innerHTML = '';
    queue.forEach((item) => {
      const tot = Math.max(1, Number(item.total || 0));
      const pct = item.status === 'Completed' ? 100 : (Number(item.total) === 0 ? 0 : Math.min(99, Math.round((item.processed / tot) * 100)));
      const badgeCls = item.status === 'Completed' ? 'bg-success-subtle text-success border-success-subtle'
        : (item.status === 'Running' ? 'bg-primary-subtle text-primary border-primary-subtle'
        : (item.status === 'Error' ? 'bg-danger-subtle text-danger border-danger-subtle'
        : (item.status === 'Skipped' ? 'bg-warning-subtle text-warning border-warning-subtle' : 'bg-body-secondary text-body')));
      const tr = document.createElement('tr');
      tr.id = 'exec-row-' + item.key;
      tr.innerHTML =
        '<td class="small fw-medium">' + esc(item.label) + '</td>' +
        '<td><span class="badge border fw-normal ' + badgeCls + '">' + esc(item.status) + '</span></td>' +
        '<td><div class="progress" style="height:6px;"><div class="progress-bar" style="width:' + pct + '%;"></div></div><div class="text-secondary" style="font-size:11px;">' + item.processed + ' / ' + Number(item.total || 0) + '</div></td>' +
        '<td class="text-end font-monospace small text-success">' + item.inserted + '</td>' +
        '<td class="text-end font-monospace small text-primary">' + item.updated + '</td>' +
        '<td class="text-end font-monospace small text-info">' + item.decrypted + '</td>' +
        '<td class="text-end font-monospace small text-secondary">' + item.skipped + '</td>';
      tbody.appendChild(tr);
    });
  }

  function updateOverallBar() {
    const totalMods = Math.max(1, queue.length);
    let score = 0;
    queue.forEach((q) => {
      if (q.status === 'Completed' || q.status === 'Skipped') score += 1;
      else if (q.status === 'Running') score += Math.min(0.95, q.processed / Math.max(1, Number(q.total || 1)));
    });
    const pct = Math.round((score / totalMods) * 100);
    el('run-overall-bar').style.width = pct + '%';
    el('run-overall-pct').textContent = pct + '% complete';
    el('run-overall-counts').textContent = 'Inserted: ' + totals.inserted + ' · Updated: ' + totals.updated + ' · Decrypted: ' + totals.decrypted + ' · Skipped: ' + totals.skipped;
  }

  async function waitIfPaused() {
    if (!paused) return;
    el('run-active-label').textContent = 'Paused by admin — click Resume to continue.';
    await new Promise((resolve) => { resumeResolver = resolve; });
  }

  async function runChunkWithRetry(payloadBuilder) {
    for (let attempt = 1; attempt <= 2; attempt++) {
      try {
        const res = await postForm(URL_BATCH, payloadBuilder());
        if (!res.ok) throw new Error(res.message || 'Batch error');
        return { action: 'ok', res };
      } catch (err) {
        if (attempt === 1) {
          addLog('Temporary error, retrying automatically in 1.5s: ' + err.message, 'warn');
          await new Promise((r) => setTimeout(r, 1500));
        } else {
          el('chunk-error-msg').textContent = err.message;
          el('chunk-error-banner').classList.remove('d-none');
          addLog('Batch halted: ' + err.message, 'err');
          const choice = await new Promise((resolve) => { retryResolver = resolve; });
          el('chunk-error-banner').classList.add('d-none');
          if (choice === 'skip') return { action: 'skip' };
          return await runChunkWithRetry(payloadBuilder);
        }
      }
    }
    return { action: 'skip' };
  }

  async function executeQueue() {
    const batchSize = el('cfg-batch-size').value;
    const dupMode = el('cfg-dup-mode').value;
    addLog('Started guided migration (' + queue.length + ' stages, batch=' + batchSize + ', duplicates=' + dupMode + ').', 'ok');

    for (const item of queue) {
      if (aborted) break;
      await waitIfPaused();
      if (aborted) break;

      item.status = 'Running';
      el('run-active-label').textContent = 'Running: ' + item.label;
      renderExecTable();

      let done = false;
      while (!done && !aborted) {
        await waitIfPaused();
        if (aborted) break;

        const outcome = await runChunkWithRetry(() => {
          const fd = new FormData();
          fd.append('_token', csrfToken());
          fd.append('step', item.key);
          fd.append('offset', String(item.offset));
          fd.append('limit', batchSize);
          fd.append('dup_mode', dupMode);
          return fd;
        });

        if (outcome.action === 'skip') {
          item.status = 'Skipped';
          addLog('Module skipped by user: ' + item.label, 'warn');
          break;
        }

        const r = outcome.res;
        const ins = Number(r.inserted || 0);
        const upd = Number(r.updated || 0);
        const dec = Number(r.decrypted || 0);
        const skp = Number(r.skipped || 0);
        const prc = Number(r.processed || 0);

        item.inserted  += ins;
        item.updated   += upd;
        item.decrypted += dec;
        item.skipped   += skp;
        item.processed += prc;
        item.offset     = Number(r.nextOffset || (item.offset + Number(batchSize)));

        totals.inserted  += ins;
        totals.updated   += upd;
        totals.decrypted += dec;
        totals.skipped   += skp;

        if (Array.isArray(r.logs)) {
          r.logs.forEach((l) => addLog('[' + item.key + '] ' + l, 'info'));
        }

        done = Boolean(r.done);
        if (done) {
          item.status = 'Completed';
          if (item.processed < Number(item.total || 0)) item.processed = Number(item.total || 0);
          addLog('Finished stage: ' + item.label, 'ok');
        }
        renderExecTable();
        updateOverallBar();
      }
    }

    clearInterval(timerId);
    if (aborted) {
      el('run-active-label').textContent = 'Migration aborted by admin. Partial progress is safely saved.';
      addLog('Migration aborted. Re-run anytime — ID mapping avoids duplicates.', 'warn');
      el('btn-pause').disabled = true;
      el('btn-abort').disabled = true;
      return;
    }

    el('btn-pause').classList.add('d-none');
    el('btn-abort').classList.add('d-none');
    el('btn-back-summary').classList.remove('d-none');
    el('run-active-label').textContent = 'Migration complete!';
    el('sum-inserted').textContent  = totals.inserted.toLocaleString();
    el('sum-updated').textContent   = totals.updated.toLocaleString();
    el('sum-decrypted').textContent = totals.decrypted.toLocaleString();
    el('sum-skipped').textContent   = totals.skipped.toLocaleString();
    el('final-subtitle').textContent = 'Completed ' + queue.length + ' stages in ' + el('run-timer').textContent + '. Client passwords & ID mappings preserved.';
    setStep(4);
  }

  el('btn-pause').addEventListener('click', () => {
    paused = !paused;
    el('btn-pause').innerHTML = paused ? '<i class="bi bi-play-fill me-1"></i> Resume' : '<i class="bi bi-pause-fill me-1"></i> Pause';
    if (!paused && resumeResolver) {
      const r = resumeResolver; resumeResolver = null; r();
    }
  });

  el('btn-abort').addEventListener('click', () => {
    if (!confirm('Abort remaining migration stages? Already imported records remain safely mapped.')) return;
    aborted = true;
    paused = false;
    if (resumeResolver) { const r = resumeResolver; resumeResolver = null; r(); }
    if (retryResolver) { const r = retryResolver; retryResolver = null; r('skip'); }
  });

  el('btn-retry-chunk').addEventListener('click', () => {
    if (retryResolver) { const r = retryResolver; retryResolver = null; r('retry'); }
  });
  el('btn-skip-module').addEventListener('click', () => {
    if (retryResolver) { const r = retryResolver; retryResolver = null; r('skip'); }
  });
  el('btn-copy-logs').addEventListener('click', () => {
    navigator.clipboard?.writeText(el('mig-log-console').innerText);
  });
  el('btn-view-logs-4').addEventListener('click', () => {
    el('panel-step-4').classList.add('d-none');
    el('panel-step-3').classList.remove('d-none');
  });
  el('btn-back-summary').addEventListener('click', () => setStep(4));
})();
</script>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
