<?php
ob_start();
$edit = $editing ?? null;
$types = [
    'general'   => 'General Messages',
    'product'   => 'Product/Service Messages',
    'invoice'   => 'Invoice Messages',
    'domain'    => 'Domain Messages',
    'support'   => 'Support Messages',
    'admin'     => 'Admin Messages',
    'affiliate' => 'Affiliate Messages',
];
$mergeGroups = [
    'Client / System' => [
        '{$client_name}'  => 'Full Client Name',
        '{$first_name}'   => 'First Name',
        '{$email}'        => 'Email Address',
        '{$company_name}' => 'Company Name',
        '{$system_url}'   => 'System URL',
        '{$signature}'    => 'Mail Signature',
        '{$date}'         => 'Current Date',
        '{$time}'         => 'Current Time',
    ],
    'Invoice / Order' => [
        '{$invoice_num}'    => 'Invoice #',
        '{$total}'          => 'Invoice Total',
        '{$amount}'         => 'Payment / Refund Amount',
        '{$due_date}'       => 'Due Date',
        '{$invoice_url}'    => 'Invoice Link URL',
        '{$gateway}'        => 'Payment Gateway',
        '{$trans_id}'       => 'Transaction ID',
        '{$order_num}'      => 'Order #',
        '{$order_details}'  => 'Order Item Summary',
        '{$order_amount}'   => 'Order Amount',
        '{$payment_method}' => 'Payment Method',
    ],
    'Product / Service' => [
        '{$product_name}'    => 'Product Name',
        '{$domain}'          => 'Domain Name',
        '{$username}'        => 'Service Username',
        '{$server_hostname}' => 'Server Hostname',
        '{$suspend_reason}'  => 'Suspend Reason',
        '{$cancel_type}'     => 'Cancellation Type',
    ],
    'Domain / Support / Quote' => [
        '{$reg_period}'  => 'Registration Years',
        '{$expiry_date}' => 'Expiry Date',
        '{$days_until}'  => 'Days Remaining',
        '{$domain_url}'  => 'Domain Manage URL',
        '{$tid}'         => 'Ticket ID',
        '{$subject}'     => 'Ticket / Quote Subject',
        '{$message}'     => 'Reply Body',
        '{$ticket_url}'  => 'Ticket Link URL',
        '{$quote_id}'    => 'Quote ID',
        '{$quote_url}'   => 'Quote Link URL',
        '{$valid_until}' => 'Quote Expiry Date',
    ],
];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0"><?= $edit ? 'Edit Email Template — ' . e($edit['name']) : 'Create New Email Template' ?></h1>
    <div class="small text-secondary">Configure sender headers, subject, and rich HTML message body with clickable merge fields.</div>
  </div>
  <div class="d-flex gap-2">
    <button type="button" id="bb-toggle-rte" class="btn btn-sm btn-outline-secondary">Disable Rich-Text Editor</button>
    <a href="<?= e(admin_url('setup/email-templates')) ?>" class="btn btn-sm btn-outline-secondary">&larr; Back to Email Templates</a>
  </div>
</div>

