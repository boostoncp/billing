<?php
ob_start();
$mode = $mode ?? 'list';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">Configurable Option Groups</h1>
    <div class="small text-secondary">Create option groups, assign them to products, and configure 6-cycle sub-option pricing.</div>
  </div>
  <div class="d-flex gap-2">
    <?php if ($mode === 'list'): ?>
      <a href="<?= e(admin_url('setup/configurable-options?action=newgroup')) ?>" class="btn btn-sm btn-primary">+ Create a New Group</a>
      <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#bb-cog-dup">+ Duplicate a Group</button>
    <?php else: ?>
      <a href="<?= e(admin_url('setup/configurable-options')) ?>" class="btn btn-sm btn-outline-secondary">&larr; Back to Groups List</a>
    <?php endif; ?>
    <a href="<?= e(admin_url('setup')) ?>" class="btn btn-sm btn-outline-secondary">System Settings</a>
  </div>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<?php if ($mode === 'manageoptions' && !empty($group)):
  $gid = (int) $group['id'];
  $oid = (int) ($option['id'] ?? 0);
  $oType = (string) ($option['option_type'] ?? 'dropdown');
?>
  <div class="card">
    <div class="card-header py-2 d-flex justify-content-between align-items-center">
      <h3 class="card-title mb-0"><?= $oid > 0 ? 'Edit Configurable Option: ' . e($option['option_name']) : 'Add New Configurable Option' ?> (Group: <?= e($group['name']) ?>)</h3>
      <a href="<?= e(admin_url("setup/configurable-options?action=managegroup&id={$gid}")) ?>" class="btn btn-sm btn-outline-secondary">&larr; Back to Group</a>
    </div>
    <div class="card-body">
      <form method="post" action="<?= e(admin_url('setup/configurable-options')) ?>">
        <?= \App\Core\Csrf::field() ?>
        <input type="hidden" name="act" value="save_option">
        <input type="hidden" name="group_id" value="<?= $gid ?>">
        <input type="hidden" name="option_id" value="<?= $oid ?>">

        <div class="row g-3 mb-3">
          <div class="col-md-5">
            <label class="form-label small fw-medium">Option Name * <span class="text-secondary fw-normal">(Supports <code>api|Display</code>)</span></label>
            <input type="text" name="option_name" class="form-control form-control-sm" value="<?= e($option['option_name'] ?? '') ?>" placeholder="e.g. OS|Operating System, ram|Extra RAM (GB)" required>
          </div>
          <div class="col-md-3">
            <label class="form-label small fw-medium">Option Type</label>
            <select name="option_type" class="form-select form-select-sm" id="bb-opt-type-sel">
              <option value="dropdown" <?= $oType === 'dropdown' ? 'selected' : '' ?>>Dropdown</option>
              <option value="radio" <?= $oType === 'radio' ? 'selected' : '' ?>>Radio</option>
              <option value="yesno" <?= $oType === 'yesno' ? 'selected' : '' ?>>Yes / No</option>
              <option value="quantity" <?= $oType === 'quantity' ? 'selected' : '' ?>>Quantity</option>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label small fw-medium">Qty Min</label>
            <input type="number" min="0" name="qty_minimum" class="form-control form-control-sm" value="<?= (int) ($option['qty_minimum'] ?? 0) ?>">
          </div>
          <div class="col-md-2">
            <label class="form-label small fw-medium">Qty Max <span class="text-secondary fw-normal">(0=No limit)</span></label>
            <input type="number" min="0" name="qty_maximum" class="form-control form-control-sm" value="<?= (int) ($option['qty_maximum'] ?? 0) ?>">
          </div>
        </div>

        <div class="table-responsive">
          <table class="table table-sm align-middle mb-0 small">
            <thead>
              <tr>
                <th style="min-width:170px;">Option Value</th>
                <th>One Time / Monthly</th>
                <th>Quarterly</th>
                <th>Semi-Annual</th>
                <th>Annual</th>
                <th>Biennial</th>
                <th>Triennial</th>
                <th style="width:75px;">Order</th>
                <th style="width:55px;">Hide</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach (($subs ?? []) as $sIdx => $s): ?>
                <tr>
                  <td><input type="text" name="sub_name[<?= $sIdx ?>]" class="form-control form-control-sm" value="<?= e($s['name'] ?? '') ?>"></td>
                  <td><input type="number" step="0.01" name="sub_monthly[<?= $sIdx ?>]" class="form-control form-control-sm" value="<?= e((string) ($s['monthly'] ?? 0)) ?>"></td>
                  <td><input type="number" step="0.01" name="sub_quarterly[<?= $sIdx ?>]" class="form-control form-control-sm" value="<?= e((string) ($s['quarterly'] ?? 0)) ?>"></td>
                  <td><input type="number" step="0.01" name="sub_semiannually[<?= $sIdx ?>]" class="form-control form-control-sm" value="<?= e((string) ($s['semiannually'] ?? 0)) ?>"></td>
                  <td><input type="number" step="0.01" name="sub_annually[<?= $sIdx ?>]" class="form-control form-control-sm" value="<?= e((string) ($s['annually'] ?? 0)) ?>"></td>
                  <td><input type="number" step="0.01" name="sub_biennially[<?= $sIdx ?>]" class="form-control form-control-sm" value="<?= e((string) ($s['biennially'] ?? 0)) ?>"></td>
                  <td><input type="number" step="0.01" name="sub_triennially[<?= $sIdx ?>]" class="form-control form-control-sm" value="<?= e((string) ($s['triennially'] ?? 0)) ?>"></td>
                  <td><input type="number" name="sub_order[<?= $sIdx ?>]" class="form-control form-control-sm" value="<?= (int) ($s['sort_order'] ?? 0) ?>"></td>
                  <td class="text-center"><input type="checkbox" name="sub_hidden[<?= $sIdx ?>]" value="1" class="form-check-input" <?= !empty($s['hidden']) ? 'checked' : '' ?>></td>
                </tr>
              <?php endforeach; ?>
              <tr class="table-active">
                <td><input type="text" name="new_sub_name" class="form-control form-control-sm" placeholder="Add Option value..."></td>
                <td><input type="number" step="0.01" name="new_sub_monthly" class="form-control form-control-sm" value="0.00"></td>
                <td><input type="number" step="0.01" name="new_sub_quarterly" class="form-control form-control-sm" value="0.00"></td>
                <td><input type="number" step="0.01" name="new_sub_semiannually" class="form-control form-control-sm" value="0.00"></td>
                <td><input type="number" step="0.01" name="new_sub_annually" class="form-control form-control-sm" value="0.00"></td>
                <td><input type="number" step="0.01" name="new_sub_biennially" class="form-control form-control-sm" value="0.00"></td>
                <td><input type="number" step="0.01" name="new_sub_triennially" class="form-control form-control-sm" value="0.00"></td>
                <td><input type="number" name="new_sub_order" class="form-control form-control-sm" value="0"></td>
                <td class="text-center"><input type="checkbox" name="new_sub_hidden" value="1" class="form-check-input"></td>
              </tr>
            </tbody>
          </table>
        </div>
        <div class="d-flex justify-content-end gap-2 mt-3">
          <a href="<?= e(admin_url("setup/configurable-options?action=managegroup&id={$gid}")) ?>" class="btn btn-sm btn-outline-secondary">Back to Group</a>
          <button type="submit" class="btn btn-primary btn-sm px-4">Save Changes</button>
        </div>
      </form>
    </div>
  </div>

