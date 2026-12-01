<?php
declare(strict_types=1);

final class TicketComment
{
    /**
     * FR-09. An agent may mark a comment internal, in which case it is
     * recorded but withheld from the student view. The filtering happens in
     * the query, not in the template, so a view that forgot to check cannot
     * leak it.
     */
    public static function forTicket(int $ticketId, bool $includeInternal): array
    {
        $sql = 'SELECT c.*, u.full_name, u.role_type
                  FROM ticket_comments c
                  JOIN users u ON u.user_id = c.sender_id
                 WHERE c.ticket_id = :t'
             . ($includeInternal ? '' : ' AND c.is_internal = 0')
             . ' ORDER BY c.created_at ASC, c.comment_id ASC';

        $st = Database::connection()->prepare($sql);
        $st->execute(['t' => $ticketId]);
        return $st->fetchAll();
    }

    public static function add(int $ticketId, int $senderId, string $text, bool $internal = false): int
    {
        $pdo = Database::connection();
        $st  = $pdo->prepare(
            'INSERT INTO ticket_comments (ticket_id, sender_id, comment_text, is_internal)
                  VALUES (:t, :s, :c, :i)'
        );
        $st->execute([
            't' => $ticketId, 's' => $senderId, 'c' => $text, 'i' => $internal ? 1 : 0,
        ]);
        Ticket::touch($ticketId);
        return (int) $pdo->lastInsertId();
    }

    /**
     * A change of state, written as a comment attributed to whoever made it.
     * This is the audit trail of Section 3.2.2 and the dashboard notice of
     * FR-10, obtained without a relation existing only to hold notices.
     */
    public static function system(PDO $pdo, int $ticketId, int $actorId, string $text): void
    {
        $pdo->prepare(
            'INSERT INTO ticket_comments (ticket_id, sender_id, comment_text, is_internal)
                  VALUES (:t, :s, :c, 0)'
        )->execute(['t' => $ticketId, 's' => $actorId, 'c' => $text]);
    }

    /** How much has happened on this person's tickets since they last looked. */
    public static function newSince(int $userId, string $role, ?string $since): int
    {
        if ($since === null) {
            return 0;
        }
        $column = $role === 'Student' ? 't.student_id' : 't.agent_id';

        $st = Database::connection()->prepare(
            "SELECT COUNT(*)
               FROM ticket_comments c
               JOIN tickets t ON t.ticket_id = c.ticket_id
              WHERE {$column} = :id
                AND c.sender_id <> :id2
                AND c.created_at > :since
                AND c.is_internal = 0"
        );
        $st->execute(['id' => $userId, 'id2' => $userId, 'since' => $since]);
        return (int) $st->fetchColumn();
    }
}
