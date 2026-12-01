<?php
declare(strict_types=1);

final class FaqController extends Controller
{
    /**
     * FR-03, Objective (i). The search runs against the FULLTEXT index
     * declared in Section 3.3.9 over title, body and keywords together.
     *
     * MATCH is used rather than LIKE for two reasons. LIKE with a leading
     * wildcard cannot use an index and would read every row in the table,
     * which NFR-01 does not allow. And MATCH returns a relevance score, so
     * the likeliest answer is put at the top instead of the oldest one.
     *
     * Natural language mode does not stem words, so a student who types
     * "fee" is told there is nothing while an article about "fees" sits
     * unread. When the first pass finds nothing the terms are retried in
     * boolean mode with a trailing wildcard, which still uses the index.
     */
    public static function search(string $terms, int $limit = 8): array
    {
        $terms = trim($terms);
        if ($terms === '') {
            return [];
        }

        $hits = self::run('NATURAL LANGUAGE MODE', $terms, $limit);
        if ($hits !== []) {
            return $hits;
        }

        $prefix = self::asPrefixQuery($terms);
        return $prefix === '' ? [] : self::run('BOOLEAN MODE', $prefix, $limit);
    }

    private static function run(string $mode, string $terms, int $limit): array
    {
        // $mode is one of two literals chosen above, never user input.
        $sql = "SELECT a.article_id, a.title, d.dept_name,
                       LEFT(a.body, 180) AS preview,
                       MATCH(a.title, a.body, a.keywords)
                           AGAINST(:score IN {$mode}) AS relevance
                  FROM faq_articles a
                  JOIN departments d ON d.dept_id = a.dept_id
                 WHERE a.is_published = 1
                   AND MATCH(a.title, a.body, a.keywords)
                           AGAINST(:filter IN {$mode})
              ORDER BY relevance DESC
                 LIMIT :lim";

        $st = Database::connection()->prepare($sql);
        $st->bindValue(':score', $terms);
        $st->bindValue(':filter', $terms);
        // Bound as an integer, which the server accepts only because
        // statement emulation is switched off in Database.
        $st->bindValue(':lim', $limit, PDO::PARAM_INT);
        $st->execute();

        return $st->fetchAll();
    }

    /**
     * Boolean mode treats + - * " ~ < > and ( ) as operators, so a student
     * who types a stray hyphen would otherwise get a syntax error instead of
     * an answer. The terms are stripped to words, and each word long enough
     * to be indexed is given a trailing wildcard.
     */
    private static function asPrefixQuery(string $terms): string
    {
        $words = preg_split('/[^\p{L}\p{N}]+/u', $terms, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        $out = [];
        foreach ($words as $w) {
            if (mb_strlen($w) >= 3) {       // innodb_ft_min_token_size
                $out[] = $w . '*';
            }
        }
        return implode(' ', $out);
    }

    // ------------------------------------------------------------- screens
    public function index(): void
    {
        Auth::requirePermission('faq.read');
        $q = trim($_GET['q'] ?? '');

        $this->render('faq/index', [
            'q'        => $q,
            'results'  => $q !== '' ? self::search($q, 20) : [],
            'articles' => $q === '' ? FaqArticle::published() : [],
        ], 'Knowledge base');
    }

    public function show(string $id): void
    {
        Auth::requirePermission('faq.read');
        $article = FaqArticle::find((int) $id);

        if ($article === null || (int) $article['is_published'] !== 1) {
            $this->notFound();
        }

        // A high view count beside persistent ticket volume means an article
        // that is found but does not answer the question (Table 3.12).
        FaqArticle::recordView((int) $id);

        $this->render('faq/show', ['article' => $article], (string) $article['title']);
    }

    /**
     * Queried by the ticket form as the student types the subject, so a
     * matching article is offered before the ticket is submitted. This is
     * the deflection FR-03 exists for.
     */
    public function apiSearch(): void
    {
        Auth::requirePermission('faq.read');
        $q = trim($_GET['q'] ?? '');

        $this->json(['results' => $q === '' ? [] : self::search($q, 4)]);
    }
}
