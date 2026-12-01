<section class="hero">
  <div class="container">
    <div class="row align-items-center g-5">
      <div class="col-lg-6">
        <p class="hero-eyebrow"><?= e(ORG_NAME) ?></p>
        <h1 class="hero-title">Raise it once. Follow it until it is settled.</h1>
        <p class="hero-lead">
          A complaint about fees, a withheld result, a portal that will not let
          you in. Log it here and it goes straight to the office responsible,
          with a reference you can check from your phone. No queue, no second
          visit to ask whether anything has happened.
        </p>
        <div class="d-flex flex-wrap gap-2 mb-4">
          <a class="btn btn-ink btn-lg" href="<?= url('/register') ?>">Create a student account</a>
          <a class="btn btn-outline-ink btn-lg" href="<?= url('/track') ?>">I have a reference</a>
        </div>
        <p class="hero-note mb-0">Already have an account?
          <a href="<?= url('/login') ?>">Sign in</a>. Staff accounts are created
          by the administrator.</p>
      </div>

      <div class="col-lg-6">
        <div class="hero-card">
          <div class="hero-card-head">What happens after you submit</div>
          <ol class="flow">
            <li><strong>You get a reference immediately.</strong> Something like
              CHD-2026-0031. Keep it: it is how you follow the matter without
              signing in.</li>
            <li><strong>It is routed by what you chose.</strong> The category
              decides the office, and the system picks the officer there with
              the least work in hand.</li>
            <li><strong>You are told when it moves.</strong> Every reply and
              every change of state reaches you, in the system and by e-mail.</li>
            <li><strong>You decide when it is finished.</strong> An officer can
              mark a matter resolved. Only you can close it.</li>
          </ol>
        </div>
      </div>
    </div>
  </div>
</section>

<?php if ($stats['logged'] > 0): ?>
<section class="band">
  <div class="container">
    <div class="row g-4 text-center">
      <div class="col-6 col-lg-3">
        <div class="band-n"><?= number_format($stats['logged']) ?></div>
        <div class="band-k">tickets logged</div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="band-n"><?= number_format($stats['settled']) ?></div>
        <div class="band-k">settled</div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="band-n"><?= $stats['avg_hours'] > 0
            ? ($stats['avg_hours'] < 48
                ? $stats['avg_hours'] . ' hr'
                : round($stats['avg_hours'] / 24) . ' days')
            : '&mdash;' ?></div>
        <div class="band-k">average to resolve</div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="band-n"><?= (int) $stats['units'] ?></div>
        <div class="band-k">offices connected</div>
      </div>
    </div>
    <p class="band-note">Counted from the tickets in this system, not quoted
      from anywhere.</p>
  </div>
</section>
<?php endif; ?>

<section class="section">
  <div class="container">
    <h2 class="section-title">What you can log here</h2>
    <p class="section-lead">Choose the category that fits and the request
      reaches the right office without you having to know which one that is.</p>

    <div class="row g-4">
      <?php foreach ($categories as $unit => $list): ?>
        <div class="col-md-6 col-lg-4">
          <div class="cat-card">
            <div class="cat-unit"><?= e($unit) ?></div>
            <ul class="cat-list">
              <?php foreach ($list as $c): ?>
                <li><?= e($c) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        </div>
      <?php endforeach; ?>
      <?php if ($categories === []): ?>
        <div class="col-12"><div class="empty">No categories have been set up
          yet. An administrator adds them on the Ticket categories screen.</div></div>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php if ($articles !== []): ?>
<section class="section section-tint">
  <div class="container">
    <h2 class="section-title">Answers before you raise a ticket</h2>
    <p class="section-lead">Many questions already have a standing answer. The
      form offers these while you type, and reading one may save you the wait
      altogether.</p>

    <div class="row g-3">
      <?php foreach ($articles as $a): ?>
        <div class="col-md-6">
          <a class="kb-card" href="<?= url('/faq/' . (int) $a['article_id']) ?>">
            <div class="kb-title"><?= e($a['title']) ?></div>
            <div class="kb-meta"><?= e($a['dept_name']) ?>
              &middot; opened <?= (int) $a['view_count'] ?> times</div>
          </a>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="section">
  <div class="container">
    <div class="cta">
      <div>
        <h2 class="cta-title">Ready to log something?</h2>
        <p class="cta-lead mb-0">Creating an account takes a matriculation
          number, a name and an e-mail address.</p>
      </div>
      <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-ink btn-lg" href="<?= url('/register') ?>">Create an account</a>
        <a class="btn btn-outline-ink btn-lg" href="<?= url('/help') ?>">How it works</a>
      </div>
    </div>
  </div>
</section>
