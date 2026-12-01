<div class="page-title mb-1">Roles and permissions</div>
<div class="page-sub mb-4">What each kind of account may do. This is the policy
  the system enforces, not a description of it: the boxes below are the rows
  the access check reads on every request.</div>

<form method="post" action="<?= url('/admin/roles') ?>">
  <?= Csrf::field() ?>

  <div class="card-flat mb-3">
    <div class="table-responsive">
      <table class="table table-clean matrix">
        <thead>
          <tr>
            <th class="perm-col">Permission</th>
            <?php foreach ($roles as $r): ?>
              <th class="text-center role-col">
                <div class="role-name"><?= e($r['role_name']) ?></div>
                <div class="role-sub">
                  <?php $c = $counts[$r['role_code']] ?? ['n' => 0, 'active' => 0]; ?>
                  <?= (int) $c['n'] ?>
                  <?= (int) $c['n'] === 1 ? 'account' : 'accounts' ?>
                </div>
              </th>
            <?php endforeach; ?>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($permissions as $group => $rows): ?>
          <tr class="group-row">
            <td colspan="<?= count($roles) + 1 ?>"><?= e($group) ?></td>
          </tr>
          <?php foreach ($rows as $p): $code = (string) $p['permission_code']; ?>
            <tr>
              <td>
                <strong class="h-ink"><?= e($p['permission_name']) ?></strong>
                <div class="small text-muted"><?= e($p['description']) ?></div>
                <code class="perm-code"><?= e($code) ?></code>
              </td>
              <?php foreach ($roles as $r): $rc = (string) $r['role_code'];
                    $held   = isset($matrix[$rc][$code]);
                    $locked = $held && $matrix[$rc][$code] === true; ?>
                <td class="text-center">
                  <?php if ($locked): ?>
                    <input class="form-check-input" type="checkbox" checked disabled
                           aria-label="<?= e($p['permission_name'] . ', ' . $r['role_name'] . ', fixed') ?>">
                    <input type="hidden" name="grant[<?= e($rc) ?>][<?= e($code) ?>]" value="1">
                    <div class="lock-note" title="Removing this would leave the system
                         with no way back in, so it is fixed.">fixed</div>
                  <?php else: ?>
                    <input class="form-check-input" type="checkbox"
                           name="grant[<?= e($rc) ?>][<?= e($code) ?>]" value="1"
                           <?= $held ? 'checked' : '' ?>
                           aria-label="<?= e($p['permission_name'] . ', ' . $r['role_name']) ?>">
                  <?php endif; ?>
                </td>
              <?php endforeach; ?>
            </tr>
          <?php endforeach; ?>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="d-flex flex-wrap align-items-center gap-3">
    <button class="btn btn-ink">Save the policy</button>
    <span class="footer-note mb-0">Saved changes take effect on the next
      request, including for people already signed in.</span>
  </div>
</form>

<div class="row g-4 mt-1">
  <div class="col-lg-7">
    <div class="card-flat p-3 p-lg-4">
      <div class="card-header px-0 pt-0 mb-3">The roles</div>
      <?php foreach ($roles as $r): ?>
        <div class="role-brief">
          <div class="d-flex justify-content-between align-items-start gap-3">
            <strong class="h-ink"><?= e($r['role_name']) ?></strong>
            <span class="chip chip-code"><?= e($r['role_code']) ?></span>
          </div>
          <div class="small text-muted"><?= e($r['description']) ?></div>
          <div class="small text-muted">Lands on <code><?= e($r['landing_url']) ?></code>
            after signing in.</div>
        </div>
      <?php endforeach; ?>
      <p class="footer-note mb-0">A role is referenced by every account that
        holds it, so none of the three can be deleted while anybody is using
        it. Accounts move between roles on the Staff accounts screen.</p>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card-flat p-3 p-lg-4">
      <div class="card-header px-0 pt-0 mb-3">Why some boxes are fixed</div>
      <?php
        $locked = 0;
        foreach ($matrix as $grants) {
            $locked += count(array_filter($grants));
        }
      ?>
      <p class="small mb-2"><?= $locked ?> of the grants above are fixed: the
        ones without which a role would have nothing to sign in for, and the
        three that keep the administration reachable at all, which are the
        overview, staff accounts and this screen.</p>
      <p class="small mb-0">Without them an administrator could, in two clicks,
        leave the installation with nobody able to administer it and no way
        back except editing the database by hand. Everything else is yours to
        decide.</p>
    </div>
  </div>
</div>
