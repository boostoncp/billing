<?php
ob_start();
$lastTs = ($cronLastRun && $cronLastRun !== 'Never') ? strtotime((string) $cronLastRun) : false;
$cronHealthy = $lastTs && ((time() - $lastTs) < 86400);
$agoText = 'Never';
if ($lastTs) {
    $diff = max(0, time() - $lastTs);
    if ($diff < 60) $agoText = $diff . ' seconds ago';
    elseif ($diff < 3600) $agoText = floor($diff / 60) . ' minutes ago';
    elseif ($diff < 86400) $agoText = floor($diff / 3600) . ' hours ago';
    else $agoText = floor($diff / 86400) . ' days ago';
}
$todHour = (int) ($settings['cron_time_of_day'] ?? 18);
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">Automation Settings</h1>
    <div class="small text-secondary">WHMCS-parity cron scheduling, billing reminders, module lifecycle, domain sync &amp; data retention.</div>
  </div>
  <div class="d-flex gap-2">
    <form method="post" action="<?= e(admin_url('utilities/automation/run')) ?>" class="m-0">
      <?= \App\Core\Csrf::field() ?>
      <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-play-fill me-1"></i> Run Cron Now</button>
    </form>
    <a href="<?= e(admin_url('setup')) ?>" class="btn btn-sm btn-outline-secondary">&larr; System Settings</a>
  </div>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<!-- WHMCS Top 3 Cron Status Cards -->
<div class="row g-3 mb-3">
  <div class="col-md-4">
    <div class="card text-white <?= $cronHealthy ? 'bg-success' : 'bg-warning text-dark' ?>">
      <div class="card-body d-flex align-items-center gap-3 py-3">
        <i class="bi <?= $cronHealthy ? 'bi-check-lg' : 'bi-exclamation-triangle' ?> fs-2"></i>
        <div>
          <div class="fs-4 fw-bold lh-1"><?= $cronHealthy ? 'Ok' : 'Pending' ?></div>
          <div class="small opacity-75">Cron Status</div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card text-white bg-warning text-dark">
      <div class="card-body d-flex align-items-center gap-3 py-3">
        <i class="bi bi-calendar-check fs-2"></i>
        <div>
          <div class="fs-4 fw-bold lh-1"><?= e($agoText) ?></div>
          <div class="small opacity-75">Last Cron Invocation</div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card bg-secondary text-white">
      <div class="card-body d-flex align-items-center gap-3 py-3">
        <i class="bi bi-clock fs-2"></i>
        <div>
          <div class="fs-4 fw-bold lh-1"><?= date('g:i a', mktime($todHour, 0, 0)) ?></div>
          <div class="small opacity-75">Scheduled Daily Task Hour</div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Cron Commands + Last Run Metrics -->
