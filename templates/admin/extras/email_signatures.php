<?php
ob_start();
$sigs = $signatures ?? [];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">Email Signature Builder (10 Corporate Designs)</h1>
    <div class="small text-secondary">Design branded HTML signatures synced automatically with <code>{$signature}</code> across all client &amp; ticket emails.</div>
  </div>
  <div class="d-flex gap-2">
    <a href="<?= e(admin_url('setup/email-templates')) ?>" class="btn btn-sm btn-outline-secondary">&larr; Email Templates</a>
    <a href="<?= e(admin_url('setup/general?tab=mail')) ?>" class="btn btn-sm btn-outline-secondary">Mail Settings</a>
  </div>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>

<form method="post" action="<?= e(admin_url('setup/email-signatures')) ?>" enctype="multipart/form-data" id="bb-sig-form">
  <?= \App\Core\Csrf::field() ?>
  <input type="hidden" name="signatures_json" id="bb-sigs-json">
  <input type="hidden" name="active_sig_id" id="bb-active-sig-id">
  <input type="hidden" name="rendered_html" id="bb-rendered-html">

  <!-- Top Signature Selector Bar -->
  <div class="card mb-3">
    <div class="card-body py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
      <div class="d-flex flex-wrap align-items-center gap-2">
        <span class="small fw-semibold text-secondary"><i class="bi bi-pen me-1"></i>Signatures</span>
        <div id="bb-sig-pills" class="d-flex flex-wrap gap-1"></div>
        <button type="button" id="bb-add-sig-btn" class="btn btn-sm btn-outline-secondary">+ New Signature</button>
        <button type="button" id="bb-del-sig-btn" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i> Delete</button>
      </div>
      <div class="d-flex flex-wrap align-items-center gap-2 small">
        <label class="text-secondary mb-0">For new emails use:</label>
        <select name="mail_signature_new" id="bb-sig-new-use" class="form-select form-select-sm" style="width:auto;"></select>
        <label class="text-secondary mb-0 ms-1">On reply / forward:</label>
        <select name="mail_signature_reply" id="bb-sig-reply-use" class="form-select form-select-sm" style="width:auto;"></select>
      </div>
    </div>
  </div>

  <div class="row g-3">
    <!-- Left Builder -->
    <div class="col-lg-6">
      <div class="card h-100">
        <div class="card-body">
          <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
            <div class="flex-grow-1">
              <label class="form-label small fw-medium mb-1">Signature Name</label>
              <input type="text" id="sig-name" class="form-control form-control-sm">
            </div>
            <div class="btn-group btn-group-sm" role="group">
              <button type="button" id="btn-mode-visual" class="btn btn-primary">Visual Generator</button>
              <button type="button" id="btn-mode-raw" class="btn btn-outline-secondary">&lt;&gt; Raw HTML</button>
            </div>
          </div>

          <div id="bb-visual-builder">
            <ul class="nav nav-tabs small mb-3" role="tablist">
              <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#sig-tab-tpl">1. Templates (10)</a></li>
              <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#sig-tab-det">2. Details</a></li>
              <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#sig-tab-img">3. Images</a></li>
              <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#sig-tab-sty">4. Styles</a></li>
            </ul>

            <div class="tab-content">
              <!-- 1. Templates (10 Designs) -->
              <div class="tab-pane fade show active" id="sig-tab-tpl">
                <div class="row g-2" id="bb-tpl-cards"></div>
              </div>

              <!-- 2. Details -->
              <div class="tab-pane fade" id="sig-tab-det">
                <div class="row g-2">
                  <div class="col-md-6"><label class="form-label small mb-1">Display Name</label><input type="text" id="sig-fullname" class="form-control form-control-sm"></div>
                  <div class="col-md-6"><label class="form-label small mb-1">Role / Title</label><input type="text" id="sig-title" class="form-control form-control-sm"></div>
                  <div class="col-md-6"><label class="form-label small mb-1">Department</label><input type="text" id="sig-dept" class="form-control form-control-sm"></div>
                  <div class="col-md-6"><label class="form-label small mb-1">Company Name</label><input type="text" id="sig-company" class="form-control form-control-sm"></div>
                  <div class="col-md-6"><label class="form-label small mb-1">Phone</label><input type="text" id="sig-phone" class="form-control form-control-sm"></div>
                  <div class="col-md-6"><label class="form-label small mb-1">Email</label><input type="text" id="sig-email" class="form-control form-control-sm"></div>
                  <div class="col-md-6"><label class="form-label small mb-1">Website URL</label><input type="text" id="sig-website" class="form-control form-control-sm"></div>
                  <div class="col-md-6"><label class="form-label small mb-1">Portal CTA Button</label><input type="text" id="sig-cta" class="form-control form-control-sm" placeholder="Client Portal"></div>
                  <div class="col-12"><label class="form-label small mb-1">Address / Tagline</label><input type="text" id="sig-address" class="form-control form-control-sm"></div>
                  <div class="col-md-4"><label class="form-label small mb-1">Facebook URL</label><input type="text" id="sig-fb" class="form-control form-control-sm" placeholder="https://fb.com/..."></div>
                  <div class="col-md-4"><label class="form-label small mb-1">LinkedIn URL</label><input type="text" id="sig-li" class="form-control form-control-sm" placeholder="https://linkedin.com/..."></div>
                  <div class="col-md-4"><label class="form-label small mb-1">X / Twitter URL</label><input type="text" id="sig-tw" class="form-control form-control-sm" placeholder="https://x.com/..."></div>
                </div>
              </div>

              <!-- 3. Images -->
              <div class="tab-pane fade" id="sig-tab-img">
                <div class="row g-2">
                  <div class="col-12">
                    <label class="form-label small mb-1">Brand Logo / Avatar Image URL</label>
                    <div class="input-group input-group-sm">
                      <input type="text" id="sig-logo" class="form-control" placeholder="https://...">
                      <span class="input-group-text p-1 bg-white">
                        <img id="sig-logo-thumb" src="" alt="" style="max-height:22px;width:auto;display:none;">
                      </span>
                    </div>
                  </div>
                  <div class="col-12">
                    <label class="form-label small mb-1">Upload Logo Image (PNG / JPG / WEBP / SVG)</label>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                      <input type="file" id="sig-logo-file" name="sig_logo_file" accept="image/png,image/jpeg,image/webp,image/svg+xml" class="form-control form-control-sm" style="max-width:320px;">
                      <button type="button" id="sig-use-preset-logo" class="btn btn-outline-secondary btn-sm" data-logo-url="<?= e($presetLogoUrl ?? '') ?>">
                        <i class="bi bi-magic me-1"></i>Use Invoice / Light Logo
                      </button>
                    </div>
                    <div id="sig-logo-upload-status" class="form-text">Uploads immediately &amp; updates live preview (use a dark/colored logo for white email backgrounds).</div>
                  </div>
                  <div class="col-md-6">
                    <label class="form-label small mb-1">Logo Shape</label>
                    <select id="sig-shape" class="form-select form-select-sm">
                      <option value="circle">Circle Badge</option>
                      <option value="rounded">Rounded Square</option>
                      <option value="square">Crisp Square</option>
                    </select>
                  </div>
                  <div class="col-md-6">
                    <label class="form-label small mb-1">Logo Width (px)</label>
                    <input type="number" min="40" max="140" id="sig-size" class="form-control form-control-sm">
                  </div>
                </div>
              </div>

              <!-- 4. Styles -->
              <div class="tab-pane fade" id="sig-tab-sty">
                <div class="row g-2">
                  <div class="col-md-6">
                    <label class="form-label small mb-1">Brand Accent Color</label>
                    <div class="input-group input-group-sm">
                      <input type="color" id="sig-color-pick" class="form-control form-control-color" style="max-width:44px;">
                      <input type="text" id="sig-color" class="form-control">
                    </div>
                  </div>
                  <div class="col-md-6">
                    <label class="form-label small mb-1">Typography</label>
                    <select id="sig-font" class="form-select form-select-sm">
                      <option value="Inter, Arial, sans-serif">Inter / Clean Sans</option>
                      <option value="'Segoe UI', Roboto, sans-serif">Segoe UI / Corporate</option>
                      <option value="Georgia, serif">Georgia / Editorial Serif</option>
                      <option value="'Trebuchet MS', sans-serif">Trebuchet / Modern</option>
                    </select>
                  </div>
                  <div class="col-md-6">
                    <label class="form-label small mb-1">Divider Style</label>
                    <select id="sig-divider" class="form-select form-select-sm">
                      <option value="solid">Solid Brand Rule</option>
                      <option value="dashed">Dashed Rule</option>
                      <option value="none">No Divider</option>
                    </select>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div id="bb-raw-builder" class="d-none">
            <label class="form-label small fw-medium">Raw HTML Signature Code</label>
            <textarea id="sig-raw-html" rows="11" class="form-control form-control-sm font-monospace"></textarea>
          </div>

          <div class="d-flex gap-2 mt-3 pt-2 border-top">
            <button type="submit" class="btn btn-primary btn-sm">Save &amp; Apply Signature</button>
            <button type="button" id="bb-copy-html" class="btn btn-outline-secondary btn-sm">Copy HTML</button>
          </div>
        </div>
      </div>
    </div>

    <!-- Right Live Preview -->
    <div class="col-lg-6">
      <div class="card h-100">
        <div class="card-body">
          <div class="border rounded p-3 bg-white text-dark">
            <div class="border-bottom pb-2 mb-3 small text-muted">
              <div><strong>To:</strong> Your Recipient</div>
              <div><strong>Subject:</strong> Check out my new Email Signature</div>
            </div>
            <div class="mb-3">
              <div style="height:8px;width:55%;background:#e2e8f0;border-radius:4px;margin-bottom:8px;"></div>
              <div style="height:8px;width:85%;background:#e2e8f0;border-radius:4px;margin-bottom:8px;"></div>
              <div style="height:8px;width:65%;background:#e2e8f0;border-radius:4px;"></div>
            </div>
            <div id="bb-sig-preview"></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</form>

