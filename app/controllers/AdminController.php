<?php
declare(strict_types=1);

final class AdminController extends Controller
{
    public function overview(): void
    {
        $actor = Auth::requirePermission('admin.overview');

        $this->render('admin/overview', [
            'counts'     => Ticket::counts($actor),
            'units'      => Department::withLoad(),
            'unassigned' => Ticket::unassigned(),
            'students'   => User::countStudents(),
        ], 'Overview');
    }

    /**
     * FR-12, Objective (v). Every figure on this page is computed by the
     * database over an indexed date range, not by pulling tickets into PHP
     * and counting them in a loop. At the ten thousand rows NFR-01 names,
     * that difference is the whole of the requirement.
     */
    public function analytics(): void
    {
        Auth::requirePermission('admin.analytics');
        [$from, $to] = Validator::dateRange($_GET['from'] ?? null, $_GET['to'] ?? null);

        $pdo = Database::connection();

        $summary = $pdo->prepare(
            "SELECT COUNT(*)                                  AS raised,
                    SUM(status IN ('Pending', 'In-Progress')) AS still_open,
                    SUM(status = 'Resolved')                  AS resolved,
                    SUM(status = 'Closed')                    AS closed,
                    ROUND(AVG(CASE WHEN resolved_at IS NOT NULL
                              THEN TIMESTAMPDIFF(HOUR, created_at, resolved_at)
                              END), 1)                        AS mean_hours
               FROM tickets
              WHERE created_at >= :from AND created_at < :to"
        );
        $summary->execute(['from' => $from, 'to' => $to]);

        // Agents with no tickets in the period still appear, with zero
        // against their name. Leaving them out would quietly flatter the
        // averages, which is the opposite of what this page is for.
        $byAgent = $pdo->prepare(
            "SELECT u.full_name,
                    d.dept_name,
                    COUNT(t.ticket_id) AS handled,
                    -- SUM over no rows is NULL, not zero. Without this an
                    -- officer who handled nothing in the period prints a
                    -- blank cell instead of the 0 that is the point.
                    COALESCE(SUM(t.status IN ('Resolved', 'Closed')), 0)
                        AS settled,
                    ROUND(AVG(CASE WHEN t.resolved_at IS NOT NULL
                              THEN TIMESTAMPDIFF(HOUR, t.created_at,
                                                 t.resolved_at)
                              END), 1)                      AS mean_hours
               FROM users u
               JOIN departments d ON d.dept_id = u.dept_id
          LEFT JOIN tickets t     ON t.agent_id   = u.user_id
                                 AND t.created_at >= :from
                                 AND t.created_at <  :to
              WHERE u.role_type = 'Agent'
                AND u.is_active = 1
           GROUP BY u.user_id, u.full_name, d.dept_name
           ORDER BY settled DESC, mean_hours ASC"
        );
        $byAgent->execute(['from' => $from, 'to' => $to]);

        $this->render('admin/analytics', [
            'summary'  => $summary->fetch(),
            'by_agent' => $byAgent->fetchAll(),
            'by_cat'   => Ticket::volumeByCategory($from, $to),
            'by_dept'  => Ticket::volumeByDepartment($from, $to),
            'range'    => [$from, $to],
            'form'     => [
                'from' => substr($from, 0, 10),
                'to'   => date('Y-m-d', strtotime($to) - 86400),
            ],
        ], 'Analytics');
    }

    // ---------------------------------------------------- FR-11 configuration
    public function departments(): void
    {
        Auth::requirePermission('admin.departments');
        $this->render('admin/departments', [
            'units'      => Department::withLoad(),
            'categories' => Categories::grouped(),
        ], 'Departments');
    }

