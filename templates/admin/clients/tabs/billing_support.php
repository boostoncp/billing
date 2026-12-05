<?php
/** Remaining WHMCS Tabs: billable, invoices, quotes, transactions, tickets, emails, notes, log */
?>
<?php if ($activeTab === 'billable'): ?>
  <div class="row g-3">
    <div class="col-lg-8">
      <div class="card">
        <div class="card-header"><h3 class="card-title mb-0">Billable Items</h3></div>
        <form method="post" action="<?= e(admin_url("clients/{$cid}/action")) ?>">
          <?= \App\Core\Csrf::field() ?>
          <input type="hidden" name="action" value="invoice_billable">
          <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
              <thead><tr><th width="28"></th><th>Description</th><th>Cycle</th><th>Amount</th><th>Status</th><th></th></tr></thead>
              <tbody>
                <?php foreach (($tabData['billable'] ?? []) as $bi): ?>
                  <tr>
                    <td><input type="checkbox" name="bi_ids[]" value="<?= (int) $bi['id'] ?>" class="form-check-input"></td>
                    <td><?= e($bi['description']) ?></td>
                    <td><?= e($bi['recur']) ?></td>
                    <td><?= e(format_currency($bi['amount'])) ?></td>
                    <td><span class="badge text-bg-light border"><?= e($bi['invoice_action']) ?></span></td>
                    <td class="text-end">
                      <button type="submit" name="action" value="delete_billable" onclick="this.form.billable_id.value=<?= (int) $bi['id'] ?>;return confirm('Delete item?')" class="btn btn-sm btn-outline-danger py-0">&times;</button>
                    </td>
                  </tr>
                <?php endforeach; ?>
                <?php if (empty($tabData['billable'])): ?><tr><td colspan="6" class="text-center text-secondary py-3">No billable items.</td></tr><?php endif; ?>
              </tbody>
            </table>
          </div>
          <input type="hidden" name="billable_id" value="0">
          <?php if (!empty($tabData['billable'])): ?>
            <div class="card-footer py-2"><button type="submit" class="btn btn-sm btn-primary">Invoice Selected Items</button></div>
          <?php endif; ?>
        </form>
      </div>
    </div>
    <div class="col-lg-4">
      <div class="card">
        <div class="card-header"><h3 class="card-title mb-0">Add Billable Item</h3></div>
        <div class="card-body">
          <form method="post" action="<?= e(admin_url("clients/{$cid}/action")) ?>">
            <?= \App\Core\Csrf::field() ?>
            <input type="hidden" name="action" value="add_billable">
            <div class="mb-2"><label class="form-label small">Description *</label><input type="text" name="description" class="form-control form-control-sm" required></div>
            <div class="mb-2"><label class="form-label small">Amount *</label><input type="number" step="0.01" name="amount" class="form-control form-control-sm" required></div>
            <div class="mb-2">
              <label class="form-label small">Recur Cycle</label>
              <select name="recur" class="form-select form-select-sm"><option>One Time</option><option>Monthly</option><option>Quarterly</option><option>Annually</option></select>
            </div>
            <div class="mb-3">
              <label class="form-label small">Invoice Action</label>
              <select name="invoice_action" class="form-select form-select-sm"><option value="no_invoice">Don't Invoice</option><option value="next_cron">Invoice on Next Cron</option></select>
            </div>
            <button type="submit" class="btn btn-primary btn-sm w-100">Add Item</button>
          </form>
        </div>
      </div>
    </div>
  </div>