<script>
(function(){
  const templates = [
    { id: 1, name: 'Classic Split', desc: 'Logo + Vertical Accent + Socials' },
    { id: 2, name: 'Modern Accent', desc: 'Top Color Rule + Clean Logo' },
    { id: 3, name: 'Corporate Band', desc: 'Brand Header + Contact Grid' },
    { id: 4, name: 'Executive Card', desc: 'Bordered Card + Left Stripe' },
    { id: 5, name: 'Two-Column', desc: 'Identity Left + Contact Right' },
    { id: 6, name: 'Minimal Text', desc: 'Compact Clean Typography' },
    { id: 7, name: 'Dark Navy Pro', desc: 'Navy Banner + Light Contact Bar' },
    { id: 8, name: 'Circle Badge', desc: 'Badge Avatar + Role Pill' },
    { id: 9, name: 'Gradient Ribbon', desc: 'Gradient Top + Verified Footer' },
    { id: 10, name: 'Support Desk', desc: 'Helpdesk Badge + Portal CTA' }
  ];

  let sigs = <?= json_encode($sigs, JSON_UNESCAPED_UNICODE) ?>;
  let activeIdx = 0;

  function esc(s) {
    return String(s || '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
  }
  function cleanUrl(u) {
    if (!u) return '';
    return /^https?:\/\//i.test(u) ? u : ('https://' + u.replace(/^\/+/, ''));
  }

  function buildSignatureHtml(s) {
    if (s.mode === 'raw' && s.raw_html) return s.raw_html;
    const c = s.color || '#1858a8';
    const f = s.font || 'Inter, Arial, sans-serif';
    const sz = Math.max(40, Math.min(140, parseInt(s.img_size || 72, 10)));
    const rad = s.img_shape === 'circle' ? '50%' : (s.img_shape === 'rounded' ? '10px' : '0px');
    const logoImg = s.logo_url ? `<img src="${esc(s.logo_url)}" alt="${esc(s.company)}" width="${sz}" style="width:${sz}px;height:auto;max-height:${sz}px;border-radius:${rad};display:block;object-fit:contain;">` : '';
    const divBorder = s.divider === 'none' ? 'none' : `2px ${s.divider || 'solid'} ${c}`;
    const socials = [
      s.facebook ? `<a href="${esc(cleanUrl(s.facebook))}" style="display:inline-block;background:${c};color:#fff;text-decoration:none;font-size:11px;font-weight:700;padding:3px 7px;border-radius:4px;margin-right:4px;">f</a>` : '',
      s.linkedin ? `<a href="${esc(cleanUrl(s.linkedin))}" style="display:inline-block;background:#0a66c2;color:#fff;text-decoration:none;font-size:11px;font-weight:700;padding:3px 7px;border-radius:4px;margin-right:4px;">in</a>` : '',
      s.twitter ? `<a href="${esc(cleanUrl(s.twitter))}" style="display:inline-block;background:#0f172a;color:#fff;text-decoration:none;font-size:11px;font-weight:700;padding:3px 7px;border-radius:4px;margin-right:4px;">X</a>` : ''
    ].join('');
    const contactLines = `
      ${s.phone ? `<div><strong style="color:${c};">P:</strong> <span style="color:#1e293b;">${esc(s.phone)}</span></div>` : ''}
      ${s.email ? `<div><strong style="color:${c};">E:</strong> <a href="mailto:${esc(s.email)}" style="color:${c};text-decoration:none;">${esc(s.email)}</a></div>` : ''}
      ${s.website ? `<div><strong style="color:${c};">W:</strong> <a href="${esc(cleanUrl(s.website))}" style="color:${c};text-decoration:none;">${esc(s.website.replace(/^https?:\/\//i,''))}</a></div>` : ''}
      ${s.address ? `<div style="color:#64748b;font-size:12px;margin-top:3px;">${esc(s.address)}</div>` : ''}
    `;
    const roleLine = [s.title, s.department, s.company].filter(Boolean).map(esc).join(' &bull; ');
    const ctaBtn = s.cta_label && s.website ? `<div style="margin-top:8px;"><a href="${esc(cleanUrl(s.website))}" style="display:inline-block;background:${c};color:#ffffff;text-decoration:none;font-size:12px;font-weight:600;padding:5px 12px;border-radius:5px;">${esc(s.cta_label)} &rarr;</a></div>` : '';

    switch (Number(s.template || 1)) {
      case 1: // Classic Split
        return `<table cellpadding="0" cellspacing="0" style="font-family:${f};font-size:13px;color:#1e293b;max-width:520px;"><tr>${logoImg ? `<td style="vertical-align:top;padding-right:14px;">${logoImg}</td>` : ''}<td style="border-left:${divBorder === 'none' ? '2px solid ' + c : divBorder};padding-left:14px;vertical-align:top;"><div style="font-size:16px;font-weight:700;color:${c};">${esc(s.full_name)}</div><div style="font-size:12px;color:#475569;margin-bottom:8px;">${roleLine}</div><div style="line-height:1.5;">${contactLines}</div>${socials ? `<div style="margin-top:8px;">${socials}</div>` : ''}</td></tr></table>`;
      case 2: // Modern Accent
        return `<table cellpadding="0" cellspacing="0" style="font-family:${f};font-size:13px;color:#1e293b;max-width:520px;border-top:${divBorder};padding-top:12px;"><tr>${logoImg ? `<td style="vertical-align:top;padding-right:16px;">${logoImg}</td>` : ''}<td style="vertical-align:top;"><div style="font-size:17px;font-weight:700;color:${c};">${esc(s.full_name)}</div><div style="font-size:12.5px;color:#475569;margin-bottom:8px;">${roleLine}</div><div style="line-height:1.55;">${contactLines}</div>${socials ? `<div style="margin-top:8px;">${socials}</div>` : ''}</td></tr></table>`;
      case 3: // Corporate Band
        return `<table cellpadding="0" cellspacing="0" style="font-family:${f};font-size:13px;color:#1e293b;width:100%;max-width:520px;border:1px solid #e2e8f0;border-radius:8px;overflow:hidden;"><tr><td colspan="2" style="background:${c};color:#ffffff;padding:10px 14px;"><strong style="font-size:15px;">${esc(s.full_name)}</strong> <span style="opacity:.85;font-size:12px;">— ${esc(s.title || s.company)}</span></td></tr><tr>${logoImg ? `<td style="padding:12px;vertical-align:middle;width:90px;">${logoImg}</td>` : ''}<td style="padding:12px;line-height:1.5;">${contactLines}${socials ? `<div style="margin-top:6px;">${socials}</div>` : ''}</td></tr></table>`;
      case 4: // Executive Card
        return `<table cellpadding="0" cellspacing="0" style="font-family:${f};font-size:13px;color:#1e293b;max-width:520px;border:1px solid #e2e8f0;border-left:5px solid ${c};border-radius:6px;background:#f8fafc;"><tr><td style="padding:14px 16px;">${logoImg ? `<div style="margin-bottom:8px;">${logoImg}</div>` : ''}<div style="font-size:16px;font-weight:700;color:#0f172a;">${esc(s.full_name)}</div><div style="font-size:12px;color:${c};font-weight:600;margin-bottom:8px;">${roleLine}</div><div style="line-height:1.5;">${contactLines}</div></td></tr></table>`;
      case 5: // Two-Column
        return `<table cellpadding="0" cellspacing="0" style="font-family:${f};font-size:13px;color:#1e293b;max-width:520px;border-top:${divBorder};padding-top:10px;"><tr><td style="vertical-align:top;padding-right:18px;border-right:1px solid #cbd5e1;">${logoImg ? `<div style="margin-bottom:6px;">${logoImg}</div>` : ''}<div style="font-weight:700;font-size:15px;color:${c};">${esc(s.full_name)}</div><div style="font-size:12px;color:#64748b;">${esc(s.company)}</div></td><td style="vertical-align:top;padding-left:18px;line-height:1.55;"><div style="font-weight:600;margin-bottom:4px;color:#334155;">${esc(s.title)}</div>${contactLines}</td></tr></table>`;
      case 6: // Minimal Text
        return `<div style="font-family:${f};font-size:13px;color:#1e293b;line-height:1.55;"><strong style="color:#0f172a;">${esc(s.full_name)}</strong> &mdash; <span style="color:${c};font-weight:600;">${esc(s.title || s.department)}</span><br><span style="color:#475569;">${esc(s.company)}</span><br>${s.phone ? esc(s.phone) + ' &bull; ' : ''}${s.email ? `<a href="mailto:${esc(s.email)}" style="color:${c};text-decoration:none;">${esc(s.email)}</a>` : ''}${s.website ? ' &bull; <a href="'+esc(cleanUrl(s.website))+'" style="color:'+c+';text-decoration:none;">'+esc(s.website.replace(/^https?:\/\//i,''))+'</a>' : ''}</div>`;
      case 7: // Dark Navy Pro
        return `<table cellpadding="0" cellspacing="0" style="font-family:${f};font-size:13px;max-width:520px;border-radius:8px;overflow:hidden;border:1px solid #1e293b;"><tr><td style="background:#0f2c59;color:#ffffff;padding:12px 16px;"><table cellpadding="0" cellspacing="0" width="100%"><tr>${logoImg ? `<td style="width:60px;padding-right:12px;">${logoImg}</td>` : ''}<td><div style="font-size:16px;font-weight:700;">${esc(s.full_name)}</div><div style="font-size:12px;color:#93c5fd;">${roleLine}</div></td></tr></table></td></tr><tr><td style="background:#ffffff;padding:12px 16px;color:#1e293b;line-height:1.5;">${contactLines}</td></tr></table>`;
      case 8: // Circle Badge
        return `<table cellpadding="0" cellspacing="0" style="font-family:${f};font-size:13px;color:#1e293b;max-width:520px;"><tr>${logoImg ? `<td style="vertical-align:middle;padding-right:14px;">${logoImg}</td>` : ''}<td style="vertical-align:middle;"><div style="font-size:16px;font-weight:700;color:#0f172a;">${esc(s.full_name)} <span style="display:inline-block;background:${c};color:#fff;font-size:10.5px;padding:2px 8px;border-radius:999px;vertical-align:middle;margin-left:4px;">${esc(s.department || 'Verified')}</span></div><div style="font-size:12px;color:#64748b;margin:2px 0 6px;">${esc(s.title)} at <strong>${esc(s.company)}</strong></div><div style="line-height:1.5;">${contactLines}</div></td></tr></table>`;
      case 9: // Gradient Ribbon
        return `<table cellpadding="0" cellspacing="0" style="font-family:${f};font-size:13px;color:#1e293b;max-width:520px;border:1px solid #e2e8f0;border-radius:8px;overflow:hidden;"><tr><td style="height:5px;background:linear-gradient(90deg, ${c}, #0ea5e9);"></td></tr><tr><td style="padding:14px;"><table cellpadding="0" cellspacing="0"><tr>${logoImg ? `<td style="vertical-align:top;padding-right:14px;">${logoImg}</td>` : ''}<td style="vertical-align:top;"><div style="font-size:16px;font-weight:700;color:${c};">${esc(s.full_name)}</div><div style="font-size:12px;color:#475569;margin-bottom:6px;">${roleLine}</div>${contactLines}${socials ? `<div style="margin-top:8px;">${socials}</div>` : ''}</td></tr></table></td></tr></table>`;
      default: // 10: Support Desk
        return `<table cellpadding="0" cellspacing="0" style="font-family:${f};font-size:13px;color:#1e293b;max-width:520px;border-top:${divBorder};padding-top:12px;"><tr>${logoImg ? `<td style="vertical-align:top;padding-right:14px;">${logoImg}</td>` : ''}<td style="vertical-align:top;"><div style="font-size:15.5px;font-weight:700;color:#0f172a;">${esc(s.full_name)}</div><div style="font-size:12px;color:${c};font-weight:600;margin-bottom:6px;">${roleLine}</div>${contactLines}${ctaBtn}</td></tr></table>`;
    }
  }

  function renderCards() {
    const s = sigs[activeIdx];
    const grid = document.getElementById('bb-tpl-cards');
    grid.innerHTML = templates.map(t => {
      const sel = Number(s.template) === t.id;
      return `<div class="col-md-4 col-6"><div class="border rounded p-2 h-100 ${sel ? 'border-primary bg-primary bg-opacity-10' : ''}" style="cursor:pointer;" data-tpl="${t.id}"><div class="small fw-bold text-primary" style="font-size:10px;">TEMPLATE ${t.id}</div><div class="fw-semibold small">${esc(t.name)}</div><div class="text-secondary" style="font-size:11px;">${esc(t.desc)}</div></div></div>`;
    }).join('');
    grid.querySelectorAll('[data-tpl]').forEach(el => {
      el.addEventListener('click', () => {
        sigs[activeIdx].template = Number(el.dataset.tpl);
        renderCards();
        renderPreview();
      });
    });
  }

  function renderPills() {
    const pills = document.getElementById('bb-sig-pills');
    const newSel = document.getElementById('bb-sig-new-use');
    const repSel = document.getElementById('bb-sig-reply-use');
    const oldNew = newSel.value || <?= json_encode($newUse ?? 'default') ?>;
    const oldRep = repSel.value || <?= json_encode($replyUse ?? 'default') ?>;

    pills.innerHTML = sigs.map((s, idx) =>
      `<button type="button" class="btn btn-sm ${idx === activeIdx ? 'btn-primary' : 'btn-outline-secondary'}" data-idx="${idx}">${esc(s.name)}</button>`
    ).join('');
    pills.querySelectorAll('[data-idx]').forEach(b => b.addEventListener('click', () => { activeIdx = Number(b.dataset.idx); loadForm(); }));

    const optsHtml = sigs.map(s => `<option value="${esc(s.id)}">${esc(s.name)}</option>`).join('');
    newSel.innerHTML = optsHtml;
    repSel.innerHTML = optsHtml;
    if (oldNew) newSel.value = oldNew;
    if (oldRep) repSel.value = oldRep;
  }

  function renderPreview() {
    const s = sigs[activeIdx];
    const html = buildSignatureHtml(s);
    if (s.mode !== 'raw') {
      s.raw_html = html;
      document.getElementById('sig-raw-html').value = html;
    }
    document.getElementById('bb-sig-preview').innerHTML = html;
    document.getElementById('bb-rendered-html').value = html;
    document.getElementById('bb-sigs-json').value = JSON.stringify(sigs);
    document.getElementById('bb-active-sig-id').value = s.id;
    const thumb = document.getElementById('sig-logo-thumb');
    if (thumb) {
      if (s.logo_url) {
        thumb.src = s.logo_url;
        thumb.style.display = 'block';
      } else {
        thumb.style.display = 'none';
      }
    }
  }

  function loadForm() {
    const s = sigs[activeIdx];
    renderPills();
    renderCards();
    document.getElementById('sig-name').value = s.name || '';
    document.getElementById('sig-fullname').value = s.full_name || '';
    document.getElementById('sig-title').value = s.title || '';
    document.getElementById('sig-dept').value = s.department || '';
    document.getElementById('sig-company').value = s.company || '';
    document.getElementById('sig-phone').value = s.phone || '';
    document.getElementById('sig-email').value = s.email || '';
    document.getElementById('sig-website').value = s.website || '';
    document.getElementById('sig-cta').value = s.cta_label || '';
    document.getElementById('sig-address').value = s.address || '';
    document.getElementById('sig-fb').value = s.facebook || '';
    document.getElementById('sig-li').value = s.linkedin || '';
    document.getElementById('sig-tw').value = s.twitter || '';
    document.getElementById('sig-logo').value = s.logo_url || '';
    document.getElementById('sig-shape').value = s.img_shape || 'circle';
    document.getElementById('sig-size').value = s.img_size || 72;
    document.getElementById('sig-color').value = s.color || '#1858a8';
    document.getElementById('sig-color-pick').value = s.color || '#1858a8';
    document.getElementById('sig-font').value = s.font || 'Inter, Arial, sans-serif';
    document.getElementById('sig-divider').value = s.divider || 'solid';
    document.getElementById('sig-raw-html').value = s.raw_html || '';

    const isRaw = s.mode === 'raw';
    document.getElementById('bb-visual-builder').classList.toggle('d-none', isRaw);
    document.getElementById('bb-raw-builder').classList.toggle('d-none', !isRaw);
    document.getElementById('btn-mode-visual').className = 'btn ' + (!isRaw ? 'btn-primary' : 'btn-outline-secondary');
    document.getElementById('btn-mode-raw').className = 'btn ' + (isRaw ? 'btn-primary' : 'btn-outline-secondary');
    renderPreview();
  }

  const bindMap = [
    ['sig-name', 'name'], ['sig-fullname', 'full_name'], ['sig-title', 'title'],
    ['sig-dept', 'department'], ['sig-company', 'company'], ['sig-phone', 'phone'],
    ['sig-email', 'email'], ['sig-website', 'website'], ['sig-cta', 'cta_label'],
    ['sig-address', 'address'], ['sig-fb', 'facebook'], ['sig-li', 'linkedin'],
    ['sig-tw', 'twitter'], ['sig-logo', 'logo_url'], ['sig-shape', 'img_shape'],
    ['sig-size', 'img_size'], ['sig-color', 'color'], ['sig-font', 'font'],
    ['sig-divider', 'divider'], ['sig-raw-html', 'raw_html']
  ];
  bindMap.forEach(([elId, key]) => {
    const el = document.getElementById(elId);
    if (!el) return;
    el.addEventListener('input', () => {
      sigs[activeIdx][key] = el.value;
      if (key === 'color') document.getElementById('sig-color-pick').value = el.value;
      if (key === 'name') renderPills();
      renderPreview();
    });
    el.addEventListener('change', () => { sigs[activeIdx][key] = el.value; renderPreview(); });
  });
  document.getElementById('sig-color-pick').addEventListener('input', e => {
    sigs[activeIdx].color = e.target.value;
    document.getElementById('sig-color').value = e.target.value;
    renderPreview();
  });

  document.getElementById('btn-mode-visual').addEventListener('click', () => { sigs[activeIdx].mode = 'visual'; loadForm(); });
  document.getElementById('btn-mode-raw').addEventListener('click', () => { sigs[activeIdx].mode = 'raw'; loadForm(); });

  document.getElementById('bb-add-sig-btn').addEventListener('click', () => {
    const clone = Object.assign({}, sigs[activeIdx], { id: 'sig_' + Date.now(), name: 'Signature ' + (sigs.length + 1), mode: 'visual' });
    sigs.push(clone);
    activeIdx = sigs.length - 1;
    loadForm();
  });
  document.getElementById('bb-del-sig-btn').addEventListener('click', () => {
    if (sigs.length <= 1) return alert('At least one signature must remain.');
    sigs.splice(activeIdx, 1);
    activeIdx = Math.max(0, activeIdx - 1);
    loadForm();
  });
  document.getElementById('bb-copy-html').addEventListener('click', () => {
    navigator.clipboard?.writeText(document.getElementById('bb-rendered-html').value || '');
    alert('Signature HTML copied!');
  });
  document.getElementById('sig-logo-file')?.addEventListener('change', async function() {
    const file = this.files && this.files[0];
    if (!file) return;
    const statusEl = document.getElementById('sig-logo-upload-status');
    const formEl = document.getElementById('bb-sig-form');
    const csrfInp = formEl.querySelector('input[name="_token"]');
    if (statusEl) statusEl.textContent = 'Uploading image...';
    try {
      const fd = new FormData();
      if (csrfInp) fd.append('_token', csrfInp.value);
      fd.append('action', 'upload_logo');
      fd.append('active_sig_id', sigs[activeIdx].id || 'default');
      fd.append('sig_logo_file', file);
      const resp = await fetch(formEl.getAttribute('action'), { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
      const data = await resp.json();
      if (!data.ok || !data.url) throw new Error(data.message || 'Upload failed');
      sigs[activeIdx].logo_url = data.url;
      document.getElementById('sig-logo').value = data.url;
      renderPreview();
      if (statusEl) statusEl.innerHTML = '<span class="text-success">Uploaded! Click <strong>Save &amp; Apply Signature</strong> to publish.</span>';
    } catch (err) {
      if (statusEl) statusEl.innerHTML = '<span class="text-danger">' + esc(err.message) + '</span>';
    }
  });

  document.getElementById('sig-use-preset-logo')?.addEventListener('click', function() {
    const preset = this.dataset.logoUrl || '';
    if (!preset) return;
    sigs[activeIdx].logo_url = preset;
    document.getElementById('sig-logo').value = preset;
    renderPreview();
  });

  document.getElementById('bb-sig-form').addEventListener('submit', renderPreview);

  loadForm();
})();
</script>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
