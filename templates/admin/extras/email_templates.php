<?php
ob_start();
$types = [
    'general'   => 'General',
    'invoice'   => 'Invoice',
    'product'   => 'Product/Service',
    'domain'    => 'Domain',
    'support'   => 'Support',
    'admin'     => 'Admin Alerts',
    'affiliate' => 'Affiliate',
];
$edit = $editing ?? null;
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">Email Templates (<?= count($items ?? []) ?>)</h1>
    <div class="small text-secondary">Customize automated client &amp; admin notification emails across billing, domains, hosting, and support.</div>
  </div>
  <div class="d-flex gap-2">
    <form method="post" action="<?= e(admin_url('setup/email-templates')) ?>" class="m-0">
      <?= \App\Core\Csrf::field() ?>
      <button type="submit" name="action" value="sync_defaults" class="btn btn-sm btn-outline-primary">Sync Missing Defaults</button>
    </form>
    <a href="<?= e(admin_url('setup')) ?>" class="btn btn-sm btn-outline-secondary">&larr; System Settings</a>
  </div>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<div class="row g-3">
  <div class="col-lg-5">
    <div class="card mb-3">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title mb-0"><?= $edit ? 'Edit Template #' . (int) $edit['id'] : 'Create / Update Template' ?></h3>
        <?php if ($edit): ?>
          <a href="<?= e(admin_url('setup/email-templates')) ?>" class="btn btn-xs btn-outline-secondary py-0 px-2 small">New</a>
        <?php endif; ?>
      </div>
      <div class="card-body">
        <form method="post" action="<?= e(admin_url('setup/email-templates')) ?>">
          <?= \App\Core\Csrf::field() ?>
          <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
          <div class="mb-2">
            <label class="form-label small">Category *</label>
            <select name="type" class="form-select form-select-sm">
              <?php foreach ($types as $tk => $tl): ?>
                <option value="<?= e($tk) ?>" <?= ($edit['type'] ?? 'general') === $tk ? 'selected' : '' ?>><?= e($tl) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-2">
            <label class="form-label small">Template Name *</label>
            <input type="text" name="name" class="form-control form-control-sm" value="<?= e($edit['name'] ?? '') ?>" placeholder="Invoice Created" required>
          </div>
          <div class="mb-2">
            <label class="form-label small">Subject *</label>
            <input type="text" name="subject" class="form-control form-control-sm" value="<?= e($edit['subject'] ?? '') ?>" required>
          </div>
          <div class="mb-2">
            <label class="form-label small">HTML Message Body *</label>
            <textarea name="message" rows="7" class="form-control form-control-sm font-monospace"><?= e($edit['message'] ?? '') ?></textarea>
          </div>
          <label class="form-check form-switch mb-3">
            <input type="checkbox" name="disabled" value="1" class="form-check-input" <?= !empty($edit['disabled']) ? 'checked' : '' ?>>
            <span class="form-check-label small">Disable this email template</span>
          </label>
          <button type="submit" class="btn btn-primary btn-sm">Save Template</button>
        </form>
      </div>
    </div>

    <div class="card">
      <div class="card-header py-2"><h3 class="card-title mb-0 small">Available Merge Fields</h3></div>
      <div class="card-body small text-secondary">
        <div class="mb-1"><strong>Client / System:</strong> <code>{$company_name}</code>, <code>{$system_url}</code>, <code>{$client_name}</code>, <code>{$first_name}</code>, <code>{$email}</code></div>
        <div class="mb-1"><strong>Invoice / Order:</strong> <code>{$invoice_num}</code>, <code>{$total}</code>, <code>{$amount}</code>, <code>{$due_date}</code>, <code>{$invoice_url}</code>, <code>{$gateway}</code>, <code>{$trans_id}</code>, <code>{$order_num}</code></div>
        <div class="mb-1"><strong>Hosting / Domain:</strong> <code>{$product_name}</code>, <code>{$domain}</code>, <code>{$username}</code>, <code>{$server_hostname}</code>, <code>{$suspend_reason}</code>, <code>{$expiry_date}</code></div>
        <div><strong>Support / Quote:</strong> <code>{$tid}</code>, <code>{$subject}</code>, <code>{$message}</code>, <code>{$ticket_url}</code>, <code>{$quote_id}</code></div>
      </div>
    </div>
  </div>

  <div class="col-lg-7">
    <div class="card">
      <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex flex-wrap gap-1" id="bb-tpl-cats">
          <button type="button" class="btn btn-sm btn-primary bb-tpl-cat" data-cat="all">All</button>
          <?php foreach ($types as $tk => $tl): ?>
            <button type="button" class="btn btn-sm btn-outline-secondary bb-tpl-cat" data-cat="<?= e($tk) ?>"><?= e($tl) ?></button>
          <?php endforeach; ?>
        </div>
        <input type="text" id="bb-tpl-search" class="form-control form-control-sm" style="width:170px;" placeholder="Filter templates...">
      </div>
      <div class="table-responsive" style="max-height: 620px;">
        <table class="table table-sm table-hover align-middle mb-0">
          <thead><tr><th>Category</th><th>Name &amp; Subject</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
          <tbody>
            <?php foreach (($items ?? []) as $em): ?>
              <tr class="bb-tpl-row" data-cat="<?= e($em['type']) ?>" data-q="<?= e(strtolower($em['type'] . ' ' . $em['name'] . ' ' . $em['subject'])) ?>">
                <td><span class="badge text-bg-secondary-subtle text-body border"><?= e($em['type']) ?></span></td>
                <td>
                  <div class="fw-medium small"><?= e($em['name']) ?></div>
                  <div class="text-secondary" style="font-size:11px;"><?= e($em['subject']) ?></div>
                </td>
                <td>
                  <?php if (empty($em['disabled'])): ?>
                    <span class="badge text-bg-success-subtle text-success border border-success-subtle">Enabled</span>
                  <?php else: ?>
                    <span class="badge text-bg-danger-subtle text-danger border border-danger-subtle">Disabled</span>
                  <?php endif; ?>
                </td>
                <td class="text-end text-nowrap">
                  <a href="<?= e(admin_url('setup/email-templates?edit=' . (int) $em['id'])) ?>" class="btn btn-sm btn-outline-primary py-0 px-2">Edit</a>
                  <form method="post" action="<?= e(admin_url('setup/email-templates')) ?>" class="d-inline m-0">
                    <?= \App\Core\Csrf::field() ?>
                    <input type="hidden" name="id" value="<?= (int) $em['id'] ?>">
                    <button type="submit" name="action" value="toggle" class="btn btn-sm btn-outline-secondary py-0 px-2"><?= empty($em['disabled']) ? 'Disable' : 'Enable' ?></button>
                    <button type="submit" name="action" value="delete" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="return confirm('Delete template <?= e($em['name']) ?>?')">&times;</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($items)): ?><tr><td colspan="4" class="text-center text-secondary py-4 small">No templates yet. Click Sync Missing Defaults above.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<script>
(function () {
  let cat = 'all';
  const search = document.getElementById('bb-tpl-search');
  function filter() {
    const q = (search?.value || '').toLowerCase().trim();
    document.querySelectorAll('.bb-tpl-row').forEach(r => {
      const okCat = (cat === 'all' || r.dataset.cat === cat);
      const okQ   = (q === '' || (r.dataset.q || '').includes(q));
      r.style.display = (okCat && okQ) ? '' : 'none';
    });
  }
  search?.addEventListener('input', filter);
  document.querySelectorAll('.bb-tpl-cat').forEach(b => {
    b.addEventListener('click', function () {
      cat = this.dataset.cat || 'all';
      document.querySelectorAll('.bb-tpl-cat').forEach(x => {
        x.classList.toggle('btn-primary', x === this);
        x.classList.toggle('btn-outline-secondary', x !== this);
      });
      filter();
    });
  });
})();
</script>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
