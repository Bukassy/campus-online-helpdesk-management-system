<?php /** The signed-in shell: top bar, side navigation, content. */ ?>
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
<?php
  /* The role is written onto the body so that the stylesheet can tell the
     three workspaces apart without a second template. A student, an officer
     and an administrator are doing different jobs and should not be able to
     mistake one screen for another. */
  $role = $actor['role'] ?? 'Guest';
  $workspace = match ($role) {
      'Student' => 'Student portal',
      'Agent'   => 'Officer workspace',
      'Admin'   => 'Administration',
      default   => ORG_NAME,
  };
?>
<body data-role="<?= e($role) ?>">

<div class="topbar">
  <div class="d-flex align-items-center justify-content-between">
    <div class="d-flex align-items-center gap-3">
      <?php if ($actor !== null): ?>
        <button class="btn btn-sm btn-outline-light d-lg-none" type="button"
                data-bs-toggle="collapse" data-bs-target="#sidenav">Menu</button>
      <?php endif; ?>
      <a class="brand" href="<?= url($actor !== null ? Auth::home($actor['role']) : '/login') ?>">
        <?= e(APP_NAME) ?>
        <small><?= e($workspace) ?></small>
      </a>
    </div>
    <div class="d-flex align-items-center gap-3">
      <?php if ($actor !== null): ?>
        <?php if (Auth::can('notification.view')):
                $unread = Notification::unreadCount($actor['id']); ?>
          <a class="bell" href="<?= url('/notifications') ?>"
             title="<?= $unread === 0 ? 'Notifications'
                     : $unread . ' unread' ?>">
            <svg width="19" height="19" viewBox="0 0 24 24" fill="none"
                 stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                 stroke-linejoin="round" aria-hidden="true">
              <path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"></path>
              <path d="M13.7 21a2 2 0 0 1-3.4 0"></path>
            </svg>
            <span class="visually-hidden">Notifications</span>
            <?php if ($unread > 0): ?>
              <span class="bell-count" data-unread><?= $unread > 99 ? '99+' : $unread ?></span>
            <?php else: ?>
              <span class="bell-count d-none" data-unread></span>
            <?php endif; ?>
          </a>
        <?php endif; ?>
        <a class="who" href="<?= url('/profile') ?>" title="Your profile">
          <span class="avatar sm"><?= e(initials($actor['name'])) ?></span>
          <span class="d-none d-sm-inline"><?= e($actor['name']) ?>
            <small><?= e(match ($role) {
              'Agent' => 'Support officer',
              'Admin' => 'Administrator',
              default => $role,
            }) ?></small>
          </span>
        </a>
        <form method="post" action="<?= url('/logout') ?>" class="m-0">
          <?= Csrf::field() ?>
          <button class="btn btn-sm btn-outline-light">Sign out</button>
        </form>
      <?php else: ?>
        <a class="btn btn-sm btn-outline-light" href="<?= url('/login') ?>">Sign in</a>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="container-fluid">
<div class="row">

  <?php if ($actor !== null): ?>
  <nav class="col-lg-2 sidebar collapse d-lg-block" id="sidenav">
    <?php $here = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? ''; ?>
    <?php
      /* The navigation is built from the same permission rows the access
         check reads, so a link is shown only when following it would be
         allowed. Hiding a link is a courtesy rather than a control: every
         one of these routes checks again on arrival. */
      $menu = array_filter(array_map(
        static fn (array $links): array => array_values(array_filter(
          $links,
          static fn (array $l): bool => Auth::can($l[2])
        )),
        match ($actor['role']) {
          'Student' => [
            'My tickets' => [
              ['/student/dashboard',   'All my tickets',    'ticket.view.own'],
              ['/student/tickets/new', 'Log a new ticket',  'ticket.create'],
            ],
            'Help' => [
              ['/faq', 'Knowledge base', 'faq.read'],
            ],
            'Account' => [
              ['/notifications', 'Notifications', 'notification.view'],
              ['/profile',       'My profile',    'profile.manage'],
            ],
          ],
          'Agent' => [
            'Work' => [
              ['/agent/queue',            'My queue',   'queue.view'],
              ['/agent/queue?scope=unit', 'Whole unit', 'queue.view'],
            ],
            'Reference' => [
              ['/faq', 'Knowledge base', 'faq.read'],
            ],
            'Account' => [
              ['/notifications', 'Notifications', 'notification.view'],
              ['/profile',       'My profile',    'profile.manage'],
            ],
          ],
          default => [
            'Operations' => [
              ['/admin/overview',  'Overview',    'admin.overview'],
              ['/admin/tickets',   'All tickets', 'admin.tickets'],
              ['/admin/analytics', 'Analytics',   'admin.analytics'],
            ],
            'Configuration' => [
              ['/admin/departments', 'Departments',           'admin.departments'],
              ['/admin/categories',  'Ticket categories',     'admin.categories'],
              ['/admin/users',       'Staff accounts',        'admin.users'],
              ['/admin/roles',       'Roles and permissions', 'admin.roles'],
              ['/admin/articles',    'Knowledge base',        'faq.manage'],
              ['/faq',               'Read the articles',     'faq.read'],
            ],
            'Oversight' => [
              ['/admin/audit', 'Audit log', 'admin.audit'],
            ],
            'Account' => [
              ['/notifications', 'Notifications', 'notification.view'],
              ['/profile',       'My profile',    'profile.manage'],
            ],
          ],
        }
      ), static fn (array $links): bool => $links !== []);
    ?>
    <?php foreach ($menu as $head => $links): ?>
      <div class="nav-head"><?= e($head) ?></div>
      <ul class="nav flex-column">
        <?php foreach ($links as [$href, $label, $needs]):
          $path = explode('?', $href)[0];
          $on   = str_ends_with($here, $path)
                  && (!str_contains($href, '?') || str_contains($_SERVER['REQUEST_URI'] ?? '', 'scope=unit'))
                  && (str_contains($href, '?') || !str_contains($_SERVER['REQUEST_URI'] ?? '', 'scope=unit'));
        ?>
          <li class="nav-item">
            <a class="nav-link<?= $on ? ' active' : '' ?>" href="<?= url($href) ?>"><?= e($label) ?></a>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endforeach; ?>
  </nav>
  <?php endif; ?>

  <main class="<?= $actor !== null ? 'col-lg-10' : 'col-12' ?> content">
    <?php if ($flash !== null): ?>
      <div class="alert alert-<?= e($flash['kind'] === 'success' ? 'success' : $flash['kind']) ?> py-2">
        <?= e($flash['message']) ?>
      </div>
    <?php endif; ?>
    <?= $content ?>
  </main>

</div>
</div>

<script src="<?= url('assets/js/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= url('assets/js/app.js') ?>"></script>
<script>window.CHD = { base: <?= json_encode(BASE_PATH) ?>, poll: <?= (int) Config::get('poll_seconds', 60) ?> };</script>
</body>
</html>
