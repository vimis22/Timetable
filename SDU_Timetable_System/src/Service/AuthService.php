<?php

namespace App\Service;

use App\Core\Auth;
use App\Repository\UserRepository;

/**
 * Verifies login credentials.
 */
class AuthService
{
    /** @var UserRepository */
    private $users;

    public function __construct(UserRepository $users)
    {
        $this->users = $users;
    }

    /**
     * @return array|null The user row when the credentials are valid and the
     *                    user is an active Admin or Lecturer.
     */
    public function attempt(string $username, string $password): ?array
    {
        $user = $this->users->findActiveByUsername($username);

        if (
            $user &&
            in_array($user['role_name'], [Auth::ROLE_ADMIN, Auth::ROLE_LECTURER], true) &&
            password_verify($password, $user['password_hash'])
        ) {
            return $user;
        }

        return null;
    }
}
