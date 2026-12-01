<?php
declare(strict_types=1);

final class FaqArticle
{
    public static function find(int $id): ?array
    {
        $st = Database::connection()->prepare(
            'SELECT a.*, d.dept_name
               FROM faq_articles a
               JOIN departments d ON d.dept_id = a.dept_id
              WHERE a.article_id = :id'
        );
        $st->execute(['id' => $id]);
        return $st->fetch() ?: null;
    }

    public static function published(): array
    {
        return Database::connection()->query(
            'SELECT a.article_id, a.title, a.view_count, d.dept_name,
                    LEFT(a.body, 180) AS preview
               FROM faq_articles a
               JOIN departments d ON d.dept_id = a.dept_id
              WHERE a.is_published = 1
           ORDER BY a.view_count DESC, a.title'
        )->fetchAll();
    }

    /** Every article, published or not, for the administrator's screen. */
    public static function all(): array
    {
        return Database::connection()->query(
            'SELECT a.*, d.dept_name, d.dept_code
               FROM faq_articles a
               JOIN departments d ON d.dept_id = a.dept_id
           ORDER BY a.is_published DESC, d.dept_name, a.title'
        )->fetchAll();
    }

    public static function create(array $d): int
    {
        $pdo = Database::connection();
        $st  = $pdo->prepare(
            'INSERT INTO faq_articles (dept_id, title, body, keywords, is_published)
                  VALUES (:d, :t, :b, :k, :p)'
        );
        $st->execute([
            'd' => $d['dept_id'],
            't' => $d['title'],
            'b' => $d['body'],
            'k' => $d['keywords'],
            'p' => $d['is_published'] ? 1 : 0,
        ]);
        return (int) $pdo->lastInsertId();
    }

    public static function update(int $id, array $d): void
    {
        $st = Database::connection()->prepare(
            'UPDATE faq_articles
                SET dept_id = :d, title = :t, body = :b, keywords = :k,
                    is_published = :p
              WHERE article_id = :id'
        );
        $st->execute([
            'd'  => $d['dept_id'],
            't'  => $d['title'],
            'b'  => $d['body'],
            'k'  => $d['keywords'],
            'p'  => $d['is_published'] ? 1 : 0,
            'id' => $id,
        ]);
    }

    /**
     * An article is unpublished rather than deleted. Its view count is the
     * evidence for FR-03, the deflection mechanism: deleting the row would
     * throw away the measurement of how many tickets it prevented.
     */
    public static function setPublished(int $id, bool $published): void
    {
        $st = Database::connection()->prepare(
            'UPDATE faq_articles SET is_published = :p WHERE article_id = :id'
        );
        $st->execute(['p' => $published ? 1 : 0, 'id' => $id]);
    }

    /** The answers people open most, for the public page. */
    public static function popular(int $limit = 6): array
    {
        $st = Database::connection()->prepare(
            'SELECT a.article_id, a.title, a.view_count, d.dept_name
               FROM faq_articles a
               JOIN departments d ON d.dept_id = a.dept_id
              WHERE a.is_published = 1
           ORDER BY a.view_count DESC, a.title
              LIMIT :lim'
        );
        $st->bindValue(':lim', max(1, min(20, $limit)), PDO::PARAM_INT);
        $st->execute();
        return $st->fetchAll();
    }

    public static function recordView(int $id): void
    {
        Database::connection()
            ->prepare('UPDATE faq_articles SET view_count = view_count + 1
                        WHERE article_id = :id')
            ->execute(['id' => $id]);
    }
}
