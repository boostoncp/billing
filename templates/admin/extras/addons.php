<?php
ob_start();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">Addon Modules</h1>
    <div class="small text-secondary">Install custom modules in <code>modules/addons/&lt;slug&gt;/&lt;slug&gt;.php</code> (with optional <code>hooks.php</code>).</div>
  </div>
  <a href="<?= e(admin_url('setup')) ?>" class="btn btn-sm btn-outline-secondary">&larr; System Settings</a>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<div class="row g-3">
  <?php if (empty($modules)): ?>
    <div class="col-12"><div class="card"><div class="card-body text-center text-secondary py-4">No addon modules found in <code>modules/addons/</code>.</div></div></div>
  <?php else: foreach ($modules as $m): $slug = $m['slug']; $meta = $m['meta']; $active = $m['active']; $vals = $m['values']; ?>
    <div class="col-lg-6">
      <div class="card h-100">
        <div class="card-header d-flex justify-content-between align-items-center">
          <div>
            <span class="fw-semibold"><?= e($meta['name']) ?></span>
            <span class="badge text-bg-light border ms-1">v<?= e($meta['version']) ?></span>
            <?php if (!empty($meta['author'])): ?><span class="small text-secondary ms-1">by <?= e($meta['author']) ?></span><?php endif; ?>
          </div>
          <span class="badge <?= $active ? 'bg-success-lt' : 'bg-secondary' ?>"><?= $active ? 'Active' : 'Inactive' ?></span>
        </div>
        <div class="card-body">
          <?php if (!empty($meta['description'])): ?><p class="small text-secondary mb-3"><?= e($meta['description']) ?></p><?php endif; ?>

          <div class="d-flex flex-wrap gap-2 mb-3">
            <form method="post" action="<?= e(admin_url('addons/toggle')) ?>" class="m-0">
              <?= \App\Core\Csrf::field() ?>
              <input type="hidden" name="module" value="<?= e($slug) ?>">
              <input type="hidden" name="enable" value="<?= $active ? '0' : '1' ?>">
              <button type="submit" class="btn btn-sm btn-<?= $active ? 'outline-danger' : 'success' ?>">
                <?= $active ? 'Deactivate' : 'Activate' ?>
              </button>
            </form>
            <?php if ($active): ?>
              <a href="<?= e(admin_url("addons/{$slug}")) ?>" class="btn btn-sm btn-outline-primary">Open Addon Workspace</a>
            <?php endif; ?>
          </div>

          <?php if (!empty($meta['fields'])): ?>
            <form method="post" action="<?= e(admin_url('addons/config')) ?>" class="border-top pt-3">
              <?= \App\Core\Csrf::field() ?>
              <input type="hidden" name="module" value="<?= e($slug) ?>">
              <div class="row g-2">
                <?php foreach ($meta['fields'] as $fk => $fdef): $ft = $fdef['Type'] ?? 'text'; $fv = $vals[$fk] ?? ($fdef['Default'] ?? ''); ?>
                  <div class="col-12">
                    <?php if ($ft === 'yesno'): ?>
                      <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="<?= e($fk) ?>" value="1" id="ad_<?= e($slug . '_' . $fk) ?>" <?= $fv === '1' ? 'checked' : '' ?>>
                        <label class="form-check-label small" for="ad_<?= e($slug . '_' . $fk) ?>">
                          <strong><?= e($fdef['FriendlyName'] ?? $fk) ?></strong>
                          <?php if (!empty($fdef['Description'])): ?><span class="text-secondary"> — <?= e($fdef['Description']) ?></span><?php endif; ?>
                        </label>
                      </div>
                    <?php elseif ($ft === 'password'): ?>
                      <label class="form-label small mb-1"><?= e($fdef['FriendlyName'] ?? $fk) ?></label>
                      <input type="password" name="<?= e($fk) ?>" class="form-control form-control-sm" placeholder="<?= $fv !== '' ? 'Saved (leave blank to keep)' : '' ?>">
                    <?php else: ?>
                      <label class="form-label small mb-1"><?= e($fdef['FriendlyName'] ?? $fk) ?></label>
                      <input type="text" name="<?= e($fk) ?>" class="form-control form-control-sm" value="<?= e($fv) ?>">
                    <?php endif; ?>
                  </div>
                <?php endforeach; ?>
              </div>
              <div class="mt-2"><button type="submit" class="btn btn-sm btn-primary">Save Settings</button></div>
            </form>
          <?php endif; ?>
        </div>
      </div>
    </div>
  <?php endforeach; endif; ?>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
