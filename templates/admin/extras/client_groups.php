<?php
ob_start();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">Client Groups</h1>
    <div class="small text-secondary">Group clients with custom colors and automatic discount percentages.</div>
  </div>
  <a href="<?= e(admin_url('setup')) ?>" class="btn btn-outline-secondary btn-sm">&larr; System Settings</a>
</div>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>

<div class="row g-3">
  <div class="col-md-4">
    <div class="card">
      <div class="card-header"><h3 class="card-title">Add Client Group</h3></div>
      <div class="card-body">
        <form method="post" action="<?= e(admin_url('setup/client-groups')) ?>">
          <?= \App\Core\Csrf::field() ?>
          <div class="mb-2"><label class="form-label small fw-medium">Group Name *</label><input type="text" name="group_name" class="form-control form-control-sm" required placeholder="VIP Resellers"></div>
          <div class="mb-2"><label class="form-label small fw-medium">Group Colour</label><input type="color" name="group_colour" class="form-control form-control-color form-control-sm" value="#1858a8"></div>
          <div class="mb-3"><label class="form-label small fw-medium">Discount (%)</label><input type="number" step="0.01" min="0" max="100" name="discount_percent" class="form-control form-control-sm" value="0"></div>
          <button type="submit" class="btn btn-primary btn-sm">Save Group</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-md-8">
    <div class="card">
      <div class="card-header"><h3 class="card-title">Configured Groups</h3></div>
      <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
          <thead><tr><th>Group</th><th>Discount</th><th>Members</th><th class="text-end">Action</th></tr></thead>
          <tbody>
            <?php foreach (($items ?? []) as $it): ?>
              <tr>
                <td><span class="badge me-1" style="background:<?= e($it['group_colour'] ?: '#1858a8') ?>;">&nbsp;</span><span class="fw-medium"><?= e($it['group_name']) ?></span></td>
                <td><?= e((string) $it['discount_percent']) ?>%</td>
                <td><?= (int) ($it['member_count'] ?? 0) ?></td>
                <td class="text-end">
                  <form method="post" action="<?= e(admin_url('setup/client-groups')) ?>" class="d-inline" onsubmit="return confirm('Delete group?')">
                    <?= \App\Core\Csrf::field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int) $it['id'] ?>">
                    <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2">&times;</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($items)): ?><tr><td colspan="4" class="text-center text-secondary py-4">No client groups configured yet.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
