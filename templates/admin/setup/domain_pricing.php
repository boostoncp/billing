<?php
ob_start();
$regs = $registrars ?? [];
$activeRegs = array_values(array_filter($regs, static fn($r) => !empty($r['active'])));
$inactiveRegs = array_values(array_filter($regs, static fn($r) => empty($r['active'])));
$activeRegMap = [];
foreach ($activeRegs as $r) {
    $activeRegMap[$r['id']] = true;
}
$regCounts = [];
foreach ($items ?? [] as $it) {
    $rg = (string) ($it['registrar'] ?: 'manual');
    $regCounts[$rg] = ($regCounts[$rg] ?? 0) + 1;
}
arsort($regCounts);

$sc = $syncCfg ?? [];
$providers = $apiProviders ?? [];
$slabs = is_array($sc['slabs'] ?? null) ? $sc['slabs'] : [];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">Domain TLD Pricing &amp; Auto-Pricing Engine</h1>
    <div class="small text-secondary">Sync wholesale pricing from registrar APIs (Porkbun, Namecheap, NameSilo, ResellerClub), set profit slabs &amp; run via Cron.</div>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="collapse" data-bs-target="#dpAutoSyncCollapse">
      <i class="bi bi-cpu me-1"></i>Auto-Pricing &amp; Cron Rules
      <?php if (!empty($sc['enabled'])): ?>
        <span class="badge bg-success ms-1">ON</span>
      <?php endif; ?>
    </button>
    <a href="<?= e(admin_url('setup/registrars')) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-globe me-1"></i>Registrars</a>
    <a href="<?= e(admin_url('setup')) ?>" class="btn btn-sm btn-outline-secondary">&larr; Settings</a>
  </div>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<!-- Auto-Pricing Rules & Scheduled Cron Panel -->
