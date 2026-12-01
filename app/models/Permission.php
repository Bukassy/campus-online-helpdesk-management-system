<?php
declare(strict_types=1);

/**
 * The catalogue of things the system can be asked to do.
 *
 * Rows here are written by the schema, not by the interface. A permission
 * exists because a controller action checks for it, so creating one from a
 * screen would create something no code consults; the screen grants and
 * withdraws them instead.
 */
final class Permission
{
    /** @return array<int, array<string, mixed>> */
    public static function all(): array
    {
        return Database::connection()->query(
            'SELECT * FROM permissions ORDER BY grouping, sort_order, permission_name'
        )->fetchAll();
    }

    /**
     * The same rows arranged under their headings, which is how the Roles and
     * permissions screen reads them.
     *
     * @return array<string, array<int, array<string, mixed>>>
     */
    public static function grouped(): array
    {
        $out = [];
        foreach (self::all() as $row) {
            $out[(string) $row['grouping']][] = $row;
        }
        return $out;
    }

    public static function exists(string $code): bool
    {
        $st = Database::connection()->prepare(
            'SELECT 1 FROM permissions WHERE permission_code = :c'
        );
        $st->execute(['c' => $code]);
        return $st->fetchColumn() !== false;
    }

    /** Which roles hold a given permission, for the audit column. */
    public static function heldBy(string $code): array
    {
        $st = Database::connection()->prepare(
            'SELECT r.role_name FROM role_permissions rp
               JOIN roles r ON r.role_code = rp.role_code
              WHERE rp.permission_code = :c
              ORDER BY r.sort_order'
        );
        $st->execute(['c' => $code]);
        return $st->fetchAll(PDO::FETCH_COLUMN) ?: [];
    }
}
