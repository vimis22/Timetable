<?php

namespace App\Controller\Admin;

use App\Controller\Controller;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Session;
use App\Repository\CourseRepository;
use App\Service\ActionResult;
use App\Service\CourseCatalogService;

/**
 * admin-add-courses.php – add a single course offering, or set up a whole
 * upcoming semester at once ("Add All Courses").
 */
final class AddCoursesController extends Controller
{
    private const CSRF_KEY = 'admin_add_course_csrf';

    /** Flash key read by admin-all-courses.php after the redirect. */
    public const FLASH_KEY = 'admin_add_course_message';

    public function handle(): void
    {
        Auth::requireAdmin();
        $csrfToken = Csrf::token(self::CSRF_KEY);
        $pdo = $this->db();
        $service = new CourseCatalogService($pdo);

        $form = [
            'course_code' => '',
            'course_name' => '',
            'department' => '',
            'term_number' => '',
            'course_type' => '',
            'credits' => '',
            'student_capacity' => '',
            'term' => 'Autumn',
            'year' => (string)date('y'),
        ];
        $result = null;

        if ($this->isPost()) {
            if (($_POST['action'] ?? '') === 'bulk_semester_setup') {
                $result = Csrf::isValid(self::CSRF_KEY, $_POST['csrf_token'] ?? '')
                    ? $service->setUpSemester(
                        trim($_POST['bulk_term'] ?? ''),
                        trim($_POST['bulk_year'] ?? ''),
                        $_POST['offered_course_ids'] ?? [],
                        $_POST['offering_capacity'] ?? []
                    )
                    : ActionResult::error('The form expired. Please refresh and try again.');
            } else {
                $form = $this->readCourseForm();
                $result = Csrf::isValid(self::CSRF_KEY, $_POST['csrf_token'] ?? '')
                    ? $service->addCourse($form)
                    : ActionResult::error('The form expired. Please refresh the page and try again.');
            }

            if ($result->isSuccess()) {
                Session::flash(self::FLASH_KEY, $result->message, 'success');
                redirect('admin-all-courses.php?semester=' . urlencode($result->get('semester')));
            }
        }

        $this->render('admin/add-courses', [
            'adminName' => $_SESSION['full_name'] ?? 'Administrator',
            'csrfToken' => $csrfToken,
            'message' => $result ? $result->message : '',
            'messageType' => $result ? $result->type : '',
            'form' => $form,
            'departmentOptions' => CourseCatalogService::DEPARTMENTS,
            'bulkCourses' => (new CourseRepository($pdo))->catalogWithDefaultCapacity(),
        ]);
    }

    private function readCourseForm(): array
    {
        return [
            'course_code' => strtoupper(trim($_POST['course_code'] ?? '')),
            'course_name' => trim($_POST['course_name'] ?? ''),
            'department' => trim($_POST['department'] ?? ''),
            'term_number' => trim($_POST['term_number'] ?? ''),
            'course_type' => trim($_POST['course_type'] ?? ''),
            'credits' => trim($_POST['credits'] ?? ''),
            'student_capacity' => trim($_POST['student_capacity'] ?? ''),
            'term' => trim($_POST['term'] ?? 'Autumn'),
            'year' => trim($_POST['year'] ?? date('y')),
        ];
    }
}
