<?php
ob_start();
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">Downloads</h1>
    <div class="small text-secondary">Guides, tools, and client resources.</div>
  </div>
</div>

<?php if (empty($items)): ?>
  <div class="card"><div class="card-body text-secondary small text-center py-4">No downloadable files published yet.</div></div>
<?php else: ?>
  <div class="row g-3">
    <?php foreach ($items as $it): ?>
      <div class="col-md-6">
        <div class="card h-100">
          <div class="card-body d-flex flex-column justify-content-between gap-2">
            <div>
              <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                <h2 class="h6 fw-semibold mb-0"><?= e((string) $it['title']) ?></h2>
                <span class="badge text-bg-light border"><?= e((string) ($it['category'] ?: 'General')) ?></span>
              </div>
              <?php if (!empty($it['description'])): ?>
                <p class="small text-secondary mb-2"><?= nl2br(e((string) $it['description'])) ?></p>
              <?php endif; ?>
            </div>
            <div class="d-flex justify-content-between align-items-center pt-2 border-top small">
              <span class="text-secondary"><i class="bi bi-download me-1"></i><?= (int) ($it['downloads_count'] ?? 0) ?> downloads</span>
              <a href="<?= e(app_url('downloads/' . (int) $it['id'])) ?>" class="btn btn-sm btn-primary py-0 px-3" target="_blank" rel="noopener">Download &rarr;</a>
            </div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
<?php
$content = ob_get_clean();
require \App\Core\Theme::clientLayoutPath();
