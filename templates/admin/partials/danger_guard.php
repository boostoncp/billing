<?php
/**
 * Shared 2-Stage Destructive Bulk Confirmation Modal with Visual Canvas CAPTCHA.
 * Usage on any submit button:
 *   data-danger-confirm="Title"
 *   data-danger-impact="Impact explanation"
 *   data-danger-count-selector=".row-chk:checked"
 */
?>
<div class="modal fade" id="bbDangerGuardModal" tabindex="-1" data-bs-backdrop="static">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-danger">
      <div class="modal-header bg-danger text-white py-2">
        <h5 class="modal-title h6 fw-semibold mb-0">
          <i class="bi bi-exclamation-octagon-fill me-1"></i>
          <span id="dg-modal-title">Warning 1 of 2 — Confirm Deletion</span>
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <!-- Warning Step 1: Impact Review -->
      <div class="modal-body" id="dg-step-1">
        <div class="alert alert-danger py-2 px-3 small mb-3">
          <strong id="dg-action-label">Destructive Action</strong>:
          You have selected <strong id="dg-count-1">0</strong> record(s).
        </div>
        <p class="small text-body mb-3" id="dg-impact-text">This action will permanently delete the selected records.</p>
        <div class="form-check p-2 px-3 border rounded bg-body-tertiary">
          <input class="form-check-input ms-0 me-2" type="checkbox" id="dg-ack-chk">
          <label class="form-check-label small fw-medium" for="dg-ack-chk">
            I have reviewed the selected records and understand this deletion cannot be undone.
          </label>
        </div>
      </div>

      <!-- Warning Step 2: Visual Captcha Verification -->
      <div class="modal-body d-none" id="dg-step-2">
        <div class="alert alert-warning py-2 px-3 small mb-3">
          <i class="bi bi-shield-exclamation me-1"></i>
          <strong>FINAL WARNING (2 of 2):</strong> Permanently deleting <strong id="dg-count-2">0</strong> record(s). Complete the security verification below to unlock deletion.
        </div>
        <div class="d-flex align-items-center justify-content-between gap-2 p-2 border rounded bg-body-tertiary mb-2">
          <canvas id="dg-captcha-canvas" width="210" height="58" class="rounded border bg-white" style="max-width:210px;"></canvas>
          <button type="button" class="btn btn-sm btn-outline-secondary" id="dg-captcha-refresh" title="New Code">
            <i class="bi bi-arrow-clockwise me-1"></i>New Code
          </button>
        </div>
        <label class="form-label small fw-medium mb-1">Type the 5-character verification code shown above *</label>
        <input type="text" id="dg-captcha-input" class="form-control form-control-sm font-monospace text-uppercase" maxlength="8" autocomplete="off" placeholder="Enter verification code">
        <div class="text-danger small mt-1 d-none" id="dg-captcha-err">Verification code does not match. Please try again.</div>
      </div>

      <div class="modal-footer py-2">
        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel Safely</button>
        <button type="button" class="btn btn-sm btn-warning fw-medium" id="dg-btn-next" disabled>Continue to Final Warning (2/2) &rarr;</button>
        <button type="button" class="btn btn-sm btn-danger fw-medium d-none" id="dg-btn-exec" disabled>
          <i class="bi bi-trash3-fill me-1"></i>Yes, Permanently Delete
        </button>
      </div>
    </div>
  </div>
</div>

