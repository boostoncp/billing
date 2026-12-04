<?php
ob_start();
$regs = $registrars ?? [];
$activeRegs = array_values(array_filter($regs, static fn($r) => !empty($r['active'])));
$inactiveRegs = array_values(array_filter($regs, static fn($r) => empty($r['active'])));
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">Domain TLD Pricing</h1>
    <div class="small text-secondary">Assign TLDs to active configured domain registrar modules and set register/transfer/renew pricing.</div>
  </div>
  <div class="d-flex gap-2">
    <a href="<?= e(admin_url('setup/registrars')) ?>" class="btn btn-sm btn-outline-primary">Domain Registrars</a>
    <a href="<?= e(admin_url('setup')) ?>" class="btn btn-sm btn-outline-secondary">&larr; System Settings</a>
  </div>
</div>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<div class="row g-3">
  <div class="col-md-4">
    <div class="card"><div class="card-header"><h3 class="card-title">Add / Update TLD</h3></div>
      <div class="card-body">
        <form method="post" action="<?= e(admin_url('setup/domain-pricing')) ?>">
          <?= \App\Core\Csrf::field() ?>
          <div class="mb-2"><label class="form-label">TLD *</label><input type="text" name="tld" id="dp-tld" class="form-control" placeholder=".com" required></div>
          <div class="mb-2">
            <label class="form-label">Registrar</label>
            <select name="registrar" id="dp-registrar" class="form-select">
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
            <div class="form-text">Only configured registrar modules appear under Active. <a href="<?= e(admin_url('setup/registrars')) ?>">Configure registrars</a></div>
          </div>
          <div class="mb-2"><label class="form-label">Register ($)</label><input type="number" step="0.01" name="register_price" id="dp-reg" class="form-control" value="12.99"></div>
          <div class="mb-2"><label class="form-label">Transfer ($)</label><input type="number" step="0.01" name="transfer_price" id="dp-trn" class="form-control" value="12.99"></div>
          <div class="mb-3"><label class="form-label">Renew ($)</label><input type="number" step="0.01" name="renew_price" id="dp-ren" class="form-control" value="13.99"></div>
          <button type="submit" class="btn btn-primary btn-sm">Save TLD Pricing</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-md-8">
    <div class="card"><div class="card-header"><h3 class="card-title">Configured TLDs (<?= count($items ?? []) ?>)</h3></div>
      <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
          <thead><tr><th>TLD</th><th>Registrar</th><th>Register</th><th>Transfer</th><th>Renew</th><th class="text-end">Actions</th></tr></thead>
          <tbody>
            <?php foreach ($items as $it): ?>
              <tr>
                <td class="fw-semibold"><?= e($it['tld']) ?></td>
                <td><span class="badge text-bg-light border"><?= e($it['registrar']) ?></span></td>
                <td><?= e(format_currency($it['register_price'])) ?></td>
                <td><?= e(format_currency($it['transfer_price'])) ?></td>
                <td><?= e(format_currency($it['renew_price'])) ?></td>
                <td class="text-end text-nowrap">
                  <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2" onclick="document.getElementById('dp-tld').value=<?= json_encode($it['tld']) ?>;document.getElementById('dp-registrar').value=<?= json_encode($it['registrar']) ?>;document.getElementById('dp-reg').value=<?= json_encode((string)$it['register_price']) ?>;document.getElementById('dp-trn').value=<?= json_encode((string)$it['transfer_price']) ?>;document.getElementById('dp-ren').value=<?= json_encode((string)$it['renew_price']) ?>;">Edit</button>
                  <form method="post" action="<?= e(admin_url('setup/domain-pricing')) ?>" class="d-inline" onsubmit="return confirm('Delete TLD <?= e($it['tld']) ?>?')">
                    <?= \App\Core\Csrf::field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int) $it['id'] ?>">
                    <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2">&times;</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($items)): ?><tr><td colspan="6" class="text-center text-secondary py-4">No TLD pricing configured yet.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
