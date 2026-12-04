<?php
ob_start();
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
  <h1 class="h5 fw-semibold mb-0">System Settings</h1>
  <input type="text" id="bb-setup-search" class="form-control form-control-sm" style="max-width:260px;" placeholder="Search settings...">
</div>

<div class="row g-3" id="bb-setup-grid">
  <?php foreach (($settingsItems ?? []) as $item): ?>
    <div class="col-12 col-md-6 col-xl-4 bb-setup-item" data-title="<?= e(strtolower($item['title'] . ' ' . $item['cat'])) ?>">
      <a href="<?= e($item['url']) ?>" class="card h-100 text-decoration-none text-body">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-start mb-1">
            <h3 class="h6 fw-semibold mb-0 text-primary"><?= e($item['title']) ?></h3>
            <span class="badge text-bg-light border"><?= e($item['cat']) ?></span>
          </div>
          <p class="small text-secondary mb-0"><?= e($item['desc']) ?></p>
        </div>
      </a>
    </div>
  <?php endforeach; ?>
</div>

<script>
document.getElementById('bb-setup-search')?.addEventListener('input', function () {
  const q = this.value.toLowerCase().trim();
  document.querySelectorAll('.bb-setup-item').forEach(el => {
    el.style.display = (q === '' || el.dataset.title.includes(q)) ? '' : 'none';
  });
});
</script>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