<div class="collapse <?= !empty($sc['enabled']) ? 'show' : '' ?> mb-3" id="dpAutoSyncCollapse">
  <form method="post" action="<?= e(admin_url('setup/domain-pricing')) ?>" id="dp-sync-form">
    <?= \App\Core\Csrf::field() ?>
    <div class="card border-primary">
      <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
          <h3 class="card-title mb-0"><i class="bi bi-sliders me-1 text-primary"></i> Registrar API Auto-Pricing &amp; Tiered Profit Engine</h3>
          <div class="small text-secondary">Only registrars that expose a pricing API are listed below. Each action (Register, Transfer, Renew) matches its own cost slab.</div>
        </div>
        <div class="form-check form-switch mb-0">
          <input class="form-check-input" type="checkbox" role="switch" id="syncEnabledSw" name="sync_enabled" value="1" <?= !empty($sc['enabled']) ? 'checked' : '' ?>>
          <label class="form-check-label small fw-semibold" for="syncEnabledSw">Enable Cron Auto-Sync</label>
        </div>
      </div>
      <div class="card-body">
        <div class="row g-3 mb-3">
          <div class="col-md-4">
            <label class="form-label small fw-medium">API Pricing Source</label>
            <select name="sync_provider" class="form-select form-select-sm">
              <option value="auto" <?= ($sc['provider'] ?? '') === 'auto' ? 'selected' : '' ?>>Auto — Sync Each TLD From Its Assigned Registrar</option>
              <?php foreach ($providers as $pv): ?>
                <option value="<?= e($pv['id']) ?>" <?= ($sc['provider'] ?? 'porkbun') === $pv['id'] ? 'selected' : '' ?>>
                  <?= e($pv['name']) ?> — <?= $pv['ready'] ? 'API Ready' : 'API Key Needed' ?>
                </option>
              <?php endforeach; ?>
            </select>
            <div class="form-text" style="font-size:11px;">
              <?php foreach ($providers as $pv): ?>
                <span class="me-2"><span class="badge border fw-normal <?= $pv['ready'] ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning' ?>"><?= e($pv['name']) ?>: <?= $pv['ready'] ? 'Ready' : 'Setup API' ?></span></span>
              <?php endforeach; ?>
            </div>
          </div>

          <div class="col-md-2">
            <label class="form-label small fw-medium">Cron Frequency</label>
            <select name="sync_schedule" class="form-select form-select-sm">
              <?php foreach (['daily' => 'Daily (24h)', '3days' => 'Every 3 Days', 'weekly' => 'Weekly (7d)', 'monthly' => 'Monthly (30d)'] as $sk => $sl): ?>
                <option value="<?= e($sk) ?>" <?= ($sc['schedule'] ?? 'daily') === $sk ? 'selected' : '' ?>><?= e($sl) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="col-md-2">
            <label class="form-label small fw-medium">Sync Scope</label>
            <select name="sync_scope" class="form-select form-select-sm">
              <option value="existing" <?= ($sc['scope'] ?? 'existing') === 'existing' ? 'selected' : '' ?>>Existing TLDs Only</option>
              <option value="popular" <?= ($sc['scope'] ?? '') === 'popular' ? 'selected' : '' ?>>Popular + Existing</option>
              <option value="all" <?= ($sc['scope'] ?? '') === 'all' ? 'selected' : '' ?>>Full Catalog (All TLDs, Popular First)</option>
            </select>
          </div>

          <div class="col-md-2">
            <label class="form-label small fw-medium">Gateway Cushion (%)</label>
            <input type="number" step="0.1" min="0" max="20" name="gateway_fee_pct" class="form-control form-control-sm" value="<?= e((string) ($sc['gateway_fee_pct'] ?? 2.5)) ?>">
          </div>

          <div class="col-md-2">
            <label class="form-label small fw-medium">Global Min Profit ($)</label>
            <input type="number" step="0.01" min="0" name="min_profit" class="form-control form-control-sm" value="<?= e((string) ($sc['min_profit'] ?? 1.00)) ?>">
          </div>
        </div>

        <div class="row g-3 align-items-end">
          <div class="col-lg-9">
            <div class="small fw-semibold mb-1">Tiered Wholesale Cost Slabs (Protects $1–$2 Cheap TLDs &amp; Prevents Overpricing Expensive TLDs)</div>
            <div class="table-responsive border rounded">
              <table class="table table-sm align-middle mb-0">
                <thead>
                  <tr>
                    <th>Wholesale Min ($)</th>
                    <th>Wholesale Max ($)</th>
                    <th>Markup (%)</th>
                    <th>Fixed Add ($)</th>
                    <th>Slab Min Net Profit ($)</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($slabs as $idx => $slb): ?>
                    <tr>
                      <td><input type="number" step="0.01" min="0" name="slabs[<?= $idx ?>][min]" class="form-control form-control-sm" value="<?= e((string) ($slb['min'] ?? 0)) ?>"></td>
                      <td><input type="number" step="0.01" min="0.01" name="slabs[<?= $idx ?>][max]" class="form-control form-control-sm" value="<?= e((string) ($slb['max'] ?? 99999)) ?>"></td>
                      <td><input type="number" step="0.1" min="0" name="slabs[<?= $idx ?>][pct]" class="form-control form-control-sm" value="<?= e((string) ($slb['pct'] ?? 0)) ?>"></td>
                      <td><input type="number" step="0.01" min="0" name="slabs[<?= $idx ?>][fixed]" class="form-control form-control-sm" value="<?= e((string) ($slb['fixed'] ?? 0)) ?>"></td>
                      <td><input type="number" step="0.01" min="0" name="slabs[<?= $idx ?>][min_profit]" class="form-control form-control-sm" value="<?= e((string) ($slb['min_profit'] ?? 0)) ?>"></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>

          <div class="col-lg-3">
            <label class="form-label small fw-medium">Price Rounding Style</label>
            <select name="price_rounding" class="form-select form-select-sm mb-2">
              <option value="99" <?= ($sc['rounding'] ?? '99') === '99' ? 'selected' : '' ?>>End in .99 (e.g. $2.99, $12.99)</option>
              <option value="49_99" <?= ($sc['rounding'] ?? '') === '49_99' ? 'selected' : '' ?>>End in .49 or .99 ($2.49)</option>
              <option value="whole" <?= ($sc['rounding'] ?? '') === 'whole' ? 'selected' : '' ?>>Whole Dollar ($3.00, $13.00)</option>
              <option value="none" <?= ($sc['rounding'] ?? '') === 'none' ? 'selected' : '' ?>>Exact 2 Decimals ($2.43)</option>
            </select>
            <div class="d-grid gap-1">
              <button type="submit" name="action" value="save_sync_cfg" class="btn btn-sm btn-outline-primary">Save Rules &amp; Schedule</button>
              <button type="button" id="dp-btn-preview" class="btn btn-sm btn-outline-info">
                <i class="bi bi-eye me-1"></i>Preview Live Prices (Dry Run)
              </button>
              <button type="submit" name="action" value="sync_now" class="btn btn-sm btn-success" onclick="return confirm('Fetch live wholesale prices now and update unlocked TLDs?')">
                <i class="bi bi-arrow-repeat me-1"></i>Sync Prices Now
              </button>
            </div>
          </div>
        </div>
      </div>
      <?php if (!empty($sc['last_run_at'])): ?>
        <div class="card-footer py-1 px-3 small text-secondary d-flex justify-content-between">
          <span><strong>Last Sync:</strong> <?= e($sc['last_run_at']) ?></span>
          <span><?= e($sc['last_summary'] ?? '') ?></span>
        </div>
      <?php endif; ?>
    </div>
  </form>
