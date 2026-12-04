<?php
ob_start();
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">Automation Status &amp; Cron</h1>
    <div class="small text-secondary">Configure automated invoicing, overdue reminders, suspension/termination, domain sync, and ticket closing.</div>
  </div>
  <form method="post" action="<?= e(admin_url('utilities/automation/run')) ?>" class="m-0">
    <?= \App\Core\Csrf::field() ?>
    <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-play-fill me-1"></i> Run Cron Now</button>
  </form>
</div>
<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<div class="row g-3 mb-4">
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header"><h3 class="card-title mb-0">Cron Invocation &amp; Last Run Summary</h3></div>
      <div class="card-body small">
        <div class="mb-2"><strong>Last Run:</strong> <span class="badge text-bg-light border"><?= e($cronLastRun ?: 'Never') ?></span></div>
        <div class="row g-2 my-2">
          <div class="col-4"><div class="border rounded p-2 text-center"><div class="fw-semibold fs-6"><?= (int) ($summary['invoices_generated'] ?? 0) ?></div><div class="text-secondary" style="font-size:11px;">Invoices (<?= (int) ($summary['domains_invoiced'] ?? 0) ?> dom)</div></div></div>
          <div class="col-4"><div class="border rounded p-2 text-center"><div class="fw-semibold fs-6"><?= (int) ($summary['invoices_overdue'] ?? 0) ?></div><div class="text-secondary" style="font-size:11px;">Marked Overdue</div></div></div>
          <div class="col-4"><div class="border rounded p-2 text-center"><div class="fw-semibold fs-6"><?= (int) ($summary['late_fees_applied'] ?? 0) ?></div><div class="text-secondary" style="font-size:11px;">Late Fees</div></div></div>
          <div class="col-4"><div class="border rounded p-2 text-center"><div class="fw-semibold fs-6"><?= (int) ($summary['services_suspended'] ?? 0) ?></div><div class="text-secondary" style="font-size:11px;">Suspended</div></div></div>
          <div class="col-4"><div class="border rounded p-2 text-center"><div class="fw-semibold fs-6"><?= (int) ($summary['services_terminated'] ?? 0) ?></div><div class="text-secondary" style="font-size:11px;">Terminated</div></div></div>
          <div class="col-4"><div class="border rounded p-2 text-center"><div class="fw-semibold fs-6"><?= (int) ($summary['domains_synced'] ?? 0) ?></div><div class="text-secondary" style="font-size:11px;">Domains Synced</div></div></div>
          <div class="col-4"><div class="border rounded p-2 text-center"><div class="fw-semibold fs-6"><?= (int) ($summary['tickets_closed'] ?? 0) ?></div><div class="text-secondary" style="font-size:11px;">Tickets Closed</div></div></div>
          <div class="col-4"><div class="border rounded p-2 text-center"><div class="fw-semibold fs-6"><?= (int) ($summary['credits_applied'] ?? 0) ?></div><div class="text-secondary" style="font-size:11px;">Wallet Credits</div></div></div>
          <div class="col-4"><div class="border rounded p-2 text-center"><div class="fw-semibold fs-6"><?= (int) ($summary['emails_sent'] ?? 0) ?></div><div class="text-secondary" style="font-size:11px;">Emails Sent</div></div></div>
        </div>

        <div class="mt-3">
          <label class="form-label fw-medium mb-1">CLI Crontab Command (Use full PHP binary e.g. <code>/usr/bin/php</code> or <code>/usr/bin/php8.2</code>)</label>
          <input type="text" class="form-control form-control-sm font-monospace" readonly value="*/5 * * * * /usr/bin/php <?= e($cronPath) ?> >/dev/null 2>&1">
        </div>

        <div class="mt-3">
          <div class="d-flex justify-content-between align-items-center mb-1">
            <label class="form-label fw-medium mb-0">Panel / Web Cron Command (Works even if <code>php</code> is not in PATH)</label>
            <form method="post" action="<?= e(admin_url('utilities/automation/settings')) ?>" class="m-0">
              <?= \App\Core\Csrf::field() ?>
              <button type="submit" name="action" value="regen_key" class="btn btn-link btn-sm p-0 text-decoration-none" style="font-size:11px;">Regenerate Key</button>
            </form>
          </div>
          <input type="text" class="form-control form-control-sm font-monospace mb-1" readonly value='curl -fsS "<?= e($cronWebUrl ?? '') ?>" >/dev/null 2>&1'>
          <div class="text-secondary" style="font-size:11px;">Direct URL: <code><?= e($cronWebUrl ?? '') ?></code></div>
        </div>
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header"><h3 class="card-title mb-0">Automation Rules</h3></div>
      <div class="card-body">
        <form method="post" action="<?= e(admin_url('utilities/automation/settings')) ?>">
          <?= \App\Core\Csrf::field() ?>
          <div class="row g-2 mb-3">
            <div class="col-sm-6">
              <label class="form-label small">Invoice Generation Days Before Due</label>
              <input type="number" min="1" max="90" name="cron_invoice_days" class="form-control form-control-sm" value="<?= e($settings['cron_invoice_days'] ?? '7') ?>">
            </div>
            <div class="col-sm-6">
              <label class="form-label small">Payment Reminder Days Before Due (0=Off)</label>
              <input type="number" min="0" max="60" name="cron_unpaid_reminder_days" class="form-control form-control-sm" value="<?= e($settings['cron_unpaid_reminder_days'] ?? '7') ?>">
            </div>
            <div class="col-sm-4">
              <label class="form-label small">Auto-Suspend Days After Due</label>
              <input type="number" min="1" max="90" name="cron_suspend_days" class="form-control form-control-sm" value="<?= e($settings['cron_suspend_days'] ?? '5') ?>">
            </div>
            <div class="col-sm-4">
              <label class="form-label small">Auto-Terminate Days After Due</label>
              <input type="number" min="7" max="365" name="cron_terminate_days" class="form-control form-control-sm" value="<?= e($settings['cron_terminate_days'] ?? '30') ?>">
            </div>
            <div class="col-sm-4">
              <label class="form-label small">Close Inactive Tickets (Days, 0=Off)</label>
              <input type="number" min="0" max="180" name="cron_close_tickets_days" class="form-control form-control-sm" value="<?= e($settings['cron_close_tickets_days'] ?? '7') ?>">
            </div>
          </div>

          <div class="d-flex flex-column gap-2 mb-3">
            <label class="form-check form-switch mb-0">
              <input class="form-check-input" type="checkbox" name="cron_auto_suspend" value="1" <?= ($settings['cron_auto_suspend'] ?? '1') === '1' ? 'checked' : '' ?>>
              <span class="form-check-label small">Enable Automatic Service Suspension</span>
            </label>
            <label class="form-check form-switch mb-0">
              <input class="form-check-input" type="checkbox" name="cron_auto_terminate" value="1" <?= ($settings['cron_auto_terminate'] ?? '0') === '1' ? 'checked' : '' ?>>
              <span class="form-check-label small text-danger">Enable Automatic Service Termination (Permanent delete after grace period)</span>
            </label>
            <label class="form-check form-switch mb-0">
              <input class="form-check-input" type="checkbox" name="cron_process_cancellations" value="1" <?= ($settings['cron_process_cancellations'] ?? '1') === '1' ? 'checked' : '' ?>>
              <span class="form-check-label small">Process Pending Cancellation Requests Automatically</span>
            </label>
            <label class="form-check form-switch mb-0">
              <input class="form-check-input" type="checkbox" name="cron_auto_apply_credit" value="1" <?= ($settings['cron_auto_apply_credit'] ?? '1') === '1' ? 'checked' : '' ?>>
              <span class="form-check-label small">Auto-Apply Client Credit Balance to Renewal Invoices</span>
            </label>
            <label class="form-check form-switch mb-0">
              <input class="form-check-input" type="checkbox" name="cron_send_emails" value="1" <?= ($settings['cron_send_emails'] ?? '1') === '1' ? 'checked' : '' ?>>
              <span class="form-check-label small">Send Billing, Domain &amp; Ticket Reminder Emails</span>
            </label>
            <label class="form-check form-switch mb-0">
              <input class="form-check-input" type="checkbox" name="cron_send_suspend_email" value="1" <?= ($settings['cron_send_suspend_email'] ?? '1') === '1' ? 'checked' : '' ?>>
              <span class="form-check-label small">Send Service Suspension Email</span>
            </label>
            <label class="form-check form-switch mb-0">
              <input class="form-check-input" type="checkbox" name="cron_send_unsuspend_email" value="1" <?= ($settings['cron_send_unsuspend_email'] ?? '1') === '1' ? 'checked' : '' ?>>
              <span class="form-check-label small">Send Service Unsuspension Email</span>
            </label>
            <label class="form-check form-switch mb-0">
              <input class="form-check-input" type="checkbox" name="cron_sync_exchange_rates" value="1" <?= ($settings['cron_sync_exchange_rates'] ?? '1') === '1' ? 'checked' : '' ?>>
              <span class="form-check-label small">Daily Auto-Sync Currency Exchange Rates</span>
            </label>
            <label class="form-check form-switch mb-0">
              <input class="form-check-input" type="checkbox" name="cron_update_client_status" value="1" <?= ($settings['cron_update_client_status'] ?? '1') === '1' ? 'checked' : '' ?>>
              <span class="form-check-label small">Auto-Update Client Status (Active / Inactive)</span>
            </label>
          </div>

          <button type="submit" class="btn btn-primary btn-sm">Save Automation Rules</button>
        </form>
      </div>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
