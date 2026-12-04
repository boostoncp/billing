<?php
ob_start();
$mode = $mode ?? 'list';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">Support Ticket Departments</h1>
    <div class="small text-secondary">Configure ticket routing departments, email piping/POP3 importing, and department custom fields.</div>
  </div>
  <div class="d-flex gap-2">
    <?php if ($mode === 'list'): ?>
      <a href="<?= e(admin_url('setup/departments?action=new')) ?>" class="btn btn-primary btn-sm">+ Add New Department</a>
      <a href="<?= e(admin_url('setup/spam-control')) ?>" class="btn btn-outline-secondary btn-sm">Spam Control</a>
    <?php else: ?>
      <a href="<?= e(admin_url('setup/departments')) ?>" class="btn btn-outline-secondary btn-sm">&larr; Back to Departments</a>
    <?php endif; ?>
    <a href="<?= e(admin_url('setup')) ?>" class="btn btn-outline-secondary btn-sm">System Settings</a>
  </div>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>

<?php if ($mode === 'form'):
  $ed = $editing ?? null;
  $tab = $tab ?? 'details';
  $assigned = json_decode((string) ($ed['assigned_admins'] ?? '[]'), true) ?: [];
  $mc = json_decode((string) ($ed['mail_config'] ?? '{}'), true) ?: [];
  $cfs = json_decode((string) ($ed['custom_fields'] ?? '[]'), true) ?: [];
  $prov = (string) ($mc['provider'] ?? 'POP3/IMAP');