</div>

<div class="row g-3">
  <div class="col-lg-4 col-xl-3">
    <div class="card">
      <div class="card-header"><h3 class="card-title mb-0">Add / Edit Single TLD</h3></div>
      <div class="card-body">
        <form method="post" action="<?= e(admin_url('setup/domain-pricing')) ?>">
          <?= \App\Core\Csrf::field() ?>
          <div class="mb-2"><label class="form-label small fw-medium">TLD *</label><input type="text" name="tld" id="dp-tld" class="form-control form-control-sm" placeholder=".com" required></div>
          <div class="mb-2">
            <label class="form-label small fw-medium">Registrar</label>
            <select name="registrar" id="dp-registrar" class="form-select form-select-sm">
              <?php if (!empty($activeRegs)): ?>
                <optgroup label="Active / Configured Registrars">
                  <?php foreach ($activeRegs as $r): ?>
                    <option value="<?= e($r['id']) ?>"><?= e($r['name']) ?> (Active)</option>
                  <?php endforeach; ?>
                </optgroup>
              <?php endif; ?>
              <?php if (!empty($inactiveRegs)): ?>
                <optgroup label="Available Modules (Not Configured)">
                  <?php foreach ($inactiveRegs as $r): ?>
                    <option value="<?= e($r['id']) ?>"><?= e($r['name']) ?></option>
                  <?php endforeach; ?>
                </optgroup>
              <?php endif; ?>
            </select>
            <div class="form-text"><a href="<?= e(admin_url('setup/registrars')) ?>">Configure registrars</a></div>
          </div>
          <div class="mb-2"><label class="form-label small fw-medium">Register Price</label><input type="number" step="0.01" name="register_price" id="dp-reg" class="form-control form-control-sm" value="12.99"></div>
          <div class="mb-2"><label class="form-label small fw-medium">Transfer Price</label><input type="number" step="0.01" name="transfer_price" id="dp-trn" class="form-control form-control-sm" value="12.99"></div>
          <div class="mb-3"><label class="form-label small fw-medium">Renew Price</label><input type="number" step="0.01" name="renew_price" id="dp-ren" class="form-control form-control-sm" value="13.99"></div>
          <button type="submit" class="btn btn-primary btn-sm w-100">Save TLD Pricing</button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-8 col-xl-9">
    <form method="post" action="<?= e(admin_url('setup/domain-pricing')) ?>" id="dp-bulk-form">
      <?= \App\Core\Csrf::field() ?>
      <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
          <h3 class="card-title mb-0">Configured TLDs (<span id="dp-visible-cnt"><?= count($items ?? []) ?></span> / <?= count($items ?? []) ?>)</h3>
          <div class="d-flex flex-wrap align-items-center gap-2">
            <input type="text" id="dp-filter-q" class="form-control form-control-sm" style="width:145px;" placeholder="Filter TLD (.com)...">
            <select id="dp-filter-reg" class="form-select form-select-sm" style="width:auto;">
              <option value="">All Registrars</option>
              <?php foreach ($regCounts as $rName => $rCnt): ?>
                <option value="<?= e($rName) ?>"><?= e($rName) ?> (<?= $rCnt ?>)</option>
              <?php endforeach; ?>
            </select>
            <button type="button" class="btn btn-sm btn-outline-primary" id="dp-select-visible">Select Filtered</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" id="dp-clear-sel">Clear</button>
          </div>
        </div>

        <div class="table-responsive" style="max-height: 540px; overflow-y: auto;">
          <table class="table table-sm table-hover align-middle mb-0">
            <thead class="sticky-top bg-body">
              <tr>
                <th style="width:36px;"><input type="checkbox" class="form-check-input" id="dp-chk-all" title="Select/Deselect Visible"></th>
                <th>TLD</th>
                <th>Registrar</th>
                <th>Wholesale Cost</th>
                <th>Register</th>
                <th>Transfer</th>
                <th>Renew</th>
                <th class="text-end">Action</th>
              </tr>
            </thead>
            <tbody id="dp-tbody">
              <?php foreach ($items as $it):
                $regSlug = (string) ($it['registrar'] ?: 'manual');
                $isActiveReg = !empty($activeRegMap[$regSlug]);
                $locked = !empty($it['price_locked']);
              ?>
                <tr class="dp-row" data-tld="<?= e(strtolower($it['tld'])) ?>" data-reg="<?= e(strtolower($regSlug)) ?>">
                  <td><input type="checkbox" name="dp_ids[]" value="<?= (int) $it['id'] ?>" class="form-check-input dp-chk"></td>
                  <td class="fw-semibold font-monospace">
                    <?= e($it['tld']) ?>
                    <?php if ($locked): ?><i class="bi bi-lock-fill text-warning ms-1" title="Price Locked from Auto-Sync"></i><?php endif; ?>
                  </td>
                  <td>
                    <span class="badge border fw-normal <?= $isActiveReg ? 'bg-success-subtle text-success border-success-subtle' : 'bg-body-secondary text-body' ?>">
                      <?= e($regSlug) ?>
                    </span>
                  </td>
                  <td class="small text-secondary font-monospace"><?= $it['last_cost'] !== null ? e(format_currency($it['last_cost'])) : '—' ?></td>
                  <td class="fw-medium"><?= e(format_currency($it['register_price'])) ?></td>
                  <td><?= e(format_currency($it['transfer_price'])) ?></td>
                  <td><?= e(format_currency($it['renew_price'])) ?></td>
                  <td class="text-end text-nowrap">
                    <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2 dp-edit-btn"
                      data-tld="<?= e((string) $it['tld']) ?>"
                      data-registrar="<?= e((string) $it['registrar']) ?>"
                      data-reg="<?= e((string) $it['register_price']) ?>"
                      data-trn="<?= e((string) $it['transfer_price']) ?>"
                      data-ren="<?= e((string) $it['renew_price']) ?>">Edit</button>
                  </td>
                </tr>
              <?php endforeach; ?>
              <?php if (empty($items)): ?><tr><td colspan="8" class="text-center text-secondary py-4">No TLD pricing configured yet.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>

        <!-- Sticky Bulk Operations Bar -->
        <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2 py-2">
          <div class="d-flex flex-wrap align-items-center gap-2 small">
            <span class="fw-medium">Selected: <span class="badge bg-primary" id="dp-sel-cnt">0</span></span>

            <div class="input-group input-group-sm" style="width:auto;">
              <select name="bulk_registrar" class="form-select form-select-sm" style="width:auto;">
                <option value="">Switch Registrar to...</option>
                <?php if (!empty($activeRegs)): ?>
                  <optgroup label="Active Registrars">
                    <?php foreach ($activeRegs as $r): ?>
                      <option value="<?= e($r['id']) ?>"><?= e($r['name']) ?> (Active)</option>
                    <?php endforeach; ?>
                  </optgroup>
                <?php endif; ?>
                <?php if (!empty($inactiveRegs)): ?>
                  <optgroup label="Other Registrars">
                    <?php foreach ($inactiveRegs as $r): ?>
                      <option value="<?= e($r['id']) ?>"><?= e($r['name']) ?></option>
                    <?php endforeach; ?>
                  </optgroup>
                <?php endif; ?>
              </select>
              <button type="submit" name="action" value="bulk_registrar" class="btn btn-outline-primary btn-sm dp-bulk-btn" disabled>Apply Registrar</button>
            </div>

            <div class="input-group input-group-sm" style="width:auto;">
              <input type="number" step="0.1" name="adjust_pct" class="form-control form-control-sm" style="width:86px;" placeholder="% e.g. 10">
              <button type="submit" name="action" value="bulk_adjust" class="btn btn-outline-secondary btn-sm dp-bulk-btn" disabled>Adjust %</button>
            </div>

            <div class="btn-group btn-group-sm">
              <button type="submit" name="action" value="bulk_lock" class="btn btn-outline-warning dp-bulk-btn" disabled title="Protect from Auto-Sync"><i class="bi bi-lock"></i></button>
              <button type="submit" name="action" value="bulk_unlock" class="btn btn-outline-secondary dp-bulk-btn" disabled title="Allow Auto-Sync"><i class="bi bi-unlock"></i></button>
            </div>
          </div>

          <button type="submit" name="action" value="bulk_delete" class="btn btn-danger btn-sm dp-bulk-btn" disabled
            data-danger-confirm="Bulk Delete TLD Pricing"
            data-danger-impact="All selected domain TLD pricing rules will be permanently removed from your storefront and cart."
            data-danger-count-selector=".dp-chk:checked">
            <i class="bi bi-trash3 me-1"></i>Delete Selected
          </button>
        </div>
      </div>
    </form>
  </div>