<form method="post" action="<?= e(admin_url('setup/email-templates')) ?>" id="bb-email-tpl-form">
  <?= \App\Core\Csrf::field() ?>
  <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">

  <div class="card mb-3">
    <div class="card-header py-2 d-flex justify-content-between align-items-center">
      <h3 class="card-title mb-0">Template Configuration</h3>
      <label class="form-check form-switch mb-0">
        <input type="checkbox" name="disabled" value="1" class="form-check-input" <?= !empty($edit['disabled']) ? 'checked' : '' ?>>
        <span class="form-check-label small">Disable Template</span>
      </label>
    </div>
    <div class="card-body">
      <div class="row g-3">
        <div class="col-md-4">
          <label class="form-label small">Category *</label>
          <select name="type" class="form-select form-select-sm">
            <?php foreach ($types as $tk => $tl): ?>
              <option value="<?= e($tk) ?>" <?= ($edit['type'] ?? 'general') === $tk ? 'selected' : '' ?>><?= e($tl) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-8">
          <label class="form-label small">Template Name *</label>
          <input type="text" name="name" class="form-control form-control-sm" value="<?= e($edit['name'] ?? '') ?>" placeholder="Unique template identifier" required>
        </div>
        <div class="col-md-4">
          <label class="form-label small">From Name (optional)</label>
          <input type="text" name="from_name" class="form-control form-control-sm" value="<?= e($edit['from_name'] ?? '') ?>" placeholder="<?= e($companyName ?? 'Booston Billing') ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label small">From Email (optional)</label>
          <input type="email" name="from_email" class="form-control form-control-sm" value="<?= e($edit['from_email'] ?? '') ?>" placeholder="Default system email">
        </div>
        <div class="col-md-4">
          <label class="form-label small">Copy To (comma-separated emails)</label>
          <input type="text" name="copy_to" class="form-control form-control-sm" value="<?= e($edit['copy_to'] ?? '') ?>" placeholder="audit@example.com">
        </div>
        <div class="col-md-9">
          <label class="form-label small">Subject *</label>
          <input type="text" name="subject" id="bb-tpl-subject" class="form-control form-control-sm" value="<?= e($edit['subject'] ?? '') ?>" required>
        </div>
        <div class="col-md-3 d-flex align-items-end">
          <label class="form-check mb-1">
            <input type="checkbox" name="plain_text" value="1" class="form-check-input" <?= !empty($edit['plain_text']) ? 'checked' : '' ?>>
            <span class="form-check-label small">Send as Plain-Text Only</span>
          </label>
        </div>
      </div>
    </div>
  </div>

  <!-- Rich-Text WYSIWYG Editor Card -->
  <div class="card mb-3">
    <div class="card-header py-2 d-flex flex-wrap align-items-center gap-1" id="bb-rte-toolbar">
      <select id="bb-rte-block" class="form-select form-select-sm" style="width:120px;">
        <option value="P">Paragraph</option>
        <option value="H2">Heading 2</option>
        <option value="H3">Heading 3</option>
        <option value="BLOCKQUOTE">Quote</option>
      </select>
      <div class="btn-group btn-group-sm">
        <button type="button" class="btn btn-outline-secondary bb-cmd" data-cmd="bold" title="Bold"><i class="bi bi-type-bold"></i></button>
        <button type="button" class="btn btn-outline-secondary bb-cmd" data-cmd="italic" title="Italic"><i class="bi bi-type-italic"></i></button>
        <button type="button" class="btn btn-outline-secondary bb-cmd" data-cmd="underline" title="Underline"><i class="bi bi-type-underline"></i></button>
        <button type="button" class="btn btn-outline-secondary bb-cmd" data-cmd="strikeThrough" title="Strikethrough"><i class="bi bi-type-strikethrough"></i></button>
      </div>
      <div class="btn-group btn-group-sm">
        <button type="button" class="btn btn-outline-secondary bb-cmd" data-cmd="justifyLeft" title="Align Left"><i class="bi bi-text-left"></i></button>
        <button type="button" class="btn btn-outline-secondary bb-cmd" data-cmd="justifyCenter" title="Align Center"><i class="bi bi-text-center"></i></button>
        <button type="button" class="btn btn-outline-secondary bb-cmd" data-cmd="justifyRight" title="Align Right"><i class="bi bi-text-right"></i></button>
      </div>
      <div class="btn-group btn-group-sm">
        <button type="button" class="btn btn-outline-secondary bb-cmd" data-cmd="insertUnorderedList" title="Bullet List"><i class="bi bi-list-ul"></i></button>
        <button type="button" class="btn btn-outline-secondary bb-cmd" data-cmd="insertOrderedList" title="Numbered List"><i class="bi bi-list-ol"></i></button>
        <button type="button" class="btn btn-outline-secondary bb-cmd" data-cmd="insertHorizontalRule" title="Divider Line">&mdash;</button>
      </div>
      <div class="btn-group btn-group-sm">
        <button type="button" class="btn btn-outline-secondary" id="bb-rte-link" title="Insert Link"><i class="bi bi-link-45deg"></i></button>
        <button type="button" class="btn btn-outline-secondary bb-cmd" data-cmd="unlink" title="Remove Link"><i class="bi bi-link"></i></button>
        <button type="button" class="btn btn-outline-secondary bb-cmd" data-cmd="removeFormat" title="Clear Formatting"><i class="bi bi-eraser"></i></button>
      </div>
      <div class="btn-group btn-group-sm ms-auto">
        <button type="button" class="btn btn-outline-secondary bb-cmd" data-cmd="undo" title="Undo"><i class="bi bi-arrow-counterclockwise"></i></button>
        <button type="button" class="btn btn-outline-secondary bb-cmd" data-cmd="redo" title="Redo"><i class="bi bi-arrow-clockwise"></i></button>
        <button type="button" class="btn btn-outline-primary" id="bb-rte-source" title="Toggle HTML Source">&lt;&gt; Source</button>
      </div>
    </div>

    <div class="card-body p-0">
      <div id="bb-rte-canvas"
           contenteditable="true"
           class="p-3 bg-body text-body"
           style="min-height:320px;outline:none;font-size:14px;line-height:1.6;overflow-y:auto;"><?= (string) ($edit['message'] ?? '<p>Dear {$client_name},</p><p><br></p><p>{$signature}</p>') ?></div>
      <textarea name="message"
                id="bb-rte-textarea"
                rows="15"
                class="form-control border-0 rounded-0 font-monospace d-none"
                style="min-height:320px;font-size:13px;"><?= e($edit['message'] ?? '<p>Dear {$client_name},</p><p><br></p><p>{$signature}</p>') ?></textarea>
    </div>

    <div class="card-footer d-flex justify-content-between align-items-center">
      <a href="<?= e(admin_url('setup/email-templates')) ?>" class="btn btn-sm btn-outline-secondary">Cancel</a>
      <button type="submit" class="btn btn-primary btn-sm px-4">Save Changes</button>
    </div>
  </div>
