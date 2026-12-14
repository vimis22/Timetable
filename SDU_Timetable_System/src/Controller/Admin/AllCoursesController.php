<?php

namespace App\Controller\Admin;

use App\Controller\Controller;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Session;
use App\Repository\AllocationRepository;
use App\Repository\CourseRepository;
use App\Repository\LecturerRepository;
use App\Service\ActionResult;
use App\Service\CourseCatalogService;
use App\Service\LecturerAssignmentService;
use App\Support\Semester;
use PDOException;

/**
 * admin-all-courses.php – offered/muted courses per semester, course details
 * editing, muting, capacity, deletion and lecturer assignment.
 *
 * Every POST action stores a flash message and redirects back (Post/Redirect/Get).
 */
final class AllCoursesController extends Controller
{
    private const CSRF_KEY = 'admin_courses_csrf';
    private const FLASH_KEY = 'admin_courses_message';

    public function handle(): void
    {
        Auth::requireAdmin();
        $pdo = $this->db();

        $flash = Session::pullFlash(self::FLASH_KEY);
        $addFlash = Session::pullFlash(AddCoursesController::FLASH_KEY);
        $flash = $flash ?? $addFlash;

        Csrf::token(self::CSRF_KEY);

        $courseRepo = new CourseRepository($pdo);
        $semesterOptions = $this->semesterOptions($courseRepo);
        $requestedSemester = Semester::canonical(trim($_GET['semester'] ?? Semester::FALLBACK));
        $selectedSemester = in_array($requestedSemester, $semesterOptions, true)
            ? $requestedSemester
            : ($semesterOptions[0] ?? Semester::FALLBACK);

        if ($this->isPost()) {
            $this->handleAction($selectedSemester);
        }

        $courseView = (($_GET['view'] ?? 'active') === 'muted') ? 'muted' : 'active';
        $courses = $courseRepo->offeringsForSemester($selectedSemester, $courseView === 'muted');
        $allocationsByCourse = $this->allocationsByCourse($selectedSemester);

        $assignedCount = 0;
        foreach ($courses as &$course) {
            $course['is_muted'] = CourseCatalogService::isTrue($course['is_muted']);
            $course['details'] = $this->courseDetails($course, $selectedSemester, $allocationsByCourse[(string)$course['course_id']] ?? []);
            if (!empty($course['assigned_user_id'])) {
                $assignedCount++;
            }
        }
        unset($course);

        $this->render('admin/all-courses', [
            'adminName' => $_SESSION['full_name'] ?? 'Administrator',
            'message' => $flash['message'] ?? '',
            'messageType' => $flash['type'] ?? 'success',
            'csrfToken' => Csrf::token(self::CSRF_KEY),
            'departmentOptions' => CourseCatalogService::DEPARTMENTS,
            'semesterOptions' => $semesterOptions,
            'selectedSemester' => $selectedSemester,
            'courseView' => $courseView,
            'courses' => $courses,
            'assignedCount' => $assignedCount,
            'unassignedCount' => count($courses) - $assignedCount,
            'lecturers' => (new LecturerRepository($pdo))->allWithDepartment(),
        ]);
    }

