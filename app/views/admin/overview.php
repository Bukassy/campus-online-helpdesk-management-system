<div class="page-title mb-1">Overview</div>
<div class="page-sub mb-4">The state of the help desk right now.</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3"><div class="stat">
    <div class="n" data-count="open_now"><?= (int) ($counts['open_now'] ?? 0) ?></div>
    <div class="k">Open tickets</div></div></div>
  <div class="col-6 col-lg-3"><div class="stat <?= (int) ($counts['unassigned'] ?? 0) > 0 ? 'accent' : '' ?>">
    <div class="n" data-count="unassigned"><?= (int) ($counts['unassigned'] ?? 0) ?></div>
    <div class="k">Waiting in a unit queue</div></div></div>
  <div class="col-6 col-lg-3"><div class="stat">
    <div class="n" data-count="total"><?= (int) ($counts['total'] ?? 0) ?></div>
    <div class="k">Logged in total</div></div></div>
  <div class="col-6 col-lg-3"><div class="stat">
    <div class="n"><?= (int) $students ?></div>
    <div class="k">Registered students</div></div></div>
</div>

<div class="row g-4">
  <div class="col-lg-7">
    <div class="card-flat">
      <div class="card-header">Units and their load</div>
      <div class="table-responsive">
        <table class="table table-clean">
          <thead><tr><th>Unit</th><th>Officers</th><th>Open</th><th>Total</th><th>State</th></tr></thead>
          <tbody>
          <?php foreach ($units as $u): ?>
            <tr>
              <td><strong class="h-ink"><?= e($u['dept_name']) ?></strong>
                <span class="chip chip-code ms-1"><?= e($u['dept_code']) ?></span></td>
              <td><?= (int) $u['agents'] ?></td>
              <td><?= (int) $u['open_load'] ?></td>
              <td class="text-muted"><?= (int) $u['total'] ?></td>
              <td><?= (int) $u['is_active'] === 1
                   ? '<span class="chip chip-resolved">Active</span>'
                   : '<span class="chip chip-closed">Inactive</span>' ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card-flat">
      <div class="card-header">
        Waiting for an officer
        <span class="text-muted fw-normal small">&middot; FR-07 flags these</span>
      </div>
      <?php if ($unassigned === []): ?>
        <div class="empty">Every open ticket is held by somebody.</div>
      <?php else: ?>
        <div class="p-3">
          <p class="small text-muted">These units had no active officer when the
            ticket arrived. Activate an account, or hand the tickets over.</p>
          <?php foreach ($unassigned as $t): ?>
            <div class="d-flex justify-content-between align-items-start border-bottom py-2">
              <div>
                <div class="h-ink fw-semibold small"><?= e($t['subject']) ?></div>
                <div class="small text-muted"><?= e($t['dept_name']) ?>
                  &middot; <?= e(ago((string) $t['created_at'])) ?></div>
              </div>
              <span class="chip chip-code"><?= e($t['ticket_code']) ?></span>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