</div>

<!-- Live Auto-Pricing Dry-Run Preview Modal -->
<div class="modal fade" id="dpPreviewModal" tabindex="-1">
  <div class="modal-dialog modal-xl modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header py-2">
        <h5 class="modal-title h6 fw-semibold"><i class="bi bi-graph-up-arrow me-1 text-primary"></i> Live Registrar Price Preview (Dry Run)</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div id="dp-prev-status" class="alert alert-info py-2 small mb-2">Fetching live registrar prices...</div>
        <div class="table-responsive border rounded">
          <table class="table table-sm table-hover align-middle mb-0">
            <thead>
              <tr>
                <th>TLD</th>
                <th>API Source</th>
                <th>Wholesale Reg</th>
                <th>New Reg (Profit)</th>
                <th>Wholesale Ren</th>
                <th>New Ren (Profit)</th>
                <th>New Transfer</th>
              </tr>
            </thead>
            <tbody id="dp-prev-tbody"></tbody>
          </table>
        </div>
      </div>
      <div class="modal-footer py-2">
        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Close</button>
        <button type="button" class="btn btn-sm btn-success" id="dp-prev-apply"><i class="bi bi-check2-circle me-1"></i>Apply Synced Prices Now</button>
      </div>
    </div>
  </div>
</div>

