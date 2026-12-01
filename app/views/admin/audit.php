<div class="page-title mb-1">Audit log</div>
<div class="page-sub mb-4">Who changed the configuration of the system, and
  when. Work on tickets is not here: that history lives on the ticket itself,
  and repeating it would bury the entries that matter.</div>

<form method="get" action="<?= url('/admin/audit') ?>" class="card-flat p-3 mb-3">
  <div class="row g-2 align-items-end">
    <div class="col-md-3">
      <label class="form-label" for="actor">Who</label>
      <select class="form-select form-select-sm" id="actor" name="actor">
        <option value="">Anybody</option>
        <?php foreach ($staff as $u): ?>
          <option value="<?= (int) $u['user_id'] ?>"
            <?= (string) $filters['actor'] === (string) $u['user_id'] ? 'selected' : '' ?>>
            <?= e($u['full_name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3">
      <label class="form-label" for="entity">What kind of thing</label>
      <select class="form-select form-select-sm" id="entity" name="entity">
        <option value="">Anything</option>
        <?php foreach ($entities as $en): ?>
          <option <?= $filters['entity'] === $en ? 'selected' : '' ?>><?= e($en) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-6 col-md-2">
      <label class="form-label" for="from">From</label>
      <input type="date" class="form-control form-control-sm" id="from" name="from"
             value="<?= e($from) ?>">
    </div>
    <div class="col-6 col-md-2">
      <label class="form-label" for="to">To</label>
      <input type="date" class="form-control form-control-sm" id="to" name="to"
             value="<?= e($to) ?>">
    </div>
    <div class="col-md-2 d-flex gap-2">
      <button class="btn btn-sm btn-ink flex-fill">Filter</button>
      <a class="btn btn-sm btn-outline-secondary" href="<?= url('/admin/audit') ?>">Clear</a>
    </div>
  </div>
</form>

<div class="card-flat">
  <div class="card-header d-flex justify-content-between align-items-center">
    <span><?= (int) $result['total'] ?>
      <?= (int) $result['total'] === 1 ? 'entry' : 'entries' ?></span>
    <span class="footer-note mb-0">Newest first</span>
  </div>

  <?php if ($result['rows'] === []): ?>
    <div class="empty">Nothing recorded for those filters.</div>
  <?php else: ?>
  <div class="table-responsive">
    <table class="table table-clean">
      <thead>
        <tr><th>When</th><th>Who</th><th>What happened</th><th>Detail</th><th>From</th></tr>
      </thead>
      <tbody>
      <?php foreach ($result['rows'] as $r): ?>
        <tr>
          <td class="small text-nowrap">
            <?= e(when($r['created_at'])) ?>
            <div class="text-muted"><?= e(ago($r['created_at'])) ?></div>
          </td>
          <td class="small">
            <strong class="h-ink"><?= e($r['actor_name']) ?></strong>
            <?php if ($r['actor_role'] !== ''): ?>
              <div><span class="chip chip-code"><?= e($r['actor_role']) ?></span></div>
            <?php endif; ?>
          </td>
          <td>
            <?= e(Audit::describe($r)) ?>
            <div class="small text-muted"><?= e($r['action']) ?></div>
          </td>
          <td class="small text-muted"><?= e($r['detail']) ?></td>
          <td class="small text-muted"><?= e($r['ip_address']) ?></td>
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
      <?php for ($i = 1; $i <= $result['pages']; $i++): $qs['page'] = $i; ?>
        <li class="page-item<?= $i === (int) $result['page'] ? ' active' : '' ?>">
          <a class="page-link" href="<?= url('/admin/audit?' . http_build_query($qs)) ?>"><?= $i ?></a>
        </li>
      <?php endfor; ?>
    </ul>
  </nav>
<?php endif; ?>

<p class="footer-note mt-3 mb-0">An entry keeps the name of whoever made it
  beside the reference to their account, so it still reads sensibly after that
  account is gone. Nothing here can be edited or deleted from the interface.</p>
