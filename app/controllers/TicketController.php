<?php
declare(strict_types=1);

final class TicketController extends Controller
{
    public function dashboard(): void
    {
        $actor = Auth::requirePermission('ticket.view.own');

        $paged = Ticket::forStudent($actor['id'], (int) ($_GET['page'] ?? 1));

        $this->render('student/dashboard', $paged + [
            'counts'  => Ticket::counts($actor),
            'fresh'   => TicketComment::newSince(
                $actor['id'], 'Student', $_SESSION['seen_until'] ?? null),
        ], 'My tickets');
    }

    public function create(): void
    {
        Auth::requirePermission('ticket.create');
        $this->render('student/new_ticket', [
            'errors'     => [],
            'old'        => [],
            'categories' => Categories::grouped(),
        ], 'Log a ticket');
    }

    /** FR-04, FR-05, FR-06, FR-07, FR-10. Objectives (i) and (iii). */
    public function store(): void
    {
        $actor = Auth::requirePermission('ticket.create');
        Csrf::verify($_POST['csrf_token'] ?? null);

        $input = [
            'category'    => trim($_POST['category'] ?? ''),
            'subject'     => trim($_POST['subject'] ?? ''),
            'description' => trim($_POST['description'] ?? ''),
            'priority'    => $_POST['priority'] ?? 'Medium',
        ];

        // The same checks run in the browser for a quick answer, but the
        // decision is taken here. Client side validation is a courtesy, not
        // a control.
        $errors = Validator::checkTicket($input);

        // The department follows from the category. Section 3.3.9 removed the
        // transitive dependency that once held them together in one row, so
        // the mapping is looked up rather than stored per ticket.
        $deptId = $errors === [] ? Categories::departmentFor($input['category']) : null;
        if ($errors === [] && $deptId === null) {
            $errors[] = 'That category belongs to a unit that is no longer taking '
                . 'tickets. Choose another category.';
        }

        if ($errors !== []) {
            $this->render('student/new_ticket', [
                'errors' => $errors, 'old' => $input,
                'categories' => Categories::grouped(),
            ], 'Log a ticket');
            return;
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $ticketId = Ticket::insert($pdo, [
                'ticket_code' => Ticket::nextCode($pdo),
                'student_id'  => $actor['id'],
                'dept_id'     => $deptId,
                'category_id' => Categories::idFor($input['category']),
                'category'    => $input['category'],
                'subject'     => $input['subject'],
                'description' => $input['description'],
                'priority'    => $input['priority'],
            ]);

            // The files belong to the same unit of work. If one cannot be
            // stored the ticket is not created either, so a student never
            // ends up with a ticket missing the evidence they attached.
            foreach (Upload::collect('attachments') as $file) {
                Attachment::store($pdo, $ticketId, $actor['id'], $file);
            }

            // Routing happens before the commit, so the ticket is never
            // visible in a half finished state.
            $agentId = QueueController::assign($pdo, $ticketId, $deptId);

            // Opening entry in the audit trail, so the record of who did what
            // and when begins at the moment the ticket exists rather than at
            // its first status change.
            $unit = Department::find($deptId);
            TicketComment::system($pdo, $ticketId, $actor['id'], sprintf(
                'Ticket logged and routed to %s. %s',
                $unit['dept_name'] ?? 'the responsible unit',
                $agentId !== null
                    ? 'Assigned to ' . (User::find($agentId)['full_name'] ?? 'an officer') . '.'
                    : 'No officer is on duty, so it is waiting in the unit queue.'
            ));

            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            Upload::discard();          // delete anything already written
            error_log('Ticket creation failed: ' . $e->getMessage());

            $message = $e instanceof RuntimeException
                ? $e->getMessage()      // an upload rule the student can fix
                : 'The ticket could not be saved. Nothing was recorded, so '
                  . 'please try again.';

            $this->render('student/new_ticket', [
                'errors' => [$message], 'old' => $input,
                'categories' => Categories::grouped(),
            ], 'Log a ticket');
            return;
        }

        $ticket = Ticket::find($ticketId);

        // Mail is sent after the commit and never inside it. A mail server
        // that is slow or refuses the message must not delay, or undo, a
        // ticket the student has already been told was accepted (FR-10).
        Notifier::ticketCreated($ticket, $agentId);

        $this->render('student/created', ['ticket' => $ticket], 'Ticket logged');
    }

