<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
  <div>
    <div class="page-title mb-1">Notifications</div>
    <div class="page-sub">What has happened on your tickets. The same events
      are sent by e-mail; this is here because mail is not always read.</div>
  </div>
  <?php if ($unread > 0): ?>
    <form method="post" action="<?= url('/notifications/read-all') ?>" class="m-0">
      <?= Csrf::field() ?>
      <button class="btn btn-sm btn-outline-secondary">Mark all as read</button>
    </form>
  <?php endif; ?>
</div>

<div class="btn-group btn-group-sm mb-3" role="group">
  <a class="btn <?= $unreadOnly ? 'btn-outline-secondary' : 'btn-ink' ?>"
     href="<?= url('/notifications') ?>">Everything</a>
  <a class="btn <?= $unreadOnly ? 'btn-ink' : 'btn-outline-secondary' ?>"
     href="<?= url('/notifications?show=unread') ?>">Unread<?= $unread > 0 ? ' (' . $unread . ')' : '' ?></a>
</div>

<div class="card-flat">
  <?php if ($result['rows'] === []): ?>
    <div class="empty">
      <?= $unreadOnly ? 'Nothing unread.' : 'Nothing yet. Notifications appear
        here when a ticket is logged, answered or moved on.' ?>
    </div>
  <?php else: ?>
    <ul class="notice-list">
      <?php foreach ($result['rows'] as $n): ?>
        <li class="notice<?= (int) $n['is_read'] === 0 ? ' unread' : '' ?>">
          <a href="<?= url('/notifications/' . (int) $n['notification_id']) ?>">
            <div class="d-flex justify-content-between align-items-start gap-3">
              <div>
                <div class="notice-title"><?= e($n['title']) ?></div>
                <div class="notice-body"><?= e($n['body']) ?></div>
              </div>
              <div class="notice-when text-nowrap"><?= e(ago($n['created_at'])) ?></div>
            </div>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</div>

<?php if ($result['pages'] > 1): ?>
  <nav class="mt-3">
    <ul class="pagination pagination-sm mb-0">
      <?php for ($i = 1; $i <= $result['pages']; $i++): ?>
        <li class="page-item<?= $i === $result['page'] ? ' active' : '' ?>">
          <a class="page-link" href="<?= url('/notifications?page=' . $i
              . ($unreadOnly ? '&show=unread' : '')) ?>"><?= $i ?></a>
        </li>
      <?php endfor; ?>
    </ul>
  </nav>
<?php endif; ?>

<p class="footer-note mt-3 mb-0"><?= (int) $result['total'] ?>
  <?= (int) $result['total'] === 1 ? 'notification' : 'notifications' ?>
  in all. Opening one marks it read and takes you to the ticket.</p>
