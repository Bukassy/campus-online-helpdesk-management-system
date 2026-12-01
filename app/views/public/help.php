<section class="page-head">
  <div class="container">
    <h1>How it works</h1>
    <p>From the thing that went wrong to the thing being put right.</p>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="row g-5">
      <div class="col-lg-7">
        <h2 class="section-title">Logging a ticket</h2>
        <ol class="step-list">
          <li>
            <strong>Create an account</strong> with your matriculation number,
            your name and an e-mail address you actually read. It takes a
            minute and you only do it once.
          </li>
          <li>
            <strong>Choose a category.</strong> This is the only decision that
            matters: it is what sends the matter to the right office. If you
            are unsure, choose the closest one. An officer can hand it on.
          </li>
          <li>
            <strong>Say what happened,</strong> in a sentence or two. A subject
            line on its own gives the officer nothing to work with. Attach a
            receipt or a screenshot if you have one, up to 2 MB.
          </li>
          <li>
            <strong>Read what comes up while you type.</strong> Matching
            answers appear underneath the subject before you submit. One of
            them may settle the matter there and then.
          </li>
          <li>
            <strong>Keep the reference.</strong> It appears the moment you
            submit, and it is how you follow the matter without signing in.
          </li>
        </ol>

        <h2 class="section-title mt-5">While it is open</h2>
        <p>The officer holding your ticket replies in the same thread, so
          everything about the matter stays in one place. You are told when
          something changes, both in the system and by e-mail.</p>

        <p>A ticket passes through four states:</p>
        <ul class="plain-list">
          <li><?= statusBadge('Pending') ?> submitted, waiting for the officer
            to take it up.</li>
          <li><?= statusBadge('In-Progress') ?> somebody is working on it.</li>
          <li><?= statusBadge('Resolved') ?> the officer believes it is
            settled, and is waiting for you to agree.</li>
          <li><?= statusBadge('Closed') ?> you accepted the resolution. Only
            you can do this: an officer cannot close a ticket on your behalf.</li>
        </ul>
        <p>If a resolution does not actually solve your problem, send it back
          instead of closing it, and say why.</p>

        <h2 class="section-title mt-5">Following one without signing in</h2>
        <p>Put the reference into <a href="<?= url('/track') ?>">Track a
          ticket</a> and you will see where it stands. The page shows the state
          and the office, and nothing that would let somebody who found your
          reference read your correspondence.</p>
      </div>

      <div class="col-lg-5">
        <div class="side-card">
          <div class="side-head">What you can log</div>
          <?php foreach ($categories as $unit => $list): ?>
            <div class="mb-3">
              <div class="cat-unit"><?= e($unit) ?></div>
              <ul class="cat-list mb-0">
                <?php foreach ($list as $c): ?><li><?= e($c) ?></li><?php endforeach; ?>
              </ul>
            </div>
          <?php endforeach; ?>
        </div>

        <div class="side-card mt-4">
          <div class="side-head">Getting a faster answer</div>
          <ul class="plain-list mb-0">
            <li>Put the specific thing in the subject, not "urgent".</li>
            <li>Give the reference numbers you already have: a receipt number,
              a course code, a date.</li>
            <li>Attach the evidence rather than describing it.</li>
            <li>Set the priority honestly. If everything is High, nothing is.</li>
            <li>Reply in the ticket rather than raising a second one about the
              same matter.</li>
          </ul>
        </div>
      </div>
    </div>
  </div>
</section>