<div class="card mb-3">
  <div class="card-header py-2 d-flex justify-content-between align-items-center">
    <h3 class="card-title mb-0">Cron Invocation &amp; Last Run Summary</h3>
    <span class="small text-secondary">Last: <?= e($cronLastRun ?: 'Never') ?></span>
  </div>
  <div class="card-body small">
    <div class="row g-2 mb-3">
      <div class="col-6 col-md"><div class="border rounded p-2 text-center"><div class="fw-semibold"><?= (int) ($summary['invoices_generated'] ?? 0) ?></div><div class="text-secondary" style="font-size:11px;">Invoices (<?= (int) ($summary['domains_invoiced'] ?? 0) ?> dom)</div></div></div>
      <div class="col-6 col-md"><div class="border rounded p-2 text-center"><div class="fw-semibold"><?= (int) ($summary['invoices_overdue'] ?? 0) ?></div><div class="text-secondary" style="font-size:11px;">Marked Overdue</div></div></div>
      <div class="col-6 col-md"><div class="border rounded p-2 text-center"><div class="fw-semibold"><?= (int) ($summary['late_fees_applied'] ?? 0) ?></div><div class="text-secondary" style="font-size:11px;">Late Fees</div></div></div>
      <div class="col-6 col-md"><div class="border rounded p-2 text-center"><div class="fw-semibold"><?= (int) ($summary['services_suspended'] ?? 0) ?></div><div class="text-secondary" style="font-size:11px;">Suspended</div></div></div>
      <div class="col-6 col-md"><div class="border rounded p-2 text-center"><div class="fw-semibold"><?= (int) ($summary['services_terminated'] ?? 0) ?></div><div class="text-secondary" style="font-size:11px;">Terminated</div></div></div>
      <div class="col-6 col-md"><div class="border rounded p-2 text-center"><div class="fw-semibold"><?= (int) ($summary['domains_synced'] ?? 0) ?></div><div class="text-secondary" style="font-size:11px;">Domains Synced</div></div></div>
      <div class="col-6 col-md"><div class="border rounded p-2 text-center"><div class="fw-semibold"><?= (int) ($summary['tickets_closed'] ?? 0) ?></div><div class="text-secondary" style="font-size:11px;">Tickets Closed</div></div></div>
      <div class="col-6 col-md"><div class="border rounded p-2 text-center"><div class="fw-semibold"><?= (int) ($summary['emails_sent'] ?? 0) ?></div><div class="text-secondary" style="font-size:11px;">Emails Sent</div></div></div>
    </div>
    <div class="row g-2">
      <div class="col-md-6">
        <label class="form-label fw-medium mb-1">CLI Crontab (Use full PHP binary path e.g. <code>/usr/bin/php</code>)</label>
        <input type="text" class="form-control form-control-sm font-monospace" readonly value="*/5 * * * * /usr/bin/php <?= e($cronPath) ?> >/dev/null 2>&1">
      </div>
      <div class="col-md-6">
        <div class="d-flex justify-content-between align-items-center mb-1">
          <label class="form-label fw-medium mb-0">Panel / Web Cron Command (Recommended)</label>
          <form method="post" action="<?= e(admin_url('utilities/automation/settings')) ?>" class="m-0">
            <?= \App\Core\Csrf::field() ?>
            <button type="submit" name="action" value="regen_key" class="btn btn-link btn-sm p-0 text-decoration-none" style="font-size:11px;">Regenerate Key</button>
          </form>
        </div>
        <input type="text" class="form-control form-control-sm font-monospace" readonly value='curl -fsS "<?= e($cronWebUrl ?? '') ?>" >/dev/null 2>&1'>
      </div>
    </div>
  </div>
</div>

