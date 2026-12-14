<?php

namespace App\Core;

/**
 * Wraps PHP sessions.
 *
 * Admins and lecturers use separate session cookies so both can be logged in
 * in the same browser at the same time.
 */
final class Session
{
    public const ADMIN = 'SDU_ADMIN_SESSION';
    public const LECTURER = 'SDU_LECTURER_SESSION';

    /**
     * Start (or resume) the session with the given cookie name.
     */
    public static function start(string $name): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        session_name($name);
        session_start();
    }

    /**
     * Destroy both the admin and the lecturer session (used by logout).
     */
    public static function destroyAll(): void
    {
        foreach ([self::ADMIN, self::LECTURER] as $name) {
            session_name($name);
            session_start();

            $_SESSION = [];

            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(
                    session_name(),
                    '',
                    time() - 42000,
                    $params['path'],
                    $params['domain'],
                    $params['secure'],
                    $params['httponly']
                );
            }

            session_destroy();
        }
    }

    /**
     * Store a one-time message for the next request (Post/Redirect/Get).
     * Stored as $_SESSION[$key] and $_SESSION[$key . '_type'].
     */
    public static function flash(string $key, string $message, string $type = 'success'): void
    {
        $_SESSION[$key] = $message;
        $_SESSION[$key . '_type'] = $type;
    }

    /**
     * Read and remove a flash message.
     *
     * @return array{message: string, type: string}|null
     */
    public static function pullFlash(string $key): ?array
    {
        $flash = isset($_SESSION[$key])
            ? ['message' => (string)$_SESSION[$key], 'type' => (string)($_SESSION[$key . '_type'] ?? 'success')]
            : null;

        unset($_SESSION[$key], $_SESSION[$key . '_type']);

        return $flash;
    }
}
