<?php
/**
 * Two different refusals land here and a person should be able to tell them
 * apart. One is a record that belongs to somebody else; the other is an
 * action this role is not permitted at all, which is a policy an
 * administrator can change.
 */
$permission = $needed ?? null;
?>
<div class="row justify-content-center">
  <div class="col-lg-6 text-center">
    <div class="card-flat p-5">
      <div class="h1 h-ink mb-2">403</div>

      <?php if ($permission !== null): ?>
        <h2 class="h5 h-ink mb-2">Your role does not include this</h2>
        <p class="text-muted small mb-3">
          You are signed in
          <?php if ($actor !== null): ?>as a
            <?= e(strtolower(Role::name($actor['role']))) ?><?php endif; ?>,
          and that role is not permitted to do this. Nothing has been shown to
          you and nothing has been changed.
        </p>
        <p class="text-muted small mb-4">
          If this is part of your work, an administrator can grant it on the
          Roles and permissions screen. The permission is called
          <code><?= e($permission) ?></code>.
        </p>
      <?php else: ?>
        <h2 class="h5 h-ink mb-2">That is not yours to open</h2>
        <p class="text-muted small mb-4">
          You are signed in, but this record belongs to somebody else or to
          another unit. Nothing about it has been shown to you.
        </p>
      <?php endif; ?>

      <a class="btn btn-ink" href="<?= url('/') ?>">Back to my own work</a>
    </div>
  </div>
</div>
