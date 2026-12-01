<?php
declare(strict_types=1);

/**
 * The history behind tickets.agent_id.
 *
 * The officer currently holding a ticket is a column on the ticket, because
 * that is the question the queue asks on every page and a join to answer it
 * would be wasteful. This is the record of how it came to be that officer:
 * the routing engine writes a row when it chooses one, a handover writes
 * another, an administrator reassigning writes a third.
 *
 * Nothing here is ever updated or deleted. A ticket's assignment history is
 * the evidence a student is owed when they ask why their complaint sat with
 * three different people.
 */
final class Assignment
{
    public const ROUTING      = 'Routing';
    public const HANDOVER     = 'Handover';
    public const REASSIGNMENT = 'Reassignment';
    public const UNASSIGNED   = 'Unassigned';

    public static function record(
        int $ticketId,
        ?int $agentId,
        ?int $assignedBy,
        string $reason,
        string $note = ''
    ): void {
        $st = Database::connection()->prepare(
            'INSERT INTO ticket_assignments
                    (ticket_id, agent_id, assigned_by, reason, note)
             VALUES (:t, :a, :b, :r, :n)'
        );
        $st->execute([
            't' => $ticketId,
            'a' => $agentId,
            'b' => $assignedBy,
            'r' => $reason,
            'n' => $note === '' ? null : mb_substr($note, 0, 255),
        ]);
    }

    /** @return array<int, array<string, mixed>> oldest first, as a history reads */
    public static function forTicket(int $ticketId): array
    {
        $st = Database::connection()->prepare(
            'SELECT a.*, u.full_name AS agent_name, b.full_name AS by_name
               FROM ticket_assignments a
          LEFT JOIN users u ON u.user_id = a.agent_id
          LEFT JOIN users b ON b.user_id = a.assigned_by
              WHERE a.ticket_id = :t
           ORDER BY a.created_at, a.assignment_id'
        );
        $st->execute(['t' => $ticketId]);
        return $st->fetchAll();
    }

    /** One line describing an entry, for the ticket page. */
    public static function describe(array $row): string
    {
        $to = $row['agent_name'] === null
            ? 'left waiting for an officer'
            : 'given to ' . $row['agent_name'];

        $by = $row['by_name'] === null
            ? 'by the routing rule'
            : 'by ' . $row['by_name'];

        return match ($row['reason']) {
            self::ROUTING      => ucfirst($to) . ' on submission, chosen by workload',
            self::HANDOVER     => ucfirst($to) . ' as a handover ' . $by,
            self::REASSIGNMENT => ucfirst($to) . ' ' . $by,
            default            => 'Left waiting for an officer',
        };
    }
}
