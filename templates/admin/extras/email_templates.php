<?php
ob_start();
$groupsMeta = [
    'general'   => 'General Messages',
    'product'   => 'Product/Service Messages',
    'invoice'   => 'Invoice Messages',
    'domain'    => 'Domain Messages',
    'support'   => 'Support Messages',
    'admin'     => 'Admin Messages',
    'affiliate' => 'Affiliate Messages',
];
$grouped = [];
foreach (array_keys($groupsMeta) as $gk) {
    $grouped[$gk] = [];
}
foreach (($items ?? []) as $it) {
    $tk = strtolower((string) ($it['type'] ?? 'general'));
    if (!isset($grouped[$tk])) {
        $grouped['general'][] = $it;
    } else {
        $grouped[$tk][] = $it;
    }
}
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">Email Templates (<?= count($items ?? []) ?>)</h1>
    <div class="small text-secondary">The default email templates are sent when automated billing, domain, hosting, or support events occur. Click any template to edit with the Rich-Text Editor.</div>
  </div>
  <div class="d-flex flex-wrap gap-2 align-items-center">
    <input type="text" id="bb-tpl-search" class="form-control form-control-sm" style="width:200px;" placeholder="Filter templates...">
    <a href="<?= e(admin_url('setup/email-templates?action=new')) ?>" class="btn btn-sm btn-primary">+ Create New Email Template</a>
    <a href="<?= e(admin_url('setup/email-signatures')) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pen me-1"></i>Email Signatures (10 Designs)</a>
    <form method="post" action="<?= e(admin_url('setup/email-templates')) ?>" class="m-0">
      <?= \App\Core\Csrf::field() ?>
      <button type="submit" name="action" value="sync_defaults" class="btn btn-sm btn-outline-secondary">Sync Defaults</button>
    </form>
  </div>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<div class="row g-3">
  <?php foreach ($groupsMeta as $gKey => $gLabel):
    $list = $grouped[$gKey] ?? [];
    if (empty($list) && $gKey === 'affiliate') continue;
  ?>
    <div class="col-lg-6 bb-tpl-group">
      <div class="card h-100">
        <div class="card-header py-2 d-flex justify-content-between align-items-center">
          <h3 class="card-title mb-0"><?= e($gLabel) ?></h3>
          <span class="badge text-bg-secondary-subtle text-body border"><?= count($list) ?></span>
        </div>
        <div class="table-responsive">
          <table class="table table-sm table-hover align-middle mb-0">
            <thead>
              <tr>
                <th style="width:52px;" class="text-center">Status</th>
                <th>Template Name</th>
                <th style="width:120px;" class="text-end">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($list)): ?>
                <tr><td colspan="3" class="text-center text-secondary py-3 small">No templates in this category.</td></tr>
              <?php else: foreach ($list as $em): ?>
                <tr class="bb-tpl-row" data-q="<?= e(strtolower($em['type'] . ' ' . $em['name'] . ' ' . $em['subject'])) ?>">
                  <td class="text-center">
                    <form method="post" action="<?= e(admin_url('setup/email-templates')) ?>" class="m-0 d-inline">
                      <?= \App\Core\Csrf::field() ?>
                      <input type="hidden" name="id" value="<?= (int) $em['id'] ?>">
                      <button type="submit" name="action" value="toggle" class="btn btn-link p-0 border-0" title="<?= empty($em['disabled']) ? 'Enabled (Click to disable)' : 'Disabled (Click to enable)' ?>">
                        <?php if (empty($em['disabled'])): ?>
                          <i class="bi bi-check-circle-fill text-success"></i>
                        <?php else: ?>
                          <i class="bi bi-x-circle-fill text-danger"></i>
                        <?php endif; ?>
                      </button>
                    </form>
                  </td>
                  <td>
                    <a href="<?= e(admin_url('setup/email-templates?action=edit&id=' . (int) $em['id'])) ?>" class="text-decoration-none fw-medium text-body">
                      <?= e($em['name']) ?>
                    </a>
                    <div class="small text-secondary" style="font-size:11px;"><?= e($em['subject']) ?></div>
                  </td>
                  <td class="text-end text-nowrap">
                    <a href="<?= e(admin_url('setup/email-templates?action=edit&id=' . (int) $em['id'])) ?>" class="btn btn-sm btn-outline-primary py-0 px-2" title="Edit Template"><i class="bi bi-pencil-square"></i></a>
                    <form method="post" action="<?= e(admin_url('setup/email-templates')) ?>" class="d-inline m-0">
                      <?= \App\Core\Csrf::field() ?>
                      <input type="hidden" name="id" value="<?= (int) $em['id'] ?>">
                      <button type="submit" name="action" value="delete" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="return confirm('Delete template <?= e($em['name']) ?>?')" title="Delete"><i class="bi bi-trash"></i></button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<script>
document.getElementById('bb-tpl-search')?.addEventListener('input', function () {
  const q = this.value.toLowerCase().trim();
  document.querySelectorAll('.bb-tpl-row').forEach(r => {
    r.style.display = (q === '' || (r.dataset.q || '').includes(q)) ? '' : 'none';
  });
});
</script>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
