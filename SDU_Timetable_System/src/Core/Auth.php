<?php

namespace App\Core;

/**
 * Authentication and role-based access guards.
 */
final class Auth
{
    public const ROLE_ADMIN = 'Admin';
    public const ROLE_LECTURER = 'Lecturer';

    /**
     * Ensure an Admin is logged in; otherwise redirect to the login page.
     * Returns the logged-in user's id.
     */
    public static function requireAdmin(): int
    {
        return self::requireRole(Session::ADMIN, self::ROLE_ADMIN);
    }

    /**
     * Ensure a Lecturer is logged in; otherwise redirect to the login page.
     * Returns the logged-in user's id.
     */
    public static function requireLecturer(): int
    {
        return self::requireRole(Session::LECTURER, self::ROLE_LECTURER);
    }

    /**
     * Store a verified user in the role-specific session.
     */
    public static function login(array $user): void
    {
        $isAdmin = $user['role_name'] === self::ROLE_ADMIN;

        Session::start($isAdmin ? Session::ADMIN : Session::LECTURER);
        session_regenerate_id(true);

        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['full_name'] = $user['full_name'] ?? $user['username'];
        $_SESSION['role'] = $user['role_name'];
    }

    public static function logout(): void
    {
        Session::destroyAll();
    }

    /**
     * Landing page for a role after login.
     */
    public static function homeFor(string $role): string
    {
        return $role === self::ROLE_ADMIN ? 'admin_dashboard.php' : 'teacher_dashboard.php';
    }

    private static function requireRole(string $sessionName, string $role): int
    {
        Session::start($sessionName);

        if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== $role) {
            redirect('login.php');
        }

        return (int)$_SESSION['user_id'];
    }
}
