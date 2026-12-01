<h2 class="h5 mb-1">Follow a ticket</h2>
<p class="text-muted small mb-4">Enter the code you were given when you logged it.</p>

<form method="get" action="<?= url('/track') ?>" class="mb-3">
  <div class="input-group">
    <input class="form-control" name="code" value="<?= e($code) ?>"
           placeholder="CHD-2026-0001" autocomplete="off">
    <button class="btn btn-ink">Check</button>
  </div>
</form>

<?php if ($tried && $ticket === null): ?>
  <div class="alert alert-warning py-2 small mb-0">
    No ticket carries that code. Check it against the message you were sent,
    including the year.
  </div>
<?php elseif ($ticket !== null): ?>
  <div class="card-flat p-3">
    <div class="d-flex justify-content-between align-items-start mb-2">
      <strong class="h-ink"><?= e($ticket['subject']) ?></strong>
      <?= statusBadge((string) $ticket['status']) ?>
    </div>
    <dl class="row small mb-0">
      <dt class="col-5 fw-normal text-muted">Category</dt>
      <dd class="col-7"><?= e($ticket['category']) ?></dd>
      <dt class="col-5 fw-normal text-muted">Unit</dt>
      <dd class="col-7"><?= e($ticket['dept_name']) ?></dd>
      <dt class="col-5 fw-normal text-muted">Logged</dt>
      <dd class="col-7"><?= e(when((string) $ticket['created_at'])) ?></dd>
      <dt class="col-5 fw-normal text-muted">Last activity</dt>
      <dd class="col-7 mb-0"><?= e(ago((string) $ticket['updated_at'])) ?></dd>
    </dl>
  </div>
  <p class="small text-muted mt-3 mb-0">Sign in to read the conversation or reply.</p>
<?php endif; ?>

<hr class="my-4">
<p class="small mb-0"><a href="<?= url('/login') ?>">Back to sign in</a></p>