?>
  <ul class="nav nav-tabs mb-3">
    <li class="nav-item"><a class="nav-link <?= $tab !== 'fields' ? 'active fw-medium' : '' ?>" href="<?= e($ed ? admin_url('setup/departments?action=edit&id=' . (int) $ed['id']) : '#') ?>">Details</a></li>
    <?php if ($ed): ?>
      <li class="nav-item"><a class="nav-link <?= $tab === 'fields' ? 'active fw-medium' : '' ?>" href="<?= e(admin_url('setup/departments?action=edit&id=' . (int) $ed['id'] . '&tab=fields')) ?>">Custom Fields (<?= count($cfs) ?>)</a></li>
    <?php endif; ?>
  </ul>

  <?php if ($tab === 'fields' && $ed): ?>
    <div class="card mb-3">
      <div class="card-header"><h3 class="card-title">Existing Department Custom Fields</h3></div>
      <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
          <thead><tr><th>Field Name</th><th>Type</th><th>Order</th><th>Flags</th><th class="text-end">Action</th></tr></thead>
          <tbody>
            <?php foreach ($cfs as $idx => $cf): ?>
              <tr>
                <td class="fw-medium"><?= e($cf['name']) ?><div class="small text-secondary"><?= e($cf['description'] ?? '') ?></div></td>
                <td><?= e($cf['type']) ?></td>
                <td><?= (int) ($cf['order'] ?? 0) ?></td>
                <td class="small">
                  <?php if (!empty($cf['required'])): ?><span class="badge bg-danger-subtle text-danger">Required</span><?php endif; ?>
                  <?php if (!empty($cf['admin_only'])): ?><span class="badge bg-secondary-subtle text-secondary">Admin Only</span><?php endif; ?>
                </td>
                <td class="text-end">
                  <form method="post" action="<?= e(admin_url('setup/departments')) ?>" class="d-inline">
                    <?= \App\Core\Csrf::field() ?>
                    <input type="hidden" name="action" value="del_field">
                    <input type="hidden" name="id" value="<?= (int) $ed['id'] ?>">
                    <input type="hidden" name="field_idx" value="<?= (int) $idx ?>">
                    <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2">Delete</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($cfs)): ?><tr><td colspan="5" class="text-center text-secondary py-3">No custom fields added to this department yet.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="card">
      <div class="card-header"><h3 class="card-title">Add New Custom Field</h3></div>
      <div class="card-body">
        <form method="post" action="<?= e(admin_url('setup/departments')) ?>">
          <?= \App\Core\Csrf::field() ?>
          <input type="hidden" name="action" value="add_field">
          <input type="hidden" name="id" value="<?= (int) $ed['id'] ?>">
          <div class="row g-3">
            <div class="col-md-8"><label class="form-label small fw-medium">Field Name *</label><input type="text" name="field_name" class="form-control form-control-sm" required></div>
            <div class="col-md-4"><label class="form-label small fw-medium">Display Order</label><input type="number" name="field_order" class="form-control form-control-sm" value="0"></div>
            <div class="col-md-4">
              <label class="form-label small fw-medium">Field Type</label>
              <select name="field_type" class="form-select form-select-sm">
                <?php foreach (['Text Box', 'Link/URL', 'Password', 'Dropdown', 'Tick Box', 'Text Area'] as $ft): ?>
                  <option value="<?= e($ft) ?>"><?= e($ft) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-8"><label class="form-label small fw-medium">Description</label><input type="text" name="field_desc" class="form-control form-control-sm" placeholder="The explanation to show users"></div>
            <div class="col-md-6"><label class="form-label small fw-medium">Validation</label><input type="text" name="field_validation" class="form-control form-control-sm" placeholder="Regular Expression Validation String"></div>
            <div class="col-md-6"><label class="form-label small fw-medium">Select Options</label><input type="text" name="field_options" class="form-control form-control-sm" placeholder="For Dropdowns Only - Comma Separated List"></div>
            <div class="col-12 d-flex gap-4 small">
              <label class="form-check"><input type="checkbox" name="field_admin_only" value="1" class="form-check-input"> Admin Only</label>
              <label class="form-check"><input type="checkbox" name="field_required" value="1" class="form-check-input"> Required Field</label>
            </div>
          </div>
          <div class="mt-3"><button type="submit" class="btn btn-primary btn-sm">Save Changes</button></div>
        </form>
      </div>
    </div>
  <?php else: ?>
    <form method="post" action="<?= e(admin_url('setup/departments')) ?>" id="bb-dept-form">
      <?= \App\Core\Csrf::field() ?>
      <?php if ($ed): ?><input type="hidden" name="id" value="<?= (int) $ed['id'] ?>"><?php endif; ?>
      <div class="card mb-3">
        <div class="card-header"><h3 class="card-title"><?= $ed ? 'Edit Department' : 'Add Department' ?></h3></div>
        <div class="card-body row g-3">
          <div class="col-md-6"><label class="form-label small fw-medium">Department Name *</label><input type="text" name="name" class="form-control form-control-sm" value="<?= e($ed['name'] ?? '') ?>" required></div>
          <div class="col-md-6"><label class="form-label small fw-medium">Email Address</label><input type="email" name="email" class="form-control form-control-sm" value="<?= e($ed['email'] ?? '') ?>"></div>
          <div class="col-12"><label class="form-label small fw-medium">Description</label><input type="text" name="description" class="form-control form-control-sm" value="<?= e($ed['description'] ?? '') ?>"></div>
          <div class="col-md-4"><label class="form-label small fw-medium">Assigned Admin Users</label></div>
          <div class="col-md-8 small d-flex flex-wrap gap-3">
            <?php foreach (($admins ?? []) as $adm): ?>
              <label class="form-check"><input type="checkbox" name="assigned_admins[]" value="<?= (int) $adm['id'] ?>" class="form-check-input" <?= in_array((int) $adm['id'], array_map('intval', $assigned), true) ? 'checked' : '' ?>> <?= e($adm['username']) ?> (<?= e(trim($adm['first_name'] . ' ' . $adm['last_name'])) ?>)</label>
            <?php endforeach; ?>
          </div>
          <div class="col-12 small d-flex flex-column gap-1">
            <label class="form-check"><input type="checkbox" name="clients_only" value="1" class="form-check-input" <?= !empty($ed['clients_only']) ? 'checked' : '' ?>> <strong>Clients Only:</strong> Only allow ticket creation or replies from registered clients</label>
            <label class="form-check"><input type="checkbox" name="pipe_replies_only" value="1" class="form-check-input" <?= !empty($ed['pipe_replies_only']) ? 'checked' : '' ?>> <strong>Pipe Replies Only:</strong> Require all tickets to be opened from the client area</label>
            <label class="form-check"><input type="checkbox" name="no_autoresponder" value="1" class="form-check-input" <?= !empty($ed['no_autoresponder']) ? 'checked' : '' ?>> <strong>No Autoresponder:</strong> Do not send the autoresponder message for new tickets</label>
            <label class="form-check"><input type="checkbox" name="feedback_request" value="1" class="form-check-input" <?= !empty($ed['feedback_request']) ? 'checked' : '' ?>> <strong>Feedback Request:</strong> Send ticket feedback rating/review request on close</label>
            <label class="form-check"><input type="checkbox" name="hidden" value="1" class="form-check-input" <?= !empty($ed['hidden']) ? 'checked' : '' ?>> <strong>Hidden?:</strong> Hide from clients</label>
          </div>
        </div>
      </div>

      <div class="card mb-3">
        <div class="card-header"><h3 class="card-title">Mail Importing Configuration <span class="small fw-normal text-secondary">(POP3/IMAP / Google / Microsoft)</span></h3></div>
        <div class="card-body row g-3">
          <div class="col-md-4"><label class="form-label small fw-medium">Mail Provider</label></div>
          <div class="col-md-8">
            <div class="btn-group btn-group-sm" role="group">
              <?php foreach (['POP3/IMAP', 'Google', 'Microsoft'] as $mp): ?>
                <input type="radio" class="btn-check" name="mail_provider" id="mp_<?= e(preg_replace('/\W/', '', $mp)) ?>" value="<?= e($mp) ?>" <?= $prov === $mp ? 'checked' : '' ?>>
                <label class="btn btn-outline-primary" for="mp_<?= e(preg_replace('/\W/', '', $mp)) ?>"><?= e($mp) ?></label>
              <?php endforeach; ?>
            </div>
          </div>
          <div class="col-md-6"><label class="form-label small fw-medium">Hostname</label><input type="text" name="mail_host" id="bb-mail-host" class="form-control form-control-sm" value="<?= e($mc['host'] ?? '') ?>" placeholder="mail.example.com"></div>
          <div class="col-md-6"><label class="form-label small fw-medium">Mail Server Port</label><input type="number" name="mail_port" id="bb-mail-port" class="form-control form-control-sm" value="<?= (int) ($mc['port'] ?? 110) ?>"></div>
          <div class="col-md-6"><label class="form-label small fw-medium">Email Address</label><input type="text" name="mail_email" class="form-control form-control-sm" value="<?= e($mc['email'] ?? '') ?>"></div>
          <div class="col-md-6"><label class="form-label small fw-medium">Email Pass</label><input type="password" name="mail_pass" class="form-control form-control-sm" value="<?= e($mc['pass'] ?? '') ?>"></div>
          <div class="col-12 d-flex align-items-center gap-2">
            <button type="button" id="bb-test-dept-mail" class="btn btn-outline-secondary btn-sm">Test Configuration</button>
            <span id="bb-test-mail-msg" class="small"></span>
          </div>
        </div>
      </div>

      <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary btn-sm">Save Changes</button>
        <a href="<?= e(admin_url('setup/departments')) ?>" class="btn btn-outline-secondary btn-sm">Cancel</a>
      </div>
    </form>

    <script>
    document.getElementById('bb-test-dept-mail')?.addEventListener('click', function () {
      const msg = document.getElementById('bb-test-mail-msg');
      msg.className = 'small text-secondary';
      msg.textContent = 'Testing connection...';
      const fd = new FormData(document.getElementById('bb-dept-form'));
      fd.set('action', 'test_mail');
      fetch('<?= e(admin_url('setup/departments')) ?>', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(d => {
          msg.className = 'small ' + (d.ok ? 'text-success' : 'text-danger');
          msg.textContent = d.message || 'Done';
        })
        .catch(() => { msg.className = 'small text-danger'; msg.textContent = 'Request failed.'; });
    });
    </script>
  <?php endif; ?>
<?php else: ?>
  <div class="card mb-3 bg-body-tertiary">
    <div class="card-body py-2 small">
      <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
        <span class="fw-semibold" style="min-width:250px;">Ticket Importing using Email Forwarders:</span>
        <code class="px-2 py-1 rounded border bg-body">| php -q <?= e(base_path('public/index.php')) ?> --pipe</code>
      </div>
      <div class="text-center fw-bold text-secondary my-1" style="font-size:11px;">OR</div>
      <div class="d-flex flex-wrap align-items-center gap-2">
        <span class="fw-semibold" style="min-width:250px;">Ticket Importing using Mail (POP3/IMAP):</span>
        <code class="px-2 py-1 rounded border bg-body">*/5 * * * * curl -fsS "<?= e(app_url('cron?key=' . \App\Core\Settings::get('cron_secret_key', ''))) ?>" >/dev/null 2>&1</code>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead><tr><th>Department Name</th><th>Description</th><th>Email Address</th><th>Hidden</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
          <?php foreach (($items ?? []) as $d): ?>
            <tr>
              <td class="fw-semibold"><a href="<?= e(admin_url('setup/departments?action=edit&id=' . (int) $d['id'])) ?>" class="text-decoration-none"><?= e($d['name']) ?></a></td>
              <td class="small text-secondary"><?= e($d['description'] ?: '-') ?></td>
              <td><?= e($d['email'] ?: '-') ?></td>
              <td><?= !empty($d['hidden']) ? '<span class="badge bg-secondary-subtle text-secondary">Yes</span>' : 'No' ?></td>
              <td class="text-end text-nowrap">
                <a href="<?= e(admin_url('setup/departments?action=edit&id=' . (int) $d['id'])) ?>" class="btn btn-outline-primary btn-sm py-0 px-2">Edit</a>
                <form method="post" action="<?= e(admin_url('setup/departments')) ?>" class="d-inline" onsubmit="return confirm('Delete department <?= e($d['name']) ?>?')">
                  <?= \App\Core\Csrf::field() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                  <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2">&times;</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (empty($items)): ?><tr><td colspan="5" class="text-center text-secondary py-4">No support departments configured yet.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
