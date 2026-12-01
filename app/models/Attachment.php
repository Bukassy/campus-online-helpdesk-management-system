<?php
declare(strict_types=1);

final class Attachment
{
    public static function store(PDO $pdo, int $ticketId, int $userId, array $file): int
    {
        $meta = Upload::store($file);

        $st = $pdo->prepare(
            'INSERT INTO attachments (ticket_id, uploaded_by, original_name,
                                      stored_name, mime_type, file_size)
                  VALUES (:t, :u, :orig, :stored, :mime, :size)'
        );
        $st->execute([
            't'      => $ticketId,
            'u'      => $userId,
            // The name the student gave is kept for display only. It is
            // escaped on output and never used as a path.
            'orig'   => mb_substr($file['name'], 0, 255),
            'stored' => $meta['stored'],
            'mime'   => $meta['mime'],
            'size'   => $meta['size'],
        ]);
        return (int) $pdo->lastInsertId();
    }

    public static function forTicket(int $ticketId): array
    {
        $st = Database::connection()->prepare(
            'SELECT * FROM attachments WHERE ticket_id = :t ORDER BY uploaded_at'
        );
        $st->execute(['t' => $ticketId]);
        return $st->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $st = Database::connection()->prepare(
            'SELECT * FROM attachments WHERE attachment_id = :id'
        );
        $st->execute(['id' => $id]);
        return $st->fetch() ?: null;
    }

    public static function path(array $attachment): string
    {
        // basename strips any directory component, so a stored_name that
        // somehow contained a traversal sequence could still not escape.
        return STORAGE_PATH . '/attachments/' . basename((string) $attachment['stored_name']);
    }
}
