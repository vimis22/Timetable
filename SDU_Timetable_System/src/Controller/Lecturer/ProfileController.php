<?php

namespace App\Controller\Lecturer;

use App\Controller\Controller;
use App\Core\Auth;
use App\Core\Csrf;
use App\Repository\UserRepository;
use App\Service\PasswordService;

/**
 * lecturer-profile.php – account details and password change.
 */
final class ProfileController extends Controller
{
    private const CSRF_KEY = 'profile_csrf_token';

    public function handle(): void
    {
        $userId = Auth::requireLecturer();
        $users = new UserRepository($this->db());
        Csrf::token(self::CSRF_KEY);

        $successMessage = '';
        $errorMessage = '';

        if ($this->isPost() && ($_POST['action'] ?? '') === 'change_password') {
            if (!Csrf::isValid(self::CSRF_KEY, $_POST['csrf_token'] ?? '')) {
                $errorMessage = 'Your session check failed. Please refresh the page and try again.';
            } else {
                $error = (new PasswordService($users))->change(
                    $userId,
                    $_POST['current_password'] ?? '',
                    $_POST['new_password'] ?? '',
                    $_POST['confirm_password'] ?? ''
                );

                if ($error === null) {
                    $successMessage = 'Your password has been changed successfully.';
                    // Rotate the form token after a successful password update.
                    Csrf::rotate(self::CSRF_KEY);
                } else {
                    $errorMessage = $error;
                }
            }
        }

        $lecturer = $users->findProfile($userId);
        if (!$lecturer) {
            http_response_code(404);
            exit('Lecturer profile not found.');
        }

        $this->render('lecturer/profile', [
            'lecturer' => $lecturer,
            'displayName' => $lecturer['full_name'] ?: $lecturer['username'],
            'createdAt' => $lecturer['created_at'] ? date('d M Y', strtotime($lecturer['created_at'])) : 'Not available',
            'successMessage' => $successMessage,
            'errorMessage' => $errorMessage,
            'csrfToken' => Csrf::token(self::CSRF_KEY),
        ]);
    }
}
