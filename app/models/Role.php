<?php
declare(strict_types=1);

/**
 * A role and the set of permissions granted to it.
 *
 * The first implementation of FR-02 compared a role name against a literal
 * in every controller. This reads the same decision from the database, which
 * means the policy can be stated in one place, shown on a screen, and changed
 * without touching program code.
 */
final class Role
{
    /** @var array<string, string[]> permission codes, per role, per request */
    private static array $cache = [];

    /** @return array<int, array<string, mixed>> */
    public static function all(): array
    {
        return Database::connection()
            ->query('SELECT * FROM roles ORDER BY sort_order, role_name')
            ->fetchAll();
    }

    public static function find(string $code): ?array
    {
        $st = Database::connection()->prepare(
            'SELECT * FROM roles WHERE role_code = :c'
        );
        $st->execute(['c' => $code]);
        return $st->fetch() ?: null;
    }

    /** The display name, falling back to the code for an unknown role. */
    public static function name(string $code): string
    {
        $row = self::find($code);
        return $row === null ? $code : (string) $row['role_name'];
    }

    /**
     * Where a role lands after signing in. Held with the role rather than in
     * a match expression, so adding a role does not mean editing Auth.
     */
    public static function landing(string $code): string
    {
        $row = self::find($code);
        return $row === null ? '/profile' : (string) $row['landing_url'];
    }

    /**
     * The permission codes granted to a role.
     *
     * Read once per request and held for the rest of it. Not cached in the
     * session: an administrator who withdraws a permission expects it to take
     * effect for whoever is signed in at the time, not at their next sign in.
     *
     * @return string[]
     */
    public static function permissions(string $code): array
    {
        if (!isset(self::$cache[$code])) {
            $st = Database::connection()->prepare(
                'SELECT permission_code FROM role_permissions WHERE role_code = :c'
            );
            $st->execute(['c' => $code]);
            self::$cache[$code] = $st->fetchAll(PDO::FETCH_COLUMN) ?: [];
        }
        return self::$cache[$code];
    }

    /** Forgets the cache above, so a write is visible to the same request. */
    public static function forget(): void
    {
        self::$cache = [];
    }

    /**
     * The whole matrix in one query, for the Roles and permissions screen.
     *
     * @return array<string, array<string, bool>> role code to permission code
     *         to whether that grant is locked
     */
    public static function matrix(): array
    {
        $rows = Database::connection()
            ->query('SELECT role_code, permission_code, is_locked FROM role_permissions')
            ->fetchAll();

        $out = [];
        foreach ($rows as $r) {
            $out[$r['role_code']][$r['permission_code']] = (int) $r['is_locked'] === 1;
        }
        return $out;
    }

    /**
     * Replaces the grants of one role with the set supplied, keeping every
     * locked grant whatever the form said.
     *
     * One transaction, because a half written policy is worse than the old
     * one: the delete and the insert either both happen or neither does.
     *
     * @param string[] $permissionCodes
     * @return string[] the codes actually stored
     */
    public static function setPermissions(string $roleCode, array $permissionCodes): array
    {
        $pdo = Database::connection();

        $st = $pdo->prepare(
            'SELECT permission_code FROM role_permissions
              WHERE role_code = :c AND is_locked = 1'
        );
        $st->execute(['c' => $roleCode]);
        $locked = $st->fetchAll(PDO::FETCH_COLUMN) ?: [];

        // A permission that does not exist cannot be granted, whatever is
        // posted. The form offers only real ones; this is the server's check.
        $known = $pdo->query('SELECT permission_code FROM permissions')
                     ->fetchAll(PDO::FETCH_COLUMN) ?: [];

        $keep = array_values(array_unique(array_merge(
            array_intersect($permissionCodes, $known),
            $locked
        )));

        $pdo->beginTransaction();
        try {
            $del = $pdo->prepare('DELETE FROM role_permissions WHERE role_code = :c');
            $del->execute(['c' => $roleCode]);

            $ins = $pdo->prepare(
                'INSERT INTO role_permissions (role_code, permission_code, is_locked)
                      VALUES (:r, :p, :l)'
            );
            foreach ($keep as $code) {
                $ins->execute([
                    'r' => $roleCode,
                    'p' => $code,
                    'l' => in_array($code, $locked, true) ? 1 : 0,
                ]);
            }
            $pdo->commit();
            self::forget();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        return $keep;
    }

    /** How many accounts hold each role, for the Roles screen. */
    public static function accountCounts(): array
    {
        $rows = Database::connection()->query(
            'SELECT role_type, COUNT(*) AS n,
                    COALESCE(SUM(is_active), 0) AS active
               FROM users GROUP BY role_type'
        )->fetchAll();

        $out = [];
        foreach ($rows as $r) {
            $out[$r['role_type']] = ['n' => (int) $r['n'], 'active' => (int) $r['active']];
        }
        return $out;
    }
}
