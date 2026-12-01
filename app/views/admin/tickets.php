<div class="page-title mb-1">All tickets</div>
<div class="page-sub mb-4">Every ticket in the system, whichever unit it
  belongs to. A ticket with nobody against it arrived when no officer of its
  unit was on duty, and FR-07 asks that somebody be given it by hand.</div>

<form method="get" action="<?= url('/admin/tickets') ?>" class="card-flat p-3 mb-3">
  <div class="row g-2 align-items-end">
    <div class="col-md-3">
      <label class="form-label" for="q">Reference or subject</label>
      <input class="form-control form-control-sm" id="q" name="q"
             value="<?= e($filters['q']) ?>" placeholder="CHD-2026-0031">
    </div>
    <div class="col-6 col-md-2">
      <label class="form-label" for="status">Status</label>
      <select class="form-select form-select-sm" id="status" name="status">
        <option value="">Any</option>
        <?php foreach (['Pending', 'In-Progress', 'Resolved', 'Closed'] as $o): ?>
          <option <?= $filters['status'] === $o ? 'selected' : '' ?>><?= $o ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-6 col-md-2">
      <label class="form-label" for="priority">Priority</label>
      <select class="form-select form-select-sm" id="priority" name="priority">
        <option value="">Any</option>
        <?php foreach (['High', 'Medium', 'Low'] as $o): ?>
          <option <?= $filters['priority'] === $o ? 'selected' : '' ?>><?= $o ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-6 col-md-2">
      <label class="form-label" for="dept">Unit</label>
      <select class="form-select form-select-sm" id="dept" name="dept">
        <option value="">Any</option>
        <?php foreach ($units as $u): ?>
          <option value="<?= (int) $u['dept_id'] ?>"
            <?= $filters['dept'] === (string) $u['dept_id'] ? 'selected' : '' ?>>
            <?= e($u['dept_name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-6 col-md-3">
      <label class="form-label" for="category">Category</label>
      <select class="form-select form-select-sm" id="category" name="category">
        <option value="">Any</option>
        <?php foreach ($categories as $c): ?>
          <option value="<?= (int) $c['category_id'] ?>"
            <?= $filters['category'] === (string) $c['category_id'] ? 'selected' : '' ?>>
            <?= e($c['category_name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-6 col-md-2">
      <label class="form-label" for="from">Raised from</label>
      <input type="date" class="form-control form-control-sm" id="from" name="from"
             value="<?= e($filters['from']) ?>">
    </div>
    <div class="col-6 col-md-2">
      <label class="form-label" for="to">to</label>
      <input type="date" class="form-control form-control-sm" id="to" name="to"
             value="<?= e($filters['to']) ?>">
    </div>
    <div class="col-6 col-md-2">
      <label class="form-label" for="holding">Officer</label>
      <select class="form-select form-select-sm" id="holding" name="holding">
        <option value="">Any</option>
        <option value="unassigned" <?= $filters['holding'] === 'unassigned' ? 'selected' : '' ?>>
          Nobody yet</option>
        <option value="assigned" <?= $filters['holding'] === 'assigned' ? 'selected' : '' ?>>
          Assigned</option>
      </select>
    </div>
    <div class="col-6 col-md-2">
      <label class="form-label" for="sort">Order</label>
      <select class="form-select form-select-sm" id="sort" name="sort">
        <option value="newest"   <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>>Latest activity</option>
        <option value="oldest"   <?= $filters['sort'] === 'oldest' ? 'selected' : '' ?>>Oldest first</option>
        <option value="priority" <?= $filters['sort'] === 'priority' ? 'selected' : '' ?>>Priority</option>
      </select>
    </div>
    <div class="col-md-2 d-flex gap-2">
      <button class="btn btn-sm btn-ink flex-fill">Filter</button>
      <a class="btn btn-sm btn-outline-secondary" href="<?= url('/admin/tickets') ?>">Clear</a>
    </div>
  </div>
</form>

<div class="card-flat">
  <div class="card-header d-flex justify-content-between align-items-center">
    <span><?= (int) $result['total'] ?>
      <?= (int) $result['total'] === 1 ? 'ticket' : 'tickets' ?></span>
    <span class="footer-note mb-0">Page <?= (int) $result['page'] ?>
      of <?= (int) $result['pages'] ?></span>
  </div>

  <?php if ($result['rows'] === []): ?>
    <div class="empty">No ticket matches those filters.</div>
  <?php else: ?>
  <div class="table-responsive">
    <table class="table table-clean">
      <thead>
        <tr><th>Priority</th><th>Reference</th><th>Subject</th><th>Student</th>
          <th>Unit</th><th>Officer</th><th>Status</th><th>Age</th></tr>
      </thead>
      <tbody>
      <?php foreach ($result['rows'] as $t): ?>
        <tr>
          <td><?= priorityBadge((string) $t['priority_level']) ?></td>
          <td><span class="chip chip-code"><?= e($t['ticket_code']) ?></span></td>
          <td>
            <strong class="h-ink"><?= e($t['subject']) ?></strong>
            <div class="small text-muted"><?= e($t['category']) ?></div>
          </td>
          <td class="small">
            <?= e($t['student_name']) ?>
            <div class="text-muted"><?= e($t['student_matric']) ?></div>
          </td>
          <td class="small"><?= e($t['dept_name']) ?></td>
          <td class="small">
            <?php if ($t['agent_name'] !== null): ?>
              <?= e($t['agent_name']) ?>
            <?php else: ?>
              <button class="btn btn-sm btn-ochre" type="button"
                      data-bs-toggle="collapse"
                      data-bs-target="#assign-<?= (int) $t['ticket_id'] ?>">Assign</button>
            <?php endif; ?>
          </td>
          <td><?= statusBadge((string) $t['status']) ?></td>
          <td class="small text-muted"><?= e(ago($t['created_at'])) ?></td>
        </tr>
        <tr class="collapse" id="assign-<?= (int) $t['ticket_id'] ?>">
          <td colspan="8" class="bg-light">
            <?php
              $eligible = array_values(array_filter($officers,
                static fn (array $o): bool => $o['role_type'] === 'Agent'
                  && (int) $o['is_active'] === 1
                  && (int) $o['dept_id'] === (int) $t['dept_id']));
            ?>
            <?php if ($eligible === []): ?>
              <div class="py-2 small text-danger">No active officer belongs to
                <?= e($t['dept_name']) ?>. Create or reactivate one on the Staff
                accounts screen, and this ticket can then be assigned.</div>
            <?php else: ?>
              <form method="post" action="<?= url('/admin/tickets') ?>"
                    class="row g-2 align-items-end py-2">
                <?= Csrf::field() ?>
                <input type="hidden" name="ticket_id" value="<?= (int) $t['ticket_id'] ?>">
                <div class="col-md-4">
                  <label class="form-label">Give it to</label>
                  <select class="form-select form-select-sm" name="agent_id" required>
                    <?php foreach ($eligible as $o): ?>
                      <option value="<?= (int) $o['user_id'] ?>">
                        <?= e($o['full_name']) ?> (<?= (int) $o['open_load'] ?> open)</option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-md-6">
                  <label class="form-label">Note for the history</label>
                  <input class="form-control form-control-sm" name="note" maxlength="255"
                         placeholder="Why this officer, if it is not obvious">
                </div>
                <div class="col-md-2">
                  <button class="btn btn-sm btn-ink w-100">Assign</button>
                </div>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>

<?php if ($result['pages'] > 1):
  $qs = $_GET; ?>
  <nav class="mt-3">
    <ul class="pagination pagination-sm mb-0">
      <?php for ($i = 1; $i <= $result['pages']; $i++):
            $qs['page'] = $i; ?>
        <li class="page-item<?= $i === (int) $result['page'] ? ' active' : '' ?>">
          <a class="page-link" href="<?= url('/admin/tickets?' . http_build_query($qs)) ?>"><?= $i ?></a>
        </li>
      <?php endfor; ?>
    </ul>
  </nav>
<?php endif; ?>
