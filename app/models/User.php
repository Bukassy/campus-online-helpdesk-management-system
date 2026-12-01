<?php
declare(strict_types=1);

final class User
{
    /**
     * A valid bcrypt hash of a value nobody knows. Verified against when no
     * account matches the address supplied, so that the time the login page
     * takes to answer does not disclose which addresses are registered.
     */
    public const DUMMY_HASH =
        '$2y$12$j7OD/UP4ATJcqluQaPqo5uOMj6po/fPABOuw.tuYItk3.G2JZqbA6';

    public static function find(int $id): ?array
    {
        $st = Database::connection()->prepare(
            'SELECT u.*, d.dept_name, d.dept_code
               FROM users u
          LEFT JOIN departments d ON d.dept_id = u.dept_id
              WHERE u.user_id = :id'
        );
        $st->execute(['id' => $id]);
        return $st->fetch() ?: null;
    }

    public static function findByEmail(string $email): ?array
    {
        $st = Database::connection()->prepare(
            'SELECT * FROM users WHERE email = :e'
        );
        $st->execute(['e' => $email]);
        return $st->fetch() ?: null;
    }

    public static function create(array $d, string $hash, string $role = 'Student', ?int $deptId = null): int
    {
        $pdo = Database::connection();
        $st  = $pdo->prepare(
            'INSERT INTO users (dept_id, identifier_no, full_name, email,
                                password_hash, role_type)
                  VALUES (:dept, :ident, :name, :email, :hash, :role)'
        );
        $st->execute([
            'dept'  => $deptId,
            'ident' => $d['identifier_no'],
            'name'  => $d['full_name'],
            'email' => $d['email'],
            'hash'  => $hash,
            'role'  => $role,
        ]);
        return (int) $pdo->lastInsertId();
    }

    public static function updateHash(int $id, string $hash): void
    {
        $st = Database::connection()->prepare(
            'UPDATE users SET password_hash = :h WHERE user_id = :id'
        );
        $st->execute(['h' => $hash, 'id' => $id]);
    }

    /**
     * Records the moment of this visit and returns the previous one, which
     * is what the dashboard compares against to mark what is new (FR-10).
     */
    public static function touchLastSeen(int $id): ?string
    {
        $pdo  = Database::connection();
        $st   = $pdo->prepare('SELECT last_seen_at FROM users WHERE user_id = :id');
        $st->execute(['id' => $id]);
        $prev = $st->fetchColumn();

        $pdo->prepare('UPDATE users SET last_seen_at = NOW() WHERE user_id = :id')
            ->execute(['id' => $id]);

        return $prev !== false ? $prev : null;
    }

    /**
     * The details a person may change about themselves. The matriculation or
     * staff number, the role and the unit are institutional facts and are not
     * editable here: changing them is an administrative act, not a personal one.
     */
    public static function updateProfile(int $id, string $fullName, string $email): void
    {
        $st = Database::connection()->prepare(
            'UPDATE users SET full_name = :n, email = :e WHERE user_id = :id'
        );
        $st->execute(['n' => $fullName, 'e' => $email, 'id' => $id]);
    }

    /** Whether the address already belongs to somebody other than this user. */
    public static function emailTakenByOther(string $email, int $exceptId): bool
    {
        $st = Database::connection()->prepare(
            'SELECT 1 FROM users WHERE email = :e AND user_id <> :id LIMIT 1'
        );
        $st->execute(['e' => $email, 'id' => $exceptId]);
        return $st->fetchColumn() !== false;
    }

    /** Confirms a person is who they say before a sensitive change. */
    public static function passwordMatches(int $id, string $password): bool
    {
        $st = Database::connection()->prepare(
            'SELECT password_hash FROM users WHERE user_id = :id'
        );
        $st->execute(['id' => $id]);
        $hash = $st->fetchColumn();

        // Verified against a dummy hash when the row is missing, so the call
        // takes the same time either way.
        return password_verify($password, $hash !== false ? (string) $hash : self::DUMMY_HASH);
    }

    public static function countByRole(string $role): int
    {
        $st = Database::connection()->prepare(
            'SELECT COUNT(*) FROM users WHERE role_type = :r'
        );
        $st->execute(['r' => $role]);
        return (int) $st->fetchColumn();
    }

    /** How many tickets this student has raised, for the profile summary. */
    public static function ticketSummary(int $id, string $role): array
    {
        $column = $role === 'Agent' ? 'agent_id' : 'student_id';
        $st = Database::connection()->prepare(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(status IN ('Pending','In-Progress')), 0) AS open_now,
                    COALESCE(SUM(status = 'Closed'), 0) AS closed
               FROM tickets WHERE {$column} = :id"
        );
        $st->execute(['id' => $id]);
        return $st->fetch() ?: ['total' => 0, 'open_now' => 0, 'closed' => 0];
    }

    public static function setActive(int $id, bool $active): void
    {
        $st = Database::connection()->prepare(
            'UPDATE users SET is_active = :a WHERE user_id = :id'
        );
        $st->execute(['a' => $active ? 1 : 0, 'id' => $id]);
    }

    /** @return array<int, array<string, mixed>> */
    /**
     * FR-02. Moving an account between roles. The unit moves with it: an
     * officer belongs to one, an administrator and a student to none, and
     * leaving a stale unit behind would make the routing index lie.
     */
    public static function setRole(int $id, string $role, ?int $deptId): void
    {
        $st = Database::connection()->prepare(
            'UPDATE users SET role_type = :r, dept_id = :d WHERE user_id = :id'
        );
        $st->execute(['r' => $role, 'd' => $deptId, 'id' => $id]);
    }

    /**
     * Guards the one state nobody can recover from without a database
     * client: an installation with no administrator able to sign in.
     */
    public static function countActiveAdmins(): int
    {
        return (int) Database::connection()->query(
            "SELECT COUNT(*) FROM users WHERE role_type = 'Admin' AND is_active = 1"
        )->fetchColumn();
    }

    public static function staff(): array
    {
        return Database::connection()->query(
            "SELECT u.*, d.dept_name,
                    COALESCE(SUM(t.status IN ('Pending','In-Progress')), 0) AS open_load
               FROM users u
          LEFT JOIN departments d ON d.dept_id = u.dept_id
          LEFT JOIN tickets t     ON t.agent_id = u.user_id
              WHERE u.role_type IN ('Agent','Admin')
           GROUP BY u.user_id
           ORDER BY u.role_type, d.dept_name, u.full_name"
        )->fetchAll();
    }

    public static function countStudents(): int
    {
        return (int) Database::connection()->query(
            "SELECT COUNT(*) FROM users WHERE role_type = 'Student'"
        )->fetchColumn();
    }
}
