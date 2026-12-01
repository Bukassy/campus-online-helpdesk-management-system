<div class="page-title mb-1">Departments</div>
<div class="page-sub mb-4">Units are deactivated, never deleted, so historical
  tickets keep a valid reference.</div>

<div class="row g-4">
  <div class="col-lg-8">
    <div class="card-flat">
      <div class="card-header">Support units</div>
      <div class="table-responsive">
        <table class="table table-clean">
          <thead><tr><th>Unit</th><th>Code</th><th>Officers</th><th>Open</th>
            <th>State</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($units as $u): ?>
            <tr>
              <td><strong class="h-ink"><?= e($u['dept_name']) ?></strong></td>
              <td><span class="chip chip-code"><?= e($u['dept_code']) ?></span></td>
              <td><?= (int) $u['agents'] ?></td>
              <td><?= (int) $u['open_load'] ?></td>
              <td><?= (int) $u['is_active'] === 1
                   ? '<span class="chip chip-resolved">Active</span>'
                   : '<span class="chip chip-closed">Inactive</span>' ?></td>
              <td class="text-end">
                <form method="post" action="<?= url('/admin/departments') ?>">
                  <?= Csrf::field() ?>
                  <input type="hidden" name="action" value="toggle">
                  <input type="hidden" name="dept_id" value="<?= (int) $u['dept_id'] ?>">
                  <input type="hidden" name="to"
                         value="<?= (int) $u['is_active'] === 1 ? 'deactivate' : 'activate' ?>">
                  <button class="btn btn-sm btn-outline-secondary">
                    <?= (int) $u['is_active'] === 1 ? 'Deactivate' : 'Activate' ?></button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="card-flat mt-4">
      <div class="card-header">Categories, and the unit each one routes to</div>
      <div class="p-3">
        <p class="small text-muted">This mapping is what the routing engine
          reads. Edit it on the
          <a href="<?= url('/admin/categories') ?>">Ticket categories</a>
          screen: add a category, move one to another unit, or withdraw one.</p>
        <?php foreach ($categories as $dept => $items): ?>
          <div class="mb-2">
            <div class="small fw-semibold h-ink"><?= e($dept) ?></div>
            <div class="small text-muted"><?= e(implode('  ·  ', $items)) ?></div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="card-flat p-3 p-lg-4">
      <div class="card-header px-0 pt-0 mb-3">Add a unit</div>
      <form method="post" action="<?= url('/admin/departments') ?>">
        <?= Csrf::field() ?>
        <div class="mb-3">
          <label class="form-label" for="dept_name">Name</label>
          <input class="form-control" id="dept_name" name="dept_name" required
                 placeholder="Library Services">
        </div>
        <div class="mb-3">
          <label class="form-label" for="dept_code">Short code</label>
          <input class="form-control" id="dept_code" name="dept_code" required
                 maxlength="10" placeholder="LIB">
          <div class="form-text">Used in reports and ticket references.</div>
        </div>
        <button class="btn btn-ink w-100">Create unit</button>
      </form>
    </div>
  </div>
</div>
