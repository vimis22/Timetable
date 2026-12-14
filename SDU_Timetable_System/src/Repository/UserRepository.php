<?php

namespace App\Repository;

/**
 * Queries on users and their roles.
 */
class UserRepository extends Repository
{
    /**
     * Active user (with role name) for the login form.
     */
    public function findActiveByUsername(string $username): ?array
    {
        return $this->fetchOne(
            "SELECT users.*, roles.role_name
             FROM users
             JOIN roles ON users.role_id = roles.role_id
             WHERE users.username = :username
             AND users.is_active = TRUE",
            ['username' => $username]
        );
    }

    /**
     * Profile details for display. Never includes password_hash.
     */
    public function findProfile(int $userId): ?array
    {
        return $this->fetchOne(
            "SELECT
                u.user_id,
                u.full_name,
                u.username,
                u.email,
                u.department,
                u.is_active,
                u.created_at,
                r.role_name
             FROM users u
             LEFT JOIN roles r ON r.role_id = u.role_id
             WHERE u.user_id = :user_id",
            ['user_id' => $userId]
        );
    }

    /**
     * @return string|null Password hash of an active user.
     */
    public function findActivePasswordHash(int $userId): ?string
    {
        $row = $this->fetchOne(
            "SELECT password_hash
             FROM users
             WHERE user_id = :user_id AND is_active = TRUE",
            ['user_id' => $userId]
        );

        return $row === null ? null : $row['password_hash'];
    }

    /**
     * @return int Number of updated rows.
     */
    public function updateActivePasswordHash(int $userId, string $hash): int
    {
        return $this->execute(
            "UPDATE users
             SET password_hash = :password_hash
             WHERE user_id = :user_id AND is_active = TRUE",
            ['password_hash' => $hash, 'user_id' => $userId]
        );
    }
}
