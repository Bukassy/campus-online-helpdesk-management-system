<?php
declare(strict_types=1);

final class QueueController extends Controller
{
    /**
     * The routing engine. FR-07, Objective (iv).
     *
     * The department is already settled; what remains is to choose an
     * officer inside it. The rule is the one stated in Section 3.3.8: among
     * the active agents of that department take the one holding the fewest
     * tickets that are still open, and break a tie in favour of whoever was
     * given work least recently, so that the load does not settle on
     * whichever row the database happens to return first.
     *
     * Runs inside the caller's transaction. Returns the agent chosen, or
     * null when the department has no active agent, in which case the ticket
     * waits in the departmental queue and is flagged for the administrator
     * rather than being dropped or given to a closed account.
     */
    public static function assign(PDO $pdo, int $ticketId, int $deptId): ?int
    {
        // Routing within a department is serialised on the department row.
        // Two tickets arriving in the same instant would otherwise read the
        // same workload figures and land on the same officer. The lock is
        // held only until the caller commits, a few milliseconds later, and
        // it does not block any other department.
        $pdo->prepare('SELECT dept_id FROM departments WHERE dept_id = :d FOR UPDATE')
            ->execute(['d' => $deptId]);

        $pick = $pdo->prepare(
            "SELECT u.user_id,
                    COUNT(t.ticket_id) AS open_load,
                    COALESCE(MAX(t.created_at), '1970-01-01') AS last_given
               FROM users u
          LEFT JOIN tickets t
                 ON t.agent_id = u.user_id
                AND t.status IN ('Pending', 'In-Progress')
              WHERE u.dept_id   = :dept
                AND u.role_type = 'Agent'
                AND u.is_active = 1
           GROUP BY u.user_id
           ORDER BY open_load ASC, last_given ASC, u.user_id ASC
              LIMIT 1"
        );
        $pick->execute(['dept' => $deptId]);
        $row = $pick->fetch();

        if ($row === false) {
            Ticket::flagForAdministrator($pdo, $ticketId);
            // Recorded even though nobody was chosen: a ticket that waited
            // because no officer was on duty is a fact worth keeping, and it
            // is the one the administrator is asked to act on.
            Assignment::record($ticketId, null, null, Assignment::UNASSIGNED,
                'No active officer in the unit at the time of submission');
            return null;
        }

        $agentId = (int) $row['user_id'];
        $pdo->prepare('UPDATE tickets SET agent_id = :a WHERE ticket_id = :id')
            ->execute(['a' => $agentId, 'id' => $ticketId]);

        Assignment::record($ticketId, $agentId, null, Assignment::ROUTING,
            sprintf('Lowest open load (%d) in the unit', (int) $row['open_load']));

        return $agentId;
    }

    // ------------------------------------------------------------- screens
    public function index(): void
    {
        $actor = Auth::requirePermission('queue.view');
        $scope = ($_GET['scope'] ?? 'mine') === 'unit' ? 'unit' : 'mine';

        $filters = Ticket::filtersFromRequest($_GET);

        // Scope is not a filter the officer sets: it is who the queue is
        // for, and it is applied here rather than taken from the request.
        $filters['agent']   = $scope === 'mine' ? (string) $actor['id'] : '';
        $filters['holding'] = $scope === 'mine' ? '' : $filters['holding'];

        // An unfiltered queue is the open work. Asking for a status is how
        // an officer looks at what they have already settled.
        if ($filters['status'] === '') {
            $filters['open_only'] = '1';
        }
        if ($filters['sort'] === 'newest') {
            $filters['sort'] = 'priority';
        }

        $paged = Ticket::search($filters,
            (int) ($_GET['page'] ?? 1),
            $scope === 'unit' ? $actor['dept_id'] : null);

        $this->render('agent/queue', $paged + [
            'counts'     => Ticket::counts($actor),
            'scope'      => $scope,
            'filters'    => $filters,
            'categories' => TicketCategory::all(),
            'dept'       => $actor['dept_id'] !== null
                ? Department::find($actor['dept_id']) : null,
        ], 'My queue');
    }

