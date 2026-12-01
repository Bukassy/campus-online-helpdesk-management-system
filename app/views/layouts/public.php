<?php /** The public shell: a navigation bar and a footer, nothing signed in. */
$here = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '';
$on   = static fn (string $path): string =>
    str_ends_with(rtrim($here, '/') ?: '/', rtrim($path, '/') ?: '/') ? ' active' : '';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> &middot; <?= e(APP_NAME) ?></title>
<meta name="description" content="Log a campus complaint or request once, from
  anywhere, and follow it by its reference until it is settled.">
<link rel="icon" href="<?= url('favicon.svg') ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= url('assets/css/bootstrap.min.css') ?>">
<link rel="stylesheet" href="<?= url('assets/css/app.css') ?>">
</head>
<body data-role="Guest" class="public">

<nav class="navbar navbar-expand-lg public-nav">
  <div class="container">
    <a class="navbar-brand" href="<?= url('/') ?>">
      <?= e(APP_NAME) ?><small><?= e(ORG_NAME) ?></small>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse"
            data-bs-target="#publicnav" aria-controls="publicnav"
            aria-expanded="false" aria-label="Menu">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="publicnav">
      <ul class="navbar-nav ms-auto align-items-lg-center">
        <li class="nav-item"><a class="nav-link<?= $on('/') ?>" href="<?= url('/') ?>">Home</a></li>
        <li class="nav-item"><a class="nav-link<?= $on('/about') ?>" href="<?= url('/about') ?>">About</a></li>
        <li class="nav-item"><a class="nav-link<?= $on('/help') ?>" href="<?= url('/help') ?>">How it works</a></li>
        <li class="nav-item"><a class="nav-link<?= $on('/contact') ?>" href="<?= url('/contact') ?>">Contact</a></li>
        <li class="nav-item"><a class="nav-link<?= $on('/track') ?>" href="<?= url('/track') ?>">Track a ticket</a></li>
        <li class="nav-item ms-lg-3 mt-2 mt-lg-0">
          <a class="btn btn-sm btn-outline-ink" href="<?= url('/login') ?>">Sign in</a>
        </li>
        <li class="nav-item ms-lg-2 mt-2 mt-lg-0">
          <a class="btn btn-sm btn-ink" href="<?= url('/register') ?>">Create an account</a>
        </li>
      </ul>
    </div>
  </div>
</nav>

<?php if ($flash !== null): ?>
  <div class="container mt-3">
    <div class="alert alert-<?= e($flash['kind']) ?> py-2 mb-0"><?= e($flash['message']) ?></div>
  </div>
<?php endif; ?>

<main><?= $content ?></main>

<footer class="public-footer">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-5">
        <div class="foot-brand"><?= e(APP_NAME) ?></div>
        <p class="mb-2"><?= e(ORG_NAME) ?></p>
        <p class="mb-0">One place to raise a complaint or a request, with a
          reference you can follow until somebody has answered it.</p>
      </div>
      <div class="col-6 col-lg-3">
        <div class="foot-head">Pages</div>
        <ul class="foot-list">
          <li><a href="<?= url('/') ?>">Home</a></li>
          <li><a href="<?= url('/about') ?>">About the help desk</a></li>
          <li><a href="<?= url('/help') ?>">How it works</a></li>
          <li><a href="<?= url('/contact') ?>">Contact</a></li>
        </ul>
      </div>
      <div class="col-6 col-lg-4">
        <div class="foot-head">Your tickets</div>
        <ul class="foot-list">
          <li><a href="<?= url('/register') ?>">Create a student account</a></li>
          <li><a href="<?= url('/login') ?>">Sign in</a></li>
          <li><a href="<?= url('/track') ?>">Follow a ticket by its reference</a></li>
        </ul>
      </div>
    </div>
    <div class="foot-rule">
      A final year project of the Department of Computer Science,
      <?= e(ORG_NAME) ?>.
    </div>
  </div>
</footer>

<script src="<?= url('assets/js/bootstrap.bundle.min.js') ?>"></script>
</body>
</html>