    public function saveDepartment(): void
    {
        Auth::requirePermission('admin.departments');
        Csrf::verify($_POST['csrf_token'] ?? null);

        $action = $_POST['action'] ?? '';

        if ($action === 'toggle') {
            $id = (int) ($_POST['dept_id'] ?? 0);
            $to = ($_POST['to'] ?? '') === 'activate';
            $unit = Department::find($id);
            Department::setActive($id, $to);
            Audit::record($to ? 'dept.activated' : 'dept.deactivated',
                'department', (string) ($unit['dept_name'] ?? $id),
                $to ? 'Brought back into service.'
                    : 'Takes no new tickets; existing ones stay readable.');
            // Deactivated, never deleted, so historical tickets keep a valid
            // reference (NFR-07).
            Flash::set('The unit has been updated. Its existing tickets are '
                . 'untouched and still readable.');
            $this->redirect('/admin/departments');
        }

        $name = trim($_POST['dept_name'] ?? '');
        $code = strtoupper(trim($_POST['dept_code'] ?? ''));

        if ($name === '' || $code === '') {
            Flash::set('A unit needs both a name and a short code.', 'danger');
            $this->redirect('/admin/departments');
        }

        try {
            $newId = Department::create($name, $code);
            Audit::record('dept.created', 'department', $name,
                'Short code ' . $code . '.');
            Flash::set('Unit created. Give it at least one category on the '
                . 'Categories screen, or nothing can be routed to it.');
        } catch (PDOException $e) {
            Flash::set(($e->errorInfo[1] ?? 0) === 1062
                ? 'A unit with that name or code already exists.'
                : 'The unit could not be created.', 'danger');
        }
        $this->redirect('/admin/departments');
    }

    public function users(): void
    {
        Auth::requirePermission('admin.users');
        $this->render('admin/users', [
            'staff' => User::staff(),
            'units' => Department::all(true),
            'roles' => Role::all(),
        ], 'Staff accounts');
    }