<script>
(function() {
  const qEl   = document.getElementById('dp-filter-q');
  const regEl = document.getElementById('dp-filter-reg');
  const allEl = document.getElementById('dp-chk-all');
  const rows  = () => Array.from(document.querySelectorAll('#dp-tbody .dp-row'));
  const esc   = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

  function syncSelection() {
    const chks = Array.from(document.querySelectorAll('.dp-chk'));
    const checkedCount = chks.filter((c) => c.checked).length;
    document.getElementById('dp-sel-cnt').textContent = checkedCount;
    document.querySelectorAll('.dp-bulk-btn').forEach((b) => { b.disabled = checkedCount === 0; });

    const visibleChks = rows().filter((r) => !r.classList.contains('d-none')).map((r) => r.querySelector('.dp-chk')).filter(Boolean);
    allEl.checked = visibleChks.length > 0 && visibleChks.every((c) => c.checked);
  }

  function applyFilter() {
    const q = (qEl.value || '').trim().toLowerCase();
    const rg = (regEl.value || '').trim().toLowerCase();
    let vis = 0;
    rows().forEach((tr) => {
      const okQ = !q || (tr.dataset.tld || '').includes(q);
      const okR = !rg || (tr.dataset.reg || '') === rg;
      const show = okQ && okR;
      tr.classList.toggle('d-none', !show);
      if (show) vis++;
    });
    document.getElementById('dp-visible-cnt').textContent = vis;
    syncSelection();
  }

  qEl?.addEventListener('input', applyFilter);
  regEl?.addEventListener('change', applyFilter);

  allEl?.addEventListener('change', function() {
    rows().forEach((tr) => {
      if (!tr.classList.contains('d-none')) {
        const chk = tr.querySelector('.dp-chk');
        if (chk) chk.checked = allEl.checked;
      }
    });
    syncSelection();
  });

  document.getElementById('dp-select-visible')?.addEventListener('click', function() {
    rows().forEach((tr) => {
      if (!tr.classList.contains('d-none')) {
        const chk = tr.querySelector('.dp-chk');
        if (chk) chk.checked = true;
      }
    });
    syncSelection();
  });

  document.getElementById('dp-clear-sel')?.addEventListener('click', function() {
    document.querySelectorAll('.dp-chk').forEach((c) => c.checked = false);
    allEl.checked = false;
    syncSelection();
  });

  document.getElementById('dp-tbody')?.addEventListener('change', function(e) {
    if (e.target.classList.contains('dp-chk')) syncSelection();
  });

  document.getElementById('dp-tbody')?.addEventListener('click', function(e) {
    const btn = e.target.closest('.dp-edit-btn');
    if (!btn) return;
    document.getElementById('dp-tld').value = btn.dataset.tld || '';
    document.getElementById('dp-registrar').value = btn.dataset.registrar || 'manual';
    document.getElementById('dp-reg').value = btn.dataset.reg || '0.00';
    document.getElementById('dp-trn').value = btn.dataset.trn || '0.00';
    document.getElementById('dp-ren').value = btn.dataset.ren || '0.00';
    document.getElementById('dp-tld')?.focus();
  });

  // Dry-Run Preview
  const syncForm = document.getElementById('dp-sync-form');
  document.getElementById('dp-btn-preview')?.addEventListener('click', async function() {
    const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('dpPreviewModal'));
    const stBox = document.getElementById('dp-prev-status');
    const tbody = document.getElementById('dp-prev-tbody');
    stBox.className = 'alert alert-info py-2 small mb-2';
    stBox.textContent = 'Connecting to registrar API and calculating profit slabs...';
    tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-secondary">Loading...</td></tr>';
    modal.show();

    try {
      const fd = new FormData(syncForm);
      fd.set('action', 'sync_preview');
      const resp = await fetch(syncForm.getAttribute('action'), { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
      const rawTxt = await resp.text();
      let data;
      try {
        data = JSON.parse(rawTxt);
      } catch (parseErr) {
        throw new Error('Invalid JSON from server (HTTP ' + resp.status + '): ' + rawTxt.replace(/<[^>]*>/g, ' ').trim().slice(0, 220));
      }
      if (!data.ok) throw new Error(data.message || 'Preview failed');

      const diffs = data.diffs || [];
      stBox.className = 'alert alert-success py-2 small mb-2';
      stBox.textContent = 'Previewed ' + diffs.length + ' TLD(s)' + (diffs.length > 200 ? ' (showing top 200 in preview table)' : '') + '. ' + (data.locked_skipped ? (data.locked_skipped + ' locked TLDs skipped. ') : '') + (data.errors && data.errors.length ? ('Notes: ' + data.errors.join(' | ')) : '');
      tbody.innerHTML = diffs.slice(0, 200).map((d) =>
        '<tr>' +
        '<td class="fw-semibold font-monospace">' + esc(d.tld) + (d.is_new ? ' <span class="badge bg-info-subtle text-info">New</span>' : '') + '</td>' +
        '<td><span class="badge bg-body-secondary text-body border fw-normal">' + esc(d.provider) + '</span></td>' +
        '<td class="font-monospace small">$' + Number(d.cost_reg).toFixed(2) + '</td>' +
        '<td class="font-monospace small">' + (d.old_reg !== null ? ('<span class="text-secondary text-decoration-line-through me-1">$' + Number(d.old_reg).toFixed(2) + '</span>') : '') + '<strong class="text-success">$' + Number(d.new_reg).toFixed(2) + '</strong> <span class="text-secondary">(+$' + Number(d.profit_reg).toFixed(2) + ')</span></td>' +
        '<td class="font-monospace small">$' + Number(d.cost_ren).toFixed(2) + '</td>' +
        '<td class="font-monospace small">' + (d.old_ren !== null ? ('<span class="text-secondary text-decoration-line-through me-1">$' + Number(d.old_ren).toFixed(2) + '</span>') : '') + '<strong>$' + Number(d.new_ren).toFixed(2) + '</strong> <span class="text-secondary">(+$' + Number(d.profit_ren).toFixed(2) + ')</span></td>' +
        '<td class="font-monospace small">$' + Number(d.new_trn).toFixed(2) + '</td>' +
        '</tr>'
      ).join('') || '<tr><td colspan="7" class="text-center py-3 text-secondary">No unlocked matching TLDs found.</td></tr>';
    } catch (err) {
      stBox.className = 'alert alert-danger py-2 small mb-2';
      stBox.textContent = err.message;
      tbody.innerHTML = '';
    }
  });

  document.getElementById('dp-prev-apply')?.addEventListener('click', function() {
    let inp = syncForm.querySelector('input[name="action"][type="hidden"]');
    if (!inp) {
      inp = document.createElement('input');
      inp.type = 'hidden';
      inp.name = 'action';
      syncForm.appendChild(inp);
    }
    inp.value = 'sync_now';
    syncForm.submit();
  });
})();
</script>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
