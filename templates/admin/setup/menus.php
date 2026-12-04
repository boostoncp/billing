<?php
ob_start();
$presets = [
    ''                        => 'Custom URL...',
    '/'                       => 'Home Page',
    'cart'                    => 'Order Store (Hosting)',
    'cart/domains'            => 'Domains (Register / Transfer)',
    'cart/domains?mode=register' => 'Register New Domain',
    'cart/domains?mode=transfer' => 'Transfer Domain',
    'announcements'           => 'Announcements',
    'kb'                      => 'Knowledgebase',
    'network-issues'          => 'Network Status',
    'client'                  => 'Client Dashboard',
    'client/services'         => 'My Services',
    'client/domains'          => 'My Domains',
    'client/invoices'         => 'My Invoices',
    'client/tickets/open'     => 'Open Support Ticket',
    '#'                       => 'Dropdown Only (#)',
];
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">Header &amp; Menu Builder</h1>
    <div class="small text-secondary">Visual menu &amp; submenu builder — click <strong>+ Submenu</strong> on any item, pick a page preset, and preview live.</div>
  </div>
  <div class="d-flex gap-2">
    <a href="<?= e(app_url()) ?>" target="_blank" class="btn btn-sm btn-outline-primary">Open Live Site</a>
    <a href="<?= e(admin_url('setup')) ?>" class="btn btn-sm btn-outline-secondary">&larr; System Settings</a>
  </div>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

<!-- Live Header Preview -->
<div class="card mb-3">
  <div class="card-header py-2 d-flex justify-content-between align-items-center">
    <span class="small fw-semibold">Live Header Preview</span>
    <span class="badge text-bg-secondary-subtle text-body border" style="font-size:11px;">Updates as you edit</span>
  </div>
  <div class="p-0 overflow-hidden rounded-bottom">
    <div id="bb-preview-ann" class="bg-primary text-white text-center py-1 px-2 small <?= (!empty($annEnabled) && trim((string) ($annText ?? '')) !== '') ? '' : 'd-none' ?>">
      <span id="bb-preview-ann-text"><?= e($annText ?? '') ?></span>
    </div>
    <div class="d-flex align-items-center justify-content-between px-3 py-2 text-white" style="background:#0f2942;">
      <div class="d-flex align-items-center gap-3 flex-wrap">
        <span class="fw-bold small text-white"><?= e($companyName ?? 'BoostonBilling') ?></span>
        <div id="bb-preview-nav" class="d-flex align-items-center gap-2 flex-wrap small"></div>
      </div>
      <div class="small opacity-75 d-none d-sm-block">🌙 Login | Register</div>
    </div>
  </div>
</div>

<form method="post" action="<?= e(admin_url('setup/menus')) ?>" id="bb-menu-form">
  <?= \App\Core\Csrf::field() ?>
  <input type="hidden" name="menu_tree_json" id="bb-menu-tree-json" value="">

  <!-- Branding & Announcement -->
  <div class="card mb-3">
    <div class="card-header py-2">
      <h3 class="card-title mb-0">Header Branding &amp; Announcement Bar</h3>
    </div>
    <div class="card-body">
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label small">Custom Logo URL (optional)</label>
          <input type="text" name="header_logo_url" class="form-control form-control-sm" value="<?= e($logoUrl ?? '') ?>" placeholder="https://example.com/logo.png (blank = default)">
        </div>
        <div class="col-md-6 d-flex align-items-end">
          <label class="form-check form-switch mb-1">
            <input type="checkbox" name="header_announcement_enabled" id="bb-ann-chk" value="1" class="form-check-input" <?= !empty($annEnabled) ? 'checked' : '' ?>>
            <span class="form-check-label small fw-medium">Show Top Announcement Bar</span>
          </label>
        </div>
        <div class="col-md-6">
          <label class="form-label small">Announcement Text</label>
          <input type="text" name="header_announcement_text" id="bb-ann-text" class="form-control form-control-sm" value="<?= e($annText ?? '') ?>" placeholder="e.g. 20% OFF NVMe Hosting — Use code BOOST20!">
        </div>
        <div class="col-md-6">
          <label class="form-label small">Announcement Link URL (optional)</label>
          <input type="text" name="header_announcement_url" class="form-control form-control-sm" value="<?= e($annUrl ?? '') ?>" placeholder="cart or https://...">
        </div>
      </div>
    </div>
  </div>

  <!-- Visual Nested Menu Builder -->
  <div class="card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
      <div>
        <h3 class="card-title mb-0">Navigation Menu &amp; Submenus</h3>
        <div class="small text-secondary">Click <strong>+ Submenu</strong> on any item to create a dropdown menu.</div>
      </div>
      <button type="button" id="bb-add-parent" class="btn btn-sm btn-primary">+ Add Menu Item</button>
    </div>

    <div class="card-body p-3" id="bb-menu-list"></div>

    <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
      <button type="submit" name="action" value="reset" class="btn btn-sm btn-outline-danger" onclick="return confirm('Reset header menu items back to default?')">Reset to Default</button>
      <button type="submit" name="action" value="save" class="btn btn-sm btn-primary px-4">Save Header &amp; Menu</button>
    </div>
  </div>
