<?php
ob_start();
$cid = (int) $client['id'];
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
  <h1 class="h5 fw-semibold mb-0">Client Profile</h1>
  <div class="d-flex align-items-center gap-2">
    <select class="form-select form-select-sm" style="min-width:220px;" onchange="if(this.value) location.href=this.value;">
      <?php foreach (($allClients ?? []) as $ac): ?>
        <option value="<?= e(admin_url('clients/' . $ac['id'] . '?tab=' . $activeTab)) ?>" <?= (int) $ac['id'] === $cid ? 'selected' : '' ?>>
          <?= e($ac['first_name'] . ' ' . $ac['last_name'] . ' - #' . $ac['id']) ?>
        </option>
      <?php endforeach; ?>
    </select>
    <a href="<?= e(admin_url('orders/add?client_id=' . $cid)) ?>" class="btn btn-primary btn-sm text-nowrap">+ New Order</a>
  </div>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<!-- WHMCS 1:1 14 Client Profile Tabs (Priority-Plus, Zero Scrollbar) -->
<div class="bb-tabs-wrap">
  <ul class="nav nav-tabs">
    <?php foreach ($tabs as $key => $label): ?>
      <li class="nav-item">
        <a class="nav-link <?= $activeTab === $key ? 'active fw-medium' : '' ?>" href="<?= e(admin_url("clients/{$cid}?tab={$key}")) ?>">
          <?= e($label) ?>
        </a>
      </li>
    <?php endforeach; ?>
  </ul>
  <div class="dropdown bb-tabs-more d-none pb-1">
    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-label="More Tabs"></button>
    <ul class="dropdown-menu dropdown-menu-end bb-tabs-more-menu"></ul>
  </div>
</div>

