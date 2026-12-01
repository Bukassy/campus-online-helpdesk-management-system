<?php /** The signed-out shell: no navigation, nothing to reach. */ ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> &middot; <?= e(APP_NAME) ?></title>
<link rel="icon" href="<?= url('favicon.svg') ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= url('assets/css/bootstrap.min.css') ?>">
<link rel="stylesheet" href="<?= url('assets/css/app.css') ?>">
</head>
<body>
<div class="auth-wrap">
  <div class="container">
    <div class="row justify-content-center align-items-center g-5">

      <div class="col-lg-5 d-none d-lg-block auth-brand">
        <h1><?= e(APP_NAME) ?></h1>
        <p class="mb-0"><?= e(ORG_NAME) ?></p>
        <ul class="auth-points">
          <li>Log a complaint once, from anywhere, without queuing at an office.</li>
          <li>Get a tracking reference the moment you submit it.</li>
          <li>See where the matter stands without going back in person.</li>
          <li>Search answers to common questions before raising a ticket.</li>
        </ul>
      </div>

      <div class="col-lg-5 col-md-8">
        <div class="auth-card">
          <?php if ($flash !== null): ?>
            <div class="alert alert-<?= e($flash['kind']) ?> py-2"><?= e($flash['message']) ?></div>
          <?php endif; ?>
          <?= $content ?>
        </div>
      </div>

    </div>
  </div>
</div>
<script src="<?= url('assets/js/bootstrap.bundle.min.js') ?>"></script>
</body>
</html>
