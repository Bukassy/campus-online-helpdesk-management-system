<?php
declare(strict_types=1);

final class Auth
{
    /**
     * FR-02. Authorisation happens in two layers and this is the first.
     *
     * The first layer asks whether this kind of account may perform this
     * kind of action at all, and is answered here from the policy table. The
     * second asks whether this particular account is entitled to this
     * particular record, and is answered by maySeeTicket below against the
     * row itself. Neither substitutes for the other: a support officer may
     * open a queue, which is the first question, but only the queue of their
     * own unit, which is the second.
     *
     * Both are decided on the server. Hiding a link in the interface stops
     * an honest mistake and nothing else; the address bar is still there.
     * A controller action names the thing it does rather than the role
     * allowed to do it, and the answer comes from the role_permissions
     * table.
     *
     * The difference matters in two places. An administrator can change what
     * a role may do without anybody editing code, and the navigation can be
     * built from the same answer, so a person is never shown a link that
     * would refuse them.
     */
    public static function requirePermission(string ...$permissions): array
    {
        if (!isset($_SESSION['user_id'])) {
            Flash::set('Please sign in to continue.', 'warning');
            self::redirect('/login');
        }

        foreach ($permissions as $permission) {
            if (!self::can($permission)) {
                self::refuse($permission);
            }
        }

        return self::user();
    }

    /** Whether the signed-in person's role holds a permission. */
    public static function can(string $permission): bool
    {
        if (!isset($_SESSION['role'])) {
            return false;
        }
        return in_array($permission, self::granted(), true);
    }

    /** Whether the role holds at least one of several permissions. */
    public static function canAny(string ...$permissions): bool
    {
        foreach ($permissions as $permission) {
            if (self::can($permission)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Every permission the signed-in role holds.
     *
     * An empty set means the policy rows are missing, which is a database
     * that was never fully imported rather than a role with nothing to do:
     * every one of the three ships with grants. Saying so is far more use
     * than refusing every page in turn with no explanation.
     *
     * @return string[]
     */
    public static function granted(): array
    {
        if (!isset($_SESSION['role'])) {
            return [];
        }

        $codes = Role::permissions((string) $_SESSION['role']);

        if ($codes === []) {
            throw new SchemaException(
                'No permissions are recorded for the role "'
                . $_SESSION['role'] . '".'
            );
        }
        return $codes;
    }

    private static function refuse(string $permission): never
    {
        http_response_code(403);
        (new Controller())->render('errors/403', [
            'needed' => $permission,
        ], 'Not permitted');
        exit;
    }

    /** @return array{id:int, role:string, dept_id:?int, name:string}|null */
    public static function user(): ?array
    {
        if (!isset($_SESSION['user_id'])) {
            return null;
        }
        return [
            'id'      => (int) $_SESSION['user_id'],
            'role'    => (string) $_SESSION['role'],
            'dept_id' => isset($_SESSION['dept_id']) ? (int) $_SESSION['dept_id'] : null,
            'name'    => (string) ($_SESSION['full_name'] ?? ''),
        ];
    }

    public static function check(): bool
    {
        return isset($_SESSION['user_id']);
    }

    /**
     * Holding a session is not the same as being entitled to a particular
     * record. The ticket is fetched first and the claim tested against the
     * row, so that changing the number in the address bar shows the enquirer
     * nothing but a refusal.
     */
    public static function maySeeTicket(array $ticket, array $actor): bool
    {
        return match ($actor['role']) {
            'Admin'   => true,
            'Agent'   => (int) $ticket['dept_id'] === $actor['dept_id'],
            'Student' => (int) $ticket['student_id'] === $actor['id'],
            default   => false,
        };
    }

    /**
     * Where a role lands after signing in. The answer is a column on the
     * role, so a fourth role would need no change here. The match expression
     * remains only as the answer when the roles table cannot be reached.
     */
    public static function home(string $role): string
    {
        try {
            return Role::landing($role);
        } catch (PDOException) {
            return match ($role) {
                'Agent' => '/agent/queue',
                'Admin' => '/admin/overview',
                default => '/student/dashboard',
            };
        }
    }

    public static function redirect(string $path): never
    {
        header('Location: ' . url($path));
        exit;
    }
}
