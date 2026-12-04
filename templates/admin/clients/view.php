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
  <div class="row g-3">
    <div class="col-md-4">
      <div class="card h-100">
        <div class="card-header"><h3 class="card-title">Clients Information</h3></div>
        <div class="card-body small">
          <div class="mb-1"><strong>Name:</strong> <?= e($client['first_name'] . ' ' . $client['last_name']) ?></div>
          <?php if ($client['company_name'] !== ''): ?><div class="mb-1"><strong>Company:</strong> <?= e($client['company_name']) ?></div><?php endif; ?>
          <div class="mb-1"><strong>Email:</strong> <?= e($client['email']) ?></div>
          <div class="mb-1"><strong>Phone:</strong> <?= e($client['phone'] ?: 'N/A') ?></div>
          <div class="mb-1"><strong>Address:</strong> <?= e(trim($client['address1'] . ' ' . $client['city'] . ' ' . $client['country'])) ?></div>
          <div class="mb-1"><strong>Status:</strong> <span class="badge bg-success-lt"><?= e($client['status']) ?></span></div>
          <div><strong>Credit Balance:</strong> <?= e(format_currency($client['credit'])) ?></div>
        </div>
      </div>
    </div>

    <div class="col-md-4">
      <div class="card h-100">
        <div class="card-header"><h3 class="card-title">Invoices/Billing</h3></div>
        <div class="card-body small">
          <div class="d-flex justify-content-between py-1 border-bottom"><span>Paid Invoices</span><strong><?= (int) $summaryStats['paid_invoices'] ?></strong></div>
          <div class="d-flex justify-content-between py-1 border-bottom"><span>Unpaid/Overdue</span><strong class="text-danger"><?= (int) $summaryStats['unpaid_invoices'] ?></strong></div>
          <div class="d-flex justify-content-between py-1 border-bottom"><span>Total Paid</span><strong class="text-success"><?= e(format_currency($summaryStats['total_paid'])) ?></strong></div>
          <div class="mt-3 d-flex gap-2">
            <a href="<?= e(admin_url("billing/invoices/new?client_id={$cid}")) ?>" class="btn btn-sm btn-outline-primary">Create Invoice</a>
            <a href="<?= e(admin_url("clients/{$cid}?tab=invoices")) ?>" class="btn btn-sm btn-outline-secondary">View All</a>
          </div>
        </div>
      </div>
    </div>

    <div class="col-md-4">
      <div class="card h-100">
        <div class="card-header"><h3 class="card-title">Products/Services &amp; Support</h3></div>
        <div class="card-body small">
          <div class="d-flex justify-content-between py-1 border-bottom"><span>Active Services</span><strong><?= (int) $summaryStats['active_services'] ?></strong></div>
          <div class="d-flex justify-content-between py-1 border-bottom"><span>Open Tickets</span><strong><?= (int) $summaryStats['open_tickets'] ?></strong></div>
          <div class="mt-3 d-flex gap-2">
            <a href="<?= e(admin_url("orders/add?client_id={$cid}")) ?>" class="btn btn-sm btn-outline-primary">Add Order</a>
            <a href="<?= e(admin_url("clients/{$cid}?tab=services")) ?>" class="btn btn-sm btn-outline-secondary">Services</a>
          </div>
        </div>
      </div>
    </div>

    <div class="col-12">
      <div class="card">
        <div class="card-header"><h3 class="card-title">Recent Invoices</h3></div>
        <div class="table-responsive">
          <table class="table table-sm mb-0">
            <thead><tr><th>Invoice #</th><th>Date</th><th>Due Date</th><th>Total</th><th>Status</th></tr></thead>
            <tbody>
              <?php foreach (($tabData['recent_invoices'] ?? []) as $inv): ?>
                <tr>
                  <td><a href="<?= e(admin_url('billing/invoices/' . $inv['id'])) ?>">#<?= e($inv['invoice_num'] ?: $inv['id']) ?></a></td>
                  <td><?= e($inv['date_created']) ?></td>
                  <td><?= e($inv['due_date']) ?></td>
                  <td><?= e(format_currency($inv['total'])) ?></td>
                  <td><span class="badge text-bg-light border"><?= e($inv['status']) ?></span></td>
                </tr>
              <?php endforeach; ?>
              <?php if (empty($tabData['recent_invoices'])): ?>
                <tr><td colspan="5" class="text-center text-secondary py-3">No invoices yet.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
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
        </div>
        <div class="mt-4 d-flex justify-content-end"><button type="submit" class="btn btn-primary">Save Changes</button></div>
      </form>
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

<?php else: ?>
  <div class="card">
    <div class="card-body text-secondary small py-4 text-center">
      <?= e($tabs[$activeTab] ?? 'Section') ?> — ready for records.
    </div>
  </div>
<?php endif; ?>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
