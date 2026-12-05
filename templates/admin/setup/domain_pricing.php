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
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">Domain TLD Pricing</h1>
    <div class="small text-secondary">Filter by registrar, bulk switch registrars (e.g. Namesilo &rarr; Namecheap), adjust prices, or bulk delete safely.</div>
  </div>
  <div class="d-flex gap-2">
    <a href="<?= e(admin_url('setup/registrars')) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-globe me-1"></i>Domain Registrars</a>
    <a href="<?= e(admin_url('setup')) ?>" class="btn btn-sm btn-outline-secondary">&larr; System Settings</a>
  </div>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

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
            <input type="text" id="dp-filter-q" class="form-control form-control-sm" style="width:150px;" placeholder="Filter TLD (.com)...">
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
              ?>
                <tr class="dp-row" data-tld="<?= e(strtolower($it['tld'])) ?>" data-reg="<?= e(strtolower($regSlug)) ?>">
                  <td><input type="checkbox" name="dp_ids[]" value="<?= (int) $it['id'] ?>" class="form-check-input dp-chk"></td>
                  <td class="fw-semibold font-monospace"><?= e($it['tld']) ?></td>
                  <td>
                    <span class="badge border fw-normal <?= $isActiveReg ? 'bg-success-subtle text-success border-success-subtle' : 'bg-body-secondary text-body' ?>">
                      <?= e($regSlug) ?>
                    </span>
                  </td>
                  <td><?= e(format_currency($it['register_price'])) ?></td>
                  <td><?= e(format_currency($it['transfer_price'])) ?></td>
                  <td><?= e(format_currency($it['renew_price'])) ?></td>
                  <td class="text-end text-nowrap">
                    <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2"
                      onclick="document.getElementById('dp-tld').value=<?= json_encode($it['tld']) ?>;document.getElementById('dp-registrar').value=<?= json_encode($it['registrar']) ?>;document.getElementById('dp-reg').value=<?= json_encode((string)$it['register_price']) ?>;document.getElementById('dp-trn').value=<?= json_encode((string)$it['transfer_price']) ?>;document.getElementById('dp-ren').value=<?= json_encode((string)$it['renew_price']) ?>;">Edit</button>
                  </td>
                </tr>
              <?php endforeach; ?>
              <?php if (empty($items)): ?><tr><td colspan="7" class="text-center text-secondary py-4">No TLD pricing configured yet.</td></tr><?php endif; ?>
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
              <input type="number" step="0.1" name="adjust_pct" class="form-control form-control-sm" style="width:92px;" placeholder="% e.g. 10">
              <button type="submit" name="action" value="bulk_adjust" class="btn btn-outline-secondary btn-sm dp-bulk-btn" disabled>Adjust %</button>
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

<script>
(function() {
  const qEl   = document.getElementById('dp-filter-q');
  const regEl = document.getElementById('dp-filter-reg');
  const allEl = document.getElementById('dp-chk-all');
  const rows  = () => Array.from(document.querySelectorAll('#dp-tbody .dp-row'));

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
})();
</script>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
