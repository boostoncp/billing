<?php
ob_start();
$totalRows = 0;
$totalBytes = 0;
foreach ($tables as $tb) {
    $totalRows += (int) ($tb['Rows'] ?? 0);
    $totalBytes += (int) ($tb['Data_length'] ?? 0) + (int) ($tb['Index_length'] ?? 0);
}
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">Database Status &amp; Backups</h1>
    <div class="small text-secondary"><?= count($tables) ?> tables &bull; <?= number_format($totalRows) ?> approx. rows &bull; <?= number_format($totalBytes / 1048576, 2) ?> MB total</div>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <form method="post" action="<?= e(admin_url('utilities/database/snapshot')) ?>" class="m-0">
      <?= \App\Core\Csrf::field() ?>
      <button type="submit" class="btn btn-outline-primary btn-sm"><i class="bi bi-archive me-1"></i>Save Snapshot Now (.sql.gz)</button>
    </form>
    <form method="post" action="<?= e(admin_url('utilities/database/backup')) ?>" class="m-0">
      <?= \App\Core\Csrf::field() ?>
      <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-download me-1"></i>Download Full .SQL Backup</button>
    </form>
  </div>
</div>

<div class="card mb-3">
  <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
    <div>
      <h2 class="card-title mb-0">Automated Daily Backups (.sql.gz)</h2>
      <div class="small text-secondary">
        Stored securely inside <code>storage/backups/</code>
        <?php if (!empty($lastBackupDate)): ?>
          &bull; Last snapshot: <strong><?= e($lastBackupDate) ?></strong><?= !empty($lastBackupFile) ? ' (<code>' . e($lastBackupFile) . '</code>)' : '' ?>
        <?php endif; ?>
      </div>
    </div>
    <form method="post" action="<?= e(admin_url('utilities/database/backup-settings')) ?>" class="d-flex flex-wrap align-items-center gap-2 m-0">
      <?= \App\Core\Csrf::field() ?>
      <div class="form-check form-switch mb-0 me-2">
        <input type="checkbox" class="form-check-input" id="cronAutoDbBackup" name="cron_auto_db_backup" value="1" <?= !empty($autoBackupEnabled) ? 'checked' : '' ?>>
        <label class="form-check-label small" for="cronAutoDbBackup">Daily Cron Backup</label>
      </div>
      <div class="input-group input-group-sm" style="width:auto;">
        <span class="input-group-text">Keep Last</span>
        <input type="number" name="cron_auto_db_backup_keep" class="form-control" style="width:68px;" min="1" max="90" value="<?= (int) ($autoBackupKeep ?? 7) ?>">
        <span class="input-group-text">Files</span>
      </div>
      <button type="submit" class="btn btn-sm btn-outline-secondary">Save Policy</button>
    </form>
  </div>
  <div class="table-responsive">
    <table class="table table-sm table-hover align-middle mb-0">
      <thead><tr><th>Backup Archive</th><th>Created</th><th>Size</th><th class="text-end">Action</th></tr></thead>
      <tbody>
        <?php foreach (($backups ?? []) as $bk): ?>
          <tr>
            <td class="font-monospace small fw-medium"><?= e($bk['filename']) ?></td>
            <td class="small text-secondary"><?= e($bk['created_at']) ?></td>
            <td class="small"><?= e($bk['formatted_size']) ?></td>
            <td class="text-end text-nowrap">
              <a href="<?= e(admin_url('utilities/database/download?file=' . urlencode($bk['filename']))) ?>" class="btn btn-outline-primary btn-sm py-0 px-2"><i class="bi bi-download me-1"></i>Download</a>
              <form method="post" action="<?= e(admin_url('utilities/database/delete')) ?>" class="d-inline ms-1" onsubmit="return confirm('Delete this backup archive permanently?')">
                <?= \App\Core\Csrf::field() ?>
                <input type="hidden" name="file" value="<?= e($bk['filename']) ?>">
                <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($backups)): ?>
          <tr><td colspan="4" class="text-center text-secondary py-3 small">No automated snapshots created yet. Click <strong>Save Snapshot Now</strong> or wait for daily cron.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-sm table-hover align-middle mb-0">
      <thead><tr><th>Table</th><th>Engine</th><th>Rows</th><th>Data Size</th><th>Index Size</th></tr></thead>
      <tbody>
        <?php foreach ($tables as $tb): ?>
          <tr>
            <td class="fw-medium"><?= e($tb['Name']) ?></td>
            <td><?= e($tb['Engine']) ?></td>
            <td><?= number_format((int) $tb['Rows']) ?></td>
            <td><?= number_format(((int) $tb['Data_length']) / 1024, 1) ?> KB</td>
            <td><?= number_format(((int) $tb['Index_length']) / 1024, 1) ?> KB</td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
