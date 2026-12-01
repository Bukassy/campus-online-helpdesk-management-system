<?php
declare(strict_types=1);

/**
 * FR-10, the in-application half.
 *
 * Electronic mail satisfies the requirement as written, but it leaves the
 * campus: it may be read hours later, filtered, or not read at all. The
 * questionnaire in Appendix A found that most respondents expect to reach
 * the system from a telephone and look at it directly, so the same events
 * are also recorded here and shown beside the bell in the top bar.
 *
 * The two channels are independent. A mail server that is down does not stop
 * the notification appearing, and the record here is also the evidence that
 * the event happened at all.
 */
final class Notification
{
    public static function add(
        int $userId,
        string $kind,
        string $title,
        string $body,
        string $link = '',
        ?int $ticketId = null
    ): void {
        $st = Database::connection()->prepare(
            'INSERT INTO notifications
                    (user_id, ticket_id, kind, title, body, link)
             VALUES (:u, :t, :k, :ti, :b, :l)'
        );
        $st->execute([
            'u'  => $userId,
            't'  => $ticketId,
            'k'  => $kind,
            'ti' => mb_substr($title, 0, 150),
            'b'  => mb_substr($body, 0, 400),
            'l'  => mb_substr($link, 0, 120),
        ]);
    }

    /**
     * The number beside the bell. Served by ix_inbox, and this is the one
     * query that runs on every request, so it counts and nothing more.
     */
    public static function unreadCount(int $userId): int
    {
        $st = Database::connection()->prepare(
            'SELECT COUNT(*) FROM notifications
              WHERE user_id = :u AND is_read = 0'
        );
        $st->execute(['u' => $userId]);
        return (int) $st->fetchColumn();
    }

    /** @return array<int, array<string, mixed>> */
    public static function recent(int $userId, int $limit = 8): array
    {
        $st = Database::connection()->prepare(
            'SELECT * FROM notifications
              WHERE user_id = :u
           ORDER BY created_at DESC, notification_id DESC
              LIMIT :lim'
        );
        $st->bindValue(':u', $userId, PDO::PARAM_INT);
        $st->bindValue(':lim', max(1, min(50, $limit)), PDO::PARAM_INT);
        $st->execute();
        return $st->fetchAll();
    }

    /**
     * A page of them, newest first, optionally only the unread.
     *
     * @return array{rows: array, total: int, pages: int, page: int}
     */
    public static function page(int $userId, int $page, int $perPage = 20, bool $unreadOnly = false): array
    {
        $pdo = Database::connection();

        // One of two fixed clauses, chosen here. Nothing from the request
        // reaches the statement except as a bound parameter.
        $where = $unreadOnly
            ? 'user_id = :u AND is_read = 0'
            : 'user_id = :u';

        $count = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE ' . $where);
        $count->execute(['u' => $userId]);
        $total = (int) $count->fetchColumn();

        $perPage = max(1, min(100, $perPage));
        $pages   = max(1, (int) ceil($total / $perPage));
        $page    = max(1, min($page, $pages));

        $st = $pdo->prepare(
            'SELECT * FROM notifications WHERE ' . $where
            . ' ORDER BY created_at DESC, notification_id DESC
                 LIMIT :lim OFFSET :off'
        );
        $st->bindValue(':u', $userId, PDO::PARAM_INT);
        $st->bindValue(':lim', $perPage, PDO::PARAM_INT);
        $st->bindValue(':off', ($page - 1) * $perPage, PDO::PARAM_INT);
        $st->execute();

        return ['rows' => $st->fetchAll(), 'total' => $total,
                'pages' => $pages, 'page' => $page];
    }

    /**
     * Marks one as read. The user identifier is part of the condition rather
     * than checked beforehand, so somebody cannot mark another person's
     * notification by putting its number in the address bar.
     */
    public static function markRead(int $id, int $userId): void
    {
        $st = Database::connection()->prepare(
            'UPDATE notifications SET is_read = 1
              WHERE notification_id = :id AND user_id = :u'
        );
        $st->execute(['id' => $id, 'u' => $userId]);
    }

    public static function markAllRead(int $userId): int
    {
        $st = Database::connection()->prepare(
            'UPDATE notifications SET is_read = 1
              WHERE user_id = :u AND is_read = 0'
        );
        $st->execute(['u' => $userId]);
        return $st->rowCount();
    }

    public static function find(int $id, int $userId): ?array
    {
        $st = Database::connection()->prepare(
            'SELECT * FROM notifications
              WHERE notification_id = :id AND user_id = :u'
        );
        $st->execute(['id' => $id, 'u' => $userId]);
        return $st->fetch() ?: null;
    }
}
