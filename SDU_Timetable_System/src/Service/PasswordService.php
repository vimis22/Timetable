<?php

namespace App\Service;

use App\Repository\UserRepository;

/**
 * Lets a logged-in user change their own password.
 */
class PasswordService
{
    public const MIN_LENGTH = 8;

    /** @var UserRepository */
    private $users;

    public function __construct(UserRepository $users)
    {
        $this->users = $users;
    }

    /**
     * Validate and apply a password change.
     *
     * @return string|null Error message, or null on success.
     */
    public function change(int $userId, string $current, string $new, string $confirm): ?string
    {
        if ($current === '' || $new === '' || $confirm === '') {
            return 'Please complete all password fields.';
        }
        if ($new !== $confirm) {
            return 'The new password and confirmation do not match.';
        }
        if (strlen($new) < self::MIN_LENGTH) {
            return 'Your new password must be at least 8 characters long.';
        }
        if ($new === $current) {
            return 'Your new password must be different from your current password.';
        }

        $hash = $this->users->findActivePasswordHash($userId);
        if ($hash === null || !password_verify($current, $hash)) {
            return 'Your current password is incorrect.';
        }

        if ($this->users->updateActivePasswordHash($userId, password_hash($new, PASSWORD_DEFAULT)) !== 1) {
            return 'Your password could not be updated. Please try again.';
        }

        return null;
    }
}