<?php elseif ($activeTab === 'invoices'): ?>
  <div class="card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
      <div class="d-flex flex-wrap align-items-center gap-1">
        <?php $sf = $tabData['statusFilter'] ?? ''; foreach (['' => 'All', 'Paid' => 'Paid', 'Unpaid' => 'Unpaid', 'Overdue' => 'Overdue', 'Cancelled' => 'Cancelled'] as $stK => $stL): ?>
          <a href="<?= e(admin_url("clients/{$cid}?tab=invoices" . ($stK !== '' ? "&status={$stK}" : ''))) ?>" class="btn btn-sm <?= $sf === $stK ? 'btn-primary' : 'btn-outline-secondary' ?>"><?= e($stL) ?></a>
        <?php endforeach; ?>
      </div>
      <a href="<?= e(admin_url("billing/invoices/new?client_id={$cid}")) ?>" class="btn btn-primary btn-sm">+ Create Invoice</a>
    </div>
    <form method="post" action="<?= e(admin_url("clients/{$cid}/action")) ?>">
      <?= \App\Core\Csrf::field() ?>
      <input type="hidden" name="action" value="bulk_invoices">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead><tr><th width="28"></th><th>Invoice #</th><th>Invoice Date</th><th>Due Date</th><th>Total</th><th>Method</th><th>Status</th><th class="text-end">Print</th></tr></thead>
          <tbody>
            <?php foreach (($tabData['invoices'] ?? []) as $inv): ?>
              <tr>
                <td><input type="checkbox" name="inv_ids[]" value="<?= (int) $inv['id'] ?>" class="form-check-input"></td>
                <td><a href="<?= e(admin_url('billing/invoices/' . $inv['id'])) ?>">#<?= e($inv['invoice_num'] ?: $inv['id']) ?></a></td>
                <td><?= e($inv['date_created']) ?></td>
                <td><?= e($inv['due_date']) ?></td>
                <td class="fw-medium"><?= e(format_currency($inv['total'])) ?></td>
                <td><?= e(ucfirst((string) ($inv['payment_method'] ?: '—'))) ?></td>
                <td><span class="badge <?= $inv['status'] === 'Paid' ? 'bg-success-lt' : ($inv['status'] === 'Unpaid' ? 'bg-danger-subtle text-danger' : 'text-bg-light border') ?>"><?= e($inv['status']) ?></span></td>
                <td class="text-end"><a href="<?= e(admin_url('billing/invoices/' . $inv['id'] . '/print')) ?>" target="_blank" class="btn btn-sm btn-outline-secondary py-0"><i class="bi bi-printer"></i></a></td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($tabData['invoices'])): ?><tr><td colspan="8" class="text-center text-secondary py-3">No invoices found.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
      <?php if (!empty($tabData['invoices'])): ?>
        <div class="card-footer d-flex align-items-center gap-2 py-2">
          <span class="small text-secondary">With Selected:</span>
          <select name="bulk_action" class="form-select form-select-sm" style="width:auto;">
            <option value="Paid">Mark Paid</option>
            <option value="Unpaid">Mark Unpaid</option>
            <option value="Cancelled">Mark Cancelled</option>
            <option value="duplicate">Duplicate Invoice</option>
            <option value="send_reminder">Send Reminder</option>
            <option value="delete">Delete</option>
          </select>
          <button type="submit" class="btn btn-sm btn-outline-primary">Apply</button>
        </div>
      <?php endif; ?>
    </form>
  </div>

<?php elseif ($activeTab === 'quotes'): ?>
  <div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
      <h3 class="card-title mb-0">Quotes</h3>
      <a href="<?= e(admin_url("billing/quotes/new?client_id={$cid}")) ?>" class="btn btn-primary btn-sm">+ Create Quote</a>
    </div>
    <div class="table-responsive">
      <table class="table table-sm align-middle mb-0">
        <thead><tr><th>Quote #</th><th>Subject</th><th>Total</th><th>Valid Until</th><th>Stage</th><th class="text-end">Action</th></tr></thead>
        <tbody>
          <?php foreach (($tabData['quotes'] ?? []) as $qt): ?>
            <tr>
              <td>#<?= (int) $qt['id'] ?></td>
              <td><?= e($qt['subject']) ?></td>
              <td><?= e(format_currency($qt['total'])) ?></td>
              <td><?= e((string) $qt['valid_until']) ?></td>
              <td><span class="badge text-bg-light border"><?= e($qt['stage']) ?></span></td>
              <td class="text-end">
                <form method="post" action="<?= e(admin_url("clients/{$cid}/action")) ?>" class="m-0">
                  <?= \App\Core\Csrf::field() ?>
                  <input type="hidden" name="action" value="convert_quote">
                  <input type="hidden" name="quote_id" value="<?= (int) $qt['id'] ?>">
                  <button type="submit" class="btn btn-sm btn-outline-primary py-0">Convert to Invoice</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (empty($tabData['quotes'])): ?><tr><td colspan="6" class="text-center text-secondary py-3">No quotes found.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

