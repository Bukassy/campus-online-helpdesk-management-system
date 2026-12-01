<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-4">
  <div>
    <div class="page-title">My tickets</div>
    <div class="page-sub">Everything you have reported, and where each one stands.</div>
  </div>
  <a class="btn btn-ochre" href="<?= url('/student/tickets/new') ?>">Log a new ticket</a>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3"><div class="stat">
    <div class="n" data-count="open_now"><?= (int) ($counts['open_now'] ?? 0) ?></div>
    <div class="k">Still open</div></div></div>
  <div class="col-6 col-lg-3"><div class="stat accent">
    <div class="n" data-count="awaiting"><?= (int) ($counts['awaiting'] ?? 0) ?></div>
    <div class="k">Awaiting your confirmation</div></div></div>
  <div class="col-6 col-lg-3"><div class="stat">
    <div class="n" data-count="total"><?= (int) ($counts['total'] ?? 0) ?></div>
    <div class="k">Logged in total</div></div></div>
  <div class="col-6 col-lg-3"><div class="stat">
    <div class="n" data-fresh><?= (int) $fresh ?></div>
    <div class="k">New replies since your last visit</div></div></div>
</div>

<div class="card-flat">
  <div class="card-header">All tickets</div>
  <?php if ($rows === []): ?>
    <div class="empty">
      <p class="mb-2">You have not logged anything yet.</p>
      <a class="btn btn-sm btn-ink" href="<?= url('/student/tickets/new') ?>">Log your first ticket</a>
    </div>
  <?php else: ?>
  <div class="table-responsive">
    <table class="table table-clean">
      <thead><tr>
        <th>Reference</th><th>Subject</th><th>Unit</th>
        <th>Priority</th><th>Status</th><th>Last activity</th>
      </tr></thead>
      <tbody>
      <?php foreach ($rows as $t): ?>
        <tr>
          <td><span class="chip chip-code"><?= e($t['ticket_code']) ?></span></td>
          <td>
            <a class="ticket-subject" href="<?= url('/student/tickets/' . (int) $t['ticket_id']) ?>">
              <?= e($t['subject']) ?></a>
            <div class="small text-muted"><?= e($t['category']) ?></div>
          </td>
          <td class="small"><?= e($t['dept_name']) ?></td>
          <td><?= priorityBadge((string) $t['priority_level']) ?></td>
          <td><?= statusBadge((string) $t['status']) ?></td>
          <td class="small text-muted"><?= e(ago((string) $t['updated_at'])) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php $base = url('/student/dashboard?page='); require APP_PATH . '/views/layouts/pager.php'; ?>
  <?php endif; ?>
</div>
