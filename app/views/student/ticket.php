<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-1">
  <div>
    <div class="page-title"><?= e($ticket['subject']) ?></div>
    <div class="page-sub">
      <span class="chip chip-code"><?= e($ticket['ticket_code']) ?></span>
      &middot; <?= e($ticket['category']) ?> &middot; <?= e($ticket['dept_name']) ?>
    </div>
  </div>
  <div class="d-flex gap-2">
    <?= priorityBadge((string) $ticket['priority_level']) ?>
    <?= statusBadge((string) $ticket['status']) ?>
  </div>
</div>

<div class="row g-4 mt-1">
  <div class="col-lg-8">

    <div class="card-flat p-3 p-lg-4 mb-3">
      <div class="msg-meta mb-2">You wrote on <?= e(when((string) $ticket['created_at'])) ?></div>
      <div style="white-space:pre-wrap;"><?= e($ticket['description']) ?></div>

      <?php if ($attachments !== []): ?>
        <hr>
        <div class="small text-muted mb-2">Attachments</div>
        <?php foreach ($attachments as $a): ?>
          <a class="d-block small" href="<?= url('/attachments/' . (int) $a['attachment_id']) ?>">
            <?= e($a['original_name']) ?>
            <span class="text-muted">(<?= e(Upload::human((int) $a['file_size'])) ?>)</span>
          </a>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <div class="card-flat p-3 p-lg-4 mb-3">
      <div class="card-header px-0 pt-0 mb-3">Conversation</div>

      <?php if ($comments === []): ?>
        <p class="text-muted small mb-0">Nothing yet. The officer will reply here.</p>
      <?php endif; ?>

      <?php foreach ($comments as $c):
        $isSystem = isSystemComment((string) $c['comment_text']);
        $mine = (int) $c['sender_id'] === $actor['id'];
      ?>
        <div class="msg">
          <div class="avatar <?= $isSystem ? 'system' : ($mine ? 'student' : '') ?>">
            <?= $isSystem ? '&bull;' : e(initials((string) $c['full_name'])) ?></div>
          <div class="msg-body <?= $isSystem ? 'system' : '' ?>">
            <div class="msg-meta">
              <strong><?= $mine ? 'You' : e($c['full_name']) ?></strong>
              <?= $isSystem ? '' : ' &middot; ' . e($c['role_type']) ?>
              &middot; <?= e(when((string) $c['created_at'])) ?>
            </div>
            <div style="white-space:pre-wrap;"><?= e($c['comment_text']) ?></div>
          </div>
        </div>
      <?php endforeach; ?>

      <?php if ($ticket['status'] !== 'Closed'): ?>
        <form method="post" class="mt-3"
              action="<?= url('/student/tickets/' . (int) $ticket['ticket_id'] . '/comment') ?>">
          <?= Csrf::field() ?>
          <textarea class="form-control mb-2" name="comment" rows="3"
                    placeholder="Add anything else the officer should know"></textarea>
          <button class="btn btn-ink btn-sm">Send</button>
        </form>
      <?php endif; ?>
    </div>

  </div>

  <div class="col-lg-4">
    <div class="card-flat p-3 p-lg-4 mb-3">
      <div class="small text-muted mb-3">Ticket detail</div>
      <dl class="row small mb-0">
        <dt class="col-5 fw-normal text-muted">Logged</dt>
        <dd class="col-7"><?= e(when((string) $ticket['created_at'])) ?></dd>
        <dt class="col-5 fw-normal text-muted">Last activity</dt>
        <dd class="col-7"><?= e(ago((string) $ticket['updated_at'])) ?></dd>
        <dt class="col-5 fw-normal text-muted">Unit</dt>
        <dd class="col-7"><?= e($ticket['dept_name']) ?></dd>
        <dt class="col-5 fw-normal text-muted">Officer</dt>
        <dd class="col-7"><?= $ticket['agent_name'] !== null
            ? e($ticket['agent_name'])
            : '<span class="text-muted">In the unit queue</span>' ?></dd>
        <?php if ($ticket['resolved_at'] !== null): ?>
          <dt class="col-5 fw-normal text-muted">Resolved</dt>
          <dd class="col-7 mb-0"><?= e(when((string) $ticket['resolved_at'])) ?></dd>
        <?php endif; ?>
      </dl>
    </div>

    <?php if ($moves !== []): ?>
      <div class="card-flat p-3 p-lg-4">
        <div class="small text-muted mb-2">
          <?php if ($ticket['status'] === 'Resolved'): ?>
            The officer has marked this resolved. Only you can close it.
          <?php else: ?>
            Available to you
          <?php endif; ?>
        </div>
        <?php foreach ($moves as $to): ?>
          <form method="post" class="d-inline"
                action="<?= url('/student/tickets/' . (int) $ticket['ticket_id'] . '/status') ?>">
            <?= Csrf::field() ?>
            <input type="hidden" name="status" value="<?= e($to) ?>">
            <button class="btn btn-sm <?= $to === 'Closed' ? 'btn-ink' : 'btn-outline-secondary' ?> mb-1">
              <?= $to === 'Closed' ? 'Yes, this is settled' : 'No, it is not resolved' ?>
            </button>
          </form>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>
