<?php

namespace App\Controller\Lecturer;

use App\Controller\Controller;
use App\Core\Auth;

/**
 * teacher_dashboard.php – lecturer landing page.
 */
final class DashboardController extends Controller
{
    public function handle(): void
    {
        Auth::requireLecturer();

        $this->render('lecturer/dashboard', [
            'username' => $_SESSION['username'] ?? 'Lecturer',
        ]);
    }
}
