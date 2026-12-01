<div class="page-title mb-1">Ticket categories</div>
<div class="page-sub mb-4">What a student may choose on the ticket form, and
  the unit each choice is routed to. This is the routing rule itself: change
  a category's unit and the next ticket raised under it goes somewhere else.</div>

<div class="row g-4">
  <div class="col-lg-8">
    <div class="card-flat">
      <div class="card-header">Categories and where they go</div>
      <div class="table-responsive">
        <table class="table table-clean">
          <thead>
            <tr><th>Category</th><th>Routed to</th><th>Default priority</th>
              <th class="text-end">Raised</th><th>State</th><th></th></tr>
          </thead>
          <tbody>
          <?php foreach ($categories as $c): ?>
            <tr>
              <td>
                <strong class="h-ink"><?= e($c['category_name']) ?></strong>
                <?php if ((int) $c['open_now'] > 0): ?>
                  <div class="small text-muted"><?= (int) $c['open_now'] ?> open now</div>
                <?php endif; ?>
              </td>
              <td class="small">
                <?= e($c['dept_name']) ?>
                <span class="chip chip-code ms-1"><?= e($c['dept_code']) ?></span>
                <?php if ((int) $c['dept_active'] !== 1): ?>
                  <div class="small text-danger">That unit is out of service, so
                    this category is not offered.</div>
                <?php endif; ?>
              </td>
              <td><?= priorityBadge((string) $c['default_priority']) ?></td>
              <td class="text-end"><?= (int) $c['raised'] ?></td>
              <td><?= (int) $c['is_active'] === 1
                   ? '<span class="chip chip-resolved">Offered</span>'
                   : '<span class="chip chip-closed">Withdrawn</span>' ?></td>
              <td class="text-end text-nowrap">
                <button class="btn btn-sm btn-outline-secondary" type="button"
                        data-bs-toggle="collapse"
                        data-bs-target="#edit-<?= (int) $c['category_id'] ?>">Edit</button>
                <form method="post" action="<?= url('/admin/categories') ?>" class="d-inline">
                  <?= Csrf::field() ?>
                  <input type="hidden" name="action" value="toggle">
                  <input type="hidden" name="category_id" value="<?= (int) $c['category_id'] ?>">
                  <input type="hidden" name="to"
                         value="<?= (int) $c['is_active'] === 1 ? 'withdraw' : 'activate' ?>">
                  <button class="btn btn-sm btn-outline-secondary">
                    <?= (int) $c['is_active'] === 1 ? 'Withdraw' : 'Offer' ?></button>
                </form>
              </td>
            </tr>
            <tr class="collapse" id="edit-<?= (int) $c['category_id'] ?>">
              <td colspan="6" class="bg-light">
                <form method="post" action="<?= url('/admin/categories') ?>"
                      class="row g-2 align-items-end py-2">
                  <?= Csrf::field() ?>
                  <input type="hidden" name="action" value="update">
                  <input type="hidden" name="category_id" value="<?= (int) $c['category_id'] ?>">
                  <div class="col-md-5">
                    <label class="form-label">Name</label>
                    <input class="form-control form-control-sm" name="category_name"
                           value="<?= e($c['category_name']) ?>" required>
                  </div>
                  <div class="col-md-4">
                    <label class="form-label">Routed to</label>
                    <select class="form-select form-select-sm" name="dept_id">
                      <?php foreach ($units as $u): ?>
                        <option value="<?= (int) $u['dept_id'] ?>"
                          <?= (int) $u['dept_id'] === (int) $c['dept_id'] ? 'selected' : '' ?>>
                          <?= e($u['dept_name']) ?><?= (int) $u['is_active'] === 1 ? '' : ' (out of service)' ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="col-md-2">
                    <label class="form-label">Priority</label>
                    <select class="form-select form-select-sm" name="default_priority">
                      <?php foreach (['Low', 'Medium', 'High'] as $p): ?>
                        <option <?= $c['default_priority'] === $p ? 'selected' : '' ?>><?= $p ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="col-md-1">
                    <button class="btn btn-sm btn-ink w-100">Save</button>
                  </div>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <p class="footer-note mt-2 mb-0">A category is withdrawn rather than
      deleted, so the tickets raised under it keep a valid reference and still
      appear in the reporting. Moving one between units changes where new
      tickets go; the ones already with an officer stay there.</p>
  </div>

  <div class="col-lg-4">
    <div class="card-flat p-3 p-lg-4">
      <div class="card-header px-0 pt-0 mb-3">Add a category</div>
      <form method="post" action="<?= url('/admin/categories') ?>">
        <?= Csrf::field() ?>
        <input type="hidden" name="action" value="create">
        <div class="mb-3">
          <label class="form-label" for="category_name">What the student sees</label>
          <input class="form-control" id="category_name" name="category_name"
                 required maxlength="100" placeholder="Library book renewal">
        </div>
        <div class="mb-3">
          <label class="form-label" for="dept_id">Routed to</label>
          <select class="form-select" id="dept_id" name="dept_id" required>
            <option value="">Choose a unit</option>
            <?php foreach ($units as $u): ?>
              <?php if ((int) $u['is_active'] !== 1) { continue; } ?>
              <option value="<?= (int) $u['dept_id'] ?>"><?= e($u['dept_name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label" for="default_priority">Default priority</label>
          <select class="form-select" id="default_priority" name="default_priority">
            <option>Low</option><option selected>Medium</option><option>High</option>
          </select>
          <div class="form-text">What the form offers before the student
            changes it.</div>
        </div>
        <button class="btn btn-ink w-100">Add category</button>
      </form>

      <p class="footer-note mt-3 mb-0">This list used to live in
        <code>config/categories.php</code>, where only somebody with access to
        the server could change it. Section 5.4.5 of the report recommended
        moving it here.</p>
    </div>
  </div>
</div>
