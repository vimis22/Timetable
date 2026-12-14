<?php

namespace App\Controller\Admin;

use App\Controller\Controller;
use App\Core\Session;

/**
 * admin-course-classification.php – legacy URL. The classification page was
 * integrated into Add Courses and All Courses; old bookmarks are redirected.
 */
final class CourseClassificationController extends Controller
{
    public function handle(): void
    {
        Session::start(Session::ADMIN);
        redirect('admin-all-courses.php');
    }
}
