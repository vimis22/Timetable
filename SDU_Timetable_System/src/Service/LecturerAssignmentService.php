<?php

namespace App\Service;

use App\Core\Transaction;
use App\Repository\CourseRepository;
use App\Repository\LecturerCourseRepository;
use App\Repository\LecturerRepository;
use PDO;
use RuntimeException;
use Throwable;

/**
 * Assigns (or reassigns) a lecturer to a course offering in a semester.
 */
class LecturerAssignmentService
{
    /** @var PDO */
    private $pdo;
    /** @var CourseRepository */
    private $courses;
    /** @var LecturerRepository */
    private $lecturers;
    /** @var LecturerCourseRepository */
    private $assignments;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->courses = new CourseRepository($pdo);
        $this->lecturers = new LecturerRepository($pdo);
        $this->assignments = new LecturerCourseRepository($pdo);
    }

    /**
     * The lecturer must belong to the course's department and the course must
     * be offered (not muted) in the semester.
     */
    public function assign(int $courseId, int $lecturerId, string $semester): ActionResult
    {
        try {
            $changed = Transaction::run($this->pdo, function () use ($courseId, $lecturerId, $semester) {
                // Lock the course row to prevent two admins assigning it at the same time.
                $course = $this->courses->lockForUpdate($courseId);
                if (!$course) {
                    throw new RuntimeException('The selected course could not be found.');
                }

                $department = trim((string)($course['department'] ?? ''));
                if ($department === '') {
                    throw new RuntimeException('Please set the course department before assigning a lecturer.');
                }

                if (!$this->courses->isOfferedAndActive($courseId, $semester)) {
                    throw new RuntimeException('This course is not listed as offered in the selected semester.');
                }

                if (!$this->lecturers->isLecturerInDepartment($lecturerId, $department)) {
                    throw new RuntimeException('Please choose a lecturer from the course department.');
                }

                $existingLecturer = $this->assignments->assignedLecturer($courseId, $semester);
                if ($existingLecturer === false) {
                    $this->assignments->assign($lecturerId, $courseId, $semester);

                    return false;
                }

                if ((int)$existingLecturer === $lecturerId) {
                    throw new RuntimeException('This course is already assigned to the selected lecturer.');
                }

                // Lecturer name, username and email are joined from users, so
                // they update automatically after reassignment.
                if ($this->assignments->reassign($lecturerId, $courseId, $semester) < 1) {
                    throw new RuntimeException('The existing lecturer assignment could not be updated.');
                }

                return true;
            });
        } catch (Throwable $e) {
            return ActionResult::error(CourseCatalogService::userMessage($e, 'Could not assign the lecturer. Please check the database and try again.'));
        }

        return ActionResult::success($changed
            ? 'Lecturer assignment changed successfully.'
            : 'Lecturer successfully assigned to the course.');
    }
}
