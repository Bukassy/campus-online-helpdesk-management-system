<div class="row justify-content-center">
  <div class="col-lg-7">
    <div class="card-flat p-4 text-center">
      <div class="mb-3"><?= statusBadge('Pending') ?></div>
      <h2 class="h4 h-ink mb-2">Your ticket has been logged</h2>
      <p class="text-muted mb-4">Keep the reference below. You can use it to follow
        this matter without signing in.</p>

      <div class="p-3 mb-4" style="background:var(--mist);border-radius:10px;">
        <div class="k small text-uppercase" style="letter-spacing:.08em;color:#7b8e90;">
          Tracking code</div>
        <div style="font-size:1.8rem;font-weight:600;color:var(--ink);
                    font-family:ui-monospace,Consolas,monospace;letter-spacing:.04em;">
          <?= e($ticket['ticket_code']) ?></div>
      </div>

      <dl class="row text-start small mb-4">
        <dt class="col-5 text-muted fw-normal">Subject</dt>
        <dd class="col-7"><?= e($ticket['subject']) ?></dd>
        <dt class="col-5 text-muted fw-normal">Category</dt>
        <dd class="col-7"><?= e($ticket['category']) ?></dd>
        <dt class="col-5 text-muted fw-normal">Sent to</dt>
        <dd class="col-7"><?= e($ticket['dept_name']) ?></dd>
        <dt class="col-5 text-muted fw-normal">Assigned officer</dt>
        <dd class="col-7"><?= $ticket['agent_name'] !== null
            ? e($ticket['agent_name'])
            : '<span class="text-muted">Waiting in the unit queue</span>' ?></dd>
        <dt class="col-5 text-muted fw-normal">Logged at</dt>
        <dd class="col-7"><?= e(when((string) $ticket['created_at'])) ?></dd>
      </dl>

      <div class="d-flex gap-2 justify-content-center">
        <a class="btn btn-ink" href="<?= url('/student/tickets/' . (int) $ticket['ticket_id']) ?>">
          Open the ticket</a>
        <a class="btn btn-outline-secondary" href="<?= url('/student/dashboard') ?>">
          Back to my tickets</a>
      </div>
    </div>
  </div>
</div>
