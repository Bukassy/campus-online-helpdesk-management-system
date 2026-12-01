<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-4">
  <div>
    <div class="page-title"><?= $scope === 'unit' ? 'Whole unit queue' : 'My queue' ?></div>
    <div class="page-sub">
      <?= $dept !== null ? e($dept['dept_name']) : 'Unassigned' ?>
      &middot; ordered by priority, then by age
    </div>
  </div>
  <div class="btn-group btn-group-sm">
    <a class="btn <?= $scope === 'mine' ? 'btn-ink' : 'btn-outline-secondary' ?>"
       href="<?= url('/agent/queue') ?>">Mine</a>
    <a class="btn <?= $scope === 'unit' ? 'btn-ink' : 'btn-outline-secondary' ?>"
       href="<?= url('/agent/queue?scope=unit') ?>">Whole unit</a>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3"><div class="stat">
    <div class="n" data-count="pending"><?= (int) ($counts['pending'] ?? 0) ?></div>
    <div class="k">Not yet started</div></div></div>
  <div class="col-6 col-lg-3"><div class="stat accent">
    <div class="n" data-count="working"><?= (int) ($counts['working'] ?? 0) ?></div>
    <div class="k">In progress</div></div></div>
  <div class="col-6 col-lg-3"><div class="stat">
    <div class="n"><?= (int) $total ?></div>
    <div class="k">Open in this view</div></div></div>
  <div class="col-6 col-lg-3"><div class="stat">
    <div class="n" data-count="total"><?= (int) ($counts['total'] ?? 0) ?></div>
    <div class="k">Handled in total</div></div></div>
</div>

<form method="get" action="<?= url('/agent/queue') ?>" class="card-flat p-3 mb-3">
  <input type="hidden" name="scope" value="<?= e($scope) ?>">
  <div class="row g-2 align-items-end">
    <div class="col-md-3">
      <label class="form-label" for="q">Reference or subject</label>
      <input class="form-control form-control-sm" id="q" name="q"
             value="<?= e($filters['q']) ?>" placeholder="CHD-2026-0031">
    </div>
    <div class="col-6 col-md-2">
      <label class="form-label" for="status">Status</label>
      <select class="form-select form-select-sm" id="status" name="status">
        <option value="">Open only</option>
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
    <div class="col-md-3">
      <label class="form-label" for="category">Category</label>
      <select class="form-select form-select-sm" id="category" name="category">
        <option value="">Any</option>
        <?php foreach ($categories as $c): ?>
          <?php if ($dept !== null && (int) $c['dept_id'] !== (int) $dept['dept_id']) { continue; } ?>
          <option value="<?= (int) $c['category_id'] ?>"
            <?= $filters['category'] === (string) $c['category_id'] ? 'selected' : '' ?>>
            <?= e($c['category_name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-6 col-md-2">
      <label class="form-label" for="sort">Order</label>
      <select class="form-select form-select-sm" id="sort" name="sort">
        <option value="priority" <?= $filters['sort'] === 'priority' ? 'selected' : '' ?>>Priority, then age</option>
        <option value="oldest"   <?= $filters['sort'] === 'oldest' ? 'selected' : '' ?>>Oldest first</option>
        <option value="newest"   <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>>Latest activity</option>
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
    <?php if ($scope === 'unit'): ?>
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
    <?php endif; ?>
    <div class="col-md-2 d-flex gap-2">
      <button class="btn btn-sm btn-ink flex-fill">Filter</button>
      <a class="btn btn-sm btn-outline-secondary"
         href="<?= url('/agent/queue?scope=' . $scope) ?>">Clear</a>
    </div>
  </div>
</form>

<div class="card-flat">
  <div class="card-header d-flex justify-content-between align-items-center">
    <span><?= $filters['status'] === '' ? 'Open tickets'
            : e($filters['status']) . ' tickets' ?></span>
    <span class="footer-note mb-0"><?= (int) $total ?>
      <?= (int) $total === 1 ? 'match' : 'matches' ?></span>
  </div>
  <?php if ($rows === []): ?>
    <div class="empty">
      <?= $filters['q'] !== '' || $filters['priority'] !== ''
          || $filters['category'] !== '' || $filters['from'] !== ''
          || $filters['to'] !== '' || $filters['status'] !== ''
        ? 'No ticket in this view matches those filters.'
        : 'Nothing open in this view. The queue is clear.' ?>
    </div>
  <?php else: ?>
  <div class="table-responsive">
    <table class="table table-clean">
      <thead><tr>
        <th>Priority</th><th>Reference</th><th>Subject</th>
        <th>Student</th><th>Status</th><th>Age</th>
      </tr></thead>
      <tbody>
      <?php foreach ($rows as $t): ?>
        <tr>
          <td><?= priorityBadge((string) $t['priority_level']) ?></td>
          <td><span class="chip chip-code"><?= e($t['ticket_code']) ?></span></td>
          <td>
            <a class="ticket-subject" href="<?= url('/agent/tickets/' . (int) $t['ticket_id']) ?>">
              <?= e($t['subject']) ?></a>
            <div class="small text-muted"><?= e($t['category']) ?>
              <?php if ($scope === 'unit' && $t['agent_name'] !== null): ?>
                &middot; held by <?= e($t['agent_name']) ?>
              <?php elseif ($scope === 'unit'): ?>
                &middot; <span class="text-danger">unassigned</span>
              <?php endif; ?>
            </div>
          </td>
          <td class="small">
            <?= e($t['student_name']) ?>
            <div class="text-muted"><?= e($t['student_matric']) ?></div>
          </td>
          <td><?= statusBadge((string) $t['status']) ?></td>
          <td class="small text-muted"><?= e(ago((string) $t['created_at'])) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php
    // The filters have to survive turning the page, so the query string is
    // rebuilt from what was actually asked for rather than from the defaults.
    $qs = array_filter($_GET, static fn (string $k): bool => $k !== 'page',
                       ARRAY_FILTER_USE_KEY);
    $qs['scope'] = $scope;
    $base = url('/agent/queue?' . http_build_query($qs) . '&page=');
    require APP_PATH . '/views/layouts/pager.php';
  ?>
  <?php endif; ?>
</div>
