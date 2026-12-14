<?php

namespace App\Controller\Auth;

use App\Controller\Controller;
use App\Core\Auth;

/**
 * logout.php – ends both the admin and the lecturer session (they use
 * separate cookie names) so logout works from either side of the application.
 */
final class LogoutController extends Controller
{
    public function handle(): void
    {
        Auth::logout();
        redirect('login.php');
    }
}
