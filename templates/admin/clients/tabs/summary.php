<?php
/** WHMCS 1:1 Summary Tab (3 Columns + Bottom Tables + Mass Actions) */
$s = $summaryStats;
$contacts = $tabData['contacts'] ?? [];
$services = $tabData['services'] ?? [];
$domains  = $tabData['domains'] ?? [];
$quotes   = $tabData['quotes'] ?? [];
$emails   = $tabData['recent_emails'] ?? [];
?>
<!-- Quick Toggle Preferences Bar (WHMCS 1:1) -->
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 small">
  <div class="fw-semibold fs-6">
    #<?= $cid ?> &mdash; <?= e($client['first_name'] . ' ' . $client['last_name']) ?>
    <?php if (!empty($client['company_name'])): ?><span class="text-secondary fw-normal">(<?= e($client['company_name']) ?>)</span><?php endif; ?>
  </div>
  <form method="post" action="<?= e(admin_url("clients/{$cid}/action")) ?>" class="d-flex flex-wrap gap-3 align-items-center m-0">
    <?= \App\Core\Csrf::field() ?>
    <button type="submit" name="action" value="toggle_tax" class="btn btn-link btn-sm p-0 text-decoration-none">
      Exempt from Tax: <strong class="<?= !empty($client['tax_exempt']) ? 'text-success' : '' ?>"><?= !empty($client['tax_exempt']) ? 'Yes' : 'No' ?></strong>
    </button>
    <button type="submit" name="action" value="toggle_cc" class="btn btn-link btn-sm p-0 text-decoration-none">
      Auto CC Processing: <strong><?= empty($client['disable_cc_processing']) ? 'Yes' : 'No' ?></strong>
    </button>
    <button type="submit" name="action" value="toggle_overdue" class="btn btn-link btn-sm p-0 text-decoration-none">
      Send Overdue Reminders: <strong><?= !isset($client['overdue_notices']) || !empty($client['overdue_notices']) ? 'Yes' : 'No' ?></strong>
    </button>
    <button type="submit" name="action" value="toggle_latefee" class="btn btn-link btn-sm p-0 text-decoration-none">
      Apply Late Fees: <strong><?= empty($client['late_fee_override']) ? 'Yes' : 'No' ?></strong>
    </button>
    <span class="badge <?= $client['status'] === 'Active' ? 'bg-success-lt' : 'bg-secondary' ?>"><?= e($client['status']) ?></span>
  </form>
</div>

