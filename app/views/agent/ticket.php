<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-1">
  <div>
    <div class="page-title"><?= e($ticket['subject']) ?></div>
    <div class="page-sub">
      <span class="chip chip-code"><?= e($ticket['ticket_code']) ?></span>
      &middot; <?= e($ticket['category']) ?>
      &middot; raised by <?= e($ticket['student_name']) ?> (<?= e($ticket['student_matric']) ?>)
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
      <div class="msg-meta mb-2">
        <strong><?= e($ticket['student_name']) ?></strong> wrote on
        <?= e(when((string) $ticket['created_at'])) ?></div>
      <div style="white-space:pre-wrap;"><?= e($ticket['description']) ?></div>

      <?php if ($attachments !== []): ?>
        <hr>
        <div class="small text-muted mb-2">Attachments</div>
        <?php foreach ($attachments as $a): ?>
          <a class="d-block small" href="<?= url('/attachments/' . (int) $a['attachment_id']) ?>">
            <?= e($a['original_name']) ?>
            <span class="text-muted">(<?= e(Upload::human((int) $a['file_size'])) ?>)</span></a>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <div class="card-flat p-3 p-lg-4 mb-3">
      <div class="card-header px-0 pt-0 mb-3">Conversation</div>

      <?php foreach ($comments as $c):
        $isSystem = isSystemComment((string) $c['comment_text']);
        $internal = (int) $c['is_internal'] === 1;
      ?>
        <div class="msg">
          <div class="avatar <?= $isSystem ? 'system' : ($c['role_type'] === 'Student' ? 'student' : '') ?>">
            <?= $isSystem ? '&bull;' : e(initials((string) $c['full_name'])) ?></div>
          <div class="msg-body <?= $isSystem ? 'system' : ($internal ? 'internal' : '') ?>">
            <div class="msg-meta">
              <strong><?= e($c['full_name']) ?></strong>
              <?= $isSystem ? '' : ' &middot; ' . e($c['role_type']) ?>
              &middot; <?= e(when((string) $c['created_at'])) ?>
              <?php if ($internal): ?>
                <span class="chip chip-medium ms-1">Internal note</span>
              <?php endif; ?>
            </div>
            <div style="white-space:pre-wrap;"><?= e($c['comment_text']) ?></div>
          </div>
        </div>
      <?php endforeach; ?>

      <?php if ($ticket['status'] !== 'Closed'): ?>
        <form method="post" class="mt-3"
              action="<?= url('/agent/tickets/' . (int) $ticket['ticket_id'] . '/comment') ?>">
          <?= Csrf::field() ?>
          <textarea class="form-control mb-2" name="comment" rows="3"
                    placeholder="Reply to the student, or record a note for colleagues"></textarea>
          <div class="d-flex align-items-center gap-3">
            <button class="btn btn-ink btn-sm">Send</button>
            <div class="form-check mb-0">
              <input class="form-check-input" type="checkbox" id="is_internal" name="is_internal">
              <label class="form-check-label small" for="is_internal">
                Internal note, not shown to the student</label>
            </div>
          </div>
        </form>
      <?php endif; ?>
    </div>

  </div>

  <div class="col-lg-4">
    <?php if ($moves !== []): ?>
      <div class="card-flat p-3 p-lg-4 mb-3">
        <div class="small text-muted mb-2">Move this ticket</div>
        <?php foreach ($moves as $to): ?>
          <form method="post" class="d-inline"
                action="<?= url('/agent/tickets/' . (int) $ticket['ticket_id'] . '/status') ?>">
            <?= Csrf::field() ?>
            <input type="hidden" name="status" value="<?= e($to) ?>">
            <button class="btn btn-sm btn-ink mb-1">Mark <?= e($to) ?></button>
          </form>
        <?php endforeach; ?>
        <?php if ($ticket['status'] === 'Resolved'): ?>
          <div class="form-text mt-2 mb-0">Closure belongs to the student. They
            confirm it, or send it back.</div>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <?php if ($colleagues !== [] && $ticket['status'] !== 'Closed'): ?>
      <div class="card-flat p-3 p-lg-4 mb-3">
        <div class="small text-muted mb-2">Hand over to a colleague</div>
        <form method="post"
              action="<?= url('/agent/tickets/' . (int) $ticket['ticket_id'] . '/handover') ?>">
          <?= Csrf::field() ?>
          <select class="form-select form-select-sm mb-2" name="agent_id">
            <?php foreach ($colleagues as $c): ?>
              <option value="<?= (int) $c['user_id'] ?>"><?= e($c['full_name']) ?></option>
            <?php endforeach; ?>
          </select>
          <input class="form-control form-control-sm mb-2" name="note"
                 maxlength="255" placeholder="Why, for the history (optional)">
          <button class="btn btn-sm btn-outline-secondary">Hand over</button>
        </form>
      </div>
    <?php endif; ?>

    <div class="card-flat p-3 p-lg-4">
      <div class="small text-muted mb-3">Detail</div>
      <dl class="row small mb-0">
        <dt class="col-5 fw-normal text-muted">Unit</dt>
        <dd class="col-7"><?= e($ticket['dept_name']) ?></dd>
        <dt class="col-5 fw-normal text-muted">Logged</dt>
        <dd class="col-7"><?= e(when((string) $ticket['created_at'])) ?></dd>
        <dt class="col-5 fw-normal text-muted">Age</dt>
        <dd class="col-7"><?= e(ago((string) $ticket['created_at'])) ?></dd>
        <dt class="col-5 fw-normal text-muted">Student e-mail</dt>
        <dd class="col-7 mb-0 text-break"><?= e($ticket['student_email']) ?></dd>
      </dl>
    </div>
  </div>
</div>
