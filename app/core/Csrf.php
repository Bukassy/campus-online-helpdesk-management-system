<?php
declare(strict_types=1);

/**
 * Cross site request forgery protection. Every form that changes something
 * carries a token tied to the session, so a form posted from another site
 * cannot act on this one in the user's name.
 */
final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="csrf_token" value="'
            . e(self::token()) . '">';
    }

    public static function verify(?string $given): void
    {
        // hash_equals rather than === so the comparison takes the same time
        // whatever the value, which gives nothing away to a guesser.
        if ($given === null || !hash_equals(self::token(), $given)) {
            http_response_code(419);
            exit('Your session expired. Go back, reload the page and try again.');
        }
    }
}
