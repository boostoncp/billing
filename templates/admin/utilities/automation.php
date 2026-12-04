<?php
ob_start();
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h1 class="h5 fw-semibold mb-0">Automation Status</h1>
  <form method="post" action="<?= e(admin_url('utilities/automation/run')) ?>" class="m-0">
    <?= \App\Core\Csrf::field() ?>
    <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-play-fill me-1"></i> Run Cron Now</button>
  </form>
</div>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>

<div class="row g-3 mb-4">
  <div class="col-md-6">
    <div class="card h-100">
      <div class="card-header"><h3 class="card-title">Cron Invocation</h3></div>
      <div class="card-body small">
        <div class="mb-2"><strong>Last Run:</strong> <?= e($cronLastRun ?: 'Never') ?></div>
        <div class="mb-2"><strong>Last Summary:</strong>
          <?= (int) ($summary['invoices_generated'] ?? 0) ?> invoices,
          <?= (int) ($summary['invoices_overdue'] ?? 0) ?> overdue,
          <?= (int) ($summary['services_suspended'] ?? 0) ?> suspended
        </div>
        <div class="mt-3">
          <label class="form-label fw-medium">Crontab Command (Every 5 Minutes)</label>
          <input type="text" class="form-control form-control-sm" readonly value="*/5 * * * * php <?= e($cronPath) ?> >/dev/null 2>&1">
        </div>
      </div>
    </div>
  </div>
  <div class="col-md-6">
    <div class="card h-100">
      <div class="card-header"><h3 class="card-title">Automation Settings</h3></div>
      <div class="card-body">
        <form method="post" action="<?= e(admin_url('utilities/automation/settings')) ?>">
          <?= \App\Core\Csrf::field() ?>
          <div class="row g-2 mb-3">
            <div class="col-6"><label class="form-label">Invoice Generation Days</label><input type="number" name="cron_invoice_days" class="form-control form-control-sm" value="<?= e($settings['cron_invoice_days'] ?? '7') ?>"></div>
            <div class="col-6"><label class="form-label">Auto-Suspend Grace Days</label><input type="number" name="cron_suspend_days" class="form-control form-control-sm" value="<?= e($settings['cron_suspend_days'] ?? '5') ?>"></div>
          </div>
          <label class="form-check mb-3">
            <input class="form-check-input" type="checkbox" name="cron_auto_suspend" value="1" <?= ($settings['cron_auto_suspend'] ?? '1') === '1' ? 'checked' : '' ?>>
            <span class="form-check-label small">Enable Automatic Service Suspension (BoostonCP / Modules)</span>
          </label>
          <button type="submit" class="btn btn-primary btn-sm">Save Settings</button>
        </form>
      </div>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
