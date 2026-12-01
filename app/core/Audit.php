<?php
declare(strict_types=1);

/**
 * The record of administrative acts.
 *
 * These were written to the PHP error log, which is the wrong place for
 * them: a log file is not something a non technical administrator can be
 * asked to read, it is rotated away, and the questions asked afterwards are
 * about rows rather than lines. Who deactivated this account. When did this
 * category move units. Who changed what a support officer may do.
 *
 * What is recorded is deliberately narrow: acts that change the
 * configuration of the system or what somebody else is able to do. Ordinary
 * work on tickets is already its own history, in ticket_comments and
 * ticket_assignments, and duplicating it here would bury the few entries
 * that matter.
 */
final class Audit
{
    public static function record(
        string $action,
        string $entity,
        string $entityRef = '',
        string $detail = ''
    ): void {
        $actor = Auth::user();

        try {
            $st = Database::connection()->prepare(
                'INSERT INTO audit_logs
                        (actor_id, actor_name, actor_role, action, entity,
                         entity_ref, detail, ip_address)
                 VALUES (:id, :name, :role, :action, :entity, :ref, :detail, :ip)'
            );
            $st->execute([
                'id'     => $actor['id']   ?? null,
                // The name is copied in beside the reference so an entry
                // still reads sensibly after the account behind it is gone.
                'name'   => $actor['name'] ?? 'System',
                'role'   => $actor['role'] ?? '',
                'action' => mb_substr($action, 0, 60),
                'entity' => mb_substr($entity, 0, 40),
                'ref'    => mb_substr($entityRef, 0, 60),
                'detail' => mb_substr($detail, 0, 500),
                'ip'     => mb_substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
            ]);
        } catch (PDOException $e) {
            // An audit entry that cannot be written must not take the act
            // itself down with it. It is still reported where errors go.
            error_log('Audit entry failed (' . $action . '): ' . $e->getMessage());
        }
    }

    /**
     * A page of entries, newest first, filtered by what the screen offers.
     *
     * @return array{rows: array, total: int, pages: int, page: int}
     */
    public static function page(int $page, array $filters = [], int $perPage = 25): array
    {
        $pdo    = Database::connection();
        $where  = [];
        $params = [];

        if (($filters['actor'] ?? '') !== '') {
            $where[]          = 'actor_id = :actor';
            $params['actor']  = (int) $filters['actor'];
        }
        if (($filters['entity'] ?? '') !== '') {
            $where[]          = 'entity = :entity';
            $params['entity'] = (string) $filters['entity'];
        }
        if (($filters['from'] ?? '') !== '') {
            $where[]         = 'created_at >= :from';
            $params['from']  = (string) $filters['from'];
        }
        if (($filters['to'] ?? '') !== '') {
            $where[]       = 'created_at < :to';
            $params['to']  = (string) $filters['to'];
        }

        // Every element of $where above is a literal written in this method;
        // the values the filters carry are bound below. With no filter the
        // clause is a constant rather than an empty string, so the statement
        // has one shape and reads the same either way.
        $where = $where === [] ? '1 = 1' : implode(' AND ', $where);

        $count = $pdo->prepare('SELECT COUNT(*) FROM audit_logs WHERE ' . $where);
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $perPage = max(1, min(100, $perPage));
        $pages   = max(1, (int) ceil($total / $perPage));
        $page    = max(1, min($page, $pages));

        $st = $pdo->prepare(
            'SELECT * FROM audit_logs WHERE ' . $where
            . ' ORDER BY created_at DESC, log_id DESC LIMIT :lim OFFSET :off'
        );
        foreach ($params as $k => $v) {
            $st->bindValue(':' . $k, $v);
        }
        $st->bindValue(':lim', $perPage, PDO::PARAM_INT);
        $st->bindValue(':off', ($page - 1) * $perPage, PDO::PARAM_INT);
        $st->execute();

        return ['rows' => $st->fetchAll(), 'total' => $total,
                'pages' => $pages, 'page' => $page];
    }

    /** The kinds of thing that have been acted on, for the filter list. */
    public static function entities(): array
    {
        return Database::connection()
            ->query('SELECT DISTINCT entity FROM audit_logs ORDER BY entity')
            ->fetchAll(PDO::FETCH_COLUMN) ?: [];
    }

    /** A readable sentence for one entry, built from its parts. */
    public static function describe(array $row): string
    {
        $what = match ($row['action']) {
            'user.created'       => 'created the account',
            'user.activated'     => 'reactivated the account',
            'user.deactivated'   => 'deactivated the account',
            'user.role_changed'  => 'changed the role on the account',
            'dept.created'       => 'created the support unit',
            'dept.activated'     => 'brought the support unit back into service',
            'dept.deactivated'   => 'took the support unit out of service',
            'category.created'   => 'created the category',
            'category.updated'   => 'changed the category',
            'category.activated' => 'brought the category back into use',
            'category.deactivated' => 'withdrew the category',
            'role.permissions'   => 'changed what a role may do',
            'ticket.reassigned'  => 'reassigned the ticket',
            'faq.created'        => 'published the article',
            'faq.updated'        => 'edited the article',
            'faq.retired'        => 'unpublished the article',
            'faq.published'      => 'published the article',
            'system.seeded'      => 'loaded the demonstration data',
            default              => (string) $row['action'],
        };

        return trim($what . ' ' . $row['entity_ref']);
    }
}
