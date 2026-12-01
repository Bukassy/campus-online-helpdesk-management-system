<?php
declare(strict_types=1);

final class Database
{
    private static ?PDO $pdo = null;

    public static function connection(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;              // one connection per request
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            Config::get('db_host'), Config::get('db_port'), Config::get('db_name')
        );

        try {
            self::$pdo = new PDO($dsn, Config::get('db_user'), Config::get('db_pass'), [
                // Faults are raised, never returned silently as false.
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                // Statements are prepared by the server, so values are never
                // interpolated into SQL text by the driver (NFR-03).
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::ATTR_STRINGIFY_FETCHES  => false,
            ]);
        } catch (PDOException $e) {
            // The real cause goes to the log; the user gets a sentence that
            // discloses nothing about the server (NFR-04).
            error_log('DB connection failed: ' . $e->getMessage());
            throw new RuntimeException(
                'The service is temporarily unavailable. Please try again.'
            );
        }

        return self::$pdo;
    }
}