<!-- 3-Column WHMCS Summary Grid -->
<div class="row g-3 mb-4">
  <!-- Column 1: Clients Information + Contacts -->
  <div class="col-12 col-lg-4">
    <div class="card mb-3">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title mb-0">Clients Information</h3>
        <a href="<?= e(admin_url("clients/{$cid}?tab=profile")) ?>" class="small text-decoration-none">Edit</a>
      </div>
      <div class="card-body small">
        <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-secondary">First Name</span><span><?= e($client['first_name']) ?></span></div>
        <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-secondary">Last Name</span><span><?= e($client['last_name'] ?: '-') ?></span></div>
        <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-secondary">Company Name</span><span><?= e($client['company_name'] ?: '-') ?></span></div>
        <div class="d-flex justify-content-between py-1 border-bottom">
          <span class="text-secondary">Email Address</span>
          <span class="text-truncate ms-2">
            <?= e($client['email']) ?>
            <?php if (!isset($client['email_verified']) || !empty($client['email_verified'])): ?>
              <span class="badge text-bg-success ms-1">Verified</span>
            <?php else: ?>
              <span class="badge text-bg-warning ms-1">Unverified</span>
            <?php endif; ?>
          </span>
        </div>
        <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-secondary">Address 1</span><span class="text-end ms-2"><?= e($client['address1'] ?: '-') ?></span></div>
        <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-secondary">Address 2</span><span class="text-end ms-2"><?= e($client['address2'] ?: '-') ?></span></div>
        <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-secondary">City / State</span><span><?= e(trim($client['city'] . ' ' . $client['state']) ?: '-') ?></span></div>
        <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-secondary">Postcode</span><span><?= e($client['postcode'] ?: '-') ?></span></div>
        <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-secondary">Country</span><span><?= e($client['country']) ?></span></div>
        <div class="d-flex justify-content-between py-1 mb-2"><span class="text-secondary">Phone Number</span><span><?= e($client['phone'] ?: '-') ?></span></div>
        <form method="post" action="<?= e(admin_url("clients/{$cid}/action")) ?>" class="m-0 pt-2 border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
          <?= \App\Core\Csrf::field() ?>
          <button type="submit" name="action" value="login_as_client" class="btn btn-link btn-sm p-0 text-decoration-none"><i class="bi bi-box-arrow-in-right me-1"></i>Login as Owner</button>
          <?php if (isset($client['email_verified']) && empty($client['email_verified'])): ?>
            <div class="d-flex gap-2">
              <button type="submit" name="action" value="resend_verification_email" class="btn btn-link btn-sm p-0 text-decoration-none text-warning">Resend Verify</button>
              <button type="submit" name="action" value="mark_email_verified" class="btn btn-link btn-sm p-0 text-decoration-none text-success">Mark Verified</button>
            </div>
          <?php endif; ?>
          <a href="<?= e(admin_url("clients/{$cid}?tab=users")) ?>" class="small text-decoration-none">Security / 2FA</a>
        </form>
      </div>
    </div>

    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title mb-0">Contacts</h3>
        <a href="<?= e(admin_url("clients/{$cid}?tab=contacts")) ?>" class="small text-decoration-none">+ Add Contact</a>
      </div>
      <div class="card-body small">
        <?php if (empty($contacts)): ?>
          <div class="text-secondary">No additional contacts setup.</div>
        <?php else: foreach ($contacts as $ct): ?>
          <div class="d-flex justify-content-between py-1 border-bottom">
            <span class="fw-medium"><?= e($ct['first_name'] . ' ' . $ct['last_name']) ?></span>
            <span class="text-secondary text-truncate ms-2"><?= e($ct['email']) ?></span>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </div>
  </div>

  <!-- Column 2: Invoices/Billing + Other Information -->
  <div class="col-12 col-lg-4">
    <div class="card mb-3">
      <div class="card-header"><h3 class="card-title mb-0">Invoices/Billing</h3></div>
      <div class="card-body small">
        <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-secondary">Paid</span><strong><?= (int) $s['paid_invoices'] ?> (<?= e(format_currency($s['paid_amount'])) ?>)</strong></div>
        <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-secondary">Draft</span><strong><?= (int) $s['draft_invoices'] ?> (<?= e(format_currency($s['draft_amount'])) ?>)</strong></div>
        <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-secondary">Unpaid/Due</span><strong class="text-danger"><?= (int) $s['unpaid_invoices'] ?> (<?= e(format_currency($s['unpaid_amount'])) ?>)</strong></div>
        <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-secondary">Cancelled</span><strong><?= (int) $s['cancelled_invoices'] ?> (<?= e(format_currency($s['cancelled_amount'])) ?>)</strong></div>
        <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-secondary">Refunded</span><strong><?= (int) $s['refunded_invoices'] ?> (<?= e(format_currency($s['refunded_amount'])) ?>)</strong></div>
        <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-secondary">Collections</span><strong><?= (int) $s['collections_invoices'] ?> (<?= e(format_currency($s['collections_amount'])) ?>)</strong></div>

        <div class="fw-semibold mt-2 mb-1 text-secondary text-uppercase" style="font-size:11px;">Income</div>
        <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-secondary">Gross Revenue</span><strong class="text-success"><?= e(format_currency($s['total_paid'])) ?></strong></div>
        <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-secondary">Client Expenses</span><strong class="text-danger"><?= e(format_currency($s['total_out'])) ?></strong></div>
        <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-secondary">Net Income</span><strong><?= e(format_currency($s['total_paid'] - $s['total_out'])) ?></strong></div>
        <div class="d-flex justify-content-between py-1 mb-2"><span class="text-secondary">Credit Balance</span><strong class="text-primary"><?= e(format_currency($client['credit'])) ?></strong></div>

        <div class="d-flex flex-column gap-1 pt-2 border-top">
          <a href="<?= e(admin_url("billing/invoices/new?client_id={$cid}")) ?>" class="text-decoration-none"><i class="bi bi-file-earmark-plus me-1"></i>Create Invoice</a>
          <a href="#bb-add-funds-box" data-bs-toggle="collapse" class="text-decoration-none"><i class="bi bi-wallet2 me-1"></i>Create Add Funds Invoice</a>
          <form method="post" action="<?= e(admin_url("clients/{$cid}/action")) ?>" class="m-0">
            <?= \App\Core\Csrf::field() ?>
            <button type="submit" name="action" value="generate_due_invoices" class="btn btn-link btn-sm p-0 text-decoration-none"><i class="bi bi-arrow-repeat me-1"></i>Generate Due Invoices</button>
          </form>
          <a href="<?= e(admin_url("clients/{$cid}?tab=billable")) ?>" class="text-decoration-none"><i class="bi bi-receipt me-1"></i>Add Billable Item</a>
          <a href="#bb-credit-box" data-bs-toggle="collapse" class="text-decoration-none"><i class="bi bi-coin me-1"></i>Manage Credits</a>
          <a href="<?= e(admin_url("billing/quotes/new?client_id={$cid}")) ?>" class="text-decoration-none"><i class="bi bi-file-text me-1"></i>Create New Quote</a>
        </div>

        <div id="bb-add-funds-box" class="collapse mt-2 p-2 border rounded">
          <form method="post" action="<?= e(admin_url("clients/{$cid}/action")) ?>" class="d-flex gap-2">
            <?= \App\Core\Csrf::field() ?>
            <input type="hidden" name="action" value="add_funds_invoice">
            <input type="number" step="0.01" min="1" name="funds_amount" class="form-control form-control-sm" value="25.00" required>
            <button type="submit" class="btn btn-primary btn-sm">Create</button>
          </form>
        </div>

        <div id="bb-credit-box" class="collapse mt-2 p-2 border rounded">
          <form method="post" action="<?= e(admin_url("clients/{$cid}/action")) ?>" class="d-flex gap-1">
            <?= \App\Core\Csrf::field() ?>
            <input type="hidden" name="action" value="manage_credit">
            <select name="credit_type" class="form-select form-select-sm" style="width:95px;"><option value="add">Add +</option><option value="remove">Remove -</option></select>
            <input type="number" step="0.01" min="0.01" name="credit_amount" class="form-control form-control-sm" placeholder="Amount" required>
            <button type="submit" class="btn btn-success btn-sm">Apply</button>
          </form>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-header"><h3 class="card-title mb-0">Other Information</h3></div>
      <div class="card-body small">
        <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-secondary">Client Group</span><span><?= e($client['group_name'] ?: 'None') ?></span></div>
        <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-secondary">Currency</span><span><?= e($client['currency_code'] ?: 'USD') ?></span></div>
        <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-secondary">Signup Date</span><span><?= e(substr((string) $client['created_at'], 0, 10)) ?></span></div>
        <div class="d-flex justify-content-between py-1"><span class="text-secondary">Last Login</span><span><?= e($client['last_login_at'] ?: 'Never') ?> <?= !empty($client['last_login_ip']) ? '(' . e($client['last_login_ip']) . ')' : '' ?></span></div>
      </div>
    </div>
  </div>

  <!-- Column 3: Products/Services Breakdown + Recent Emails + Other Actions + Send Email + Admin Notes -->
  <div class="col-12 col-lg-4">
    <div class="card mb-3">
      <div class="card-header"><h3 class="card-title mb-0">Products/Services</h3></div>
      <div class="card-body small">
        <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-secondary">Shared Hosting</span><strong><?= (int) $s['svc_hosting']['active'] ?> (<?= (int) $s['svc_hosting']['total'] ?> Total)</strong></div>
        <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-secondary">Reseller Hosting</span><strong><?= (int) $s['svc_reseller']['active'] ?> (<?= (int) $s['svc_reseller']['total'] ?> Total)</strong></div>
        <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-secondary">VPS / Server</span><strong><?= (int) $s['svc_server']['active'] ?> (<?= (int) $s['svc_server']['total'] ?> Total)</strong></div>
        <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-secondary">Domains</span><strong><?= (int) $s['domains_active'] ?> (<?= (int) $s['domains_count'] ?> Total)</strong></div>
        <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-secondary">Accepted Quotes</span><strong><?= (int) $s['accepted_quotes'] ?> (<?= (int) $s['quotes_count'] ?> Total)</strong></div>
        <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-secondary">Support Tickets</span><strong><?= (int) $s['open_tickets'] ?> Open (<?= (int) $s['total_tickets'] ?> Total)</strong></div>
        <div class="d-flex justify-content-between py-1 mb-2"><span class="text-secondary">Affiliate Signups</span><strong><?= (int) $s['affiliate_signups'] ?></strong></div>
        <div class="d-flex gap-3 pt-1">
          <a href="<?= e(admin_url('orders')) ?>" class="text-decoration-none"><i class="bi bi-list-ul me-1"></i>View Orders</a>
          <a href="<?= e(admin_url("orders/add?client_id={$cid}")) ?>" class="text-decoration-none"><i class="bi bi-cart-plus me-1"></i>Add New Order</a>
        </div>
      </div>
    </div>

    <div class="card mb-3">
      <div class="card-header"><h3 class="card-title mb-0">Other Actions</h3></div>
      <div class="card-body small d-flex flex-column gap-1">
        <a href="<?= e(admin_url("clients/{$cid}?tab=invoices")) ?>" class="text-decoration-none"><i class="bi bi-file-earmark-spreadsheet me-1"></i>View Account Statement</a>
        <a href="<?= e(admin_url('support/tickets/open')) ?>" class="text-decoration-none"><i class="bi bi-life-preserver me-1"></i>Open New Support Ticket</a>
        <a href="<?= e(admin_url("clients/{$cid}?tab=tickets")) ?>" class="text-decoration-none"><i class="bi bi-chat-left-text me-1"></i>View all Support Tickets</a>
        <form method="post" action="<?= e(admin_url("clients/{$cid}/action")) ?>" class="m-0 d-flex flex-column gap-1">
          <?= \App\Core\Csrf::field() ?>
          <?php if (empty($s['is_affiliate'])): ?>
            <button type="submit" name="action" value="activate_affiliate" class="btn btn-link btn-sm p-0 text-start text-decoration-none"><i class="bi bi-share me-1"></i>Activate as Affiliate</button>
          <?php else: ?>
            <span class="text-success"><i class="bi bi-check-circle me-1"></i>Affiliate Account Active</span>
          <?php endif; ?>
          <button type="submit" name="action" value="export_data" class="btn btn-link btn-sm p-0 text-start text-decoration-none"><i class="bi bi-download me-1"></i>Export Client Data (JSON)</button>
          <button type="submit" name="action" value="close_account" class="btn btn-link btn-sm p-0 text-start text-warning text-decoration-none" onclick="return confirm('Close this client account?')"><i class="bi bi-slash-circle me-1"></i>Close Clients Account</button>
          <button type="submit" name="action" value="delete_account" class="btn btn-link btn-sm p-0 text-start text-danger text-decoration-none" onclick="return confirm('PERMANENTLY delete this client and all associated data?')"><i class="bi bi-trash me-1"></i>Delete Clients Account</button>
        </form>
      </div>
    </div>

    <div class="card mb-3">
      <div class="card-header"><h3 class="card-title mb-0">Send Email</h3></div>
      <div class="card-body small">
        <form method="post" action="<?= e(admin_url("clients/{$cid}/action")) ?>">
          <?= \App\Core\Csrf::field() ?>
          <input type="hidden" name="action" value="send_email">
          <div class="input-group input-group-sm mb-2">
            <select name="email_template" id="bb-summary-email-tpl" class="form-select">
              <option value="__custom__">New Custom Message</option>
              <?php foreach (($emailTemplates ?? []) as $et): ?>
                <option value="<?= e($et['name']) ?>"><?= e($et['name']) ?></option>
              <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-primary">Go</button>
          </div>
          <div id="bb-summary-custom-email">
            <input type="text" name="email_subject" class="form-control form-control-sm mb-2" placeholder="Subject...">
            <textarea name="email_body" rows="2" class="form-control form-control-sm" placeholder="Custom message..."></textarea>
          </div>
        </form>
      </div>
    </div>

    <div class="card">
      <div class="card-header"><h3 class="card-title mb-0">Admin Notes</h3></div>
      <div class="card-body small">
        <form method="post" action="<?= e(admin_url("clients/{$cid}/notes")) ?>">
          <?= \App\Core\Csrf::field() ?>
          <input type="hidden" name="return_tab" value="summary">
          <textarea name="notes" rows="3" class="form-control form-control-sm mb-2" placeholder="Staff-only notes..."><?= e($client['notes'] ?? '') ?></textarea>
          <button type="submit" class="btn btn-outline-primary btn-sm">Submit</button>
        </form>
      </div>
    </div>
  </div>