<?php elseif ($mode === 'managegroup'):
  $gid = (int) ($group['id'] ?? 0);
  $assigned = $group ? (array) (json_decode((string) ($group['assigned_products'] ?? '[]'), true) ?: []) : [];
?>
  <form method="post" action="<?= e(admin_url('setup/configurable-options')) ?>">
    <?= \App\Core\Csrf::field() ?>
    <input type="hidden" name="act" value="save_group">
    <input type="hidden" name="group_id" value="<?= $gid ?>">

    <div class="card mb-3">
      <div class="card-header py-2"><h3 class="card-title mb-0"><?= $gid > 0 ? 'Manage Group: ' . e($group['name']) : 'Create a New Group' ?></h3></div>
      <div class="card-body small">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Group Name *</label>
            <input type="text" name="name" class="form-control form-control-sm" value="<?= e($group['name'] ?? '') ?>" placeholder="e.g. KVM VPS Options" required>
          </div>
          <div class="col-md-6">
            <label class="form-label">Description</label>
            <input type="text" name="description" class="form-control form-control-sm" value="<?= e($group['description'] ?? '') ?>">
          </div>
          <div class="col-12">
            <label class="form-label">Assigned Products (Hold Ctrl/Cmd to select multiple)</label>
            <select name="assigned_products[]" multiple class="form-select form-select-sm" style="height:180px;">
              <?php foreach (($allProducts ?? []) as $ap): ?>
                <option value="<?= (int) $ap['id'] ?>" <?= in_array((int) $ap['id'], array_map('intval', $assigned), true) ? 'selected' : '' ?>>
                  <?= e(($ap['group_name'] ?? 'Product') . ' - ' . $ap['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
      </div>
    </div>

    <?php if ($gid > 0): ?>
      <div class="card mb-3">
        <div class="card-header py-2 d-flex justify-content-between align-items-center">
          <h3 class="card-title mb-0">Configurable Options (<?= count($options ?? []) ?>)</h3>
          <a href="<?= e(admin_url("setup/configurable-options?action=manageoptions&gid={$gid}")) ?>" class="btn btn-sm btn-outline-primary">+ Add New Configurable Option</a>
        </div>
        <div class="table-responsive">
          <table class="table table-sm align-middle mb-0 small">
            <thead><tr><th>Option</th><th>Type</th><th style="width:120px;">Sort Order</th><th style="width:80px;" class="text-center">Hidden</th><th class="text-end" style="width:130px;">Actions</th></tr></thead>
            <tbody>
              <?php foreach (($options ?? []) as $op): $oid = (int) $op['id']; ?>
                <tr>
                  <td class="fw-medium"><?= e($op['option_name']) ?></td>
                  <td><code><?= e($op['option_type']) ?></code></td>
                  <td><input type="number" name="opt_sort[<?= $oid ?>]" class="form-control form-control-sm" value="<?= (int) ($op['sort_order'] ?? 0) ?>"></td>
                  <td class="text-center"><input type="checkbox" name="opt_hidden[<?= $oid ?>]" value="1" class="form-check-input" <?= !empty($op['hidden']) ? 'checked' : '' ?>></td>
                  <td class="text-end text-nowrap">
                    <a href="<?= e(admin_url("setup/configurable-options?action=manageoptions&gid={$gid}&oid={$oid}")) ?>" class="btn btn-sm btn-outline-primary py-0 px-2">Edit</a>
                    <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 bb-del-opt" data-oid="<?= $oid ?>">&times;</button>
                  </td>
                </tr>
              <?php endforeach; ?>
              <?php if (empty($options)): ?><tr><td colspan="5" class="text-center text-secondary py-3">No configurable options in this group yet.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    <?php endif; ?>

    <div class="d-flex justify-content-between">
      <a href="<?= e(admin_url('setup/configurable-options')) ?>" class="btn btn-sm btn-outline-secondary">Back to Groups List</a>
      <button type="submit" class="btn btn-primary btn-sm px-4">Save Changes</button>
    </div>
  </form>

  <?php if ($gid > 0): ?>
    <form method="post" action="<?= e(admin_url('setup/configurable-options')) ?>" id="bb-del-opt-form" class="d-none">
      <?= \App\Core\Csrf::field() ?>
      <input type="hidden" name="act" value="delete_option">
      <input type="hidden" name="group_id" value="<?= $gid ?>">
      <input type="hidden" name="option_id" id="bb-del-oid" value="">
    </form>
    <script>
    document.querySelectorAll('.bb-del-opt').forEach(b => {
      b.addEventListener('click', function () {
        if (!confirm('Delete this configurable option?')) return;
        document.getElementById('bb-del-oid').value = this.dataset.oid || '';
        document.getElementById('bb-del-opt-form').submit();
      });
    });
    </script>
  <?php endif; ?>

<?php else: ?>
  <div class="collapse mb-3" id="bb-cog-dup">
    <div class="card">
      <div class="card-header py-2"><h3 class="card-title mb-0">Duplicate a Configurable Option Group</h3></div>
      <div class="card-body">
        <form method="post" action="<?= e(admin_url('setup/configurable-options')) ?>" class="row g-2 align-items-end">
          <?= \App\Core\Csrf::field() ?>
          <input type="hidden" name="act" value="duplicate_group">
          <div class="col-md-5">
            <label class="form-label small">Existing Group</label>
            <select name="source_group_id" class="form-select form-select-sm" required>
              <?php foreach (($groups ?? []) as $g): ?>
                <option value="<?= (int) $g['id'] ?>"><?= e($g['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-5"><label class="form-label small">New Group Name</label><input type="text" name="new_name" class="form-control form-control-sm" placeholder="Leave blank for (Copy)"></div>
          <div class="col-md-2"><button type="submit" class="btn btn-primary btn-sm w-100">Duplicate</button></div>
        </form>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="table-responsive">
      <table class="table table-sm table-hover align-middle mb-0">
        <thead><tr><th>Group Name</th><th>Description</th><th>Assigned Products</th><th class="text-end" style="width:140px;">Actions</th></tr></thead>
        <tbody>
          <?php foreach (($groups ?? []) as $g): $ap = json_decode((string) ($g['assigned_products'] ?? '[]'), true) ?: []; ?>
            <tr>
              <td class="fw-medium"><a href="<?= e(admin_url('setup/configurable-options?action=managegroup&id=' . (int) $g['id'])) ?>" class="text-decoration-none"><?= e($g['name']) ?></a></td>
              <td class="small text-secondary"><?= e($g['description']) ?></td>
              <td class="small"><?= count($ap) ?> product(s)</td>
              <td class="text-end text-nowrap">
                <a href="<?= e(admin_url('setup/configurable-options?action=managegroup&id=' . (int) $g['id'])) ?>" class="btn btn-sm btn-outline-primary py-0 px-2" title="Manage Group"><i class="bi bi-pencil-square"></i></a>
                <form method="post" action="<?= e(admin_url('setup/configurable-options')) ?>" class="d-inline m-0">
                  <?= \App\Core\Csrf::field() ?>
                  <input type="hidden" name="act" value="delete_group">
                  <input type="hidden" name="group_id" value="<?= (int) $g['id'] ?>">
                  <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="return confirm('Delete group <?= e($g['name']) ?>?')" title="Delete"><i class="bi bi-trash"></i></button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (empty($groups)): ?><tr><td colspan="4" class="text-center text-secondary py-4 small">No configurable option groups yet. Click + Create a New Group above.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
