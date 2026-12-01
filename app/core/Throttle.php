<?php
declare(strict_types=1);

/**
 * NFR-05. Repeated failed sign-in attempts against one address are refused
 * for a cooling period, so a password cannot be found by trying every
 * candidate in turn.
 *
 * The counter is held in a file keyed by a hash of the address rather than
 * in the session, because a session is per browser and an attacker simply
 * discards it between attempts.
 */
final class Throttle
{
    private static function path(string $email): string
    {
        return STORAGE_PATH . '/logs/throttle-' . hash('sha256', strtolower($email)) . '.json';
    }

    private static function read(string $email): array
    {
        $file = self::path($email);
        if (!is_file($file)) {
            return ['count' => 0, 'first' => time()];
        }
        $data = json_decode((string) file_get_contents($file), true);
        return is_array($data) ? $data : ['count' => 0, 'first' => time()];
    }

    public static function isLocked(string $email): bool
    {
        if ($email === '') {
            return false;
        }
        $state  = self::read($email);
        $window = (int) Config::get('login_lock_seconds', 900);

        if (time() - (int) $state['first'] > $window) {
            self::clear($email);                    // the window has passed
            return false;
        }
        return (int) $state['count'] >= (int) Config::get('login_max_attempts', 5);
    }

    public static function recordFailure(string $email): void
    {
        if ($email === '') {
            return;
        }
        $state = self::read($email);
        if (time() - (int) $state['first'] > (int) Config::get('login_lock_seconds', 900)) {
            $state = ['count' => 0, 'first' => time()];
        }
        $state['count'] = (int) $state['count'] + 1;

        // If this write fails the lock never engages and the control fails
        // open, which is the worst way for a security measure to break:
        // silently, and in the direction of permitting things. It is said so
        // here rather than discovered during an attack.
        if (@file_put_contents(self::path($email), json_encode($state), LOCK_EX) === false) {
            error_log('Throttle could not record a failed attempt. '
                . STORAGE_PATH . '/logs is not writable, so the attempt limit '
                . 'of NFR-05 is not being enforced.');
        }
    }

    public static function clear(string $email): void
    {
        $file = self::path($email);
        if (is_file($file)) {
            @unlink($file);
        }
    }
}
