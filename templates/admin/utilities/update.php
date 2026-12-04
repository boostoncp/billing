<?php
ob_start();
$rem = $remote ?? ['version' => $version ?? '1.0.0', 'commit' => '', 'checked_at' => '', 'notes' => ''];
$curHash = $localCommit ?? '';
$remHash = $rem['commit'] ?? '';
$upToDate = ($curHash !== '' && $remHash !== '' && $curHash === $remHash) || ($remHash === '');
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h1 class="h5 fw-semibold mb-0">Update Booston Billing</h1>
  <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#bbUpdateCfgModal">
    <i class="bi bi-gear me-1"></i>Configure Update Settings
  </button>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<div class="card">
  <div class="card-body text-center py-5">
    <div class="mb-3">
      <?php if ($upToDate): ?>
        <span class="badge bg-success-lt fs-6 px-3 py-2"><i class="bi bi-check-circle me-1"></i> Your installation is up to date</span>
      <?php else: ?>
        <span class="badge bg-info-subtle text-info border border-info-subtle fs-6 px-3 py-2"><i class="bi bi-info-circle me-1"></i> An update is available</span>
      <?php endif; ?>
    </div>

    <div class="row justify-content-center g-0 my-4 mx-auto" style="max-width:480px;border-radius:8px;overflow:hidden;border:1px solid var(--bb-border);">
      <div class="col-6 p-4 bg-secondary text-white">
        <div class="small opacity-75 mb-1">Your Version</div>
        <div class="display-6 fw-semibold"><?= e($version ?? '1.0.0') ?></div>
        <div class="small opacity-75">Commit: <?= e($curHash ?: 'local') ?></div>
      </div>
      <div class="col-6 p-4 bg-primary text-white">
        <div class="small opacity-75 mb-1">Latest Version</div>
        <div class="display-6 fw-semibold"><?= e($rem['version'] ?? ($version ?? '1.0.0')) ?></div>
        <div class="small opacity-75">Commit: <?= e($remHash ?: 'main') ?></div>
      </div>
    </div>

    <?php if (!empty($rem['notes'])): ?>
      <div class="small text-secondary mb-3">Latest Commit: <code><?= e($rem['notes']) ?></code></div>
    <?php endif; ?>

    <div class="d-flex justify-content-center gap-2 mb-3">
      <form method="post" action="<?= e(admin_url('utilities/update')) ?>">
        <?= \App\Core\Csrf::field() ?>
        <button type="submit" name="action" value="update_now" class="btn btn-primary btn-sm px-3" onclick="return confirm('Pull latest updates from origin/main now?')">Update Now</button>
      </form>
      <form method="post" action="<?= e(admin_url('utilities/update')) ?>">
        <?= \App\Core\Csrf::field() ?>
        <button type="submit" name="action" value="check" class="btn btn-outline-secondary btn-sm px-3"><i class="bi bi-arrow-clockwise me-1"></i>Check Now</button>
      </form>
    </div>

    <div class="small text-secondary">
      Last Checked for Updates: <?= e($rem['checked_at'] ?: 'Just now') ?> &bull; Channel: <strong><?= e(ucfirst($channel ?? 'stable')) ?></strong>
    </div>
  </div>
</div>

<div class="modal fade" id="bbUpdateCfgModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post" action="<?= e(admin_url('utilities/update')) ?>">
        <?= \App\Core\Csrf::field() ?>
        <input type="hidden" name="action" value="save_config">
        <div class="modal-header py-2"><h5 class="modal-title h6 fw-semibold">Configure Update Settings</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label small fw-medium">Update Channel</label>
            <select name="update_channel" class="form-select form-select-sm">
              <option value="stable" <?= ($channel ?? 'stable') === 'stable' ? 'selected' : '' ?>>General Release (Stable)</option>
              <option value="beta" <?= ($channel ?? 'stable') === 'beta' ? 'selected' : '' ?>>Pre-Release / Beta</option>
            </select>
          </div>
          <label class="form-check small"><input type="checkbox" name="auto_check_updates" value="1" class="form-check-input" <?= !empty($autoCheck) ? 'checked' : '' ?>> Automatically check GitHub releases daily</label>
        </div>
        <div class="modal-footer py-2">
          <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Close</button>
          <button type="submit" class="btn btn-sm btn-primary">Save Settings</button>
        </div>
      </form>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