<?php elseif ($activeTab === 'transactions'): ?>
  <div class="row g-3 mb-3">
    <div class="col-md-4"><div class="card"><div class="card-body py-2"><div class="small text-secondary">Total In</div><div class="fs-5 fw-semibold text-success"><?= e(format_currency($summaryStats['total_paid'])) ?></div></div></div></div>
    <div class="col-md-4"><div class="card"><div class="card-body py-2"><div class="small text-secondary">Total Out</div><div class="fs-5 fw-semibold text-danger"><?= e(format_currency($summaryStats['total_out'])) ?></div></div></div></div>
    <div class="col-md-4"><div class="card"><div class="card-body py-2"><div class="small text-secondary">Net Balance</div><div class="fs-5 fw-semibold"><?= e(format_currency($summaryStats['total_paid'] - $summaryStats['total_out'])) ?></div></div></div></div>
  </div>
  <div class="row g-3">
    <div class="col-lg-8">
      <div class="card">
        <div class="card-header"><h3 class="card-title mb-0">Transactions</h3></div>
        <div class="table-responsive">
          <table class="table table-sm align-middle mb-0">
            <thead><tr><th>Date</th><th>Gateway</th><th>Trans ID</th><th>Description</th><th>In</th><th>Out</th><th></th></tr></thead>
            <tbody>
              <?php foreach (($tabData['transactions'] ?? []) as $tx): ?>
                <tr>
                  <td class="small"><?= e(substr((string) $tx['date'], 0, 16)) ?></td>
                  <td><?= e($tx['gateway']) ?></td>
                  <td><code><?= e($tx['trans_id']) ?></code></td>
                  <td><?= e($tx['description']) ?></td>
                  <td class="text-success"><?= e(format_currency($tx['amount_in'])) ?></td>
                  <td class="text-danger"><?= e(format_currency($tx['amount_out'])) ?></td>
                  <td class="text-end">
                    <form method="post" action="<?= e(admin_url("clients/{$cid}/action")) ?>" class="m-0" onsubmit="return confirm('Delete transaction?')">
                      <?= \App\Core\Csrf::field() ?>
                      <input type="hidden" name="action" value="delete_transaction">
                      <input type="hidden" name="transaction_id" value="<?= (int) $tx['id'] ?>">
                      <button type="submit" class="btn btn-sm btn-outline-danger py-0">&times;</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
              <?php if (empty($tabData['transactions'])): ?><tr><td colspan="7" class="text-center text-secondary py-3">No transactions found.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
    <div class="col-lg-4">
      <div class="card">
        <div class="card-header"><h3 class="card-title mb-0">Add Transaction</h3></div>
        <div class="card-body">
          <form method="post" action="<?= e(admin_url("clients/{$cid}/action")) ?>">
            <?= \App\Core\Csrf::field() ?>
            <input type="hidden" name="action" value="add_transaction">
            <div class="mb-2">
              <label class="form-label small">Gateway</label>
              <select name="gateway" class="form-select form-select-sm">
                <?php foreach (($tabData['gateways'] ?? ['banktransfer']) as $gw): ?>
                  <option value="<?= e($gw) ?>"><?= e(ucfirst($gw)) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="mb-2"><label class="form-label small">Transaction ID</label><input type="text" name="trans_id" class="form-control form-control-sm" placeholder="Auto if blank"></div>
            <div class="mb-2"><label class="form-label small">Description</label><input type="text" name="description" class="form-control form-control-sm" value="Manual Payment"></div>
            <div class="row g-2 mb-3">
              <div class="col-6"><label class="form-label small">Amount In</label><input type="number" step="0.01" name="amount_in" class="form-control form-control-sm" value="0.00"></div>
              <div class="col-6"><label class="form-label small">Amount Out</label><input type="number" step="0.01" name="amount_out" class="form-control form-control-sm" value="0.00"></div>
            </div>
            <button type="submit" class="btn btn-primary btn-sm w-100">Add Transaction</button>
          </form>
        </div>
      </div>
    </div>
  </div>

<?php elseif ($activeTab === 'tickets'): ?>
  <div class="row g-3 mb-3">
    <div class="col-6 col-md-3"><div class="card"><div class="card-body py-2"><div class="small text-secondary">This Month</div><div class="fs-5 fw-semibold"><?= (int) ($tabData['this_month'] ?? 0) ?></div></div></div></div>
    <div class="col-6 col-md-3"><div class="card"><div class="card-body py-2"><div class="small text-secondary">This Year</div><div class="fs-5 fw-semibold"><?= (int) ($tabData['this_year'] ?? 0) ?></div></div></div></div>
    <div class="col-6 col-md-3"><div class="card"><div class="card-body py-2"><div class="small text-secondary">Open Tickets</div><div class="fs-5 fw-semibold text-warning"><?= (int) $summaryStats['open_tickets'] ?></div></div></div></div>
    <div class="col-6 col-md-3"><div class="card"><div class="card-body py-2"><div class="small text-secondary">Total Tickets</div><div class="fs-5 fw-semibold"><?= (int) $summaryStats['total_tickets'] ?></div></div></div></div>
  </div>
  <div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
      <h3 class="card-title mb-0">Support Tickets</h3>
      <a href="<?= e(admin_url('support/tickets/open')) ?>" class="btn btn-primary btn-sm">+ Open Ticket</a>
    </div>
    <div class="table-responsive">
      <table class="table table-sm mb-0">
        <thead><tr><th>Ticket #</th><th>Department</th><th>Subject</th><th>Priority</th><th>Status</th><th>Last Reply</th></tr></thead>
        <tbody>
          <?php foreach (($tabData['tickets'] ?? []) as $tk): ?>
            <tr>
              <td><a href="<?= e(admin_url('support/tickets/' . $tk['id'])) ?>">#<?= e($tk['tid']) ?></a></td>
              <td><?= e($tk['department_name'] ?? 'Support') ?></td>
              <td><?= e($tk['subject']) ?></td>
              <td><?= e($tk['priority']) ?></td>
              <td><span class="badge text-bg-light border"><?= e($tk['status']) ?></span></td>
              <td class="small"><?= e(substr((string) ($tk['last_reply_at'] ?? $tk['created_at']), 0, 16)) ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if (empty($tabData['tickets'])): ?><tr><td colspan="6" class="text-center text-secondary py-3">No tickets for this client.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

