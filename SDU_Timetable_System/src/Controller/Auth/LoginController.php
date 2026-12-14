<?php

namespace App\Controller\Auth;

use App\Controller\Controller;
use App\Core\Auth;
use App\Repository\UserRepository;
use App\Service\AuthService;

/**
 * login.php – sign-in form for Admins and Lecturers.
 */
final class LoginController extends Controller
{
    public function handle(): void
    {
        // No session is started here: the session name depends on the role,
        // which is only known after the credentials have been verified.
        $error = '';

        if ($this->isPost()) {
            $username = trim($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';

            $user = (new AuthService(new UserRepository($this->db())))->attempt($username, $password);

            if ($user !== null) {
                Auth::login($user);
                redirect(Auth::homeFor($user['role_name']));
            }

            $error = 'Invalid username or password.';
        }

        $this->render('auth/login', ['error' => $error]);
    }
}
