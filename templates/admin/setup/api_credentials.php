<?php
ob_start();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h5 fw-semibold mb-0">API Credentials (/api/v1)</h1>
  <a href="<?= e(admin_url('setup')) ?>" class="btn btn-sm btn-outline-secondary">&larr; System Settings</a>
</div>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>

<?php if (!empty($newSecret)): ?>
  <div class="alert alert-warning small">
    <div><strong>API Identifier:</strong> <code><?= e($newIdent) ?></code></div>
    <div><strong>API Secret (Copy Now):</strong> <code><?= e($newSecret) ?></code></div>
    <div class="mt-1 text-secondary">Endpoint: <code>POST <?= e(app_url('api/v1')) ?></code> with headers <code>X-API-Identifier</code> and <code>X-API-Secret</code>.</div>
  </div>
<?php endif; ?>

<div class="row g-3">
  <div class="col-md-4">
    <div class="card"><div class="card-header"><h3 class="card-title">Generate Credentials</h3></div>
      <div class="card-body">
        <form method="post" action="<?= e(admin_url('setup/api-credentials')) ?>">
          <?= \App\Core\Csrf::field() ?>
          <div class="mb-3"><label class="form-label">Description *</label><input type="text" name="description" class="form-control" placeholder="BoostonCP Integration" required></div>
          <button type="submit" class="btn btn-primary btn-sm">Generate API Key</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-md-8">
    <div class="card"><div class="card-header"><h3 class="card-title">Active API Keys</h3></div>
      <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
          <thead><tr><th>Description</th><th>Identifier</th><th>Owner</th><th>Last Used</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($items as $it): ?>
              <tr>
                <td class="fw-medium"><?= e($it['description']) ?></td>
                <td><code><?= e($it['identifier']) ?></code></td>
                <td><?= e($it['admin_user'] ?? 'admin') ?></td>
                <td class="small text-secondary"><?= e($it['last_used_at'] ?: 'Never') ?></td>
                <td class="text-end">
                  <form method="post" action="<?= e(admin_url('setup/api-credentials/' . $it['id'] . '/revoke')) ?>" class="m-0">
                    <?= \App\Core\Csrf::field() ?>
                    <button type="submit" class="btn btn-sm btn-outline-danger">Revoke</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($items)): ?><tr><td colspan="5" class="text-center text-secondary py-4">No API credentials generated.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
