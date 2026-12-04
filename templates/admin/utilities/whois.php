<?php
ob_start();
?>
<h1 class="h5 fw-semibold mb-3">WHOIS Lookup</h1>
<div class="card mb-3">
  <div class="card-body">
    <form method="get" action="<?= e(admin_url('utilities/whois')) ?>" class="row g-2">
      <div class="col-md-8"><input type="text" name="domain" class="form-control" value="<?= e($domain ?? '') ?>" placeholder="example.com" required></div>
      <div class="col-md-4"><button type="submit" class="btn btn-primary w-100">Lookup Domain</button></div>
    </form>
  </div>
</div>
<?php if ($output !== ''): ?>
  <div class="card"><div class="card-header"><h3 class="card-title">WHOIS Result — <?= e($domain) ?></h3></div>
    <div class="card-body"><pre class="small mb-0" style="white-space:pre-wrap;"><?= e($output) ?></pre></div>
  </div>
<?php endif; ?>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
