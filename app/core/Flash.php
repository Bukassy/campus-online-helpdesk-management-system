<?php
declare(strict_types=1);

/** One-shot messages that survive a redirect and are then forgotten. */
final class Flash
{
    public static function set(string $message, string $kind = 'success'): void
    {
        $_SESSION['flash'] = ['message' => $message, 'kind' => $kind];
    }

    public static function take(): ?array
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $flash;
    }
}
