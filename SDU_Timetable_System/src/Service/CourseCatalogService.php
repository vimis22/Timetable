<?php

namespace App\Service;

use App\Core\Transaction;
use App\Repository\CourseRepository;
use App\Support\Semester;
use PDO;
use PDOException;
use RuntimeException;
use Throwable;

/**
 * Admin management of the course catalog and its semester offerings:
 * adding courses, bulk semester setup, editing, muting, capacity and deletion.
 */
class CourseCatalogService
{
    public const DEPARTMENTS = ['CSE', 'Department of Mathematics and Computer Science'];
    public const COURSE_TYPES = ['Mandatory', 'Elective'];
    public const MAX_CAPACITY = 10000;

    /** @var PDO */
    private $pdo;
    /** @var CourseRepository */
    private $courses;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->courses = new CourseRepository($pdo);
    }

    /**
     * Add a course (or reuse the catalog course with the same code) and offer
     * it in a semester. On success the result carries 'semester'.
     *
     * @param array $form Trimmed form values (course_code upper-cased, term, year, ...).
     */
    public function addCourse(array $form): ActionResult
    {
        $semester = Semester::fromTermAndYear($form['term'], $form['year']);
        $error = $this->validateNewCourse($form, $semester);
        if ($error !== null) {
            return ActionResult::error($error);
        }

        try {
            Transaction::run($this->pdo, function () use ($form, $semester) {
                // A course code identifies one catalog course across semesters.
                $existing = $this->courses->findByCodeForUpdate($form['course_code']);

                if ($existing) {
                    $sameDetails = trim((string)$existing['course_name']) === $form['course_name']
                        && (int)$existing['credits'] === (int)$form['credits'];
                    if (!$sameDetails) {
                        throw new RuntimeException('This course code already exists with different course details. Please use the existing details or choose another course code.');
                    }
                    $courseId = (int)$existing['course_id'];
                    $this->courses->updateClassification($courseId, $form['department'], (int)$form['term_number'], $form['course_type']);
                } else {
                    $courseId = $this->courses->create($form['course_code'], $form['course_name'], $form['department'], (int)$form['credits'], (int)$form['term_number'], $form['course_type']);
                }

                if ($this->courses->offeringExists($courseId, $semester)) {
                    throw new RuntimeException('This course is already listed for ' . $semester . '.');
                }

                $this->courses->createOffering($courseId, $semester, (int)$form['student_capacity']);
            });
        } catch (Throwable $exception) {
            return ActionResult::error(self::userMessage($exception, 'Could not save the course. Please confirm the course_offerings table has been created and check the database.'));
        }

        return ActionResult::success('Course ' . $form['course_code'] . ' added for ' . $semester . ' successfully.', ['semester' => $semester]);
    }

    /**
     * Create the offerings of an upcoming semester: selected courses are
     * offered, every other catalog course is stored as muted.
     * On success the result carries 'semester'.
     *
     * @param mixed $offeredIds Raw offered_course_ids[] input.
     * @param mixed $capacities Raw offering_capacity[course_id] input.
     */
    public function setUpSemester(string $term, string $year, $offeredIds, $capacities): ActionResult
    {
        $semester = Semester::fromTermAndYear($term, $year);
        $chosenOrdinal = $semester ? Semester::ordinal($semester) : null;
        $currentOrdinal = Semester::ordinal(Semester::current());

        $selectedIds = array_values(array_unique(array_filter(array_map('intval', $offeredIds ?? []), static function ($id) {
            return $id > 0;
        })));

        $capacityMap = [];
        foreach (is_array($capacities) ? $capacities : [] as $rawId => $rawCapacity) {
            $id = filter_var($rawId, FILTER_VALIDATE_INT);
            $capacity = filter_var($rawCapacity, FILTER_VALIDATE_INT);
            if ($id && $capacity !== false && $capacity >= 1 && $capacity <= self::MAX_CAPACITY) {
                $capacityMap[(int)$id] = (int)$capacity;
            }
        }

        if ($semester === null || $chosenOrdinal === null || $chosenOrdinal <= $currentOrdinal) {
            return ActionResult::error('Choose an upcoming semester only. Current or past semesters cannot be selected.');
        }
        if (array_diff($selectedIds, array_keys($capacityMap))) {
            return ActionResult::error('Enter a valid student capacity for every selected course.');
        }

        try {
            Transaction::run($this->pdo, function () use ($semester, $selectedIds, $capacityMap) {
                $allIds = $this->courses->allIds();
                $selectedIds = array_values(array_intersect($selectedIds, $allIds));

                foreach ($allIds as $id) {
                    $muted = in_array($id, $selectedIds, true) ? 'false' : 'true';
                    $offeringId = $this->courses->findOfferingId($id, $semester);
                    if ($offeringId) {
                        $this->courses->updateOffering((int)$offeringId, $muted, $capacityMap[$id] ?? null);
                    } else {
                        $this->courses->insertOffering($id, $semester, $muted, $capacityMap[$id] ?? null);
                    }
                }
            });
        } catch (Throwable $ex) {
            return ActionResult::error('Could not set up the semester. Check the course_offerings table and its unique constraint.');
        }

        return ActionResult::success('Semester ' . $semester . ' was set up. Selected courses are offered; unselected courses are muted.', ['semester' => $semester]);
    }

    /**
     * Edit catalog details from the course details popup.
     */
    public function updateDetails(int $courseId, array $input): ActionResult
    {
        $courseCode = trim((string)($input['course_code'] ?? ''));
        $courseName = trim((string)($input['course_name'] ?? ''));
        $department = trim((string)($input['department'] ?? ''));
        $termNumberRaw = trim((string)($input['term_number'] ?? ''));
        $courseType = trim((string)($input['course_type'] ?? ''));
        $creditsRaw = trim((string)($input['credits'] ?? ''));

        if ($courseCode === '' || $courseName === '' || $department === '' || $courseType === '' || $creditsRaw === '') {
            return ActionResult::error('Please complete all required course fields.');
        }
        if (strlen($courseCode) > 50 || strlen($courseName) > 255 || strlen($department) > 150 || strlen($courseType) > 100) {
            return ActionResult::error('One or more course fields are too long.');
        }
        if ($termNumberRaw !== '' && (!ctype_digit($termNumberRaw) || (int)$termNumberRaw < 1 || (int)$termNumberRaw > 20)) {
            return ActionResult::error('Academic term must be a number between 1 and 20.');
        }
        if (!is_numeric($creditsRaw) || (float)$creditsRaw <= 0 || (float)$creditsRaw > 30) {
            return ActionResult::error('Credits must be a number greater than 0 and no more than 30.');
        }

        $duplicateMessage = 'That course code is already used by another course. Please enter a unique course code.';

        try {
            // Check the course code before UPDATE so a duplicate gets a clear message.
            if ($this->courses->codeTakenByOther($courseCode, $courseId)) {
                throw new RuntimeException($duplicateMessage);
            }
            if (!$this->courses->exists($courseId)) {
                throw new RuntimeException('The course could not be found. Please refresh the page and try again.');
            }

            $this->courses->updateDetails(
                $courseId,
                $courseCode,
                $courseName,
                $department,
                $termNumberRaw === '' ? null : (int)$termNumberRaw,
                $courseType,
                (float)$creditsRaw
            );
        } catch (PDOException $e) {
            // Keep technical database details out of the page, but log them for diagnosis.
            error_log('SDU course details update failed: ' . $e->getMessage());
            $isDuplicate = $e->getCode() === '23505' || (isset($e->errorInfo[0]) && $e->errorInfo[0] === '23505');

            return ActionResult::error($isDuplicate
                ? $duplicateMessage
                : 'The course details could not be saved because the database rejected one of the values. Please check the entered fields and try again.');
        } catch (RuntimeException $e) {
            return ActionResult::error($e->getMessage());
        } catch (Throwable $e) {
            error_log('SDU course details update failed: ' . $e->getMessage());

            return ActionResult::error('An unexpected error occurred while saving the course details.');
        }

        return ActionResult::success('Course details updated successfully.');
    }

    /**
     * Mute (hide) or restore one course offering in a semester.
     */
    public function setMuted(int $courseId, string $semester, bool $mute): ActionResult
    {
        try {
            $this->courses->setOfferingMuted($courseId, $semester, $mute ? 'true' : 'false');

            $stored = $this->courses->offeringMutedValue($courseId, $semester);
            if (self::isTrue($stored) !== $mute) {
                throw new RuntimeException('The course offering status was not changed. Please check the database.');
            }
        } catch (Throwable $e) {
            return ActionResult::error(self::userMessage($e, 'Could not update the course offering. Run the mute migration SQL first.'));
        }

        return ActionResult::success($mute
            ? 'Course offering muted. It is stored and can be restored from Muted Courses.'
            : 'Course offering restored to the active course list.');
    }

    /**
     * Update the admin-defined student capacity of one offering.
     */
    public function updateCapacity(int $courseId, string $semester, int $capacity): ActionResult
    {
        try {
            if ($this->courses->updateOfferingCapacity($courseId, $semester, $capacity) < 1) {
                throw new RuntimeException('The course offering was not found for the selected semester.');
            }
        } catch (Throwable $e) {
            return ActionResult::error(self::userMessage($e, 'Could not update course capacity. Run the capacity migration SQL first.'));
        }

        return ActionResult::success('Course capacity updated to ' . $capacity . ' students.');
    }

    /**
     * Permanently delete a course and its course-specific records.
     */
    public function delete(int $courseId): ActionResult
    {
        try {
            $courseCode = Transaction::run($this->pdo, function () use ($courseId) {
                // Lock the course row so it cannot change while its records are deleted.
                $course = $this->courses->lockForUpdate($courseId);
                if (!$course) {
                    throw new RuntimeException('Course not found. It may already have been deleted.');
                }

                if ($this->courses->deleteWithRecords($courseId) !== 1) {
                    throw new RuntimeException('The course was not deleted. Please refresh and try again.');
                }

                return $course['course_code'];
            });
        } catch (Throwable $e) {
            error_log('SDU course deletion failed: ' . $e->getMessage());

            return ActionResult::error(self::userMessage($e, 'The course could not be deleted. No changes were saved. Check the server error log for details.'));
        }

        return ActionResult::success('Course ' . $courseCode . ' and its related course records were permanently deleted.');
    }

    /**
     * Message for the user: our own RuntimeExceptions carry a readable message;
     * database errors (PDOException) are replaced by $fallback.
     */
    public static function userMessage(Throwable $e, string $fallback): string
    {
        return ($e instanceof RuntimeException && !$e instanceof PDOException) ? $e->getMessage() : $fallback;
    }

    /**
     * Interpret PostgreSQL boolean values ('t'/'f', true/false, '1'/'0').
     */
    public static function isTrue($value): bool
    {
        return in_array(strtolower((string)$value), ['t', 'true', '1'], true);
    }

    /**
     * @return string|null Error message, or null when the form is valid.
     */
    private function validateNewCourse(array $form, ?string $semester): ?string
    {
        foreach (['course_code', 'course_name', 'department', 'term_number', 'course_type', 'credits', 'student_capacity'] as $field) {
            if ($form[$field] === '') {
                return 'Please fill in all fields and choose a valid term and year.';
            }
        }
        if ($semester === null) {
            return 'Please fill in all fields and choose a valid term and year.';
        }
        if (!preg_match('/^[A-Z0-9][A-Z0-9_-]{1,19}$/', $form['course_code'])) {
            return 'Course code must be 2–20 characters and may contain letters, numbers, hyphens, or underscores.';
        }
        if (strlen($form['course_name']) > 200 || strlen($form['department']) > 150) {
            return 'Course name or department is too long.';
        }
        $termNumber = $form['term_number'];
        if (filter_var($termNumber, FILTER_VALIDATE_INT) === false || (int)$termNumber < 1 || (int)$termNumber > 6) {
            return 'Choose an academic term from 1 to 6.';
        }
        if (!in_array($form['course_type'], self::COURSE_TYPES, true)) {
            return 'Choose Mandatory or Elective for the course type.';
        }
        $credits = $form['credits'];
        if (!filter_var($credits, FILTER_VALIDATE_INT) || (int)$credits < 1 || (int)$credits > 60) {
            return 'Credits must be a whole number between 1 and 60.';
        }
        $capacity = $form['student_capacity'];
        if (filter_var($capacity, FILTER_VALIDATE_INT) === false || (int)$capacity < 1 || (int)$capacity > self::MAX_CAPACITY) {
            return 'Course capacity must be a whole number between 1 and 10,000 students.';
        }

        return null;
    }
}
