<?php
declare(strict_types=1);

/**
 * Raised when the database is reachable and the query is valid, but what came
 * back shows the database was not built from the current schema: a policy
 * table with no rows in it, for instance.
 *
 * It exists so that the handler in bootstrap.php can answer with the same
 * plain page it gives a missing table, rather than with a stack trace. Both
 * have the same cause and the same remedy, which is to import sql/schema.sql
 * again.
 */
final class SchemaException extends RuntimeException
{
}