<?php if ($activeTab === 'summary'): ?>
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 small">
    <div class="fw-semibold fs-6">#<?= $cid ?> — <?= e($client['first_name'] . ' ' . $client['last_name']) ?></div>
    <form method="post" action="<?= e(admin_url("clients/{$cid}/action")) ?>" class="d-flex flex-wrap gap-3 align-items-center m-0">
      <?= \App\Core\Csrf::field() ?>
      <button type="submit" name="action" value="toggle_tax" class="btn btn-link btn-sm p-0 text-decoration-none">
        Exempt from Tax: <strong><?= !empty($client['tax_exempt']) ? 'Yes' : 'No' ?></strong>
      </button>
      <span class="text-secondary">Status: <span class="badge bg-success-lt"><?= e($client['status']) ?></span></span>
    </form>
  </div>

  <!-- WHMCS 1:1 4-Column Summary Grid -->
  <div class="row g-3">
    <!-- Col 1: Clients Information -->
    <div class="col-12 col-md-6 col-xl-3">
      <div class="card h-100">
        <div class="card-header"><h3 class="card-title">Clients Information</h3></div>
        <div class="card-body small">
          <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-secondary">First Name</span><span><?= e($client['first_name']) ?></span></div>
          <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-secondary">Last Name</span><span><?= e($client['last_name']) ?></span></div>
          <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-secondary">Company</span><span><?= e($client['company_name'] ?: '-') ?></span></div>
          <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-secondary">Email</span><span class="text-truncate ms-2"><?= e($client['email']) ?></span></div>
          <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-secondary">Address</span><span class="text-end"><?= e($client['address1'] ?: '-') ?></span></div>
          <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-secondary">City / State</span><span><?= e(trim($client['city'] . ' ' . $client['state']) ?: '-') ?></span></div>
          <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-secondary">Country</span><span><?= e($client['country']) ?></span></div>
          <div class="d-flex justify-content-between py-1"><span class="text-secondary">Phone</span><span><?= e($client['phone'] ?: '-') ?></span></div>
        </div>
      </div>
    </div>

    <!-- Col 2: Invoices/Billing -->
    <div class="col-12 col-md-6 col-xl-3">
      <div class="card h-100">
        <div class="card-header"><h3 class="card-title">Invoices/Billing</h3></div>
        <div class="card-body small">
          <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-secondary">Paid</span><strong><?= (int) $summaryStats['paid_invoices'] ?></strong></div>
          <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-secondary">Draft</span><strong><?= (int) $summaryStats['draft_invoices'] ?></strong></div>
          <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-secondary">Unpaid/Due</span><strong class="text-danger"><?= (int) $summaryStats['unpaid_invoices'] ?></strong></div>
          <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-secondary">Cancelled</span><strong><?= (int) $summaryStats['cancelled_invoices'] ?></strong></div>
          <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-secondary">Refunded</span><strong><?= (int) $summaryStats['refunded_invoices'] ?></strong></div>
          <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-secondary">Gross Revenue</span><strong class="text-success"><?= e(format_currency($summaryStats['total_paid'])) ?></strong></div>
          <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-secondary">Net Income</span><strong><?= e(format_currency($summaryStats['total_paid'] - $summaryStats['total_out'])) ?></strong></div>
          <div class="d-flex justify-content-between py-1 mb-2"><span class="text-secondary">Credit Balance</span><strong><?= e(format_currency($client['credit'])) ?></strong></div>
          <div class="d-flex flex-column gap-1">
            <a href="<?= e(admin_url("billing/invoices/new?client_id={$cid}")) ?>" class="text-decoration-none"><i class="bi bi-file-earmark-plus me-1"></i>Create Invoice</a>
            <a href="<?= e(admin_url("clients/{$cid}?tab=billable")) ?>" class="text-decoration-none"><i class="bi bi-receipt me-1"></i>Add Billable Item</a>
            <a href="<?= e(admin_url("clients/{$cid}?tab=quotes")) ?>" class="text-decoration-none"><i class="bi bi-file-text me-1"></i>Create New Quote</a>
          </div>
        </div>
      </div>
    </div>

    <!-- Col 3: Products/Services -->
    <div class="col-12 col-md-6 col-xl-3">
      <div class="card h-100">
        <div class="card-header"><h3 class="card-title">Products/Services</h3></div>
        <div class="card-body small">
          <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-secondary">Active Services</span><strong><?= (int) $summaryStats['active_services'] ?> (<?= (int) $summaryStats['total_services'] ?> Total)</strong></div>
          <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-secondary">Domains</span><strong><?= (int) $summaryStats['domains_count'] ?></strong></div>
          <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-secondary">Quotes</span><strong><?= (int) $summaryStats['quotes_count'] ?></strong></div>
          <div class="d-flex justify-content-between py-1 mb-3"><span class="text-secondary">Open Tickets</span><strong><?= (int) $summaryStats['open_tickets'] ?></strong></div>
          <div class="d-flex flex-column gap-1">
            <a href="<?= e(admin_url('orders')) ?>" class="text-decoration-none"><i class="bi bi-list-ul me-1"></i>View Orders</a>
            <a href="<?= e(admin_url("orders/add?client_id={$cid}")) ?>" class="text-decoration-none"><i class="bi bi-cart-plus me-1"></i>Add New Order</a>
          </div>
        </div>
      </div>
    </div>

    <!-- Col 4: Other Actions & Send Email -->
    <div class="col-12 col-md-6 col-xl-3">
      <div class="card mb-3">
        <div class="card-header"><h3 class="card-title">Other Actions</h3></div>
        <div class="card-body small d-flex flex-column gap-1">
          <a href="<?= e(admin_url("clients/{$cid}?tab=invoices")) ?>" class="text-decoration-none"><i class="bi bi-file-earmark-spreadsheet me-1"></i>View Account Statement</a>
          <a href="<?= e(admin_url('support/tickets/open')) ?>" class="text-decoration-none"><i class="bi bi-life-preserver me-1"></i>Open New Support Ticket</a>
          <a href="<?= e(admin_url("clients/{$cid}?tab=tickets")) ?>" class="text-decoration-none"><i class="bi bi-chat-left-text me-1"></i>View all Support Tickets</a>
          <form method="post" action="<?= e(admin_url("clients/{$cid}/action")) ?>" class="m-0">
            <?= \App\Core\Csrf::field() ?>
            <div class="mb-1">
              <button type="submit" name="action" value="login_as_client" class="btn btn-link btn-sm p-0 text-decoration-none"><i class="bi bi-box-arrow-in-right me-1"></i>Login as Client</button>
            </div>
            <?php if (empty($summaryStats['is_affiliate'])): ?>
              <button type="submit" name="action" value="activate_affiliate" class="btn btn-link btn-sm p-0 text-decoration-none"><i class="bi bi-share me-1"></i>Activate as Affiliate</button>
            <?php else: ?>
              <span class="text-success"><i class="bi bi-check-circle me-1"></i>Affiliate Active</span>
            <?php endif; ?>
            <div class="mt-1">
              <button type="submit" name="action" value="close_account" class="btn btn-link btn-sm p-0 text-danger text-decoration-none" onclick="return confirm('Close this client account?')"><i class="bi bi-slash-circle me-1"></i>Close Clients Account</button>
            </div>
          </form>
        </div>
      </div>

      <div class="card">
        <div class="card-header"><h3 class="card-title">Send Email</h3></div>
        <div class="card-body small">
          <form method="post" action="<?= e(admin_url("clients/{$cid}/action")) ?>">
            <?= \App\Core\Csrf::field() ?>
            <input type="hidden" name="action" value="send_email">
            <input type="text" name="email_subject" class="form-control form-control-sm mb-2" placeholder="Subject..." required>
            <textarea name="email_body" rows="2" class="form-control form-control-sm mb-2" placeholder="Message..." required></textarea>
            <button type="submit" class="btn btn-primary btn-sm w-100">Send Email</button>
          </form>
        </div>
      </div>
    </div>
  </div>