    /**
     * Run the posted action, flash its result and redirect back.
     */
    private function handleAction(string $selectedSemester): void
    {
        $action = $_POST['action'] ?? '';
        $courseId = filter_var($_POST['course_id'] ?? null, FILTER_VALIDATE_INT);
        $semesterMatches = Semester::canonical(trim((string)($_POST['semester'] ?? ''))) === $selectedSemester;
        $csrfValid = Csrf::isValid(self::CSRF_KEY, $_POST['csrf_token'] ?? '');
        $expired = ActionResult::error('The form expired. Please refresh and try again.');
        $invalid = ActionResult::error('Invalid course or semester selection.');
        $returnToView = true;

        switch ($action) {
            case 'update_course_details':
                $result = !$csrfValid ? $expired
                    : (!$courseId || !$semesterMatches ? $invalid
                    : (new CourseCatalogService($this->db()))->updateDetails($courseId, $_POST));
                break;

            case 'assign_lecturer':
                $lecturerId = filter_var($_POST['lecturer_id'] ?? null, FILTER_VALIDATE_INT);
                $result = !$csrfValid ? ActionResult::error('The form expired. Please try assigning the lecturer again.')
                    : (!$courseId || !$lecturerId || !$semesterMatches ? ActionResult::error('Please select a valid course, semester, and lecturer.')
                    : (new LecturerAssignmentService($this->db()))->assign($courseId, $lecturerId, $selectedSemester));
                $returnToView = false;
                break;

            case 'mute_course':
            case 'unmute_course':
                $result = !$csrfValid ? $expired
                    : (!$courseId || !$semesterMatches ? $invalid
                    : (new CourseCatalogService($this->db()))->setMuted($courseId, $selectedSemester, $action === 'mute_course'));
                break;

            case 'delete_course':
                $result = !$csrfValid ? $expired
                    : (!$courseId || !$semesterMatches ? $invalid
                    : (new CourseCatalogService($this->db()))->delete($courseId));
                $returnToView = false;
                break;

            case 'update_course_capacity':
                $capacity = filter_var($_POST['student_capacity'] ?? null, FILTER_VALIDATE_INT);
                $validCapacity = $capacity !== false && $capacity >= 1 && $capacity <= CourseCatalogService::MAX_CAPACITY;
                $result = !$csrfValid ? $expired
                    : (!$courseId || !$semesterMatches || !$validCapacity ? ActionResult::error('Enter a valid course capacity between 1 and 10,000 students.')
                    : (new CourseCatalogService($this->db()))->updateCapacity($courseId, $selectedSemester, (int)$capacity));
                break;

            default:
                return; // Unknown action: just show the page.
        }

        Session::flash(self::FLASH_KEY, $result->message, $result->type);

        $url = 'admin-all-courses.php?semester=' . urlencode($selectedSemester);
        if ($returnToView) {
            $url .= '&view=' . ((($_POST['return_view'] ?? '') === 'muted') ? 'muted' : 'active');
        }
        redirect($url);
    }

    /**
     * Canonical semesters that have offerings (fallback when there are none).
     *
     * @return string[]
     */
    private function semesterOptions(CourseRepository $courseRepo): array
    {
        $options = [];
        try {
            foreach ($courseRepo->offeringSemesters() as $rawSemester) {
                $canonical = Semester::canonical((string)$rawSemester);
                if ($canonical !== '') {
                    $options[$canonical] = $canonical;
                }
            }
        } catch (PDOException $e) {
            // The course_offerings migration must be run before using this page.
        }

        return $options ? array_values($options) : [Semester::FALLBACK];
    }

    /**
     * Allocations of the semester grouped by course id. The allocation table is
     * the source of truth for where and when each course meets.
     */
    private function allocationsByCourse(string $semester): array
    {
        $byCourse = [];
        try {
            foreach ((new AllocationRepository($this->db()))->forSemester($semester) as $row) {
                $byCourse[(string)$row['course_id']][] = [
                    'day' => $row['day'] ?? '',
                    'slot' => $row['slot'] ?? '',
                    'room_number' => $row['room_number'] ?? '',
                    'building_name' => $row['building_name'] ?? '',
                    'campus' => $row['campus'] ?? '',
                ];
            }
        } catch (PDOException $e) {
            // Without allocation tables the details popup shows "Not allocated yet".
        }

        return $byCourse;
    }

    /**
     * Data for the course details popup (embedded as JSON in each row).
     */
    private function courseDetails(array $course, string $semester, array $allocations): array
    {
        return [
            'course_id' => (int)$course['course_id'],
            'course_code' => $course['course_code'],
            'course_name' => $course['course_name'],
            'department' => $course['department'] ?? '—',
            'term_number' => $course['term_number'] ?? null,
            'term_parity' => $course['term_parity'] ?? null,
            'course_type' => $course['course_type'] ?? null,
            'credits' => $course['credits'] ?? '—',
            'student_capacity' => $course['student_capacity'] ?? null,
            'semester' => $semester,
            'lecturer_name' => $course['lecturer_name'] ?? 'Not assigned',
            'lecturer_username' => $course['lecturer_username'] ?? '—',
            'lecturer_email' => $course['lecturer_email'] ?? '—',
            'assigned' => !empty($course['assigned_user_id']),
            'muted' => !empty($course['is_muted']),
            'allocations' => $allocations,
        ];
    }
}
