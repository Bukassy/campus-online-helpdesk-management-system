<h2 class="h5 mb-1">Staff registration</h2>
<p class="text-muted small mb-4">For support officers and administrators. This
  page needs the registration code held by the Help Desk administrator.</p>

<?php if ($errors !== []): ?>
  <div class="alert alert-danger py-2">
    <?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
  </div>
<?php endif; ?>

<form method="post" action="<?= url('/register/staff') ?>" novalidate>
  <?= Csrf::field() ?>

  <div class="mb-3">
    <label class="form-label" for="staff_no">Staff number</label>
    <input class="form-control" id="staff_no" name="staff_no" required
           value="<?= e($old['identifier_no'] ?? '') ?>" placeholder="STF/2041">
  </div>

  <div class="mb-3">
    <label class="form-label" for="full_name">Full name</label>
    <input class="form-control" id="full_name" name="full_name" required
           value="<?= e($old['full_name'] ?? '') ?>" placeholder="Surname, First name">
  </div>

  <div class="mb-3">
    <label class="form-label" for="email">Work e-mail address</label>
    <input type="email" class="form-control" id="email" name="email" required
           value="<?= e($old['email'] ?? '') ?>">
  </div>

  <div class="mb-3">
    <label class="form-label" for="role_type">Role</label>
    <select class="form-select" id="role_type" name="role_type" required>
      <?php $role = $old['role_type'] ?? ''; ?>
      <option value="" <?= $role === '' ? 'selected' : '' ?>>Choose a role</option>
      <option value="Agent" <?= $role === 'Agent' ? 'selected' : '' ?>>
        Support officer: handles the tickets routed to one unit</option>
      <option value="Admin" <?= $role === 'Admin' ? 'selected' : '' ?>>
        Administrator: sees every unit, the analytics and the accounts</option>
    </select>
  </div>

  <div class="mb-3" id="unit-field">
    <label class="form-label" for="dept_id">Support unit</label>
    <select class="form-select" id="dept_id" name="dept_id">
      <option value="">Choose a unit</option>
      <?php foreach ($units as $u): ?>
        <option value="<?= (int) $u['dept_id'] ?>"
          <?= (int) ($old['dept_id'] ?? 0) === (int) $u['dept_id'] ? 'selected' : '' ?>>
          <?= e($u['dept_name']) ?> (<?= e($u['dept_code']) ?>)</option>
      <?php endforeach; ?>
    </select>
    <?php if ($units === []): ?>
      <div class="form-text text-danger">No support units exist yet. Import
        <code>sql/schema.sql</code>, which creates the five units, or have an
        administrator add them on the Departments screen.</div>
    <?php else: ?>
      <div class="form-text">Tickets are routed to a unit, so an officer
        needs one. An administrator does not: leave it unchosen.</div>
    <?php endif; ?>
  </div>

  <div class="row g-2">
    <div class="col-sm-6 mb-3">
      <label class="form-label" for="password">Password</label>
      <input type="password" class="form-control" id="password" name="password"
             required minlength="8" autocomplete="new-password">
    </div>
    <div class="col-sm-6 mb-3">
      <label class="form-label" for="confirm">Repeat password</label>
      <input type="password" class="form-control" id="confirm" name="confirm"
             required minlength="8" autocomplete="new-password">
    </div>
  </div>

  <div class="mb-3 confirm-box">
    <label class="form-label" for="staff_code">Staff registration code</label>
    <input class="form-control" id="staff_code" name="staff_code" required
           autocomplete="off">
    <div class="form-text mb-0">Held by the Help Desk administrator and set in
      <code>config/config.php</code>. Without it this page creates nothing.</div>
  </div>

  <button class="btn btn-ink w-100 py-2">Create staff account</button>
</form>

<hr class="my-4">
<p class="small mb-1">Already registered? <a href="<?= url('/login') ?>">Sign in</a></p>
<p class="small text-muted mb-0">A student? <a href="<?= url('/register') ?>">Create a
  student account</a> instead. No code needed.</p>

<script>
/* The unit only matters to an officer, so it is hidden for an administrator.
   This is a convenience: the rule itself is enforced on the server, in
   Validator::checkStaffRegistration. */
(function () {
  var role = document.getElementById('role_type'),
      unit = document.getElementById('unit-field');
  function sync() { unit.style.display = role.value === 'Admin' ? 'none' : ''; }
  role.addEventListener('change', sync);
  sync();
})();
</script>