<?php elseif ($activeTab === 'profile'): ?>
  <div class="card">
    <div class="card-body">
      <form method="post" action="<?= e(admin_url("clients/{$cid}/profile")) ?>">
        <?= \App\Core\Csrf::field() ?>
        <div class="row g-3">
          <div class="col-md-6"><label class="form-label">First Name</label><input type="text" name="first_name" class="form-control" value="<?= e($client['first_name']) ?>" required></div>
          <div class="col-md-6"><label class="form-label">Last Name</label><input type="text" name="last_name" class="form-control" value="<?= e($client['last_name']) ?>"></div>
          <div class="col-md-6"><label class="form-label">Company Name</label><input type="text" name="company_name" class="form-control" value="<?= e($client['company_name']) ?>"></div>
          <div class="col-md-6"><label class="form-label">Email Address</label><input type="email" name="email" class="form-control" value="<?= e($client['email']) ?>" required></div>
          <div class="col-md-6"><label class="form-label">Address 1</label><input type="text" name="address1" class="form-control" value="<?= e($client['address1']) ?>"></div>
          <div class="col-md-6"><label class="form-label">Address 2</label><input type="text" name="address2" class="form-control" value="<?= e($client['address2']) ?>"></div>
          <div class="col-md-4"><label class="form-label">City</label><input type="text" name="city" class="form-control" value="<?= e($client['city']) ?>"></div>
          <div class="col-md-4"><label class="form-label">State/Region</label><input type="text" name="state" class="form-control" value="<?= e($client['state']) ?>"></div>
          <div class="col-md-4"><label class="form-label">Postcode</label><input type="text" name="postcode" class="form-control" value="<?= e($client['postcode']) ?>"></div>
          <div class="col-md-3"><label class="form-label">Country</label><input type="text" name="country" class="form-control" value="<?= e($client['country']) ?>" maxlength="2"></div>
          <div class="col-md-3"><label class="form-label">Phone</label><input type="text" name="phone" class="form-control" value="<?= e($client['phone']) ?>"></div>
          <div class="col-md-3"><label class="form-label">Credit Balance</label><input type="number" step="0.01" name="credit" class="form-control" value="<?= e((string) $client['credit']) ?>"></div>
          <div class="col-md-3">
            <label class="form-label">Status</label>
            <select name="status" class="form-select">
              <?php foreach (['Active', 'Inactive', 'Closed'] as $st): ?>
                <option value="<?= e($st) ?>" <?= $client['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">New Password (leave blank to keep current)</label>
            <input type="password" name="new_password" class="form-control" minlength="6" placeholder="Enter new client password...">
          </div>
        </div>
        <div class="mt-4 d-flex justify-content-end"><button type="submit" class="btn btn-primary">Save Changes</button></div>
      </form>
    </div>
  </div>

<?php elseif ($activeTab === 'users'): ?>
  <div class="row g-3">
    <div class="col-lg-7">
      <div class="card">
        <div class="card-header"><h3 class="card-title">Associated Users</h3></div>
        <div class="table-responsive">
          <table class="table table-sm mb-0">
            <thead><tr><th>Name</th><th>Email Address</th><th>Role</th><th>Last Login</th></tr></thead>
            <tbody>
              <tr><td><?= e($client['first_name'] . ' ' . $client['last_name']) ?></td><td><?= e($client['email']) ?></td><td><span class="badge bg-success-lt">Owner</span></td><td><?= e($client['last_login_at'] ?: 'Never') ?></td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
    <div class="col-lg-5">
      <div class="card">
        <div class="card-header"><h3 class="card-title">Change Client Password</h3></div>
        <div class="card-body">
          <form method="post" action="<?= e(admin_url("clients/{$cid}/action")) ?>">
            <?= \App\Core\Csrf::field() ?>
            <input type="hidden" name="action" value="change_password">
            <div class="mb-3">
              <label class="form-label">New Password (min 6 chars)</label>
              <input type="password" name="new_password" class="form-control form-control-sm" minlength="6" required>
            </div>
            <button type="submit" class="btn btn-primary btn-sm">Update Password</button>
          </form>
        </div>
      </div>
    </div>
  </div>

<?php elseif ($activeTab === 'contacts'): ?>
  <div class="row g-3">
    <div class="col-lg-7">
      <div class="card">
        <div class="card-header"><h3 class="card-title">Contacts</h3></div>
        <div class="table-responsive">
          <table class="table table-sm mb-0">
            <thead><tr><th>Name</th><th>Email</th><th>Phone</th></tr></thead>
            <tbody>
              <?php foreach (($tabData['contacts'] ?? []) as $ct): ?>
                <tr><td><?= e($ct['first_name'] . ' ' . $ct['last_name']) ?></td><td><?= e($ct['email']) ?></td><td><?= e($ct['phone']) ?></td></tr>
              <?php endforeach; ?>
              <?php if (empty($tabData['contacts'])): ?><tr><td colspan="3" class="text-center text-secondary py-3">No contacts added.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
    <div class="col-lg-5">
      <div class="card">
        <div class="card-header"><h3 class="card-title">Add Contact</h3></div>
        <div class="card-body">
          <form method="post" action="<?= e(admin_url("clients/{$cid}/contacts")) ?>">
            <?= \App\Core\Csrf::field() ?>
            <div class="mb-2"><label class="form-label">First Name</label><input type="text" name="first_name" class="form-control" required></div>
            <div class="mb-2"><label class="form-label">Last Name</label><input type="text" name="last_name" class="form-control"></div>
            <div class="mb-2"><label class="form-label">Email</label><input type="email" name="email" class="form-control" required></div>
            <div class="mb-3"><label class="form-label">Phone</label><input type="text" name="phone" class="form-control"></div>
            <button type="submit" class="btn btn-primary btn-sm">Add Contact</button>
          </form>
        </div>
      </div>
    </div>
  </div>

<?php elseif ($activeTab === 'services'): ?>
  <div class="card">
    <div class="card-header"><h3 class="card-title">Products / Services</h3></div>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead><tr><th>ID</th><th>Product</th><th>Domain</th><th>Server</th><th>Amount</th><th>Next Due</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach (($tabData['services'] ?? []) as $s): ?>
            <tr>
              <td><a href="<?= e(admin_url('services/' . $s['id'])) ?>">#<?= (int) $s['id'] ?></a></td>
              <td><?= e($s['product_name'] ?? 'Service') ?></td>
              <td><?= e($s['domain']) ?></td>
              <td><?= e($s['server_name'] ?? '-') ?></td>
              <td><?= e(format_currency($s['amount'])) ?> (<?= e($s['billing_cycle']) ?>)</td>
              <td><?= e((string) $s['next_due_date']) ?></td>
              <td><span class="badge text-bg-light border"><?= e($s['status']) ?></span></td>
            </tr>
          <?php endforeach; ?>
          <?php if (empty($tabData['services'])): ?><tr><td colspan="7" class="text-center text-secondary py-3">No services found.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

<?php elseif ($activeTab === 'domains'): ?>
  <div class="row g-3">
    <div class="col-lg-8">
      <div class="card">
        <div class="card-header"><h3 class="card-title">Domains</h3></div>
        <div class="table-responsive">
          <table class="table table-sm mb-0">
            <thead><tr><th>Domain</th><th>Registrar</th><th>Amount</th><th>Expiry</th><th>Status</th></tr></thead>
            <tbody>
              <?php foreach (($tabData['domains'] ?? []) as $d): ?>
                <tr><td class="fw-medium"><?= e($d['domain']) ?></td><td><?= e($d['registrar']) ?></td><td><?= e(format_currency($d['recurring_amount'])) ?></td><td><?= e((string) $d['expiry_date']) ?></td><td><span class="badge text-bg-light border"><?= e($d['status']) ?></span></td></tr>
              <?php endforeach; ?>
              <?php if (empty($tabData['domains'])): ?><tr><td colspan="5" class="text-center text-secondary py-3">No domains registered.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
    <div class="col-lg-4">
      <div class="card">
        <div class="card-header"><h3 class="card-title">Add Domain</h3></div>
        <div class="card-body">
          <form method="post" action="<?= e(admin_url("clients/{$cid}/action")) ?>">
            <?= \App\Core\Csrf::field() ?>
            <input type="hidden" name="action" value="add_domain">
            <div class="mb-2"><label class="form-label">Domain Name</label><input type="text" name="domain" class="form-control" placeholder="example.com" required></div>
            <div class="mb-3"><label class="form-label">Recurring Amount</label><input type="number" step="0.01" name="amount" class="form-control" value="12.99"></div>
            <button type="submit" class="btn btn-primary btn-sm">Add Domain</button>
          </form>
        </div>
      </div>
    </div>
  </div>

<?php elseif ($activeTab === 'billable'): ?>
  <div class="row g-3">
    <div class="col-lg-8">
      <div class="card">
        <div class="card-header"><h3 class="card-title">Billable Items</h3></div>
        <div class="table-responsive">
          <table class="table table-sm mb-0">
            <thead><tr><th>Description</th><th>Amount</th><th>Status</th></tr></thead>
            <tbody>
              <?php foreach (($tabData['billable'] ?? []) as $bi): ?>
                <tr><td><?= e($bi['description']) ?></td><td><?= e(format_currency($bi['amount'])) ?></td><td><span class="badge text-bg-light border"><?= e($bi['invoice_action']) ?></span></td></tr>
              <?php endforeach; ?>
              <?php if (empty($tabData['billable'])): ?><tr><td colspan="3" class="text-center text-secondary py-3">No billable items.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
    <div class="col-lg-4">
      <div class="card">
        <div class="card-header"><h3 class="card-title">Add Billable Item</h3></div>
        <div class="card-body">
          <form method="post" action="<?= e(admin_url("clients/{$cid}/action")) ?>">
            <?= \App\Core\Csrf::field() ?>
            <input type="hidden" name="action" value="add_billable">
            <div class="mb-2"><label class="form-label">Description</label><input type="text" name="description" class="form-control" required></div>
            <div class="mb-3"><label class="form-label">Amount</label><input type="number" step="0.01" name="amount" class="form-control" required></div>
            <button type="submit" class="btn btn-primary btn-sm">Add Item</button>
          </form>
        </div>
      </div>
    </div>
  </div>

<?php elseif ($activeTab === 'invoices'): ?>
  <div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
      <h3 class="card-title">Invoices</h3>
      <a href="<?= e(admin_url("billing/invoices/new?client_id={$cid}")) ?>" class="btn btn-primary btn-sm">Create Invoice</a>
    </div>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead><tr><th>Invoice #</th><th>Date Created</th><th>Due Date</th><th>Total</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach (($tabData['invoices'] ?? []) as $inv): ?>
            <tr>
              <td><a href="<?= e(admin_url('billing/invoices/' . $inv['id'])) ?>">#<?= e($inv['invoice_num'] ?: $inv['id']) ?></a></td>
              <td><?= e($inv['date_created']) ?></td>
              <td><?= e($inv['due_date']) ?></td>
              <td><?= e(format_currency($inv['total'])) ?></td>
              <td><span class="badge text-bg-light border"><?= e($inv['status']) ?></span></td>
            </tr>
          <?php endforeach; ?>
          <?php if (empty($tabData['invoices'])): ?><tr><td colspan="5" class="text-center text-secondary py-3">No invoices found.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

<?php elseif ($activeTab === 'quotes'): ?>
  <div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
      <h3 class="card-title">Quotes</h3>
      <a href="<?= e(admin_url("billing/quotes/new?client_id={$cid}")) ?>" class="btn btn-primary btn-sm">Create Quote</a>
    </div>
    <div class="table-responsive">
      <table class="table table-sm mb-0">
        <thead><tr><th>Subject</th><th>Total</th><th>Valid Until</th><th>Stage</th></tr></thead>
        <tbody>
          <?php foreach (($tabData['quotes'] ?? []) as $qt): ?>
            <tr><td><?= e($qt['subject']) ?></td><td><?= e(format_currency($qt['total'])) ?></td><td><?= e((string) $qt['valid_until']) ?></td><td><span class="badge text-bg-light border"><?= e($qt['stage']) ?></span></td></tr>
          <?php endforeach; ?>
          <?php if (empty($tabData['quotes'])): ?><tr><td colspan="4" class="text-center text-secondary py-3">No quotes found.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

<?php elseif ($activeTab === 'transactions'): ?>
  <div class="card">
    <div class="card-header"><h3 class="card-title">Transactions</h3></div>
    <div class="table-responsive">
      <table class="table table-sm mb-0">
        <thead><tr><th>Date</th><th>Gateway</th><th>Transaction ID</th><th>Description</th><th>Amount In</th><th>Amount Out</th></tr></thead>
        <tbody>
          <?php foreach (($tabData['transactions'] ?? []) as $tx): ?>
            <tr><td><?= e($tx['date']) ?></td><td><?= e($tx['gateway']) ?></td><td><?= e($tx['trans_id']) ?></td><td><?= e($tx['description']) ?></td><td class="text-success"><?= e(format_currency($tx['amount_in'])) ?></td><td class="text-danger"><?= e(format_currency($tx['amount_out'])) ?></td></tr>
          <?php endforeach; ?>
          <?php if (empty($tabData['transactions'])): ?><tr><td colspan="6" class="text-center text-secondary py-3">No transactions found.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

<?php elseif ($activeTab === 'tickets'): ?>
  <div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
      <h3 class="card-title">Support Tickets</h3>
      <a href="<?= e(admin_url('support/tickets/open')) ?>" class="btn btn-primary btn-sm">Open Ticket</a>
    </div>
    <div class="table-responsive">
      <table class="table table-sm mb-0">
        <thead><tr><th>Ticket #</th><th>Department</th><th>Subject</th><th>Priority</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach (($tabData['tickets'] ?? []) as $tk): ?>
            <tr><td><a href="<?= e(admin_url('support/tickets/' . $tk['id'])) ?>">#<?= e($tk['tid']) ?></a></td><td><?= e($tk['department_name'] ?? 'Support') ?></td><td><?= e($tk['subject']) ?></td><td><?= e($tk['priority']) ?></td><td><span class="badge text-bg-light border"><?= e($tk['status']) ?></span></td></tr>
          <?php endforeach; ?>
          <?php if (empty($tabData['tickets'])): ?><tr><td colspan="5" class="text-center text-secondary py-3">No tickets for this client.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

<?php elseif ($activeTab === 'emails'): ?>
  <div class="card">
    <div class="card-header"><h3 class="card-title">Email History</h3></div>
    <div class="table-responsive">
      <table class="table table-sm mb-0">
        <thead><tr><th>Date</th><th>Subject</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach (($tabData['emails'] ?? []) as $em): ?>
            <tr><td><?= e($em['created_at']) ?></td><td><?= e($em['subject']) ?></td><td><span class="badge text-bg-light border"><?= e($em['status']) ?></span></td></tr>
          <?php endforeach; ?>
          <?php if (empty($tabData['emails'])): ?><tr><td colspan="3" class="text-center text-secondary py-3">No emails sent yet.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

<?php elseif ($activeTab === 'notes'): ?>
  <div class="card">
    <div class="card-header"><h3 class="card-title">Client Notes</h3></div>
    <div class="card-body">
      <form method="post" action="<?= e(admin_url("clients/{$cid}/notes")) ?>">
        <?= \App\Core\Csrf::field() ?>
        <textarea name="notes" rows="6" class="form-control mb-3"><?= e($client['notes'] ?? '') ?></textarea>
        <button type="submit" class="btn btn-primary btn-sm">Save Notes</button>
      </form>
    </div>
  </div>

<?php elseif ($activeTab === 'log'): ?>
  <div class="card">
    <div class="card-header"><h3 class="card-title">Client Activity Log</h3></div>
    <div class="table-responsive">
      <table class="table table-sm mb-0">
        <thead><tr><th>Date</th><th>Description</th><th>IP Address</th></tr></thead>
        <tbody>
          <?php foreach (($tabData['logs'] ?? []) as $lg): ?>
            <tr><td><?= e($lg['created_at']) ?></td><td><?= e($lg['description']) ?></td><td><?= e($lg['ip_address']) ?></td></tr>
          <?php endforeach; ?>
          <?php if (empty($tabData['logs'])): ?><tr><td colspan="3" class="text-center text-secondary py-3">No activity logs for this client.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