<script>
(function() {
  let activeBtn = null;
  let activeForm = null;
  let captchaCode = '';

  const modalEl   = document.getElementById('bbDangerGuardModal');
  const titleEl   = document.getElementById('dg-modal-title');
  const step1El   = document.getElementById('dg-step-1');
  const step2El   = document.getElementById('dg-step-2');
  const actLbl    = document.getElementById('dg-action-label');
  const impactEl  = document.getElementById('dg-impact-text');
  const cnt1El    = document.getElementById('dg-count-1');
  const cnt2El    = document.getElementById('dg-count-2');
  const ackChk    = document.getElementById('dg-ack-chk');
  const btnNext   = document.getElementById('dg-btn-next');
  const btnExec   = document.getElementById('dg-btn-exec');
  const capInput  = document.getElementById('dg-captcha-input');
  const capErr    = document.getElementById('dg-captcha-err');
  const capCanvas = document.getElementById('dg-captcha-canvas');

  function drawCaptcha() {
    const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    captchaCode = '';
    for (let i = 0; i < 5; i++) {
      captchaCode += chars.charAt(Math.floor(Math.random() * chars.length));
    }
    if (!capCanvas || !capCanvas.getContext) return;
    const ctx = capCanvas.getContext('2d');
    ctx.clearRect(0, 0, capCanvas.width, capCanvas.height);
    ctx.fillStyle = '#f8fafc';
    ctx.fillRect(0, 0, capCanvas.width, capCanvas.height);

    for (let i = 0; i < 6; i++) {
      ctx.strokeStyle = i % 2 === 0 ? 'rgba(220,53,69,0.28)' : 'rgba(24,88,168,0.28)';
      ctx.lineWidth = 1.4;
      ctx.beginPath();
      ctx.moveTo(Math.random() * capCanvas.width, Math.random() * capCanvas.height);
      ctx.lineTo(Math.random() * capCanvas.width, Math.random() * capCanvas.height);
      ctx.stroke();
    }
    ctx.textBaseline = 'middle';
    for (let i = 0; i < captchaCode.length; i++) {
      ctx.save();
      const x = 24 + i * 36;
      const y = 30 + (Math.random() * 8 - 4);
      const angle = (Math.random() * 0.36) - 0.18;
      ctx.translate(x, y);
      ctx.rotate(angle);
      ctx.font = 'bold 26px ui-monospace, SFMono-Regular, Menlo, monospace';
      ctx.fillStyle = i % 2 === 0 ? '#b91c1c' : '#1e3a8a';
      ctx.fillText(captchaCode[i], 0, 0);
      ctx.restore();
    }
  }

  function resetToStep1() {
    titleEl.textContent = 'Warning 1 of 2 — Confirm Deletion';
    step1El.classList.remove('d-none');
    step2El.classList.add('d-none');
    ackChk.checked = false;
    btnNext.classList.remove('d-none');
    btnNext.disabled = true;
    btnExec.classList.add('d-none');
    btnExec.disabled = true;
    capInput.value = '';
    capErr.classList.add('d-none');
  }

  document.addEventListener('click', function(e) {
    const btn = e.target.closest('[data-danger-confirm]');
    if (!btn) return;
    const form = btn.closest('form');
    if (!form) return;

    const sel = btn.getAttribute('data-danger-count-selector');
    let count = 1;
    if (sel) {
      count = form.querySelectorAll(sel).length || document.querySelectorAll(sel).length;
      if (count === 0) {
        e.preventDefault();
        alert('Please select at least 1 item before running this bulk action.');
        return;
      }
    }

    e.preventDefault();
    activeBtn  = btn;
    activeForm = form;

    actLbl.textContent   = btn.getAttribute('data-danger-confirm') || 'Permanent Deletion';
    impactEl.textContent = btn.getAttribute('data-danger-impact') || 'All selected records will be permanently deleted.';
    cnt1El.textContent   = String(count);
    cnt2El.textContent   = String(count);

    resetToStep1();
    if (window.bootstrap) {
      bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }
  });

  ackChk?.addEventListener('change', function() {
    btnNext.disabled = !this.checked;
  });

  btnNext?.addEventListener('click', function() {
    titleEl.textContent = 'Final Warning 2 of 2 — Security Captcha';
    step1El.classList.add('d-none');
    step2El.classList.remove('d-none');
    btnNext.classList.add('d-none');
    btnExec.classList.remove('d-none');
    capInput.value = '';
    btnExec.disabled = true;
    capErr.classList.add('d-none');
    drawCaptcha();
    setTimeout(() => capInput.focus(), 80);
  });

  document.getElementById('dg-captcha-refresh')?.addEventListener('click', function() {
    drawCaptcha();
    capInput.value = '';
    btnExec.disabled = true;
    capInput.focus();
  });

  capInput?.addEventListener('input', function() {
    const val = this.value.trim().toUpperCase();
    btnExec.disabled = val.length !== captchaCode.length;
    capErr.classList.add('d-none');
  });

  btnExec?.addEventListener('click', function() {
    const typed = capInput.value.trim().toUpperCase();
    if (typed === '' || typed !== captchaCode) {
      capErr.classList.remove('d-none');
      drawCaptcha();
      capInput.value = '';
      btnExec.disabled = true;
      capInput.focus();
      return;
    }
    if (!activeForm) return;

    const addHidden = (n, v) => {
      let inp = activeForm.querySelector('input[type="hidden"][data-dg-temp="' + n + '"]');
      if (!inp) {
        inp = document.createElement('input');
        inp.type = 'hidden';
        inp.setAttribute('data-dg-temp', n);
        activeForm.appendChild(inp);
      }
      inp.name = n;
      inp.value = v;
    };

    addHidden('_danger_verified', '1');
    if (activeBtn && activeBtn.name) {
      addHidden(activeBtn.name, activeBtn.value || '1');
    }
    if (activeBtn && activeBtn.getAttribute('formaction')) {
      activeForm.action = activeBtn.getAttribute('formaction');
    } else if (activeForm.dataset.submitTargetAction) {
      activeForm.action = activeForm.dataset.submitTargetAction;
    }

    HTMLFormElement.prototype.submit.call(activeForm);
  });
})();
</script>
