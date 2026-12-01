<div class="page-title mb-1">My profile</div>
<div class="page-sub mb-4">Your own account. Everything an administrator
  controls is shown here but not editable.</div>

<div class="row g-4">

  <!-- ------------------------------------------------ who the account is -->
  <div class="col-lg-4">
    <div class="card-flat p-3 p-lg-4">
      <div class="d-flex align-items-center gap-3 mb-3">
        <div class="avatar avatar-lg <?= $user['role_type'] === 'Student' ? 'student' : '' ?>">
          <?= e(initials((string) $user['full_name'])) ?>
        </div>
        <div>
          <div class="h-ink fw-semibold"><?= e($user['full_name']) ?></div>
          <span class="chip chip-code"><?= e($user['role_type'] === 'Agent'
              ? 'Support officer' : $user['role_type']) ?></span>
        </div>
      </div>

      <dl class="profile-facts mb-0">
        <dt><?= $user['role_type'] === 'Student'
              ? 'Matriculation number' : 'Staff number' ?></dt>
        <dd><?= e($user['identifier_no']) ?></dd>

        <?php if ($user['role_type'] !== 'Student'): ?>
          <dt>Support unit</dt>
          <dd><?= e($user['dept_name'] ?? ($user['role_type'] === 'Admin'
                ? 'All units' : 'Not assigned')) ?></dd>
        <?php endif; ?>

        <dt>Account state</dt>
        <dd><?= (int) $user['is_active'] === 1
              ? '<span class="chip chip-resolved">Active</span>'
              : '<span class="chip chip-closed">Inactive</span>' ?></dd>

        <dt>Registered</dt>
        <dd><?= e(when($user['created_at'] ?? null)) ?></dd>
      </dl>

      <p class="footer-note mt-3 mb-0">Your
        <?= $user['role_type'] === 'Student' ? 'matriculation' : 'staff' ?>
        number<?= $user['role_type'] === 'Student' ? ' and your role are'
              : ', your role and your unit are' ?> held by the institution. An
        administrator changes those on the Staff accounts screen, so they
        cannot be edited here.</p>
    </div>

    <?php if ($user['role_type'] !== 'Admin'): /* an administrator neither
          raises tickets nor is assigned any, so three zeroes would say
          nothing */ ?>
    <div class="row g-2 mt-1">
      <div class="col-4">
        <div class="stat">
          <div class="n"><?= (int) $summary['total'] ?></div>
          <div class="k"><?= $user['role_type'] === 'Agent'
              ? 'Assigned' : 'Tickets' ?></div>
        </div>
      </div>
      <div class="col-4">
        <div class="stat">
          <div class="n"><?= (int) $summary['open_now'] ?></div>
          <div class="k">Open</div>
        </div>
      </div>
      <div class="col-4">
        <div class="stat">
          <div class="n"><?= (int) $summary['closed'] ?></div>
          <div class="k">Closed</div>
        </div>
      </div>
    </div>
    <?php endif; ?>
  </div>

  <!-- ------------------------------------------------------ what may change -->
  <div class="col-lg-8">

    <div class="card-flat p-3 p-lg-4 mb-4">
      <div class="card-header px-0 pt-0 mb-3">Your details</div>

      <?php if ($errors !== []): ?>
        <div class="alert alert-danger py-2">
          <?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
        </div>
      <?php endif; ?>

      <form method="post" action="<?= url('/profile') ?>" novalidate>
        <?= Csrf::field() ?>
        <input type="hidden" name="action" value="details">

        <div class="mb-3">
          <label class="form-label" for="full_name">Full name</label>
          <input class="form-control" id="full_name" name="full_name" required
                 value="<?= e($old['full_name'] ?? $user['full_name']) ?>">
          <div class="form-text">This is the name officers see on your tickets.</div>
        </div>

        <div class="mb-3">
          <label class="form-label" for="email">E-mail address</label>
          <input type="email" class="form-control" id="email" name="email" required
                 value="<?= e($old['email'] ?? $user['email']) ?>">
          <div class="form-text">Notifications go here, and it is what you sign
            in with.</div>
        </div>

        <div class="mb-3 confirm-box">
          <label class="form-label" for="current">Current password</label>
          <input type="password" class="form-control" id="current" name="current"
                 required autocomplete="current-password">
          <div class="form-text mb-0">Asked for because changing the address on
            an account is how somebody who finds an unattended screen would
            keep it.</div>
        </div>

        <button class="btn btn-ink">Save changes</button>
      </form>
    </div>

    <div class="card-flat p-3 p-lg-4">
      <div class="card-header px-0 pt-0 mb-3">Change your password</div>

      <?php if ($pwdErrors !== []): ?>
        <div class="alert alert-danger py-2">
          <?php foreach ($pwdErrors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
        </div>
      <?php endif; ?>

      <form method="post" action="<?= url('/profile') ?>" novalidate>
        <?= Csrf::field() ?>
        <input type="hidden" name="action" value="password">

        <div class="mb-3">
          <label class="form-label" for="current_password">Current password</label>
          <input type="password" class="form-control" id="current_password"
                 name="current_password" required autocomplete="current-password">
        </div>

        <div class="row g-2">
          <div class="col-sm-6 mb-3">
            <label class="form-label" for="password">New password</label>
            <input type="password" class="form-control" id="password" name="password"
                   required minlength="8" autocomplete="new-password">
          </div>
          <div class="col-sm-6 mb-3">
            <label class="form-label" for="confirm">Repeat new password</label>
            <input type="password" class="form-control" id="confirm" name="confirm"
                   required minlength="8" autocomplete="new-password">
          </div>
        </div>
        <div class="form-text mb-3">At least eight characters. A phrase you will
          remember is better than a short word.</div>

        <button class="btn btn-outline-secondary">Change password</button>
      </form>
    </div>

  </div>
</div>
