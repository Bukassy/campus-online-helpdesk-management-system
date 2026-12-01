<?php
declare(strict_types=1);

final class Ticket
{
    /**
     * FR-08. The lifecycle lives here, in the model, not in the interface.
     * Read it as: from this state, a holder of this role may move the
     * ticket to these states.
     *
     * An agent cannot close a ticket. Closure belongs to the student who
     * raised it, which is the whole reason the resolution figures in the
     * analytics module mean anything: if an officer could both resolve and
     * close, the mean resolution time would measure how quickly officers
     * mark their own work complete, which is not what anybody wants to know.
     */
    private const TRANSITIONS = [
        'Pending' => [
            'Agent' => ['In-Progress'],
            'Admin' => ['In-Progress', 'Closed'],
        ],
        'In-Progress' => [
            'Agent' => ['Resolved'],
            'Admin' => ['Resolved', 'Pending', 'Closed'],
        ],
        'Resolved' => [
            'Student' => ['Closed', 'In-Progress'],   // confirm, or reopen
            'Admin'   => ['Closed', 'In-Progress'],
        ],
        'Closed' => [],                               // terminal
    ];

    public const STATUSES   = ['Pending', 'In-Progress', 'Resolved', 'Closed'];
    public const PRIORITIES = ['Low', 'Medium', 'High'];

    /** What this actor may move this ticket to, for rendering the buttons. */
    public static function allowedMoves(string $from, string $role): array
    {
        return self::TRANSITIONS[$from][$role] ?? [];
    }

    // ------------------------------------------------------------- reading
    public static function find(int $id): ?array
    {
        $st = Database::connection()->prepare(self::selectBase() . ' WHERE t.ticket_id = :id');
        $st->execute(['id' => $id]);
        return $st->fetch() ?: null;
    }

    public static function findByCode(string $code): ?array
    {
        $st = Database::connection()->prepare(self::selectBase() . ' WHERE t.ticket_code = :c');
        $st->execute(['c' => $code]);
        return $st->fetch() ?: null;
    }

    private static function selectBase(): string
    {
        return 'SELECT t.*,
                       s.full_name     AS student_name,
                       s.email         AS student_email,
                       s.identifier_no AS student_matric,
                       a.full_name     AS agent_name,
                       d.dept_name,
                       d.dept_code
                  FROM tickets t
                  JOIN users s       ON s.user_id = t.student_id
             LEFT JOIN users a       ON a.user_id = t.agent_id
                  JOIN departments d ON d.dept_id = t.dept_id';
    }

