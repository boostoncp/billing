<?php
/** @var array $contacts @var ?string $success */
ob_start();
?>
<h1 class="h4 fw-semibold mb-3">Contacts &amp; Sub-Users</h1>

<?php if (!empty($success)): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="card">
      <div class="card-header fw-semibold">Existing Contacts</div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead>
            <tr>
              <th>Name</th>
              <th>Email</th>
              <th>Phone</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($contacts)): ?>
              <tr><td colspan="3" class="text-center text-secondary py-4">No contacts added yet.</td></tr>
            <?php else: foreach ($contacts as $ct): ?>
              <tr>
                <td class="fw-medium"><?= e(trim($ct['first_name'] . ' ' . $ct['last_name'])) ?></td>
                <td><?= e($ct['email']) ?></td>
                <td><?= e($ct['phone'] ?: '—') ?></td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card">
      <div class="card-header fw-semibold">Add New Contact</div>
      <div class="card-body">
        <form method="post" action="<?= e(app_url('client/contacts')) ?>">
          <?= \App\Core\Csrf::field() ?>
          <div class="mb-2"><label class="form-label small">First Name *</label><input type="text" name="first_name" class="form-control" required></div>
          <div class="mb-2"><label class="form-label small">Last Name</label><input type="text" name="last_name" class="form-control"></div>
          <div class="mb-2"><label class="form-label small">Email Address *</label><input type="email" name="email" class="form-control" required></div>
          <div class="mb-3"><label class="form-label small">Phone</label><input type="text" name="phone" class="form-control"></div>
          <button type="submit" class="btn btn-primary btn-sm">Add Contact</button>
        </form>
      </div>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require \App\Core\Theme::clientLayoutPath();