</div>

<!-- WHMCS Summary Bottom Tables -->
<div class="card mb-3">
  <div class="card-header d-flex justify-content-between align-items-center">
    <h3 class="card-title mb-0">Products / Services</h3>
    <a href="<?= e(admin_url("orders/add?client_id={$cid}")) ?>" class="btn btn-sm btn-outline-primary">+ Add Order</a>
  </div>
  <form method="post" action="<?= e(admin_url("clients/{$cid}/action")) ?>">
    <?= \App\Core\Csrf::field() ?>
    <input type="hidden" name="action" value="bulk_summary_services">
    <div class="table-responsive">
      <table class="table table-hover table-sm align-middle mb-0">
        <thead><tr><th width="28"></th><th>ID</th><th>Product / Service</th><th>Domain</th><th>Amount</th><th>Cycle</th><th>Next Due</th><th>Status</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($services as $sv): ?>
            <tr>
              <td><input type="checkbox" name="svc_ids[]" value="<?= (int) $sv['id'] ?>" class="form-check-input"></td>
              <td><a href="<?= e(admin_url("clients/{$cid}?tab=services&service_id=" . $sv['id'])) ?>">#<?= (int) $sv['id'] ?></a></td>
              <td class="fw-medium"><?= e($sv['product_name'] ?: 'Service') ?></td>
              <td><?= e($sv['domain'] ?: '—') ?></td>
              <td><?= e(format_currency($sv['amount'])) ?></td>
              <td><?= e($sv['billing_cycle']) ?></td>
              <td><?= e(substr((string) ($sv['next_due_date'] ?? '—'), 0, 10)) ?></td>
              <td><span class="badge text-bg-light border"><?= e($sv['status']) ?></span></td>
              <td class="text-end"><a href="<?= e(admin_url("clients/{$cid}?tab=services&service_id=" . $sv['id'])) ?>" class="btn btn-sm btn-outline-secondary py-0">Edit</a></td>
            </tr>
          <?php endforeach; ?>
          <?php if (empty($services)): ?><tr><td colspan="9" class="text-center text-secondary py-3">No products/services found.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
    <?php if (!empty($services)): ?>
      <div class="card-footer d-flex align-items-center gap-2 py-2">
        <span class="small text-secondary">With Selected:</span>
        <select name="bulk_action" class="form-select form-select-sm" style="width:auto;">
          <option value="Active">Mark Active</option>
          <option value="Suspended">Mark Suspended</option>
          <option value="Cancelled">Mark Cancelled</option>
          <option value="delete">Delete Selected</option>
        </select>
        <button type="submit" class="btn btn-sm btn-outline-primary">Apply</button>
      </div>
    <?php endif; ?>
  </form>
