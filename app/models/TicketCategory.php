<?php
declare(strict_types=1);

/**
 * The categories a student may choose, and the unit each one routes to.
 *
 * This used to be a PHP array in config/categories.php. Section 4.2.4 of the
 * report named that as the weakest decision in the implementation, for three
 * reasons: the mapping sat outside the backup, outside the foreign key
 * machinery that protects every other relationship in the system, and could
 * only be changed by somebody with access to the file system. Section 5.4.5
 * recommended fixing it before anything else. These rows are the fix.
 */
final class TicketCategory
{
    /** @return array<int, array<string, mixed>> */
    public static function all(bool $activeOnly = false): array
    {
        $sql = 'SELECT c.*, d.dept_name, d.dept_code, d.is_active AS dept_active
                  FROM ticket_categories c
                  JOIN departments d ON d.dept_id = c.dept_id'
             . ($activeOnly ? ' WHERE c.is_active = 1 AND d.is_active = 1' : '')
             . ' ORDER BY d.dept_name, c.sort_order, c.category_name';

        return Database::connection()->query($sql)->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $st = Database::connection()->prepare(
            'SELECT c.*, d.dept_name, d.dept_code, d.is_active AS dept_active
               FROM ticket_categories c
               JOIN departments d ON d.dept_id = c.dept_id
              WHERE c.category_id = :id'
        );
        $st->execute(['id' => $id]);
        return $st->fetch() ?: null;
    }

    public static function findByName(string $name): ?array
    {
        $st = Database::connection()->prepare(
            'SELECT c.*, d.dept_name, d.dept_code, d.is_active AS dept_active
               FROM ticket_categories c
               JOIN departments d ON d.dept_id = c.dept_id
              WHERE c.category_name = :n'
        );
        $st->execute(['n' => $name]);
        return $st->fetch() ?: null;
    }

    public static function create(string $name, int $deptId, string $priority): int
    {
        $pdo = Database::connection();
        $next = (int) $pdo->query(
            'SELECT COALESCE(MAX(sort_order), 0) + 1 FROM ticket_categories'
        )->fetchColumn();

        $st = $pdo->prepare(
            'INSERT INTO ticket_categories
                    (dept_id, category_name, default_priority, sort_order)
             VALUES (:d, :n, :p, :s)'
        );
        $st->execute(['d' => $deptId, 'n' => $name, 'p' => $priority, 's' => $next]);
        return (int) $pdo->lastInsertId();
    }

    /** Moving a category between units changes where new tickets go, never old ones. */
    public static function update(int $id, string $name, int $deptId, string $priority): void
    {
        $st = Database::connection()->prepare(
            'UPDATE ticket_categories
                SET category_name = :n, dept_id = :d, default_priority = :p
              WHERE category_id = :id'
        );
        $st->execute(['n' => $name, 'd' => $deptId, 'p' => $priority, 'id' => $id]);
    }

    /**
     * FR-11, NFR-07. A category that is no longer offered is deactivated,
     * never deleted, because tickets reference it and historical reporting
     * reads it. The foreign key would refuse the deletion in any case.
     */
    public static function setActive(int $id, bool $active): void
    {
        $st = Database::connection()->prepare(
            'UPDATE ticket_categories SET is_active = :a WHERE category_id = :id'
        );
        $st->execute(['a' => $active ? 1 : 0, 'id' => $id]);
    }

    /** How many tickets have been raised under each category. */
    public static function withUsage(): array
    {
        return Database::connection()->query(
            "SELECT c.*, d.dept_name, d.dept_code, d.is_active AS dept_active,
                    COUNT(t.ticket_id) AS raised,
                    COALESCE(SUM(t.status IN ('Pending','In-Progress')), 0) AS open_now
               FROM ticket_categories c
               JOIN departments d ON d.dept_id = c.dept_id
          LEFT JOIN tickets t     ON t.category_id = c.category_id
           GROUP BY c.category_id
           ORDER BY d.dept_name, c.sort_order, c.category_name"
        )->fetchAll();
    }
}