    public function show(string $id): void
    {
        $actor  = Auth::requirePermission('queue.view');
        $ticket = Ticket::find((int) $id);

        if ($ticket === null) {
            $this->notFound();
        }
        // Entitlement is tested against the row, not against the session.
        if (!Auth::maySeeTicket($ticket, $actor)) {
            http_response_code(403);
            $this->render('errors/403', [], 'Not permitted');
            return;
        }

        $this->render('agent/ticket', [
            'ticket'      => $ticket,
            'comments'    => TicketComment::forTicket((int) $id, true),
            'attachments' => Attachment::forTicket((int) $id),
            'moves'       => Ticket::allowedMoves((string) $ticket['status'], 'Agent'),
            'colleagues'  => $this->colleagues($actor),
        ], 'Ticket ' . $ticket['ticket_code']);
    }

    public function comment(string $id): void
    {
        $actor  = Auth::requirePermission('queue.respond');
        Csrf::verify($_POST['csrf_token'] ?? null);

        $ticket = Ticket::find((int) $id);
        if ($ticket === null || !Auth::maySeeTicket($ticket, $actor)) {
            $this->notFound();
        }

        $text = trim($_POST['comment'] ?? '');
        if ($text === '') {
            Flash::set('Type a reply before sending it.', 'warning');
            $this->redirect('/agent/tickets/' . (int) $id);
        }

        $internal = isset($_POST['is_internal']);
        TicketComment::add((int) $id, $actor['id'], $text, $internal);

        if (!$internal) {
            Notifier::commentAdded($ticket, $actor, $text);
        }
        Flash::set($internal
            ? 'Internal note added. The student will not see it.'
            : 'Reply sent to the student.');
        $this->redirect('/agent/tickets/' . (int) $id);
    }

    public function status(string $id): void
    {
        $actor = Auth::requirePermission('queue.status');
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
            $this->redirect('/agent/tickets/' . (int) $id);
        }

        if (!$moved) {
            Flash::set('Somebody else changed this ticket while you had it open. '
                . 'The page has been reloaded with the current state.', 'warning');
        } else {
            Notifier::statusChanged($ticket, (string) $ticket['status'], $to, $actor);
            Flash::set('Ticket moved to ' . $to . '.');
        }
        $this->redirect('/agent/tickets/' . (int) $id);
    }

    /** Officers of the same unit, for handing a ticket over. */
    private function colleagues(array $actor): array
    {
        if ($actor['dept_id'] === null) {
            return [];
        }
        $st = Database::connection()->prepare(
            "SELECT user_id, full_name FROM users
              WHERE dept_id = :d AND role_type = 'Agent'
                AND is_active = 1 AND user_id <> :me
           ORDER BY full_name"
        );
        $st->execute(['d' => $actor['dept_id'], 'me' => $actor['id']]);
        return $st->fetchAll();
    }

    public function handover(string $id): void
    {
        $actor = Auth::requirePermission('queue.handover');
        Csrf::verify($_POST['csrf_token'] ?? null);

        $ticket = Ticket::find((int) $id);
        if ($ticket === null || !Auth::maySeeTicket($ticket, $actor)) {
            $this->notFound();
        }

        $to  = (int) ($_POST['agent_id'] ?? 0);
        $pdo = Database::connection();

        // Only to an active officer of the same unit. A posted identifier is
        // a claim, not a fact, so it is checked rather than trusted.
        $st = $pdo->prepare(
            "SELECT user_id, full_name FROM users
              WHERE user_id = :u AND dept_id = :d
                AND role_type = 'Agent' AND is_active = 1"
        );
        $st->execute(['u' => $to, 'd' => $ticket['dept_id']]);
        $target = $st->fetch();

        if ($target === false) {
            Flash::set('That officer is not an active member of this unit.', 'danger');
            $this->redirect('/agent/tickets/' . (int) $id);
        }

        Ticket::reassign($pdo, (int) $id, $to);
        TicketComment::system($pdo, (int) $id, $actor['id'],
            'Ticket handed over to ' . $target['full_name'] . '.');
        Assignment::record((int) $id, $to, $actor['id'], Assignment::HANDOVER,
            trim((string) ($_POST['note'] ?? '')));
        Ticket::touch((int) $id);

        Notifier::reassigned($ticket, $actor, User::find($to));

        Flash::set('Ticket handed to ' . $target['full_name'] . '.');
        $this->redirect('/agent/queue');
    }
}
