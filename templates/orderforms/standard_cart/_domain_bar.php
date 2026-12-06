<div class="card mb-4">
  <div class="card-body">
    <form id="bb-domain-check-form" class="row g-2 align-items-center">
      <div class="col-md-9">
        <input type="text" id="bb-domain-input" class="form-control" value="<?= e($preDomain ?? '') ?>" placeholder="Search for your domain name (e.g. mybrand.com)...">
      </div>
      <div class="col-md-3">
        <button type="submit" class="btn btn-primary w-100"><i class="bi bi-search me-1"></i> Check Domain</button>
      </div>
    </form>
    <div id="bb-domain-result" class="mt-3 d-none"></div>
    <?php if (!empty($tlds)): ?>
      <div class="d-flex flex-wrap gap-2 mt-2 pt-2 border-top small">
        <?php foreach ($tlds as $tl): ?>
          <a href="<?= e(app_url('cart/domains?tld=' . urlencode($tl['tld']))) ?>" class="badge text-bg-secondary-subtle text-body border text-decoration-none">
            <?= e($tl['tld']) ?> &middot; <?= e(format_price($tl['register_price'])) ?>/yr
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>
<script>
document.getElementById('bb-domain-check-form')?.addEventListener('submit', async function (e) {
  e.preventDefault();
  const dom = document.getElementById('bb-domain-input').value.trim();
  const resEl = document.getElementById('bb-domain-result');
  if (!dom) return;
  const esc = s => String(s || '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  resEl.className = 'mt-3 small alert alert-secondary py-2 mb-0';
  resEl.textContent = 'Checking ' + dom + '...';
  try {
    const r = await fetch('<?= e(app_url('cart/domain-check')) ?>?domain=' + encodeURIComponent(dom));
    const data = await r.json();
    if (!data.ok) {
      resEl.className = 'mt-3 small alert alert-danger py-2 mb-0';
      resEl.textContent = data.message || 'Invalid domain.';
      return;
    }
    const domUrl = '<?= e(app_url('cart/domains')) ?>?domain=' + encodeURIComponent(data.domain) + '&mode=' + (data.available ? 'register' : 'transfer');
    const actionLabel = data.available ? 'Register (' + data.register_price + ')' : 'Transfer (' + data.transfer_price + ')';
    const sugs = (data.suggestions || []).filter(s => s.available).slice(0, 4).map(s =>
      '<a href="<?= e(app_url('cart/domains')) ?>?domain=' + encodeURIComponent(s.domain) + '&mode=register" class="badge text-bg-light text-body border text-decoration-none py-1 px-2">' + esc(s.domain) + ' &middot; ' + esc(s.register_price) + '</a>'
    ).join(' ');
    resEl.className = 'mt-3 small alert py-2 px-3 mb-0 ' + (data.available ? 'alert-success' : 'alert-warning');
    resEl.innerHTML =
      '<div class="d-flex flex-wrap justify-content-between align-items-center gap-2">' +
        '<div><strong>' + esc(data.message) + '</strong></div>' +
        '<a href="' + domUrl + '" class="btn btn-sm ' + (data.available ? 'btn-success' : 'btn-primary') + '">' + esc(actionLabel) + ' &rarr;</a>' +
      '</div>' +
      (sugs ? '<div class="d-flex flex-wrap align-items-center gap-1 mt-2 pt-2 border-top"><span class="text-secondary me-1">Suggestions:</span>' + sugs + '</div>' : '');
  } catch (err) {
    resEl.className = 'mt-3 small alert alert-danger py-2 mb-0';
    resEl.textContent = 'Lookup failed.';
  }
});
</script>
