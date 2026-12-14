<?php

namespace App\Controller\Admin;

use App\Controller\Controller;
use App\Core\Auth;

/**
 * admin_dashboard.php – planner (admin) landing page.
 */
final class DashboardController extends Controller
{
    public function handle(): void
    {
        Auth::requireAdmin();

        $this->render('admin/dashboard', [
            'adminName' => $_SESSION['full_name'] ?? 'Administrator',
        ]);
    }
}
