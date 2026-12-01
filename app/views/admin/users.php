<div class="page-title mb-1">Staff accounts</div>
<div class="page-sub mb-4">Officers and administrators. Students register
  themselves; staff accounts are created here.</div>

<div class="row g-4">
  <div class="col-lg-8">
    <div class="card-flat">
      <div class="card-header">Officers and administrators</div>
      <div class="table-responsive">
        <table class="table table-clean">
          <thead><tr><th>Name</th><th>Role</th><th>Unit</th><th>Open load</th>
            <th>State</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($staff as $u): ?>
            <tr>
              <td>
                <strong class="h-ink"><?= e($u['full_name']) ?></strong>
                <div class="small text-muted"><?= e($u['email']) ?></div>
              </td>
              <td><span class="chip chip-code"><?= e($u['role_type'] === 'Agent'
                    ? 'Officer' : $u['role_type']) ?></span></td>
              <td class="small"><?= e($u['dept_name'] ?? '—') ?></td>
              <td><?= (int) $u['open_load'] ?></td>
              <td><?= (int) $u['is_active'] === 1
                   ? '<span class="chip chip-resolved">Active</span>'
                   : '<span class="chip chip-closed">Inactive</span>' ?></td>
              <td class="text-end text-nowrap">
                <button class="btn btn-sm btn-outline-secondary" type="button"
                        data-bs-toggle="collapse"
                        data-bs-target="#role-<?= (int) $u['user_id'] ?>">Role</button>
                <form method="post" action="<?= url('/admin/users') ?>" class="d-inline">
                  <?= Csrf::field() ?>
                  <input type="hidden" name="action" value="toggle">
                  <input type="hidden" name="user_id" value="<?= (int) $u['user_id'] ?>">
                  <input type="hidden" name="to"
                         value="<?= (int) $u['is_active'] === 1 ? 'deactivate' : 'activate' ?>">
                  <button class="btn btn-sm btn-outline-secondary">
                    <?= (int) $u['is_active'] === 1 ? 'Deactivate' : 'Activate' ?></button>
                </form>
              </td>
            </tr>
            <tr class="collapse" id="role-<?= (int) $u['user_id'] ?>">
              <td colspan="6" class="bg-light">
                <?php if ($actor !== null && (int) $u['user_id'] === $actor['id']): ?>
                  <div class="py-2 small text-muted">This is your own account.
                    Changing your own role is the quickest way to lock yourself
                    out, so another administrator has to do it.</div>
                <?php else: ?>
                  <form method="post" action="<?= url('/admin/users') ?>"
                        class="row g-2 align-items-end py-2">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="action" value="role">
                    <input type="hidden" name="user_id" value="<?= (int) $u['user_id'] ?>">
                    <div class="col-md-4">
                      <label class="form-label">Role</label>
                      <select class="form-select form-select-sm" name="role_type"
                              data-role-select>
                        <?php foreach ($roles as $r): ?>
                          <?php if ($r['role_code'] === 'Student') { continue; } ?>
                          <option value="<?= e($r['role_code']) ?>"
                            <?= $u['role_type'] === $r['role_code'] ? 'selected' : '' ?>>
                            <?= e($r['role_name']) ?></option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                    <div class="col-md-5">
                      <label class="form-label">Unit (officers only)</label>
                      <select class="form-select form-select-sm" name="dept_id">
                        <option value="">Unchanged</option>
                        <?php foreach ($units as $d): ?>
                          <option value="<?= (int) $d['dept_id'] ?>"
                            <?= (int) ($u['dept_id'] ?? 0) === (int) $d['dept_id'] ? 'selected' : '' ?>>
                            <?= e($d['dept_name']) ?></option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                    <div class="col-md-3">
                      <button class="btn btn-sm btn-ink w-100">Change role</button>
                    </div>
                    <div class="col-12">
                      <div class="form-text mb-0">An administrator holds no unit:
                        choosing that role clears it. The role decides what the
                        account may do, which is set on the Roles and
                        permissions screen.</div>
                    </div>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <p class="footer-note mt-2 mb-0">A deactivated officer takes no new tickets
      and keeps the ones already recorded against them, which is why accounts
      are never deleted.</p>
  </div>

  <div class="col-lg-4">
    <div class="card-flat p-3 p-lg-4">
      <div class="card-header px-0 pt-0 mb-3">Create a staff account</div>
      <form method="post" action="<?= url('/admin/users') ?>">
        <?= Csrf::field() ?>
        <div class="mb-3">
          <label class="form-label" for="staff_no">Staff number</label>
          <input class="form-control" id="staff_no" name="staff_no" required>
        </div>
        <div class="mb-3">
          <label class="form-label" for="full_name">Full name</label>
          <input class="form-control" id="full_name" name="full_name" required>
        </div>
        <div class="mb-3">
          <label class="form-label" for="email">E-mail address</label>
          <input type="email" class="form-control" id="email" name="email" required>
        </div>
        <div class="mb-3">
          <label class="form-label" for="role">Role</label>
          <select class="form-select" id="role" name="role">
            <option value="Agent">Support officer</option>
            <option value="Admin">Administrator</option>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label" for="dept_id">Unit</label>
          <select class="form-select" id="dept_id" name="dept_id">
            <option value="">None (administrators only)</option>
            <?php foreach ($units as $d): ?>
              <option value="<?= (int) $d['dept_id'] ?>"><?= e($d['dept_name']) ?></option>
            <?php endforeach; ?>
          </select>
          <div class="form-text">An officer must belong to a unit: that is what
            the routing rule assigns by.</div>
        </div>
        <div class="mb-3">
          <label class="form-label" for="password">Initial password</label>
          <input type="password" class="form-control" id="password" name="password"
                 required minlength="8">
        </div>
        <button class="btn btn-ink w-100">Create account</button>
      </form>
    </div>
  </div>
</div>
