<div class="page-title mb-1">Knowledge base</div>
<div class="page-sub mb-4">Answers to the questions this desk is asked most
  often. Search here before logging a ticket.</div>

<form method="get" action="<?= url('/faq') ?>" class="mb-4">
  <div class="input-group input-group-lg">
    <input class="form-control" name="q" value="<?= e($q) ?>" autocomplete="off"
           placeholder="What do you need to know? For example: transcript, fees, password">
    <button class="btn btn-ink px-4">Search</button>
  </div>
</form>

<?php if ($q !== ''): ?>
  <p class="small text-muted mb-3">
    <?= count($results) ?> <?= count($results) === 1 ? 'article' : 'articles' ?>
    matching <strong><?= e($q) ?></strong>, most relevant first.
  </p>

  <?php if ($results === []): ?>
    <div class="card-flat">
      <div class="empty">
        <p class="mb-2">Nothing published answers that yet.</p>
        <a class="btn btn-sm btn-ochre" href="<?= url('/student/tickets/new') ?>">
          Log a ticket instead</a>
      </div>
    </div>
  <?php endif; ?>

  <?php foreach ($results as $r): ?>
    <div class="card-flat p-3 mb-2">
      <a class="ticket-subject" href="<?= url('/faq/' . (int) $r['article_id']) ?>">
        <?= e($r['title']) ?></a>
      <div class="small text-muted mb-1"><?= e($r['dept_name']) ?></div>
      <div class="small"><?= e($r['preview']) ?>&hellip;</div>
    </div>
  <?php endforeach; ?>

<?php else: ?>
  <div class="row g-3">
    <?php foreach ($articles as $a): ?>
      <div class="col-md-6">
        <div class="card-flat p-3 h-100">
          <a class="ticket-subject" href="<?= url('/faq/' . (int) $a['article_id']) ?>">
            <?= e($a['title']) ?></a>
          <div class="small text-muted mb-1">
            <?= e($a['dept_name']) ?> &middot; read <?= (int) $a['view_count'] ?> times</div>
          <div class="small"><?= e($a['preview']) ?>&hellip;</div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
