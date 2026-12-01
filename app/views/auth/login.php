<h2 class="h5 mb-1">Sign in</h2>
<p class="text-muted small mb-4">Use the e-mail address you registered with.</p>

<?php if ($errors !== []): ?>
  <div class="alert alert-danger py-2">
    <?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
  </div>
<?php endif; ?>

<form method="post" action="<?= url('/login') ?>" novalidate>
  <?= Csrf::field() ?>

  <div class="mb-3">
    <label class="form-label" for="email">E-mail address</label>
    <input type="email" class="form-control" id="email" name="email" required
           autocomplete="username" value="<?= e($old['email'] ?? '') ?>">
  </div>

  <div class="mb-3">
    <label class="form-label" for="password">Password</label>
    <input type="password" class="form-control" id="password" name="password"
           required autocomplete="current-password">
  </div>

  <button class="btn btn-ink w-100 py-2">Sign in</button>
</form>

<hr class="my-4">
<p class="small mb-1">New here? <a href="<?= url('/register') ?>">Create a student account</a></p>
<p class="small mb-1">Have a tracking code?
  <a href="<?= url('/track') ?>">Follow a ticket without signing in</a></p>
<?php if ((string) Config::get('staff_signup_code', '') !== ''): ?>
  <p class="small text-muted mb-0">Support officer or administrator?
    <a href="<?= url('/register/staff') ?>">Staff registration</a></p>
<?php endif; ?>
