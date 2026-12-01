<?php
  $maxCat  = max(1, (int) max(array_column($by_cat, 'raised') ?: [1]));
  $maxDept = max(1, (int) max(array_column($by_dept, 'raised') ?: [1]));
?>
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-4">
  <div>
    <div class="page-title">Analytics</div>
    <div class="page-sub">Every figure is computed from the ticket record, over
      the range selected.</div>
  </div>
  <div class="d-flex gap-2">
    <form class="d-flex gap-2" method="get" action="<?= url('/admin/analytics') ?>">
      <input type="date" class="form-control form-control-sm" name="from"
             value="<?= e($form['from']) ?>">
      <input type="date" class="form-control form-control-sm" name="to"
             value="<?= e($form['to']) ?>">
      <button class="btn btn-sm btn-ink">Apply</button>
    </form>
    <a class="btn btn-sm btn-outline-secondary"
       href="<?= url('/admin/analytics.csv?from=' . urlencode($form['from']) . '&to=' . urlencode($form['to'])) ?>">
      Export</a>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3"><div class="stat">
    <div class="n"><?= (int) ($summary['raised'] ?? 0) ?></div>
    <div class="k">Tickets raised</div></div></div>
  <div class="col-6 col-lg-3"><div class="stat">
    <div class="n"><?= (int) ($summary['still_open'] ?? 0) ?></div>
    <div class="k">Still open</div></div></div>
  <div class="col-6 col-lg-3"><div class="stat">
    <div class="n"><?= (int) ($summary['resolved'] ?? 0) + (int) ($summary['closed'] ?? 0) ?></div>
    <div class="k">Resolved or closed</div></div></div>
  <div class="col-6 col-lg-3"><div class="stat accent">
    <div class="n"><?= $summary['mean_hours'] !== null
        ? e((string) $summary['mean_hours']) . '<span style="font-size:1rem;"> hrs</span>'
        : '&mdash;' ?></div>
    <div class="k">Mean time to resolve</div></div></div>
</div>

<div class="row g-4 mb-4">
  <div class="col-lg-6">
    <div class="card-flat p-3 p-lg-4 h-100">
      <div class="card-header px-0 pt-0 mb-3">Volume by category</div>
      <?php if ($by_cat === []): ?>
        <p class="text-muted small mb-0">No tickets were raised in this range.</p>
      <?php endif; ?>
      <?php foreach (array_slice($by_cat, 0, 8) as $row): ?>
        <div class="bar-row">
          <div class="bar-label"><?= e($row['category']) ?></div>
          <div class="bar-track">
            <div class="bar-fill" style="width: <?= round(100 * (int) $row['raised'] / $maxCat) ?>%"></div>
          </div>
          <div class="bar-value"><?= (int) $row['raised'] ?></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="card-flat p-3 p-lg-4 h-100">
      <div class="card-header px-0 pt-0 mb-3">Volume by unit</div>
      <?php foreach ($by_dept as $row): ?>
        <div class="bar-row">
          <div class="bar-label"><?= e($row['dept_name']) ?></div>
          <div class="bar-track">
            <div class="bar-fill alt" style="width: <?= round(100 * (int) $row['raised'] / $maxDept) ?>%"></div>
          </div>
          <div class="bar-value"><?= (int) $row['raised'] ?></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<div class="card-flat">
  <div class="card-header">
    Resolution efficiency by officer
    <span class="text-muted fw-normal small">&middot; officers who handled
      nothing in this range still appear, with zero</span>
  </div>
  <div class="table-responsive">
    <table class="table table-clean">
      <thead><tr>
        <th>Officer</th><th>Unit</th><th>Handled</th><th>Settled</th>
        <th>Mean hours to resolve</th>
      </tr></thead>
      <tbody>
      <?php foreach ($by_agent as $a): ?>
        <tr>
          <td><strong class="h-ink"><?= e($a['full_name']) ?></strong></td>
          <td class="small"><?= e($a['dept_name']) ?></td>
          <td><?= (int) $a['handled'] ?></td>
          <td><?= (int) $a['settled'] ?></td>
          <td><?= $a['mean_hours'] !== null
              ? e((string) $a['mean_hours'])
              : '<span class="text-muted">&mdash;</span>' ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<p class="footer-note mt-3 mb-0">
  Range: <?= e(date('j M Y', strtotime($range[0]))) ?> to
  <?= e(date('j M Y', strtotime($range[1]) - 86400)) ?>.
  Mean resolution time counts only tickets that reached Resolved, measured
  from the moment the student logged them.
</p>