<?php elseif ($activeTab === 'emails'): ?>
  <div class="card">
    <div class="card-header"><h3 class="card-title mb-0">Email History</h3></div>
    <div class="table-responsive">
      <table class="table table-sm align-middle mb-0">
        <thead><tr><th>Date</th><th>To</th><th>Subject</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
          <?php foreach (($tabData['emails'] ?? []) as $em): ?>
            <tr>
              <td class="small"><?= e($em['created_at']) ?></td>
              <td class="small"><?= e($em['to_email']) ?></td>
              <td class="fw-medium"><?= e($em['subject']) ?></td>
              <td><span class="badge <?= $em['status'] === 'sent' ? 'bg-success-lt' : 'bg-danger-subtle text-danger' ?>"><?= e($em['status']) ?></span></td>
              <td class="text-end text-nowrap">
                <form method="post" action="<?= e(admin_url("clients/{$cid}/action")) ?>" class="d-inline">
                  <?= \App\Core\Csrf::field() ?>
                  <input type="hidden" name="email_id" value="<?= (int) $em['id'] ?>">
                  <button type="submit" name="action" value="resend_email_log" class="btn btn-outline-primary btn-sm py-0 px-2" title="Resend Email"><i class="bi bi-arrow-repeat"></i></button>
                  <button type="submit" name="action" value="delete_email_log" class="btn btn-outline-danger btn-sm py-0 px-2" onclick="return confirm('Delete email log?')" title="Delete"><i class="bi bi-trash"></i></button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (empty($tabData['emails'])): ?><tr><td colspan="5" class="text-center text-secondary py-3">No emails sent yet.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

<?php elseif ($activeTab === 'notes'): ?>
  <div class="card">
    <div class="card-header"><h3 class="card-title mb-0">Client Notes</h3></div>
    <div class="card-body">
      <form method="post" action="<?= e(admin_url("clients/{$cid}/notes")) ?>">
        <?= \App\Core\Csrf::field() ?>
        <textarea name="notes" rows="7" class="form-control mb-3"><?= e($client['notes'] ?? '') ?></textarea>
        <button type="submit" class="btn btn-primary btn-sm">Save Notes</button>
      </form>
    </div>
  </div>

<?php elseif ($activeTab === 'log'): ?>
  <div class="card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
      <h3 class="card-title mb-0">Client Activity Log</h3>
      <form method="get" action="<?= e(admin_url("clients/{$cid}")) ?>" class="d-flex gap-2">
        <input type="hidden" name="tab" value="log">
        <input type="text" name="q" class="form-control form-control-sm" value="<?= e($tabData['logSearch'] ?? '') ?>" placeholder="Filter log entries...">
        <button type="submit" class="btn btn-sm btn-outline-primary">Filter</button>
      </form>
    </div>
    <div class="table-responsive">
      <table class="table table-sm mb-0">
        <thead><tr><th>Date</th><th>Description</th><th>IP Address</th></tr></thead>
        <tbody>
          <?php foreach (($tabData['logs'] ?? []) as $lg): ?>
            <tr><td class="small"><?= e($lg['created_at']) ?></td><td><?= e($lg['description']) ?></td><td><code><?= e($lg['ip_address']) ?></code></td></tr>
          <?php endforeach; ?>
          <?php if (empty($tabData['logs'])): ?><tr><td colspan="3" class="text-center text-secondary py-3">No activity logs for this client.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>
