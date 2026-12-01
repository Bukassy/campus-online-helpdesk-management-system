<?php
declare(strict_types=1);

final class Department
{
    /** @return array<int, array<string, mixed>> */
    public static function all(bool $activeOnly = false): array
    {
        $sql = 'SELECT * FROM departments'
             . ($activeOnly ? ' WHERE is_active = 1' : '')
             . ' ORDER BY dept_name';
        return Database::connection()->query($sql)->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $st = Database::connection()->prepare(
            'SELECT * FROM departments WHERE dept_id = :id'
        );
        $st->execute(['id' => $id]);
        return $st->fetch() ?: null;
    }

    public static function findByCode(string $code): ?array
    {
        $st = Database::connection()->prepare(
            'SELECT * FROM departments WHERE dept_code = :code'
        );
        $st->execute(['code' => $code]);
        return $st->fetch() ?: null;
    }

    public static function create(string $name, string $code): int
    {
        $pdo = Database::connection();
        $st  = $pdo->prepare(
            'INSERT INTO departments (dept_name, dept_code) VALUES (:n, :c)'
        );
        $st->execute(['n' => $name, 'c' => strtoupper($code)]);
        return (int) $pdo->lastInsertId();
    }

    /**
     * FR-11, NFR-07. A unit that closes is deactivated, never deleted, so
     * every historical ticket that references it keeps a valid reference.
     */
    public static function setActive(int $id, bool $active): void
    {
        $st = Database::connection()->prepare(
            'UPDATE departments SET is_active = :a WHERE dept_id = :id'
        );
        $st->execute(['a' => $active ? 1 : 0, 'id' => $id]);
    }

    /** Open ticket counts per unit, for the administrator overview. */
    public static function withLoad(): array
    {
        return Database::connection()->query(
            "SELECT d.*,
                    COALESCE(SUM(t.status IN ('Pending','In-Progress')), 0) AS open_load,
                    COUNT(t.ticket_id) AS total,
                    (SELECT COUNT(*) FROM users u
                      WHERE u.dept_id = d.dept_id
                        AND u.role_type = 'Agent' AND u.is_active = 1) AS agents
               FROM departments d
          LEFT JOIN tickets t ON t.dept_id = d.dept_id
           GROUP BY d.dept_id
           ORDER BY d.dept_name"
        )->fetchAll();
    }
}
