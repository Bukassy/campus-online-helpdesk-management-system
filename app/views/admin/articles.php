<div class="page-title mb-1">Knowledge base</div>
<div class="page-sub mb-4">The standing answers. A student typing a subject on
  the ticket form is offered the matching ones before they submit, so a
  question that already has an answer never becomes a ticket. That is FR-03,
  and the view counts below are the measure of whether it is working.</div>

<div class="row g-4">
  <div class="col-lg-7">
    <div class="card-flat">
      <div class="card-header">Articles</div>
      <div class="table-responsive">
        <table class="table table-clean">
          <thead>
            <tr><th>Title</th><th>Unit</th><th class="text-end">Opened</th>
              <th>State</th><th></th></tr>
          </thead>
          <tbody>
          <?php if ($articles === []): ?>
            <tr><td colspan="5"><div class="empty">No articles yet. Write the
              first one beside this, starting with whatever your office is
              asked most often.</div></td></tr>
          <?php endif; ?>
          <?php foreach ($articles as $a): ?>
            <tr>
              <td>
                <strong class="h-ink"><?= e($a['title']) ?></strong>
                <?php if ((string) $a['keywords'] !== ''): ?>
                  <div class="small text-muted"><?= e($a['keywords']) ?></div>
                <?php endif; ?>
              </td>
              <td class="small"><?= e($a['dept_name']) ?></td>
              <td class="text-end"><?= (int) $a['view_count'] ?></td>
              <td><?= (int) $a['is_published'] === 1
                   ? '<span class="chip chip-resolved">Published</span>'
                   : '<span class="chip chip-closed">Draft</span>' ?></td>
              <td class="text-end text-nowrap">
                <a class="btn btn-sm btn-outline-secondary"
                   href="<?= url('/admin/articles?edit=' . (int) $a['article_id']) ?>">Edit</a>
                <form method="post" action="<?= url('/admin/articles') ?>" class="d-inline">
                  <?= Csrf::field() ?>
                  <input type="hidden" name="action" value="publish">
                  <input type="hidden" name="article_id" value="<?= (int) $a['article_id'] ?>">
                  <input type="hidden" name="to"
                         value="<?= (int) $a['is_published'] === 1 ? 'withdraw' : 'publish' ?>">
                  <button class="btn btn-sm btn-outline-secondary">
                    <?= (int) $a['is_published'] === 1 ? 'Withdraw' : 'Publish' ?></button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <p class="footer-note mt-2 mb-0">An article is withdrawn rather than
      deleted, because its view count is the evidence of how many tickets it
      prevented and that measurement should not be thrown away.</p>
  </div>

  <div class="col-lg-5">
    <div class="card-flat p-3 p-lg-4">
      <div class="card-header px-0 pt-0 mb-3">
        <?= $editing === null ? 'Write an article' : 'Edit article' ?>
      </div>

      <form method="post" action="<?= url('/admin/articles') ?>">
        <?= Csrf::field() ?>
        <input type="hidden" name="action"
               value="<?= $editing === null ? 'create' : 'update' ?>">
        <?php if ($editing !== null): ?>
          <input type="hidden" name="article_id" value="<?= (int) $editing['article_id'] ?>">
        <?php endif; ?>

        <div class="mb-3">
          <label class="form-label" for="title">Title</label>
          <input class="form-control" id="title" name="title" required maxlength="200"
                 value="<?= e($editing['title'] ?? '') ?>"
                 placeholder="Resetting your student portal password">
          <div class="form-text">Write it as the question a student would
            ask, not as a file name.</div>
        </div>

        <div class="mb-3">
          <label class="form-label" for="dept_id">Unit responsible</label>
          <select class="form-select" id="dept_id" name="dept_id" required>
            <option value="">Choose a unit</option>
            <?php foreach ($units as $u): ?>
              <option value="<?= (int) $u['dept_id'] ?>"
                <?= (int) ($editing['dept_id'] ?? 0) === (int) $u['dept_id'] ? 'selected' : '' ?>>
                <?= e($u['dept_name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="mb-3">
          <label class="form-label" for="body">The answer</label>
          <textarea class="form-control" id="body" name="body" rows="9" required
            placeholder="What should the student actually do? Write the steps."><?= e($editing['body'] ?? '') ?></textarea>
        </div>

        <div class="mb-3">
          <label class="form-label" for="keywords">Other words people use</label>
          <input class="form-control" id="keywords" name="keywords" maxlength="255"
                 value="<?= e($editing['keywords'] ?? '') ?>"
                 placeholder="password, login, portal, cannot sign in">
          <div class="form-text">Searched alongside the title and the answer,
            so a student who uses a different word still finds this.</div>
        </div>

        <div class="form-check mb-3">
          <input class="form-check-input" type="checkbox" id="is_published"
                 name="is_published" value="1"
                 <?= (int) ($editing['is_published'] ?? 1) === 1 ? 'checked' : '' ?>>
          <label class="form-check-label" for="is_published">
            Published, and offered to students</label>
        </div>

        <div class="d-flex gap-2">
          <button class="btn btn-ink">
            <?= $editing === null ? 'Save article' : 'Save changes' ?></button>
          <?php if ($editing !== null): ?>
            <a class="btn btn-outline-secondary" href="<?= url('/admin/articles') ?>">New article</a>
          <?php endif; ?>
        </div>
      </form>
    </div>
  </div>
</div>