</form>

<!-- Grouped Available Merge Fields -->
<div class="card">
  <div class="card-header py-2 d-flex justify-content-between align-items-center">
    <h3 class="card-title mb-0">Available Merge Fields</h3>
    <span class="small text-secondary">Click any field to insert it into your message body (or Subject if focused)</span>
  </div>
  <div class="card-body">
    <div class="row g-3">
      <?php foreach ($mergeGroups as $gTitle => $fields): ?>
        <div class="col-md-6">
          <div class="small fw-semibold mb-2"><?= e($gTitle) ?></div>
          <div class="d-flex flex-wrap gap-1">
            <?php foreach ($fields as $token => $desc): ?>
              <button type="button"
                      class="btn btn-xs btn-outline-secondary py-0 px-2 bb-merge-chip"
                      style="font-size:11px;"
                      data-token="<?= e($token) ?>"
                      title="<?= e($desc) ?>">
                <code><?= e($token) ?></code> <span class="text-secondary ms-1"><?= e($desc) ?></span>
              </button>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<script>
(function () {
  const canvas   = document.getElementById('bb-rte-canvas');
  const textarea = document.getElementById('bb-rte-textarea');
  const toolbar  = document.getElementById('bb-rte-toolbar');
  const srcBtn   = document.getElementById('bb-rte-source');
  const togBtn   = document.getElementById('bb-toggle-rte');
  const subInput = document.getElementById('bb-tpl-subject');
  let sourceMode = false;
  let lastTarget = 'canvas';

  canvas?.addEventListener('focus', () => { lastTarget = 'canvas'; });
  textarea?.addEventListener('focus', () => { lastTarget = 'textarea'; });
  subInput?.addEventListener('focus', () => { lastTarget = 'subject'; });

  function toggleSource(forceSrc) {
    sourceMode = (typeof forceSrc === 'boolean') ? forceSrc : !sourceMode;
    if (sourceMode) {
      textarea.value = canvas.innerHTML;
      canvas.classList.add('d-none');
      textarea.classList.remove('d-none');
      srcBtn?.classList.add('active');
      if (togBtn) togBtn.textContent = 'Enable Rich-Text Editor';
    } else {
      canvas.innerHTML = textarea.value;
      textarea.classList.add('d-none');
      canvas.classList.remove('d-none');
      srcBtn?.classList.remove('active');
      if (togBtn) togBtn.textContent = 'Disable Rich-Text Editor';
    }
  }

  srcBtn?.addEventListener('click', () => toggleSource());
  togBtn?.addEventListener('click', () => toggleSource());

  document.querySelectorAll('.bb-cmd').forEach(btn => {
    btn.addEventListener('click', function () {
      if (sourceMode) toggleSource(false);
      canvas.focus();
      document.execCommand(this.dataset.cmd, false, null);
    });
  });

  document.getElementById('bb-rte-block')?.addEventListener('change', function () {
    if (sourceMode) toggleSource(false);
    canvas.focus();
    document.execCommand('formatBlock', false, '<' + this.value + '>');
  });

  document.getElementById('bb-rte-link')?.addEventListener('click', function () {
    if (sourceMode) toggleSource(false);
    const url = prompt('Enter URL (e.g. {$invoice_url} or https://...):', 'https://');
    if (url) {
      canvas.focus();
      document.execCommand('createLink', false, url);
    }
  });

  document.querySelectorAll('.bb-merge-chip').forEach(chip => {
    chip.addEventListener('click', function () {
      const tok = this.dataset.token || '';
      if (lastTarget === 'subject' && subInput) {
        const s = subInput.selectionStart ?? subInput.value.length;
        const e = subInput.selectionEnd ?? subInput.value.length;
        subInput.value = subInput.value.slice(0, s) + tok + subInput.value.slice(e);
        subInput.focus();
      } else if (sourceMode && textarea) {
        const s = textarea.selectionStart ?? textarea.value.length;
        const e = textarea.selectionEnd ?? textarea.value.length;
        textarea.value = textarea.value.slice(0, s) + tok + textarea.value.slice(e);
        textarea.focus();
      } else if (canvas) {
        canvas.focus();
        document.execCommand('insertText', false, tok);
      }
    });
  });

  document.getElementById('bb-email-tpl-form')?.addEventListener('submit', function () {
    if (!sourceMode && canvas && textarea) {
      textarea.value = canvas.innerHTML;
    }
  });
})();
</script>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
