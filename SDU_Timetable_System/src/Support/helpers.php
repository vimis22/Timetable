<?php
/**
 * Small global helpers used by controllers and view templates.
 */

if (!function_exists('e')) {
    /**
     * Escape a value for safe output inside HTML text or attributes.
     */
    function e($value): string
    {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('redirect')) {
    /**
     * Send a redirect response and stop the script.
     */
    function redirect(string $location): void
    {
        header('Location: ' . $location);
        exit;
    }
}
