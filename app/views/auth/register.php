<h2 class="h5 mb-1">Create a student account</h2>
<p class="text-muted small mb-4">Staff accounts are created by the
  administrator, or on the
  <?php if ((string) Config::get('staff_signup_code', '') !== ''): ?>
    <a href="<?= url('/register/staff') ?>">staff registration page</a> with the
    institutional code.
  <?php else: ?>
    Staff accounts screen.
  <?php endif; ?></p>

<?php if ($errors !== []): ?>
  <div class="alert alert-danger py-2">
    <?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
  </div>
<?php endif; ?>

<form method="post" action="<?= url('/register') ?>" novalidate>
  <?= Csrf::field() ?>

  <div class="mb-3">
    <label class="form-label" for="matric_no">Matriculation number</label>
    <input class="form-control" id="matric_no" name="matric_no" required
           value="<?= e($old['identifier_no'] ?? '') ?>" placeholder="236362">
  </div>

  <div class="mb-3">
    <label class="form-label" for="full_name">Full name</label>
    <input class="form-control" id="full_name" name="full_name" required
           value="<?= e($old['full_name'] ?? '') ?>" placeholder="Surname, First name">
  </div>

  <div class="mb-3">
    <label class="form-label" for="email">E-mail address</label>
    <input type="email" class="form-control" id="email" name="email" required
           value="<?= e($old['email'] ?? '') ?>">
    <div class="form-text">Use your institutional address if you have one.</div>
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
  <div class="form-text mb-3">At least eight characters. A phrase you will
    remember is better than a short word.</div>

  <button class="btn btn-ink w-100 py-2">Create account</button>
</form>

<hr class="my-4">
<p class="small mb-0">Already registered? <a href="<?= url('/login') ?>">Sign in</a></p>