</form>

<script>
(function () {
  const initialItems = <?= json_encode($menuItems ?? [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
  const presets = <?= json_encode($presets, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
  const listEl = document.getElementById('bb-menu-list');
  const previewNav = document.getElementById('bb-preview-nav');
  const jsonInput = document.getElementById('bb-menu-tree-json');

  let items = Array.isArray(initialItems) ? initialItems.map(it => ({
    label: String(it.label || ''),
    url: String(it.url || '/'),
    visibility: ['all', 'guest', 'client'].includes(it.visibility) ? it.visibility : 'all',
    new_tab: !!it.new_tab,
    enabled: it.enabled === undefined ? true : !!it.enabled,
    children: Array.isArray(it.children) ? it.children.map(ch => ({
      label: String(ch.label || ''),
      url: String(ch.url || 'cart'),
      new_tab: !!ch.new_tab
    })) : []
  })) : [];

  function esc(s) {
    return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }

  function isPresetUrl(url) {
    return url !== '' && Object.prototype.hasOwnProperty.call(presets, url);
  }

  function presetOptionsHtml(currentUrl, isCustom) {
    let html = '';
    for (const [val, label] of Object.entries(presets)) {
      if (val === '') continue;
      const sel = (!isCustom && currentUrl === val) ? 'selected' : '';
      html += `<option value="${esc(val)}" ${sel}>${esc(label)}</option>`;
    }
    html += `<option value="__custom__" ${isCustom ? 'selected' : ''}>Custom Link...</option>`;
    return html;
  }

  function renderPreview() {
    if (!previewNav) return;
    const visible = items.filter(it => it.enabled && it.label.trim() !== '');
    previewNav.innerHTML = visible.map(it => {
      const hasSub = it.children && it.children.length > 0;
      return `<span class="px-2 py-1 rounded" style="background:rgba(255,255,255,0.08);">${esc(it.label)}${hasSub ? ' ▾ <span class="opacity-75" style="font-size:10px;">(' + it.children.length + ')</span>' : ''}</span>`;
    }).join('');

    const annBox = document.getElementById('bb-preview-ann');
    const annTxt = document.getElementById('bb-preview-ann-text');
    const annChk = document.getElementById('bb-ann-chk');
    const annIn  = document.getElementById('bb-ann-text');
    if (annBox && annTxt && annChk && annIn) {
      annTxt.textContent = annIn.value || '';
      annBox.classList.toggle('d-none', !(annChk.checked && annIn.value.trim() !== ''));
    }
  }

  function render() {
    if (!listEl) return;
    if (items.length === 0) {
      listEl.innerHTML = '<div class="text-center text-secondary py-4 small">No menu items yet. Click <strong>+ Add Menu Item</strong> above.</div>';
      renderPreview();
      return;
    }

    listEl.innerHTML = items.map((it, pIdx) => {
      const pCustom = it.customMode !== undefined ? !!it.customMode : !isPresetUrl(it.url);
      const childrenHtml = (it.children || []).map((ch, cIdx) => {
        const cCustom = ch.customMode !== undefined ? !!ch.customMode : !isPresetUrl(ch.url);
        return `
        <div class="d-flex flex-wrap align-items-center gap-2 ps-3 ms-3 mt-2 pt-2 border-start border-2 border-primary-subtle">
          <div class="btn-group btn-group-sm">
            <button type="button" class="btn btn-outline-secondary py-0 px-1" data-act="sub-up" data-p="${pIdx}" data-c="${cIdx}" title="Move Up">&uarr;</button>
            <button type="button" class="btn btn-outline-secondary py-0 px-1" data-act="sub-down" data-p="${pIdx}" data-c="${cIdx}" title="Move Down">&darr;</button>
          </div>
          <span class="small text-secondary">&lfloor;</span>
          <input type="text" class="form-control form-control-sm" style="width:190px;" placeholder="Submenu Name" value="${esc(ch.label)}" data-bind="sub-label" data-p="${pIdx}" data-c="${cIdx}">
          <select class="form-select form-select-sm" style="width:210px;" data-bind="sub-preset" data-p="${pIdx}" data-c="${cIdx}">
            ${presetOptionsHtml(ch.url, cCustom)}
          </select>
          <input type="text" class="form-control form-control-sm ${cCustom ? '' : 'd-none'}" style="width:220px;" placeholder="https://example.com" value="${esc(ch.url)}" data-bind="sub-url" data-p="${pIdx}" data-c="${cIdx}">
          <label class="form-check form-check-inline small mb-0">
            <input type="checkbox" class="form-check-input" ${ch.new_tab ? 'checked' : ''} data-bind="sub-tab" data-p="${pIdx}" data-c="${cIdx}">
            <span class="form-check-label">New Tab</span>
          </label>
          <button type="button" class="btn btn-sm btn-outline-danger ms-auto py-0 px-2" data-act="sub-del" data-p="${pIdx}" data-c="${cIdx}" title="Remove Submenu">&times;</button>
        </div>
      `;
      }).join('');

      return `
        <div class="border rounded p-2 mb-2 bg-body-tertiary">
          <div class="d-flex flex-wrap align-items-center gap-2">
            <div class="btn-group btn-group-sm">
              <button type="button" class="btn btn-outline-secondary" data-act="up" data-p="${pIdx}" title="Move Up">&uarr;</button>
              <button type="button" class="btn btn-outline-secondary" data-act="down" data-p="${pIdx}" title="Move Down">&darr;</button>
            </div>
            <input type="text" class="form-control form-control-sm fw-medium" style="width:180px;" placeholder="Menu Name *" value="${esc(it.label)}" data-bind="label" data-p="${pIdx}" required>
            <select class="form-select form-select-sm" style="width:210px;" data-bind="preset" data-p="${pIdx}">
              ${presetOptionsHtml(it.url, pCustom)}
            </select>
            <input type="text" class="form-control form-control-sm ${pCustom ? '' : 'd-none'}" style="width:220px;" placeholder="https://example.com" value="${esc(it.url)}" data-bind="url" data-p="${pIdx}">
            <select class="form-select form-select-sm" style="width:130px;" data-bind="visibility" data-p="${pIdx}">
              <option value="all" ${it.visibility === 'all' ? 'selected' : ''}>Everyone</option>
              <option value="guest" ${it.visibility === 'guest' ? 'selected' : ''}>Guests Only</option>
              <option value="client" ${it.visibility === 'client' ? 'selected' : ''}>Clients Only</option>
            </select>
            <label class="form-check form-switch mb-0 ms-1 small" title="Show in Header">
              <input type="checkbox" class="form-check-input" ${it.enabled ? 'checked' : ''} data-bind="enabled" data-p="${pIdx}">
              <span class="form-check-label">Show</span>
            </label>
            <label class="form-check form-check-inline mb-0 small">
              <input type="checkbox" class="form-check-input" ${it.new_tab ? 'checked' : ''} data-bind="new_tab" data-p="${pIdx}">
              <span class="form-check-label">New Tab</span>
            </label>
            <div class="ms-auto d-flex gap-1">
              <button type="button" class="btn btn-sm btn-outline-primary" data-act="add-sub" data-p="${pIdx}">+ Submenu</button>
              <button type="button" class="btn btn-sm btn-outline-danger" data-act="del" data-p="${pIdx}" title="Delete">&times;</button>
            </div>
          </div>
          ${childrenHtml}
        </div>
      `;
    }).join('');

    renderPreview();
  }

  listEl?.addEventListener('click', function (e) {
    const btn = e.target.closest('button[data-act]');
    if (!btn) return;
    const act = btn.dataset.act;
    const p = parseInt(btn.dataset.p, 10);
    const c = btn.dataset.c !== undefined ? parseInt(btn.dataset.c, 10) : -1;

    if (act === 'up' && p > 0) {
      [items[p - 1], items[p]] = [items[p], items[p - 1]];
    } else if (act === 'down' && p < items.length - 1) {
      [items[p + 1], items[p]] = [items[p], items[p + 1]];
    } else if (act === 'del') {
      items.splice(p, 1);
    } else if (act === 'add-sub') {
      items[p].children = items[p].children || [];
      items[p].children.push({ label: 'New Submenu', url: 'cart', new_tab: false });
      if (items[p].url === '' || items[p].url === '/') items[p].url = '#';
    } else if (act === 'sub-del' && c >= 0) {
      items[p].children.splice(c, 1);
    } else if (act === 'sub-up' && c > 0) {
      const ch = items[p].children;
      [ch[c - 1], ch[c]] = [ch[c], ch[c - 1]];
    } else if (act === 'sub-down' && c >= 0 && c < items[p].children.length - 1) {
      const ch = items[p].children;
      [ch[c + 1], ch[c]] = [ch[c], ch[c + 1]];
    }
    render();
  });

  listEl?.addEventListener('input', function (e) {
    const el = e.target;
    const bind = el.dataset?.bind;
    if (!bind) return;
    const p = parseInt(el.dataset.p, 10);
    const c = el.dataset.c !== undefined ? parseInt(el.dataset.c, 10) : -1;

    if (bind === 'label') { items[p].label = el.value; renderPreview(); }
    else if (bind === 'url') { items[p].url = el.value; }
    else if (bind === 'sub-label' && c >= 0) { items[p].children[c].label = el.value; renderPreview(); }
    else if (bind === 'sub-url' && c >= 0) { items[p].children[c].url = el.value; }
  });

  listEl?.addEventListener('change', function (e) {
    const el = e.target;
    const bind = el.dataset?.bind;
    if (!bind) return;
    const p = parseInt(el.dataset.p, 10);
    const c = el.dataset.c !== undefined ? parseInt(el.dataset.c, 10) : -1;

    if (bind === 'preset') {
      if (el.value === '__custom__') {
        items[p].customMode = true;
        if (isPresetUrl(items[p].url)) items[p].url = 'https://';
        render();
      } else {
        items[p].customMode = false;
        items[p].url = el.value;
        if (!items[p].label || items[p].label === 'New Menu') {
          items[p].label = el.options[el.selectedIndex].text;
        }
        render();
      }
    } else if (bind === 'sub-preset' && c >= 0) {
      if (el.value === '__custom__') {
        items[p].children[c].customMode = true;
        if (isPresetUrl(items[p].children[c].url)) items[p].children[c].url = 'https://';
        render();
      } else {
        items[p].children[c].customMode = false;
        items[p].children[c].url = el.value;
        if (!items[p].children[c].label || items[p].children[c].label === 'New Submenu') {
          items[p].children[c].label = el.options[el.selectedIndex].text;
        }
        render();
      }
    } else if (bind === 'visibility') { items[p].visibility = el.value; }
    else if (bind === 'enabled') { items[p].enabled = el.checked; renderPreview(); }
    else if (bind === 'new_tab') { items[p].new_tab = el.checked; }
    else if (bind === 'sub-tab' && c >= 0) { items[p].children[c].new_tab = el.checked; }
  });

  document.getElementById('bb-add-parent')?.addEventListener('click', function () {
    items.push({ label: 'New Menu', url: 'cart', visibility: 'all', new_tab: false, enabled: true, children: [] });
    render();
  });

  document.getElementById('bb-ann-chk')?.addEventListener('change', renderPreview);
  document.getElementById('bb-ann-text')?.addEventListener('input', renderPreview);

  document.getElementById('bb-menu-form')?.addEventListener('submit', function () {
    if (jsonInput) {
      jsonInput.value = JSON.stringify(items);
    }
  });

  render();
})();
</script>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
