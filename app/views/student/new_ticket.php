<div class="page-title mb-1">Log a ticket</div>
<div class="page-sub mb-4">Describe the problem once. It will reach the right office
  automatically and you will be given a reference.</div>

<?php if ($errors !== []): ?>
  <div class="alert alert-danger py-2">
    <?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
  </div>
<?php endif; ?>

<form method="post" action="<?= url('/student/tickets') ?>"
      enctype="multipart/form-data" novalidate>
  <?= Csrf::field() ?>
  <div class="row g-4">

    <div class="col-lg-8">
      <div class="card-flat p-3 p-lg-4">

        <div class="mb-3">
          <label class="form-label" for="subject">Subject</label>
          <input class="form-control" id="subject" name="subject" required
                 maxlength="150" autocomplete="off"
                 placeholder="One line describing the problem"
                 value="<?= e($old['subject'] ?? '') ?>">
          <div class="form-text">As you type, answers already published are
            offered below.</div>
          <div id="suggestions"></div>
        </div>

        <div class="mb-3">
          <label class="form-label" for="category">Category</label>
          <?php if ($categories === []): ?>
            <div class="alert alert-warning py-2 mb-0">
              <strong>No categories are available.</strong>
              The list of problem types comes from the categories an
              administrator has set up, and none is currently offered by an
              active support unit. Import <code>sql/schema.sql</code>, which
              creates the units and their categories, or add them on the
              Ticket categories screen as an administrator.
            </div>
          <?php else: ?>
            <select class="form-select" id="category" name="category" required>
              <option value="">Choose the kind of problem</option>
              <?php foreach ($categories as $dept => $items): ?>
                <optgroup label="<?= e($dept) ?>">
                  <?php foreach ($items as $cat): ?>
                    <option value="<?= e($cat) ?>"
                      data-priority="<?= e(Categories::defaultPriority($cat)) ?>"
                      <?= ($old['category'] ?? '') === $cat ? 'selected' : '' ?>>
                      <?= e($cat) ?></option>
                  <?php endforeach; ?>
                </optgroup>
              <?php endforeach; ?>
            </select>
            <div class="form-text">The category decides which office receives this.</div>
          <?php endif; ?>
        </div>

        <div class="mb-3">
          <label class="form-label" for="description">What happened</label>
          <textarea class="form-control" id="description" name="description" rows="7"
                    required placeholder="Include dates, amounts, reference numbers and anything you have already tried."><?= e($old['description'] ?? '') ?></textarea>
        </div>

        <div class="mb-0">
          <label class="form-label" for="attachments">Attachments (optional)</label>
          <input class="form-control" type="file" id="attachments"
                 name="attachments[]" multiple accept=".pdf,.jpg,.jpeg,.png,.webp">
          <div class="form-text">PDF or image, up to
            <?= e(Upload::human((int) Config::get('upload_max_bytes'))) ?> each.
            A photograph of a receipt or an error message helps a great deal.</div>
        </div>

      </div>
    </div>

    <div class="col-lg-4">
      <div class="card-flat p-3 p-lg-4 mb-3">
        <label class="form-label" for="priority">How urgent is it?</label>
        <select class="form-select mb-2" id="priority" name="priority">
          <?php foreach (['Low', 'Medium', 'High'] as $p): ?>
            <option value="<?= e($p) ?>"
              <?= ($old['priority'] ?? 'Medium') === $p ? 'selected' : '' ?>><?= e($p) ?></option>
          <?php endforeach; ?>
        </select>
        <div class="form-text mb-0">High is for matters with a deadline, such as
          registration or an examination. Officers work by priority and then by age.</div>
        <div class="form-text" id="priority-hint" hidden>Set from the category
          you chose. Change it if that is not right for your case.</div>
      </div>

      <div class="card-flat p-3 p-lg-4 mb-3">
        <div class="small text-muted mb-2">What happens next</div>
        <ol class="small ps-3 mb-0" style="color:var(--body);">
          <li class="mb-1">You get a tracking code straight away.</li>
          <li class="mb-1">The ticket goes to the responsible unit and to the
            officer there with the lightest load.</li>
          <li class="mb-1">You are notified at every change, and can reply on
            the ticket itself.</li>
          <li>Only you can close it, once you are satisfied.</li>
        </ol>
      </div>

      <button class="btn btn-ochre w-100 py-2">Submit the ticket</button>
      <a class="btn btn-link w-100 mt-1" href="<?= url('/student/dashboard') ?>">Cancel</a>
    </div>

  </div>
</form>
