<?php
/**
 * Route table: public URL (page name) => controller class.
 *
 * The page names are the application's original URLs, so existing links,
 * bookmarks and forms keep working.
 */

use App\Controller\Admin;
use App\Controller\Auth;
use App\Controller\Lecturer;

return [
    // Authentication
    'login.php'                       => Auth\LoginController::class,
    'logout.php'                      => Auth\LogoutController::class,

    // Admin (planner)
    'admin_dashboard.php'             => Admin\DashboardController::class,
    'admin-all-courses.php'           => Admin\AllCoursesController::class,
    'admin-add-courses.php'           => Admin\AddCoursesController::class,
    'admin-course-classification.php' => Admin\CourseClassificationController::class,
    'admin-change-requests.php'       => Admin\ChangeRequestsController::class,
    'admin-classroom-requests.php'    => Admin\ClassroomRequestsController::class,
    'admin-all-classrooms.php'        => Admin\ClassroomsController::class,
    'admin-lecturers.php'             => Admin\LecturersController::class,
    'admin-add-lecturer.php'          => Admin\AddLecturerController::class,
    'admin-system-management.php'     => Admin\SystemManagementController::class,

    // Lecturer
    'teacher_dashboard.php'           => Lecturer\DashboardController::class,
    'my-courses.php'                  => Lecturer\MyCoursesController::class,
    'course-requirements.php'         => Lecturer\CourseRequirementsController::class,
    'my-requests.php'                 => Lecturer\MyRequestsController::class,
    'lecturer-classrooms.php'         => Lecturer\ClassroomsController::class,
    'timetable.php'                   => Lecturer\TimetableController::class,
    'lecturer-profile.php'            => Lecturer\ProfileController::class,
];
