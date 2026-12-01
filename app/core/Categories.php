<?php
declare(strict_types=1);

/**
 * The category to department derivation.
 *
 * Section 3.3.9 established that a ticket's department follows from its
 * category rather than being an independent fact stored against the ticket.
 * This class is that derivation and remains the only place in the system
 * that knows a category name, so nothing in the program code refers to a
 * category directly.
 *
 * What changed is where the mapping is read from. It was a PHP array in
 * config/categories.php; it is now the ticket_categories table, which is
 * what Section 5.4.5 recommended. The interface of this class did not have
 * to change for that, which is the point of having had it.
 */
final class Categories
{
    /** @var array<int, array<string, mixed>>|null rows, held for one request */
    private static ?array $rows = null;

    /** @return array<int, array<string, mixed>> */
    private static function rows(): array
    {
        if (self::$rows === null) {
            self::$rows = TicketCategory::all();
        }
        return self::$rows;
    }

    /** Forgets the rows above, after the catalogue has been written to. */
    public static function forget(): void
    {
        self::$rows = null;
    }

    /** @return string[] every category offered, in display order */
    public static function all(): array
    {
        return array_map(
            static fn (array $r): string => (string) $r['category_name'],
            array_filter(self::rows(),
                static fn (array $r): bool => (int) $r['is_active'] === 1)
        );
    }

    /**
     * Categories under their unit's name, which is how the form groups them.
     *
     * A category whose unit has been deactivated is not offered: letting a
     * student choose something the submission would then refuse is worse
     * than not offering it. The same goes for a category deactivated on its
     * own. FR-11.
     *
     * @return array<string, string[]>
     */
    public static function grouped(): array
    {
        $out = [];
        foreach (self::rows() as $r) {
            if ((int) $r['is_active'] !== 1 || (int) $r['dept_active'] !== 1) {
                continue;
            }
            $out[(string) $r['dept_name']][] = (string) $r['category_name'];
        }
        return $out;
    }

    /** Whether a category exists and is currently offered. */
    public static function isKnown(string $category): bool
    {
        foreach (self::rows() as $r) {
            if ($r['category_name'] === $category && (int) $r['is_active'] === 1) {
                return true;
            }
        }
        return false;
    }

    /** The row for a category, whether or not it is still offered. */
    public static function row(string $category): ?array
    {
        foreach (self::rows() as $r) {
            if ($r['category_name'] === $category) {
                return $r;
            }
        }
        return null;
    }

    /** The priority the form offers before the student changes it. */
    public static function defaultPriority(string $category): string
    {
        $row = self::row($category);
        return $row === null ? 'Medium' : (string) $row['default_priority'];
    }

    public static function idFor(string $category): ?int
    {
        $row = self::row($category);
        return $row === null ? null : (int) $row['category_id'];
    }

    /**
     * The dept_id responsible for a category, or null when there is none to
     * route to. A unit that has been deactivated no longer takes new
     * tickets and keeps its historical ones readable. FR-11.
     */
    public static function departmentFor(string $category): ?int
    {
        $row = self::row($category);

        if ($row === null
            || (int) $row['is_active'] !== 1
            || (int) $row['dept_active'] !== 1) {
            return null;
        }
        return (int) $row['dept_id'];
    }

    /** Every category under each unit, for the administrator's screens. */
    public static function byDepartment(): array
    {
        $out = [];
        foreach (self::rows() as $r) {
            $out[(string) $r['dept_code']][] = (string) $r['category_name'];
        }
        return $out;
    }
}
