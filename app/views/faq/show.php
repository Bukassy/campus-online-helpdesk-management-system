<div class="row justify-content-center">
  <div class="col-lg-8">
    <a class="small" href="<?= url('/faq') ?>">&larr; Back to the knowledge base</a>
    <div class="card-flat p-4 mt-2">
      <div class="small text-muted mb-1"><?= e($article['dept_name']) ?></div>
      <h1 class="h4 h-ink mb-3"><?= e($article['title']) ?></h1>
      <div style="white-space:pre-wrap;line-height:1.7;"><?= e($article['body']) ?></div>
    </div>
    <div class="card-flat p-3 mt-3">
      <div class="small">Did this not answer your question?
        <a href="<?= url('/student/tickets/new') ?>">Log a ticket</a> and an
        officer will take it up.</div>
    </div>
  </div>
</div>