    /**
     * One page of results, with the figures the view needs to draw the
     * pager. Every list in the system goes through here: a page must never
     * render an unbounded number of rows, however large the table grows,
     * which is what NFR-02 requires of the page weight.
     *
     * @return array{rows:array, page:int, pages:int, total:int}
     */
    private static function paginate(string $sql, array $params, int $page): array
    {
        $pdo  = Database::connection();
        $size = max(5, (int) Config::get('page_size', 15));
        $page = max(1, $page);

        $countSql = 'SELECT COUNT(*) FROM (' . $sql . ') AS counted';
        $count = $pdo->prepare($countSql);
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / $size));
        $page  = min($page, $pages);

        $st = $pdo->prepare($sql . ' LIMIT :lim OFFSET :off');
        foreach ($params as $k => $v) {
            $st->bindValue(':' . $k, $v);
        }
        $st->bindValue(':lim', $size, PDO::PARAM_INT);
        $st->bindValue(':off', ($page - 1) * $size, PDO::PARAM_INT);
        $st->execute();

        return ['rows' => $st->fetchAll(), 'page' => $page,
                'pages' => $pages, 'total' => $total];
    }

    /** A student's own tickets, newest activity first. */
    public static function forStudent(int $studentId, int $page = 1): array
    {
        return self::paginate(
            self::selectBase() . ' WHERE t.student_id = :s ORDER BY t.updated_at DESC',
            ['s' => $studentId],
            $page
        );
    }

    /**
     * An agent's queue. Ordered by priority and then by age, which is the
     * ordering Table 3.4 promised in place of strict first come first served.
     */
    public static function forAgent(int $agentId, ?int $deptId, string $scope = 'mine', int $page = 1): array
    {
        // Two fixed clauses chosen here, never assembled from input.
        $where = $scope === 'unit'
            ? 't.dept_id = :d AND t.status IN (\'Pending\',\'In-Progress\')'
            : 't.agent_id = :a AND t.status IN (\'Pending\',\'In-Progress\')';

        return self::paginate(
            self::selectBase() . ' WHERE ' . $where
                . " ORDER BY FIELD(t.priority_level,'High','Medium','Low'), t.created_at ASC",
            $scope === 'unit' ? ['d' => $deptId] : ['a' => $agentId],
            $page
        );
    }

    /**
     * Reads the filter values a screen may offer out of the query string.
     *
     * Everything is narrowed to a known value here rather than where it is
     * used: a status is one of the four the lifecycle defines or nothing, a
     * sort is one of three orderings chosen in code. Whatever arrives in the
     * address bar, what leaves this method is already safe to act on, and
     * the free text is still bound as a parameter when it reaches SQL.
     *
     * @return array<string, string>
     */
    public static function filtersFromRequest(array $query): array
    {
        $one = static fn (string $key, array $allowed): string =>
            in_array($query[$key] ?? '', $allowed, true) ? (string) $query[$key] : '';

        return [
            'status'   => $one('status', ['Pending', 'In-Progress', 'Resolved', 'Closed']),
            'priority' => $one('priority', ['Low', 'Medium', 'High']),
            'holding'  => $one('holding', ['unassigned', 'assigned']),
            'sort'     => $one('sort', ['newest', 'oldest', 'priority']) ?: 'newest',
            'dept'     => (string) (int) ($query['dept'] ?? 0) ?: '',
            'category' => (string) (int) ($query['category'] ?? 0) ?: '',
            'agent'    => (string) (int) ($query['agent'] ?? 0) ?: '',
            'from'     => self::asDate($query['from'] ?? ''),
            'to'       => self::asDate($query['to'] ?? ''),
            'q'        => trim(mb_substr((string) ($query['q'] ?? ''), 0, 60)),
        ];
    }

    private static function asDate(mixed $value): string
    {
        $value = trim((string) $value);
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1 ? $value : '';
    }

    /**
     * A filtered page of tickets, for the administrator's ticket screen and
     * for the agent queue.
     *
     * Each clause below is a literal chosen by this method. The values a
     * person supplied are bound, never concatenated, including the free text
     * which reaches the statement as one parameter used twice.
     *
     * @return array{rows:array, page:int, pages:int, total:int}
     */
    public static function search(array $f, int $page = 1, ?int $deptScope = null): array
    {
        $where  = [];
        $params = [];

        if ($deptScope !== null) {              // an officer sees one unit
            $where[]        = 't.dept_id = :scope';
            $params['scope'] = $deptScope;
        }
        if (($f['status'] ?? '') !== '') {
            $where[]           = 't.status = :status';
            $params['status']  = $f['status'];
        }
        if (($f['priority'] ?? '') !== '') {
            $where[]            = 't.priority_level = :priority';
            $params['priority'] = $f['priority'];
        }
        if (($f['dept'] ?? '') !== '') {
            $where[]        = 't.dept_id = :dept';
            $params['dept'] = (int) $f['dept'];
        }
        if (($f['category'] ?? '') !== '') {
            $where[]            = 't.category_id = :category';
            $params['category'] = (int) $f['category'];
        }
        if (($f['agent'] ?? '') !== '') {
            $where[]         = 't.agent_id = :agent';
            $params['agent'] = (int) $f['agent'];
        }
        if (($f['open_only'] ?? '') === '1') {
            $where[] = "t.status IN ('Pending','In-Progress')";
        }
        if (($f['holding'] ?? '') === 'unassigned') {
            $where[] = 't.agent_id IS NULL';
        }
        if (($f['holding'] ?? '') === 'assigned') {
            $where[] = 't.agent_id IS NOT NULL';
        }
        if (($f['from'] ?? '') !== '') {
            $where[]        = 't.created_at >= :from';
            $params['from'] = $f['from'] . ' 00:00:00';
        }
        if (($f['to'] ?? '') !== '') {
            // Inclusive of the end date, so a ticket raised at 14:00 on it
            // is not silently missed.
            $where[]      = 't.created_at < :to';
            $params['to'] = date('Y-m-d 00:00:00', strtotime($f['to'] . ' +1 day'));
        }
        if (($f['q'] ?? '') !== '') {
            // Two placeholders for one value. Prepared statements are not
            // emulated here (Section 4.3.4), and a real prepared statement
            // binds each marker once, so reusing :q would be refused by the
            // server rather than quietly working as it does with emulation.
            $where[]        = '(t.ticket_code LIKE :qcode OR t.subject LIKE :qsubj)';
            $params['qcode'] = '%' . $f['q'] . '%';
            $params['qsubj'] = '%' . $f['q'] . '%';
        }

        $order = match ($f['sort'] ?? 'newest') {
            'oldest'   => 't.created_at ASC',
            'priority' => "FIELD(t.priority_level,'High','Medium','Low'), t.created_at ASC",
            default    => 't.updated_at DESC',
        };

        return self::paginate(
            self::selectBase()
            . ($where === [] ? '' : ' WHERE ' . implode(' AND ', $where))
            . ' ORDER BY ' . $order,
            $params,
            $page
        );
    }

    /**
     * Open tickets that have sat past the number of days given. "Overdue" is
     * not a column: it is a question about how long something has been open,
     * so it is answered against created_at rather than stored and left to
     * drift out of date.
     */
    public static function overdueCount(int $days = 7): int
    {
        $st = Database::connection()->prepare(
            "SELECT COUNT(*) FROM tickets
              WHERE status IN ('Pending','In-Progress')
                AND created_at < DATE_SUB(NOW(), INTERVAL :d DAY)"
        );
        $st->bindValue(':d', $days, PDO::PARAM_INT);
        $st->execute();
        return (int) $st->fetchColumn();
    }

    /**
     * Figures for the public page. Nothing here identifies anybody: they are
     * counts and an average, and they are computed rather than typed into
     * the template, because a landing page quoting invented numbers is the
     * first thing a reader stops believing.
     */
    public static function publicStats(): array
    {
        $row = Database::connection()->query(
            "SELECT COUNT(*) AS logged,
                    COALESCE(SUM(status IN ('Resolved','Closed')), 0) AS settled,
                    COALESCE(ROUND(AVG(CASE WHEN resolved_at IS NOT NULL
                         THEN TIMESTAMPDIFF(HOUR, created_at, resolved_at) END), 0), 0)
                         AS avg_hours
               FROM tickets"
        )->fetch() ?: [];

        return [
            'logged'    => (int) ($row['logged'] ?? 0),
            'settled'   => (int) ($row['settled'] ?? 0),
            'avg_hours' => (int) ($row['avg_hours'] ?? 0),
            'units'     => (int) (Database::connection()->query(
                'SELECT COUNT(*) FROM departments WHERE is_active = 1'
            )->fetchColumn() ?: 0),
        ];
    }

    /** Tickets nobody is holding, which FR-07 flags for the administrator. */
    public static function unassigned(): array
    {
        return Database::connection()->query(
            self::selectBase() . ' WHERE t.agent_id IS NULL AND t.status <> \'Closed\''
            . ' ORDER BY t.created_at ASC'
        )->fetchAll();
    }

    // ------------------------------------------------------------- writing
    public static function insert(PDO $pdo, array $d): int
    {
        $st = $pdo->prepare(
            'INSERT INTO tickets (ticket_code, student_id, dept_id, category_id,
                                  category, subject, description, priority_level)
                  VALUES (:code, :student, :dept, :catid, :cat, :subj, :descr, :prio)'
        );
        $st->execute([
            'code'    => $d['ticket_code'],
            'student' => $d['student_id'],
            'dept'    => $d['dept_id'],
            // The reference is the live category row; the name beside it is
            // the wording the student actually chose, kept as it stood.
            'catid'   => $d['category_id'] ?? null,
            'cat'     => $d['category'],
            'subj'    => $d['subject'],
            'descr'   => $d['description'],
            'prio'    => $d['priority'],
        ]);
        return (int) $pdo->lastInsertId();
    }

    /**
     * FR-06. Codes run CHD-YYYY-NNNN and restart each January.
     *
     * The locking read holds until the surrounding transaction commits, so
     * two submissions arriving together cannot read the same maximum and
     * mint the same code. The unique index on ticket_code is the second line
     * of defence, and the one that would decide the matter if this method
     * were ever called outside a transaction.
     */
    public static function nextCode(PDO $pdo): string
    {
        $year = (int) date('Y');

        $st = $pdo->prepare(
            'SELECT COALESCE(
                        MAX(CAST(SUBSTRING(ticket_code, 10) AS UNSIGNED)), 0
                    ) AS last_no
               FROM tickets
              WHERE ticket_code LIKE :prefix
              FOR UPDATE'
        );
        $st->execute(['prefix' => 'CHD-' . $year . '-%']);

        return sprintf('CHD-%d-%04d', $year, (int) $st->fetchColumn() + 1);
    }

    public static function changeStatus(PDO $pdo, array $ticket, string $to, array $actor): bool
    {
        $from    = (string) $ticket['status'];
        $allowed = self::TRANSITIONS[$from][$actor['role']] ?? [];

        if (!in_array($to, $allowed, true)) {
            $role    = strtolower($actor['role']);
            $article = in_array($role[0], ['a', 'e', 'i', 'o', 'u'], true) ? 'An' : 'A';

            throw new DomainException(sprintf(
                '%s %s may not move a ticket from %s to %s.',
                $article, $role, $from, $to
            ));
        }

        // The WHERE clause repeats the state the decision was taken on. If
        // someone else has moved the ticket in the meantime the update
        // matches nothing, and the caller is told to reload rather than
        // quietly overwriting a change it never saw.
        $st = $pdo->prepare(
            "UPDATE tickets
                SET status      = :newst,
                    resolved_at = CASE WHEN :newst2 = 'Resolved'
                                       THEN NOW() ELSE resolved_at END
              WHERE ticket_id = :id
                AND status    = :oldst"
        );
        $st->execute([
            'newst'  => $to,
            'newst2' => $to,
            'id'     => (int) $ticket['ticket_id'],
            'oldst'  => $from,
        ]);

        if ($st->rowCount() === 0) {
            return false;                   // someone got there first
        }

        // The audit trail promised in Section 3.2.2: every change of state is
        // written as a comment attributed to whoever made it, so the ticket
        // carries its own history and nothing has to be remembered.
        TicketComment::system(
            $pdo,
            (int) $ticket['ticket_id'],
            $actor['id'],
            sprintf('Status changed from %s to %s.', $from, $to)
        );

        return true;
    }

    public static function flagForAdministrator(PDO $pdo, int $ticketId): void
    {
        $pdo->prepare(
            'UPDATE tickets SET agent_id = NULL WHERE ticket_id = :id'
        )->execute(['id' => $ticketId]);
    }

    public static function reassign(PDO $pdo, int $ticketId, int $agentId): void
    {
        $pdo->prepare('UPDATE tickets SET agent_id = :a WHERE ticket_id = :id')
            ->execute(['a' => $agentId, 'id' => $ticketId]);
    }

    public static function touch(int $ticketId): void
    {
        Database::connection()
            ->prepare('UPDATE tickets SET updated_at = NOW() WHERE ticket_id = :id')
            ->execute(['id' => $ticketId]);
    }

    // ----------------------------------------------------------- analytics
    public static function volumeByCategory(string $from, string $to): array
    {
        $st = Database::connection()->prepare(
            "SELECT t.category, d.dept_name, COUNT(*) AS raised,
                    COALESCE(SUM(t.status IN ('Resolved','Closed')), 0) AS settled
               FROM tickets t
               JOIN departments d ON d.dept_id = t.dept_id
              WHERE t.created_at >= :from AND t.created_at < :to
           GROUP BY t.category, d.dept_name
           ORDER BY raised DESC"
        );
        $st->execute(['from' => $from, 'to' => $to]);
        return $st->fetchAll();
    }

    public static function volumeByDepartment(string $from, string $to): array
    {
        $st = Database::connection()->prepare(
            "SELECT d.dept_name, COUNT(t.ticket_id) AS raised,
                    COALESCE(SUM(t.status IN ('Pending','In-Progress')), 0) AS still_open
               FROM departments d
          LEFT JOIN tickets t ON t.dept_id = d.dept_id
                             AND t.created_at >= :from AND t.created_at < :to
           GROUP BY d.dept_id, d.dept_name
           ORDER BY raised DESC"
        );
        $st->execute(['from' => $from, 'to' => $to]);
        return $st->fetchAll();
    }

    /** Counts for the dashboard badge, polled by the browser (FR-10). */
    public static function counts(array $actor): array
    {
        $pdo = Database::connection();

        if ($actor['role'] === 'Student') {
            $st = $pdo->prepare(
                "SELECT COALESCE(SUM(status IN ('Pending','In-Progress')), 0) AS open_now,
                        COALESCE(SUM(status = 'Resolved'), 0)                 AS awaiting,
                        COUNT(*)                                              AS total
                   FROM tickets WHERE student_id = :id"
            );
            $st->execute(['id' => $actor['id']]);
            return $st->fetch() ?: [];
        }

        if ($actor['role'] === 'Agent') {
            $st = $pdo->prepare(
                "SELECT COALESCE(SUM(status = 'Pending'), 0)     AS pending,
                        COALESCE(SUM(status = 'In-Progress'), 0) AS working,
                        COUNT(*)                                 AS total
                   FROM tickets WHERE agent_id = :id"
            );
            $st->execute(['id' => $actor['id']]);
            return $st->fetch() ?: [];
        }

        return $pdo->query(
            "SELECT COALESCE(SUM(status IN ('Pending','In-Progress')), 0) AS open_now,
                    COALESCE(SUM(agent_id IS NULL AND status <> 'Closed'), 0) AS unassigned,
                    COUNT(*) AS total
               FROM tickets"
        )->fetch() ?: [];
    }
}