    public function show(string $id): void
    {
        $actor  = Auth::requirePermission('ticket.view.own');
        $ticket = Ticket::find((int) $id);

        if ($ticket === null) {
            $this->notFound();
        }
        // Holding a session says who you are, not which records you may see.
        // Changing the number in the address bar gets a refusal.
        if (!Auth::maySeeTicket($ticket, $actor)) {
            http_response_code(403);
            $this->render('errors/403', [], 'Not permitted');
            return;
        }

        $this->render('student/ticket', [
            'ticket'      => $ticket,
            'comments'    => TicketComment::forTicket((int) $id, false),
            'attachments' => Attachment::forTicket((int) $id),
            'moves'       => Ticket::allowedMoves((string) $ticket['status'], 'Student'),
        ], 'Ticket ' . $ticket['ticket_code']);
    }

    public function comment(string $id): void
    {
        $actor = Auth::requirePermission('ticket.comment.own');
        Csrf::verify($_POST['csrf_token'] ?? null);

        $ticket = Ticket::find((int) $id);
        if ($ticket === null || !Auth::maySeeTicket($ticket, $actor)) {
            $this->notFound();
        }

        $text = trim($_POST['comment'] ?? '');
        if ($text === '') {
            Flash::set('Type a message before sending it.', 'warning');
            $this->redirect('/student/tickets/' . (int) $id);
        }

        TicketComment::add((int) $id, $actor['id'], $text, false);
        Notifier::commentAdded($ticket, $actor, $text);
        Flash::set('Your message has been added to the ticket.');
        $this->redirect('/student/tickets/' . (int) $id);
    }

    /** FR-08. Closure belongs to the student, and so does reopening. */
    public function status(string $id): void
    {
        $actor = Auth::requirePermission('ticket.close.own');
        Csrf::verify($_POST['csrf_token'] ?? null);

        $pdo    = Database::connection();
        $ticket = Ticket::find((int) $id);

        if ($ticket === null || !Auth::maySeeTicket($ticket, $actor)) {
            $this->notFound();
        }

        $to = (string) ($_POST['status'] ?? '');
        try {
            $moved = Ticket::changeStatus($pdo, $ticket, $to, $actor);
        } catch (DomainException $e) {
            Flash::set($e->getMessage(), 'danger');
            $this->redirect('/student/tickets/' . (int) $id);
        }

        if (!$moved) {
            Flash::set('This ticket changed while you had the page open. '
                . 'Here is its current state.', 'warning');
        } else {
            Notifier::statusChanged($ticket, (string) $ticket['status'], $to, $actor);
            Flash::set($to === 'Closed'
                ? 'Thank you. The ticket is closed.'
                : 'The ticket has been sent back to the officer.');
        }
        $this->redirect('/student/tickets/' . (int) $id);
    }

    /**
     * Attachments live above the document root, so no URL reaches them.
     * They are served only through here, which repeats the same entitlement
     * check used for the ticket itself.
     */
    public function download(string $id): void
    {
        $actor      = Auth::requirePermission('attachment.download');
        $attachment = Attachment::find((int) $id);

        if ($attachment === null) {
            $this->notFound();
        }

        $ticket = Ticket::find((int) $attachment['ticket_id']);
        if ($ticket === null || !Auth::maySeeTicket($ticket, $actor)) {
            http_response_code(403);
            $this->render('errors/403', [], 'Not permitted');
            return;
        }

        $path = Attachment::path($attachment);
        if (!is_file($path)) {
            $this->notFound();
        }

        // Served as a download with the recorded type, never executed.
        header('Content-Type: ' . $attachment['mime_type']);
        header('Content-Length: ' . (string) filesize($path));
        header('Content-Disposition: attachment; filename="'
            . str_replace('"', '', (string) $attachment['original_name']) . '"');
        header('X-Content-Type-Options: nosniff');
        readfile($path);
        exit;
    }

    /** FR-06. Following a ticket by its code, without signing in. */
    public function track(): void
    {
        $code   = trim($_GET['code'] ?? '');
        $ticket = $code !== '' ? Ticket::findByCode($code) : null;

        $this->renderBare('student/track', [
            'code'   => $code,
            'ticket' => $ticket,
            'tried'  => $code !== '',
        ], 'Follow a ticket');
    }
}
