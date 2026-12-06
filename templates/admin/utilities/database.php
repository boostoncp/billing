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
    <h1 class="h5 fw-semibold mb-0">Database Status</h1>
    <div class="small text-secondary"><?= count($tables) ?> tables &bull; <?= number_format($totalRows) ?> approx. rows &bull; <?= number_format($totalBytes / 1048576, 2) ?> MB total</div>
  </div>
  <form method="post" action="<?= e(admin_url('utilities/database/backup')) ?>" class="m-0">
    <?= \App\Core\Csrf::field() ?>
    <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-download me-1"></i>Download Full .SQL Backup</button>
  </form>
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
