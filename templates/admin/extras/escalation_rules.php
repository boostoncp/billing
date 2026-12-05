<?php
ob_start();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">Support Ticket Escalation Rules</h1>
    <div class="small text-secondary">Automatically escalate unanswered tickets by priority, department, or status during cron runs.</div>
  </div>
  <a href="<?= e(admin_url('setup')) ?>" class="btn btn-outline-secondary btn-sm">&larr; System Settings</a>
</div>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>

<div class="row g-3">
  <div class="col-md-5">
    <div class="card">
      <div class="card-header"><h3 class="card-title">Add Escalation Rule</h3></div>
      <div class="card-body">
        <form method="post" action="<?= e(admin_url('setup/escalation-rules')) ?>">
          <?= \App\Core\Csrf::field() ?>
          <div class="mb-2"><label class="form-label small fw-medium">Rule Name *</label><input type="text" name="name" class="form-control form-control-sm" required placeholder="2h High Priority Escalation"></div>
          <div class="row g-2">
            <div class="col-6">
              <label class="form-label small fw-medium">Match Department</label>
              <select name="department_id" class="form-select form-select-sm">
                <option value="0">Any Department</option>
                <?php foreach (($depts ?? []) as $d): ?><option value="<?= (int) $d['id'] ?>"><?= e($d['name']) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="col-6">
              <label class="form-label small fw-medium">Time Elapsed (mins)</label>
              <input type="number" min="5" name="elapsed_minutes" class="form-control form-control-sm" value="120">
            </div>
            <div class="col-6">
              <label class="form-label small fw-medium">Match Status</label>
              <select name="match_status" class="form-select form-select-sm">
                <option value="">Any Open Status</option>
                <option value="Open">Open</option>
                <option value="Customer-Reply">Customer-Reply</option>
              </select>
            </div>
            <div class="col-6">
              <label class="form-label small fw-medium">Match Priority</label>
              <select name="match_priority" class="form-select form-select-sm">
                <option value="">Any Priority</option>
                <option value="Low">Low</option>
                <option value="Medium">Medium</option>
                <option value="High">High</option>
              </select>
            </div>
            <div class="col-6">
              <label class="form-label small fw-medium">New Priority</label>
              <select name="new_priority" class="form-select form-select-sm">
                <option value="">No Change</option>
                <option value="Medium">Medium</option>
                <option value="High">High</option>
              </select>
            </div>
            <div class="col-6">
              <label class="form-label small fw-medium">Move Department</label>
              <select name="new_department_id" class="form-select form-select-sm">
                <option value="0">No Change</option>
                <?php foreach (($depts ?? []) as $d): ?><option value="<?= (int) $d['id'] ?>"><?= e($d['name']) ?></option><?php endforeach; ?>
              </select>
            </div>
          </div>
          <label class="form-check small mt-2"><input type="checkbox" name="notify_admins" value="1" class="form-check-input" checked> Notify Admins on Escalation</label>
          <button type="submit" class="btn btn-primary btn-sm mt-3">Save Rule</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-md-7">
    <div class="card">
      <div class="card-header"><h3 class="card-title">Active Escalation Rules</h3></div>
      <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
          <thead><tr><th>Rule</th><th>Elapsed</th><th>Action</th><th class="text-end">Delete</th></tr></thead>
          <tbody>
            <?php foreach (($items ?? []) as $it): ?>
              <tr>
                <td class="fw-medium"><?= e($it['name']) ?></td>
                <td><?= (int) $it['elapsed_minutes'] ?> mins</td>
                <td class="small"><?= e($it['new_priority'] ? 'Priority -> ' . $it['new_priority'] : 'Notify Admins') ?></td>
                <td class="text-end">
                  <form method="post" action="<?= e(admin_url('setup/escalation-rules')) ?>" class="d-inline">
                    <?= \App\Core\Csrf::field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int) $it['id'] ?>">
                    <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2">&times;</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($items)): ?><tr><td colspan="4" class="text-center text-secondary py-4">No escalation rules configured yet.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
