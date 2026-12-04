<?php
ob_start();
$t = $tab ?? 'sender';
$cnt = $counts ?? ['sender' => 0, 'subject' => 0, 'phrase' => 0];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h5 fw-semibold mb-0">Support Ticket Spam Control</h1>
    <div class="small text-secondary">Block unwanted senders, ticket subjects, or spam phrases automatically.</div>
  </div>
  <div class="d-flex gap-2">
    <a href="<?= e(admin_url('setup/departments')) ?>" class="btn btn-outline-secondary btn-sm">Support Departments</a>
    <a href="<?= e(admin_url('setup')) ?>" class="btn btn-outline-secondary btn-sm">&larr; System Settings</a>
  </div>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success py-2 small"><?= e($success) ?></div><?php endif; ?>

<div class="card mb-3">
  <div class="card-body py-2">
    <form method="post" action="<?= e(admin_url('setup/spam-control')) ?>" class="row g-2 align-items-center">
      <?= \App\Core\Csrf::field() ?>
      <div class="col-auto"><span class="small fw-semibold">Add: Type / Value</span></div>
      <div class="col-md-2">
        <select name="type" class="form-select form-select-sm">
          <option value="sender" <?= $t === 'sender' ? 'selected' : '' ?>>Sender</option>
          <option value="subject" <?= $t === 'subject' ? 'selected' : '' ?>>Subject</option>
          <option value="phrase" <?= $t === 'phrase' ? 'selected' : '' ?>>Phrase</option>
        </select>
      </div>
      <div class="col-md-5"><input type="text" name="content" class="form-control form-control-sm" placeholder="spammer@example.com or blocked phrase..." required></div>
      <div class="col-auto"><button type="submit" class="btn btn-primary btn-sm">Add New Spam Control</button></div>
    </form>
  </div>
</div>

<ul class="nav nav-tabs mb-3">
  <li class="nav-item"><a class="nav-link <?= $t === 'sender' ? 'active fw-medium' : '' ?>" href="<?= e(admin_url('setup/spam-control?tab=sender')) ?>">Blocked Senders (<?= (int) $cnt['sender'] ?>)</a></li>
  <li class="nav-item"><a class="nav-link <?= $t === 'subject' ? 'active fw-medium' : '' ?>" href="<?= e(admin_url('setup/spam-control?tab=subject')) ?>">Blocked Subjects (<?= (int) $cnt['subject'] ?>)</a></li>
  <li class="nav-item"><a class="nav-link <?= $t === 'phrase' ? 'active fw-medium' : '' ?>" href="<?= e(admin_url('setup/spam-control?tab=phrase')) ?>">Blocked Phrases (<?= (int) $cnt['phrase'] ?>)</a></li>
</ul>

<div class="card">
  <div class="table-responsive">
    <table class="table table-sm table-hover align-middle mb-0">
      <thead><tr><th>Content</th><th style="width:140px;">Added</th><th class="text-end" style="width:90px;">Action</th></tr></thead>
      <tbody>
        <?php foreach (($items ?? []) as $it): ?>
          <tr>
            <td class="font-monospace small"><?= e($it['content']) ?></td>
            <td class="small text-secondary"><?= e(substr((string) $it['created_at'], 0, 10)) ?></td>
            <td class="text-end">
              <form method="post" action="<?= e(admin_url('setup/spam-control')) ?>" class="d-inline">
                <?= \App\Core\Csrf::field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int) $it['id'] ?>">
                <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2">&times;</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($items)): ?><tr><td colspan="3" class="text-center text-secondary py-4">No blocked entries in this category yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
$content = ob_get_clean();
require base_path('templates/admin/layouts/main.php');
