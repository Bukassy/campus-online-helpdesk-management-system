<section class="page-head">
  <div class="container">
    <h1>About the help desk</h1>
    <p>Why it exists, who runs it, and what it does not do.</p>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="row g-5">
      <div class="col-lg-7">
        <h2 class="section-title">The problem it was built for</h2>
        <p>Student complaints and requests at <?= e(ORG_NAME) ?> were handled
          office by office: a visit, a queue, a slip of paper, and no way to
          find out afterwards what had become of the matter. The same question
          was answered again and again, nobody could say how long anything
          took, and a request that fell through a gap left no trace that it had
          ever been made.</p>

        <p>This system replaces that arrangement with one place to raise a
          matter and one record of what happened to it. Every ticket has a
          reference from the moment it is submitted, an office responsible for
          it, an officer holding it, and a history that shows every reply and
          every change of state with the name of whoever made it.</p>

        <h2 class="section-title mt-5">What it does</h2>
        <ul class="plain-list">
          <li>Takes a complaint or request once, from any device, with an
            attachment where evidence is needed.</li>
          <li>Routes it to the office responsible for that category, and to
            the officer there holding the least work.</li>
          <li>Offers a standing answer first, so a question that has already
            been answered need not become a ticket at all.</li>
          <li>Keeps the conversation between the student and the officer in
            one thread, with internal notes kept out of the student's view.</li>
          <li>Lets the student, not the officer, decide when a matter is
            closed.</li>
          <li>Reports volume by category and by office, and how long each
            officer takes to settle what reaches them.</li>
        </ul>

        <h2 class="section-title mt-5">What it does not do</h2>
        <p>It is not an academic records system, a payment platform or a
          messaging application. It does not send text messages: that was
          excluded on cost. It needs power and a network, which the counter it
          replaces does not, so an office running it should keep the counter
          open alongside for at least one session.</p>
      </div>

      <div class="col-lg-5">
        <div class="side-card">
          <div class="side-head">Offices connected</div>
          <ul class="plain-list mb-0">
            <?php foreach ($units as $u): ?>
              <li><?= e($u['dept_name']) ?>
                <span class="chip chip-code ms-1"><?= e($u['dept_code']) ?></span></li>
            <?php endforeach; ?>
          </ul>
        </div>

        <div class="side-card mt-4">
          <div class="side-head">Who can see what</div>
          <p class="mb-2"><strong>A student</strong> sees their own tickets and
            nothing else. Putting somebody else's ticket number in the address
            bar returns a refusal, not their complaint.</p>
          <p class="mb-2"><strong>A support officer</strong> sees the queue of
            their own office, and the internal notes on it.</p>
          <p class="mb-0"><strong>An administrator</strong> configures the
            system and reads the reporting. They hold no queue.</p>
        </div>

        <div class="side-card mt-4">
          <div class="side-head">About this project</div>
          <p class="mb-0">Built as a final year project in the Department of
            Computer Science, <?= e(ORG_NAME) ?>. The design, the testing and
            the limitations are written up in full in the accompanying
            report.</p>
        </div>
      </div>
    </div>
  </div>
</section>