    public function saveUser(): void
    {
        Auth::requirePermission('admin.users');
        Csrf::verify($_POST['csrf_token'] ?? null);

        $actor = Auth::user();

        if (($_POST['action'] ?? '') === 'toggle') {
            $id = (int) ($_POST['user_id'] ?? 0);
            $on = ($_POST['to'] ?? '') === 'activate';
            $who = User::find($id);

            if ($who === null) {
                Flash::set('That account no longer exists.', 'danger');
                $this->redirect('/admin/users');
            }

            // Two guards. Nobody may switch off their own access, which is
            // the commonest way an administrator locks themselves out; and
            // the last active administrator may not be switched off either,
            // because then nobody could switch anybody back on.
            if (!$on && (int) $who['user_id'] === $actor['id']) {
                Flash::set('You cannot deactivate your own account.', 'danger');
                $this->redirect('/admin/users');
            }
            if (!$on && $who['role_type'] === 'Admin'
                && User::countActiveAdmins() <= 1) {
                Flash::set('That is the only active administrator. Create or '
                    . 'activate another one first, or nobody could undo this.',
                    'danger');
                $this->redirect('/admin/users');
            }

            User::setActive($id, $on);
            Audit::record($on ? 'user.activated' : 'user.deactivated',
                'user', (string) $who['full_name'],
                $on ? 'Takes new tickets again.'
                    : 'Takes no new tickets; keeps the ones already recorded.');
            Flash::set('The account has been updated. A deactivated officer '
                . 'takes no new tickets and keeps the ones already recorded.');
            $this->redirect('/admin/users');
        }

        // Moving an account between roles. FR-02: the role decides what the
        // account may do, so this is the single most consequential change on
        // the screen and carries the same two guards.
        if (($_POST['action'] ?? '') === 'role') {
            $id      = (int) ($_POST['user_id'] ?? 0);
            $toRole  = (string) ($_POST['role_type'] ?? '');
            $who     = User::find($id);
            $role    = Role::find($toRole);

            if ($who === null || $role === null) {
                Flash::set('That account or role no longer exists.', 'danger');
                $this->redirect('/admin/users');
            }
            if ((int) $who['user_id'] === $actor['id']) {
                Flash::set('You cannot change your own role. Ask another '
                    . 'administrator to do it.', 'danger');
                $this->redirect('/admin/users');
            }
            if ($who['role_type'] === 'Admin' && $toRole !== 'Admin'
                && User::countActiveAdmins() <= 1) {
                Flash::set('That is the only active administrator.', 'danger');
                $this->redirect('/admin/users');
            }

            // An officer needs a unit to be routed work; an administrator
            // holds none, so one is cleared on the way in.
            $deptId = $toRole === 'Agent'
                ? (($_POST['dept_id'] ?? '') === ''
                    ? ($who['dept_id'] === null ? null : (int) $who['dept_id'])
                    : (int) $_POST['dept_id'])
                : null;

            if ($toRole === 'Agent' && $deptId === null) {
                Flash::set('Choose the unit this officer joins. Tickets are '
                    . 'routed to a unit, so an officer without one would '
                    . 'never be assigned any work.', 'danger');
                $this->redirect('/admin/users');
            }

            User::setRole($id, $toRole, $deptId);
            Audit::record('user.role_changed', 'user', (string) $who['full_name'],
                sprintf('%s to %s.', Role::name((string) $who['role_type']),
                    (string) $role['role_name']));
            Flash::set($who['full_name'] . ' is now a '
                . strtolower((string) $role['role_name']) . '.');
            $this->redirect('/admin/users');
        }

        $data = [
            'identifier_no' => trim($_POST['staff_no'] ?? ''),
            'full_name'     => trim($_POST['full_name'] ?? ''),
            'email'         => strtolower(trim($_POST['email'] ?? '')),
            'password'      => $_POST['password'] ?? '',
            'confirm'       => $_POST['password'] ?? '',
        ];
        $role   = ($_POST['role'] ?? 'Agent') === 'Admin' ? 'Admin' : 'Agent';
        $deptId = ($_POST['dept_id'] ?? '') === '' ? null : (int) $_POST['dept_id'];

        $errors = Validator::checkRegistration($data);
        if ($role === 'Agent' && $deptId === null) {
            $errors[] = 'An officer must belong to a unit, because that is what '
                . 'the routing rule assigns by.';
        }

        if ($errors !== []) {
            Flash::set(implode(' ', $errors), 'danger');
            $this->redirect('/admin/users');
        }

        try {
            User::create($data,
                password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => 12]),
                $role, $deptId);
            Audit::record('user.created', 'user', $data['full_name'],
                Role::name($role) . ($deptId === null ? ''
                    : ', ' . (Department::find($deptId)['dept_name'] ?? '')));
            Flash::set('Account created for ' . $data['full_name'] . '.');
        } catch (PDOException $e) {
            Flash::set(($e->errorInfo[1] ?? 0) === 1062
                ? 'That staff number or e-mail address is already registered.'
                : 'The account could not be created.', 'danger');
        }
        $this->redirect('/admin/users');
    }

    /**
     * FR-02. The policy itself, on a screen.
     *
     * The matrix is the whole of it: three roles across, every permission
     * down, and a box where they meet. What an administrator reads here is
     * what the gate in Auth will consult on the next request, because they
     * are the same rows.
     */
    public function roles(): void
    {
        Auth::requirePermission('admin.roles');

        $this->render('admin/roles', [
            'roles'       => Role::all(),
            'permissions' => Permission::grouped(),
            'matrix'      => Role::matrix(),
            'counts'      => Role::accountCounts(),
        ], 'Roles and permissions');
    }

    public function saveRoles(): void
    {
        $actor = Auth::requirePermission('admin.roles');
        Csrf::verify($_POST['csrf_token'] ?? null);

        $posted = $_POST['grant'] ?? [];
        if (!is_array($posted)) {
            $this->redirect('/admin/roles');
        }

        $changed = 0;
        foreach (Role::all() as $role) {
            $code  = (string) $role['role_code'];
            $wanted = array_keys(array_filter(
                is_array($posted[$code] ?? null) ? $posted[$code] : []
            ));

            $before = Role::permissions($code);
            $after  = Role::setPermissions($code, array_map('strval', $wanted));

            sort($before);
            sort($after);
            if ($before !== $after) {
                $changed++;
                // Who changed the policy and when is worth keeping, because
                // this is the one screen that can alter what everybody else
                // is able to do.
                Audit::record('role.permissions', 'role',
                    (string) $role['role_name'],
                    'Now holds: ' . (implode(', ', $after) ?: 'nothing') . '.');
            }
        }

        Flash::set($changed === 0
            ? 'Nothing was changed.'
            : 'The policy has been saved and is in force now, including for '
              . 'anybody already signed in.');
        $this->redirect('/admin/roles');
    }

    /**
     * FR-11. The categories a student may choose and the unit each routes
     * to. This screen is the one Section 5.4.5 asked for: the mapping that
     * used to live in config/categories.php, where only somebody with file
     * system access could change it, is now rows an administrator edits.
     */
    public function categories(): void
    {
        Auth::requirePermission('admin.categories');

        $this->render('admin/categories', [
            'categories' => TicketCategory::withUsage(),
            'units'      => Department::all(),
        ], 'Ticket categories');
    }

    public function saveCategory(): void
    {
        Auth::requirePermission('admin.categories');
        Csrf::verify($_POST['csrf_token'] ?? null);

        $action   = $_POST['action'] ?? '';
        $name     = trim($_POST['category_name'] ?? '');
        $deptId   = (int) ($_POST['dept_id'] ?? 0);
        $priority = in_array($_POST['default_priority'] ?? '', ['Low', 'Medium', 'High'], true)
            ? (string) $_POST['default_priority'] : 'Medium';

        if ($action === 'toggle') {
            $id  = (int) ($_POST['category_id'] ?? 0);
            $on  = ($_POST['to'] ?? '') === 'activate';
            $row = TicketCategory::find($id);

            if ($row !== null) {
                TicketCategory::setActive($id, $on);
                Categories::forget();
                Audit::record($on ? 'category.activated' : 'category.deactivated',
                    'category', (string) $row['category_name'],
                    $on ? 'Offered on the ticket form again.'
                        : 'No longer offered; its existing tickets are untouched.');
                Flash::set($on
                    ? 'That category is offered on the ticket form again.'
                    : 'That category is no longer offered. Tickets already '
                      . 'raised under it are untouched and still reported on.');
            }
            $this->redirect('/admin/categories');
        }

        if ($name === '' || mb_strlen($name) > 100) {
            Flash::set('A category needs a name of up to a hundred characters.', 'danger');
            $this->redirect('/admin/categories');
        }
        if (Department::find($deptId) === null) {
            Flash::set('Choose the unit this category is routed to.', 'danger');
            $this->redirect('/admin/categories');
        }

        try {
            if ($action === 'update') {
                $id  = (int) ($_POST['category_id'] ?? 0);
                $was = TicketCategory::find($id);
                if ($was === null) {
                    Flash::set('That category no longer exists.', 'danger');
                    $this->redirect('/admin/categories');
                }

                TicketCategory::update($id, $name, $deptId, $priority);
                Categories::forget();

                $unit = Department::find($deptId);
                Audit::record('category.updated', 'category', $name, sprintf(
                    'Routed to %s, default priority %s%s.',
                    $unit['dept_name'] ?? '', $priority,
                    (int) $was['dept_id'] === $deptId ? ''
                        : ' (was ' . $was['dept_name'] . ')'
                ));
                // Moving a category changes where new tickets go. The ones
                // already raised keep the unit they were routed to, because
                // an officer is part way through them.
                Flash::set('Category saved. Tickets already raised under it '
                    . 'stay with the unit they were routed to.');
            } else {
                TicketCategory::create($name, $deptId, $priority);
                Categories::forget();
                Audit::record('category.created', 'category', $name,
                    'Routed to ' . (Department::find($deptId)['dept_name'] ?? '')
                    . ', default priority ' . $priority . '.');
                Flash::set('Category created. Students can choose it now.');
            }
        } catch (PDOException $e) {
            Flash::set(($e->errorInfo[1] ?? 0) === 1062
                ? 'A category with that name already exists.'
                : 'The category could not be saved.', 'danger');
        }

        $this->redirect('/admin/categories');
    }

    /**
     * FR-03. The standing answers a student is offered before their question
     * becomes a ticket. They were loaded with the demonstration data and
     * could not be written from the interface, which made the deflection
     * mechanism something only a programmer could maintain.
     */
    public function articles(): void
    {
        Auth::requirePermission('faq.manage');

        $this->render('admin/articles', [
            'articles' => FaqArticle::all(),
            'units'    => Department::all(),
            'editing'  => isset($_GET['edit'])
                ? FaqArticle::find((int) $_GET['edit']) : null,
        ], 'Knowledge base');
    }

    public function saveArticle(): void
    {
        Auth::requirePermission('faq.manage');
        Csrf::verify($_POST['csrf_token'] ?? null);

        $action = $_POST['action'] ?? '';

        if ($action === 'publish') {
            $id  = (int) ($_POST['article_id'] ?? 0);
            $on  = ($_POST['to'] ?? '') === 'publish';
            $row = FaqArticle::find($id);

            if ($row !== null) {
                FaqArticle::setPublished($id, $on);
                Audit::record($on ? 'faq.published' : 'faq.retired',
                    'article', (string) $row['title'],
                    $on ? 'Searchable by students again.'
                        : 'Withdrawn; its view count is kept.');
                Flash::set($on
                    ? 'Published. Students will be offered it while they type.'
                    : 'Withdrawn. It is no longer searchable, and the record '
                      . 'of how many people it helped is kept.');
            }
            $this->redirect('/admin/articles');
        }

        $data = [
            'dept_id'      => (int) ($_POST['dept_id'] ?? 0),
            'title'        => trim($_POST['title'] ?? ''),
            'body'         => trim($_POST['body'] ?? ''),
            'keywords'     => trim($_POST['keywords'] ?? ''),
            'is_published' => ($_POST['is_published'] ?? '') === '1',
        ];

        $errors = [];
        if ($data['title'] === '' || mb_strlen($data['title']) > 200) {
            $errors[] = 'Give the article a title of up to two hundred characters.';
        }
        if (mb_strlen($data['body']) < 40) {
            $errors[] = 'An answer of under forty characters is not an answer. '
                . 'Write out what the student should actually do.';
        }
        if (Department::find($data['dept_id']) === null) {
            $errors[] = 'Choose the unit this answer belongs to.';
        }

        if ($errors !== []) {
            Flash::set(implode(' ', $errors), 'danger');
            $this->redirect('/admin/articles');
        }

        $id = (int) ($_POST['article_id'] ?? 0);

        try {
            if ($action === 'update' && $id > 0) {
                FaqArticle::update($id, $data);
                Audit::record('faq.updated', 'article', $data['title'],
                    $data['is_published'] ? 'Published.' : 'Saved as a draft.');
                Flash::set('Article saved.');
            } else {
                FaqArticle::create($data);
                Audit::record('faq.created', 'article', $data['title'],
                    $data['is_published'] ? 'Published.' : 'Saved as a draft.');
                Flash::set($data['is_published']
                    ? 'Article published. It is searchable now.'
                    : 'Article saved as a draft. Publish it when it is ready.');
            }
        } catch (PDOException $e) {
            Flash::set('The article could not be saved.', 'danger');
            error_log('Article save failed: ' . $e->getMessage());
        }

        $this->redirect('/admin/articles');
    }

    /** The record of administrative acts, as rows rather than a log file. */
    public function audit(): void
    {
        Auth::requirePermission('admin.audit');

        $filters = [
            'actor'  => $_GET['actor']  ?? '',
            'entity' => $_GET['entity'] ?? '',
        ];
        [$from, $to] = Validator::dateRange($_GET['from'] ?? null, $_GET['to'] ?? null);

        if (($_GET['from'] ?? '') !== '' || ($_GET['to'] ?? '') !== '') {
            $filters['from'] = $from;
            $filters['to']   = $to;
        }

        $this->render('admin/audit', [
            'result'   => Audit::page(max(1, (int) ($_GET['page'] ?? 1)), $filters),
            'entities' => Audit::entities(),
            'staff'    => User::staff(),
            'filters'  => $filters,
            'from'     => $_GET['from'] ?? '',
            'to'       => $_GET['to'] ?? '',
        ], 'Audit log');
    }

    /**
     * Every ticket in the system, which no screen offered before: the
     * administrator could read the totals but could not reach the ticket
     * behind one. FR-07 also needs it, because a ticket that arrived when
     * no officer was on duty has to be given to somebody by hand.
     */
    public function tickets(): void
    {
        Auth::requirePermission('admin.tickets');

        $filters = Ticket::filtersFromRequest($_GET);
        $result  = Ticket::search($filters, max(1, (int) ($_GET['page'] ?? 1)));

        $this->render('admin/tickets', [
            'result'     => $result,
            'filters'    => $filters,
            'units'      => Department::all(),
            'categories' => TicketCategory::all(),
            'officers'   => User::staff(),
        ], 'All tickets');
    }

    /** FR-07. Giving a waiting ticket to an officer, or moving it. */
    public function reassign(): void
    {
        $actor = Auth::requirePermission('admin.tickets');
        Csrf::verify($_POST['csrf_token'] ?? null);

        $ticketId = (int) ($_POST['ticket_id'] ?? 0);
        $agentId  = (int) ($_POST['agent_id'] ?? 0);
        $ticket   = Ticket::find($ticketId);

        if ($ticket === null) {
            Flash::set('That ticket no longer exists.', 'danger');
            $this->redirect('/admin/tickets');
        }

        // The officer must be an active member of the unit the ticket was
        // routed to. A posted identifier is a claim, not a fact.
        $st = Database::connection()->prepare(
            "SELECT * FROM users
              WHERE user_id = :u AND dept_id = :d
                AND role_type = 'Agent' AND is_active = 1"
        );
        $st->execute(['u' => $agentId, 'd' => $ticket['dept_id']]);
        $agent = $st->fetch();

        if ($agent === false) {
            Flash::set('That officer is not an active member of the unit this '
                . 'ticket belongs to.', 'danger');
            $this->redirect('/admin/tickets');
        }

        $pdo = Database::connection();
        Ticket::reassign($pdo, $ticketId, $agentId);
        TicketComment::system($pdo, $ticketId, $actor['id'],
            'Ticket assigned to ' . $agent['full_name'] . ' by the administrator.');
        Assignment::record($ticketId, $agentId, $actor['id'],
            Assignment::REASSIGNMENT, trim((string) ($_POST['note'] ?? '')));
        Ticket::touch($ticketId);

        Audit::record('ticket.reassigned', 'ticket', (string) $ticket['ticket_code'],
            'Assigned to ' . $agent['full_name'] . '.');
        Notifier::reassigned($ticket, $actor, $agent);

        Flash::set('Ticket ' . $ticket['ticket_code'] . ' is now with '
            . $agent['full_name'] . '.');
        $this->redirect('/admin/tickets');
    }

    /** FR-12. The same figures, as a file the administrator can keep. */
    public function exportCsv(): void
    {
        Auth::requirePermission('admin.analytics');
        [$from, $to] = Validator::dateRange($_GET['from'] ?? null, $_GET['to'] ?? null);

        $rows = Ticket::volumeByCategory($from, $to);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="helpdesk-'
            . substr($from, 0, 10) . '-to-' . substr($to, 0, 10) . '.csv"');

        $out = fopen('php://output', 'wb');

        // The escape character is given explicitly. PHP 8.4 deprecates
        // leaving it to the default, and the notice that produces is written
        // into the response, which turns a valid CSV into a broken one.
        fputcsv($out, ['Category', 'Department', 'Raised', 'Settled'], ',', '"', '');
        foreach ($rows as $r) {
            fputcsv($out, [
                $r['category'], $r['dept_name'], $r['raised'], $r['settled'],
            ], ',', '"', '');
        }
        fclose($out);
        exit;
    }
}
