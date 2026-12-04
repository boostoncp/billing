<?php
ob_start();
$cats = ['All', 'System', 'Apps & Integrations', 'User Management', 'Products & Services', 'Support', 'API & Security', 'Look & Feel'];
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">System Settings</h1>
    <div class="small text-secondary">Set up and configure your Booston Billing installation.</div>
  </div>
  <input type="text" id="bb-setup-search" class="form-control form-control-sm" style="max-width:260px;" placeholder="Search settings...">
</div>

<div class="row g-3">
  <div class="col-lg-3 col-xl-2">
    <div class="list-group list-group-flush border rounded overflow-hidden" id="bb-setup-cats">
      <?php foreach ($cats as $idx => $cat): ?>
        <button type="button" class="list-group-item list-group-item-action small py-2 <?= $idx === 0 ? 'active fw-semibold' : '' ?>" data-cat="<?= e($cat) ?>">
          <?= e($cat) ?>
        </button>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="col-lg-9 col-xl-10">
    <div class="row g-3" id="bb-setup-grid">
      <?php foreach (($settingsItems ?? []) as $item): ?>
        <div class="col-12 col-md-6 col-xl-4 bb-setup-item" data-cat="<?= e($item['cat']) ?>" data-title="<?= e(strtolower($item['title'] . ' ' . $item['cat'] . ' ' . $item['desc'])) ?>">
          <a href="<?= e($item['url']) ?>" class="card h-100 text-decoration-none text-body">
            <div class="card-body">
              <div class="d-flex justify-content-between align-items-start mb-1 gap-2">
                <h3 class="h6 fw-semibold mb-0 text-primary"><?= e($item['title']) ?></h3>
                <span class="badge text-bg-light border text-nowrap"><?= e($item['cat']) ?></span>
              </div>
              <p class="small text-secondary mb-0"><?= e($item['desc']) ?></p>
            </div>
          </a>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<script>
(function(){
  let activeCat = 'All';
  const searchEl = document.getElementById('bb-setup-search');
  function apply() {
    const q = (searchEl?.value || '').toLowerCase().trim();
    document.querySelectorAll('.bb-setup-item').forEach(el => {
      const catOk = activeCat === 'All' || el.dataset.cat === activeCat;
      const qOk = q === '' || el.dataset.title.includes(q);
      el.style.display = (catOk && qOk) ? '' : 'none';
    });
  }
  searchEl?.addEventListener('input', apply);
  document.querySelectorAll('#bb-setup-cats [data-cat]').forEach(btn => {
    btn.addEventListener('click', () => {
      activeCat = btn.dataset.cat;
      document.querySelectorAll('#bb-setup-cats [data-cat]').forEach(b => b.classList.remove('active', 'fw-semibold'));
      btn.classList.add('active', 'fw-semibold');
      apply();
    });
  });
})();
</script>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
