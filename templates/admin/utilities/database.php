<?php
ob_start();
?>
<h1 class="h5 fw-semibold mb-3">Database Status</h1>
<div class="card">
  <div class="table-responsive">
    <table class="table table-sm align-middle mb-0">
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
