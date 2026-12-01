<section class="page-head">
  <div class="container">
    <h1>Contact</h1>
    <p>For a matter about your own studies, a ticket reaches the right office
      faster than any of this.</p>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="row g-5">
      <div class="col-lg-7">
        <div class="side-card mb-4">
          <div class="side-head">Start with a ticket</div>
          <p>A ticket is recorded, routed and followed. A message sent any
            other way is none of those things, and there will be nothing to
            point at if it is not answered.</p>
          <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-ink" href="<?= url('/register') ?>">Create an account</a>
            <a class="btn btn-outline-ink" href="<?= url('/login') ?>">Sign in and log one</a>
          </div>
        </div>

        <h2 class="section-title">The offices on the help desk</h2>
        <p>Each of these takes the categories routed to it. You do not need to
          know which one your matter belongs to: choose the category and the
          system decides.</p>

        <div class="row g-3">
          <?php foreach ($units as $u): ?>
            <div class="col-md-6">
              <div class="cat-card h-100">
                <div class="cat-unit mb-1"><?= e($u['dept_name']) ?></div>
                <div class="small text-muted mb-0">Reference code
                  <span class="chip chip-code"><?= e($u['dept_code']) ?></span></div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>

        <h2 class="section-title mt-5">If something here is broken</h2>
        <p>If the system itself is not working, which is not the same as an
          office being slow, log a ticket under <strong>Portal access and
          password</strong> if you can reach the form, or tell the ICT Unit
          counter in person if you cannot.</p>
      </div>

      <div class="col-lg-5">
        <div class="side-card">
          <div class="side-head">Already have a reference?</div>
          <p>You can see where a ticket stands without signing in.</p>
          <form method="get" action="<?= url('/track') ?>" class="row g-2">
            <div class="col-8">
              <label class="visually-hidden" for="code">Ticket reference</label>
              <input class="form-control" id="code" name="code"
                     placeholder="CHD-2026-0031" required>
            </div>
            <div class="col-4">
              <button class="btn btn-ink w-100">Track</button>
            </div>
          </form>
        </div>

        <div class="side-card mt-4">
          <div class="side-head">Hours</div>
          <p class="mb-2">The form takes a ticket at any hour. The offices
            answer during working hours, Monday to Friday.</p>
          <p class="mb-0">A ticket logged at night is in the queue when the
            office opens, which is the main thing this system changed.</p>
        </div>

        <div class="side-card mt-4">
          <div class="side-head">Staff</div>
          <p class="mb-0">Support officers and administrators sign in with the
            account created for them. If you do not have one, ask the Help Desk
            administrator rather than registering as a student.</p>
        </div>
      </div>
    </div>
  </div>
</section>