</div>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title mb-0">Domains</h3>
        <a href="<?= e(admin_url("clients/{$cid}?tab=domains")) ?>" class="small text-decoration-none">Manage Domains</a>
      </div>
      <div class="table-responsive">
        <table class="table table-sm mb-0">
          <thead><tr><th>ID</th><th>Domain</th><th>Registrar</th><th>Expiry Date</th><th>Status</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($domains as $dm): ?>
              <tr>
                <td>#<?= (int) $dm['id'] ?></td>
                <td class="fw-medium"><?= e($dm['domain']) ?></td>
                <td><?= e($dm['registrar'] ?: 'manual') ?></td>
                <td><?= e(substr((string) ($dm['expiry_date'] ?? '—'), 0, 10)) ?></td>
                <td><span class="badge text-bg-light border"><?= e($dm['status']) ?></span></td>
                <td class="text-end"><a href="<?= e(admin_url("clients/{$cid}?tab=domains&domain_id=" . $dm['id'])) ?>" class="btn btn-sm btn-outline-secondary py-0">Edit</a></td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($domains)): ?><tr><td colspan="6" class="text-center text-secondary py-3">No domains registered.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="card">
      <div class="card-header"><h3 class="card-title mb-0">Recent Emails</h3></div>
      <div class="table-responsive">
        <table class="table table-sm mb-0">
          <thead><tr><th>Date</th><th>Subject</th><th>Status</th></tr></thead>
          <tbody>
            <?php foreach ($emails as $em): ?>
              <tr><td class="small"><?= e(substr((string) $em['created_at'], 0, 16)) ?></td><td><?= e($em['subject']) ?></td><td><span class="badge text-bg-light border"><?= e($em['status']) ?></span></td></tr>
            <?php endforeach; ?>
            <?php if (empty($emails)): ?><tr><td colspan="3" class="text-center text-secondary py-3">No emails sent yet.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<script>
document.getElementById('bb-summary-email-tpl')?.addEventListener('change', function () {
  const customBox = document.getElementById('bb-summary-custom-email');
  if (customBox) customBox.style.display = this.value === '__custom__' ? '' : 'none';
});
</script>
