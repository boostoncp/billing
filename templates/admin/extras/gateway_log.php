<?php
ob_start();
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">Gateway Log</h1>
    <div class="small text-secondary">Inspect full payment callback debug payloads, filter by gateway, or prune old entries.</div>
  </div>
  <div class="d-flex flex-wrap gap-1">
    <form method="post" action="<?= e(admin_url('billing/gateway-log')) ?>" class="d-inline m-0">
      <?= \App\Core\Csrf::field() ?>
      <input type="hidden" name="act" value="prune_old">
      <button type="submit" class="btn btn-sm btn-outline-secondary" onclick="return confirm('Delete gateway logs older than 30 days?')">Prune 30d+</button>
    </form>
    <form method="post" action="<?= e(admin_url('billing/gateway-log')) ?>" class="d-inline m-0">
      <?= \App\Core\Csrf::field() ?>
      <input type="hidden" name="act" value="clear_all">
      <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Clear ALL gateway callback logs?')">Clear All</button>
    </form>
  </div>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>

<div class="card mb-3">
  <div class="card-body py-2">
    <form method="get" action="<?= e(admin_url('billing/gateway-log')) ?>" class="row g-2 align-items-end small">
      <div class="col-md-4">
        <label class="form-label mb-1">Gateway</label>
        <select name="gateway" class="form-select form-select-sm">
          <option value="">All Gateways</option>
          <?php foreach (($gateways ?? []) as $gOpt): ?>
            <option value="<?= e($gOpt) ?>" <?= ($gw ?? '') === $gOpt ? 'selected' : '' ?>><?= e(ucfirst($gOpt)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label mb-1">Result</label>
        <input type="text" name="result" class="form-control form-control-sm" value="<?= e((string) ($res ?? '')) ?>" placeholder="Received / Verified / Failed">
      </div>
      <div class="col-md-4 d-flex gap-1">
        <button type="submit" class="btn btn-primary btn-sm">Filter</button>
        <a href="<?= e(admin_url('billing/gateway-log')) ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-sm table-hover align-middle mb-0 small">
      <thead><tr><th>ID</th><th>Date</th><th>Gateway</th><th>Payload</th><th>Result</th></tr></thead>
      <tbody>
        <?php foreach (($logs ?? []) as $r): ?>
          <?php
            $raw = (string) ($r['data'] ?? '');
            $dec = json_decode($raw, true);
            $pretty = is_array($dec) ? json_encode($dec, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) : $raw;
          ?>
          <tr>
            <td>#<?= (int) $r['id'] ?></td>
            <td class="text-nowrap text-secondary"><?= e($r['created_at']) ?></td>
            <td class="fw-medium"><?= e($r['gateway']) ?></td>
            <td style="max-width:460px;">
              <details>
                <summary class="text-truncate" style="cursor:pointer;max-width:440px;"><code><?= e(substr($raw, 0, 100)) ?><?= strlen($raw) > 100 ? '...' : '' ?></code></summary>
                <pre class="small mt-2 mb-0 p-2 rounded border bg-body-tertiary" style="max-height:240px;overflow:auto;white-space:pre-wrap;"><?= e((string) $pretty) ?></pre>
              </details>
            </td>
            <td><span class="badge text-bg-light border"><?= e($r['result']) ?></span></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($logs)): ?>
          <tr><td colspan="5" class="text-center text-secondary py-4">No gateway callback logs yet.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