<!-- Full WHMCS Automation Settings Form -->
<form method="post" action="<?= e(admin_url('utilities/automation/settings')) ?>">
  <?= \App\Core\Csrf::field() ?>

  <div class="card mb-3">
    <div class="card-header py-2"><h3 class="card-title mb-0">Scheduling &amp; Automatic Module Functions</h3></div>
    <div class="card-body">
      <div class="row g-3 align-items-center mb-3">
        <div class="col-md-3 fw-medium small text-md-end">Time of Day</div>
        <div class="col-md-3">
          <select name="cron_time_of_day" class="form-select form-select-sm">
            <?php for ($h = 0; $h <= 23; $h++): ?>
              <option value="<?= $h ?>" <?= $todHour === $h ? 'selected' : '' ?>><?= date('g:00 a', mktime($h, 0, 0)) ?></option>
            <?php endfor; ?>
          </select>
        </div>
        <div class="col-md-6 small text-secondary">The hour of the day you wish for daily automated actions to execute.</div>
      </div>

      <hr class="my-2">
      <div class="row g-2 small">
        <div class="col-md-3 fw-medium text-md-end pt-1">Enable Suspension</div>
        <div class="col-md-9">
          <label class="form-check"><input type="checkbox" name="cron_auto_suspend" value="1" class="form-check-input" <?= ($settings['cron_auto_suspend'] ?? '1') === '1' ? 'checked' : '' ?>> Check to enable automatic suspension</label>
        </div>
        <div class="col-md-3 fw-medium text-md-end pt-1">Suspend Days</div>
        <div class="col-md-2"><input type="number" min="1" name="cron_suspend_days" class="form-control form-control-sm" value="<?= e($settings['cron_suspend_days'] ?? '5') ?>"></div>
        <div class="col-md-7 text-secondary pt-1">Days after the service's next due date before suspending account.</div>

        <div class="col-md-3 fw-medium text-md-end pt-1">Send Suspension Email</div>
        <div class="col-md-9">
          <label class="form-check"><input type="checkbox" name="cron_send_suspend_email" value="1" class="form-check-input" <?= ($settings['cron_send_suspend_email'] ?? '1') === '1' ? 'checked' : '' ?>> Send Service Suspension Notification email on successful Suspend</label>
        </div>

        <div class="col-md-3 fw-medium text-md-end pt-1">Enable Unsuspension</div>
        <div class="col-md-9">
          <label class="form-check"><input type="checkbox" name="cron_auto_unsuspend" value="1" class="form-check-input" <?= ($settings['cron_auto_unsuspend'] ?? '1') === '1' ? 'checked' : '' ?>> Enable automatic unsuspension on payment</label>
        </div>

        <div class="col-md-3 fw-medium text-md-end pt-1">Send Unsuspension Email</div>
        <div class="col-md-9">
          <label class="form-check"><input type="checkbox" name="cron_send_unsuspend_email" value="1" class="form-check-input" <?= ($settings['cron_send_unsuspend_email'] ?? '1') === '1' ? 'checked' : '' ?>> Send Service Unsuspension Notification email on successful Unsuspend</label>
        </div>

        <div class="col-md-3 fw-medium text-md-end pt-1 text-danger">Enable Termination</div>
        <div class="col-md-9">
          <label class="form-check"><input type="checkbox" name="cron_auto_terminate" value="1" class="form-check-input" <?= ($settings['cron_auto_terminate'] ?? '0') === '1' ? 'checked' : '' ?>> Check to enable automatic termination</label>
        </div>
        <div class="col-md-3 fw-medium text-md-end pt-1">Termination Days</div>
        <div class="col-md-2"><input type="number" min="7" name="cron_terminate_days" class="form-control form-control-sm" value="<?= e($settings['cron_terminate_days'] ?? '30') ?>"></div>
        <div class="col-md-7 text-secondary pt-1">Days after due payment date before permanently terminating account.</div>
      </div>
    </div>
  </div>

  <div class="card mb-3">
    <div class="card-header py-2"><h3 class="card-title mb-0">Billing &amp; Currency Auto Update Settings</h3></div>
    <div class="card-body small">
      <div class="row g-2">
        <div class="col-md-3 fw-medium text-md-end pt-1">Invoice Generation</div>
        <div class="col-md-2"><input type="number" min="1" max="90" name="cron_invoice_days" class="form-control form-control-sm" value="<?= e($settings['cron_invoice_days'] ?? '7') ?>"></div>
        <div class="col-md-7 text-secondary pt-1">Default days before due date to generate renewal invoices.</div>

        <div class="col-md-3 fw-medium text-md-end pt-1">Payment Reminder Emails</div>
        <div class="col-md-9"><label class="form-check"><input type="checkbox" name="cron_send_emails" value="1" class="form-check-input" <?= ($settings['cron_send_emails'] ?? '1') === '1' ? 'checked' : '' ?>> Activate invoice payment, domain &amp; ticket reminder emails</label></div>

        <div class="col-md-3 fw-medium text-md-end pt-1">Invoice Unpaid Reminder</div>
        <div class="col-md-2"><input type="number" min="0" name="cron_unpaid_reminder_days" class="form-control form-control-sm" value="<?= e($settings['cron_unpaid_reminder_days'] ?? '7') ?>"></div>
        <div class="col-md-7 text-secondary pt-1">Days before due date to send upcoming payment reminder (0 to disable).</div>

        <div class="col-md-3 fw-medium text-md-end pt-1">First Overdue Reminder</div>
        <div class="col-md-2"><input type="number" min="0" name="cron_overdue_1_days" class="form-control form-control-sm" value="<?= e($settings['cron_overdue_1_days'] ?? '1') ?>"></div>
        <div class="col-md-7 text-secondary pt-1">Days after due date to send First Overdue Notice.</div>

        <div class="col-md-3 fw-medium text-md-end pt-1">Second Overdue Reminder</div>
        <div class="col-md-2"><input type="number" min="0" name="cron_overdue_2_days" class="form-control form-control-sm" value="<?= e($settings['cron_overdue_2_days'] ?? '2') ?>"></div>
        <div class="col-md-7 text-secondary pt-1">Days after due date to send Second Overdue Notice.</div>

        <div class="col-md-3 fw-medium text-md-end pt-1">Third Overdue Reminder</div>
        <div class="col-md-2"><input type="number" min="0" name="cron_overdue_3_days" class="form-control form-control-sm" value="<?= e($settings['cron_overdue_3_days'] ?? '3') ?>"></div>
        <div class="col-md-7 text-secondary pt-1">Days after due date to send Third (Final) Overdue Notice.</div>

        <div class="col-md-3 fw-medium text-md-end pt-1">Add Late Fee Days</div>
        <div class="col-md-2"><input type="number" min="0" name="late_fee_days" class="form-control form-control-sm" value="<?= e($settings['late_fee_days'] ?? '5') ?>"></div>
        <div class="col-md-7 text-secondary pt-1">Days after due date to apply Late Fee.</div>

        <div class="col-md-3 fw-medium text-md-end pt-1">Auto-Apply Wallet Credit</div>
        <div class="col-md-9"><label class="form-check"><input type="checkbox" name="cron_auto_apply_credit" value="1" class="form-check-input" <?= ($settings['cron_auto_apply_credit'] ?? '1') === '1' ? 'checked' : '' ?>> Automatically deduct client credit balance on renewal invoices</label></div>

        <div class="col-md-3 fw-medium text-md-end pt-1">Exchange Rates</div>
        <div class="col-md-9"><label class="form-check"><input type="checkbox" name="cron_sync_exchange_rates" value="1" class="form-check-input" <?= ($settings['cron_sync_exchange_rates'] ?? '1') === '1' ? 'checked' : '' ?>> Attempt to auto update currency exchange rates daily</label></div>

        <div class="col-md-3 fw-medium text-md-end pt-1">Product Prices</div>
        <div class="col-md-9"><label class="form-check"><input type="checkbox" name="cron_sync_product_prices" value="1" class="form-check-input" <?= ($settings['cron_sync_product_prices'] ?? '0') === '1' ? 'checked' : '' ?>> Update non-default product prices using current exchange rate daily</label></div>
      </div>
    </div>
  </div>

  <div class="card mb-3">
    <div class="card-header py-2"><h3 class="card-title mb-0">Domain Reminder &amp; Sync Settings</h3></div>
    <div class="card-body small">
      <div class="row g-2 mb-3">
        <?php
          $remLabels = [1 => 'First Renewal Notice', 2 => 'Second Renewal Notice', 3 => 'Third Renewal Notice', 4 => 'Fourth Renewal Notice', 5 => 'Fifth Renewal Notice'];
          $remDefaults = [1 => [30, 'before'], 2 => [7, 'before'], 3 => [3, 'after'], 4 => [0, 'before'], 5 => [0, 'before']];
          foreach ($remLabels as $idx => $lbl):
            $dv = $settings["dom_rem_{$idx}_days"] ?? (string) $remDefaults[$idx][0];
            $wv = $settings["dom_rem_{$idx}_when"] ?? $remDefaults[$idx][1];
        ?>
          <div class="col-md-3 fw-medium text-md-end pt-1"><?= e($lbl) ?></div>
          <div class="col-md-2"><input type="number" min="0" name="dom_rem_<?= $idx ?>_days" class="form-control form-control-sm" value="<?= e($dv) ?>"></div>
          <div class="col-md-2">
            <select name="dom_rem_<?= $idx ?>_when" class="form-select form-select-sm">
              <option value="before" <?= $wv === 'before' ? 'selected' : '' ?>>before</option>
              <option value="after" <?= $wv === 'after' ? 'selected' : '' ?>>after</option>
            </select>
          </div>
          <div class="col-md-5 text-secondary pt-1">days <?= e($wv) ?> renewal date (0 to disable).</div>
        <?php endforeach; ?>
        <div class="col-md-3 fw-medium text-md-end pt-1">Free Domain Reminders</div>
        <div class="col-md-9"><label class="form-check"><input type="checkbox" name="dom_rem_free" value="1" class="form-check-input" <?= ($settings['dom_rem_free'] ?? '0') === '1' ? 'checked' : '' ?>> Send reminders for free domains</label></div>
      </div>

      <hr class="my-2">
      <div class="row g-2">
        <div class="col-md-3 fw-medium text-md-end pt-1">Domain Sync Enabled</div>
        <div class="col-md-9"><label class="form-check"><input type="checkbox" name="domain_sync_enabled" value="1" class="form-check-input" <?= ($settings['domain_sync_enabled'] ?? '1') === '1' ? 'checked' : '' ?>> Enable automated domain syncing with supported registrars via cron</label></div>

        <div class="col-md-3 fw-medium text-md-end pt-1">Sync Next Due Date</div>
        <div class="col-md-4"><label class="form-check"><input type="checkbox" name="domain_sync_next_due" value="1" class="form-check-input" <?= ($settings['domain_sync_next_due'] ?? '1') === '1' ? 'checked' : '' ?>> Sync Due Date with Expiry</label></div>
        <div class="col-md-2"><input type="number" min="0" name="domain_sync_advance_days" class="form-control form-control-sm" value="<?= e($settings['domain_sync_advance_days'] ?? '0') ?>"></div>
        <div class="col-md-3 text-secondary pt-1">Days in advance of expiry.</div>

        <div class="col-md-3 fw-medium text-md-end pt-1">Domain Sync Notify Only</div>
        <div class="col-md-9"><label class="form-check"><input type="checkbox" name="domain_sync_notify_only" value="1" class="form-check-input" <?= ($settings['domain_sync_notify_only'] ?? '0') === '1' ? 'checked' : '' ?>> Do not auto update any domain dates</label></div>
      </div>
    </div>
  </div>

  <div class="card mb-3">
    <div class="card-header py-2"><h3 class="card-title mb-0">Support Tickets &amp; Miscellaneous</h3></div>
    <div class="card-body small">
      <div class="row g-2">
        <div class="col-md-3 fw-medium text-md-end pt-1">Close Inactive Tickets</div>
        <div class="col-md-2"><input type="number" min="0" name="cron_close_tickets_hours" class="form-control form-control-sm" value="<?= e($settings['cron_close_tickets_hours'] ?? '0') ?>"></div>
        <div class="col-md-7 text-secondary pt-1">Time (in hours) of inactivity after which answered ticket is closed (0 to disable).</div>

        <div class="col-md-3 fw-medium text-md-end pt-1">Cancellation Requests</div>
        <div class="col-md-9"><label class="form-check"><input type="checkbox" name="cron_process_cancellations" value="1" class="form-check-input" <?= ($settings['cron_process_cancellations'] ?? '1') === '1' ? 'checked' : '' ?>> Automatically terminate accounts with cancellation requests when due</label></div>

        <div class="col-md-3 fw-medium text-md-end pt-1">Client Status Update</div>
        <div class="col-md-9">
          <?php $cm = $settings['cron_client_status_mode'] ?? 'active_products'; ?>
          <label class="form-check"><input type="radio" name="cron_client_status_mode" value="disabled" class="form-check-input" <?= $cm === 'disabled' ? 'checked' : '' ?>> Disabled - never auto change client status</label>
          <label class="form-check"><input type="radio" name="cron_client_status_mode" value="active_products" class="form-check-input" <?= $cm === 'active_products' ? 'checked' : '' ?>> Change client status based on active/inactive products</label>
          <label class="form-check"><input type="radio" name="cron_client_status_mode" value="active_and_login" class="form-check-input" <?= $cm === 'active_and_login' ? 'checked' : '' ?>> Change client status based on active/inactive products &amp; not logged in for 3 months</label>
        </div>

        <div class="col-md-3 fw-medium text-md-end pt-1">Module Log Pruning</div>
        <div class="col-md-9">
          <?php $lm = $settings['cron_log_prune_mode'] ?? 'never'; ?>
          <label class="form-check"><input type="radio" name="cron_log_prune_mode" value="never" class="form-check-input" <?= $lm === 'never' ? 'checked' : '' ?>> Never</label>
          <div class="d-flex align-items-center gap-2">
            <label class="form-check mb-0"><input type="radio" name="cron_log_prune_mode" value="prune" class="form-check-input" <?= $lm === 'prune' ? 'checked' : '' ?>> Prune records older than</label>
            <input type="number" min="7" name="cron_log_prune_days" class="form-control form-control-sm" style="width:80px;" value="<?= e($settings['cron_log_prune_days'] ?? '30') ?>">
            <span>days</span>
          </div>
        </div>
      </div>
    </div>
    <div class="card-footer d-flex justify-content-end gap-2">
      <button type="submit" class="btn btn-primary btn-sm px-4">Save Changes</button>
    </div>
  </div>
</form>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
