<?php

namespace App\Core;

/**
 * Per-form CSRF tokens stored in the current session.
 *
 * Each form uses its own session key so tokens stay independent.
 */
final class Csrf
{
    /**
     * Return the token stored under $key, creating it when missing.
     */
    public static function token(string $key): string
    {
        if (empty($_SESSION[$key])) {
            $_SESSION[$key] = bin2hex(random_bytes(32));
        }

        return $_SESSION[$key];
    }

    /**
     * Timing-safe comparison of a submitted token against the stored one.
     */
    public static function isValid(string $key, $submitted): bool
    {
        return hash_equals(self::token($key), (string)($submitted ?? ''));
    }

    /**
     * Replace the token (e.g. after a sensitive action succeeded).
     */
    public static function rotate(string $key): string
    {
        $_SESSION[$key] = bin2hex(random_bytes(32));

        return $_SESSION[$key];
    }
}
