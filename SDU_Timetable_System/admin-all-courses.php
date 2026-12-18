<?php
session_name("SDU_ADMIN_SESSION");
session_start();
require_once "db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

if (($_SESSION['role'] ?? '') !== 'Admin') {
    header("Location: login.php");
    exit;
}

$adminName = $_SESSION['full_name'] ?? 'Administrator';
$message = $_SESSION['admin_courses_message'] ?? ($_SESSION['admin_add_course_message'] ?? '');
$messageType = $_SESSION['admin_courses_message_type'] ?? ($_SESSION['admin_add_course_message_type'] ?? 'success');
unset($_SESSION['admin_courses_message'], $_SESSION['admin_courses_message_type']);
unset($_SESSION['admin_add_course_message'], $_SESSION['admin_add_course_message_type']);

if (empty($_SESSION['admin_courses_csrf'])) {
    $_SESSION['admin_courses_csrf'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['admin_courses_csrf'];
$departmentOptions = ['SDU-TEK', 'SDU-HUM', 'SDU-SUND', 'SDU-NAT', 'SDU-SAMF', 'SDU-BS'];

/* Semester list comes from course offerings, so unassigned courses are included too. */
function canonicalSemester(string $value): string {
    $value = trim($value);
    // E = efterår (Autumn / Winter), F = forår (Spring / Summer). Old codes Autumn-F26 / Winter-E27 are mapped too.
    if (preg_match('/^(autumn|fall)(?:\s*[- ]?[ef])?\s*[- ]?(\d{2})$/i', $value, $m)) return 'Autumn-E' . $m[2];
    if (preg_match('/^(?:spring|winter)(?:\s*[- ]?[ef])?\s*[- ]?(\d{2})$/i', $value, $m)) return 'Spring-F' . $m[1];
    return $value;
}

$semesterOptions = [];
try {
    $semesterStmt = $pdo->query("SELECT DISTINCT semester FROM course_offerings WHERE semester IS NOT NULL AND trim(semester) <> '' ORDER BY semester");
    foreach ($semesterStmt->fetchAll(PDO::FETCH_COLUMN) as $rawSemester) {
        $canonical = canonicalSemester((string)$rawSemester);
        if ($canonical !== '') $semesterOptions[$canonical] = $canonical;
    }
} catch (PDOException $e) {
    // The course_offerings migration must be run before using this page.
}
$semesterOptions = array_values($semesterOptions);
if (empty($semesterOptions)) $semesterOptions = ['Autumn-E26'];

$requestedSemester = canonicalSemester(trim($_GET['semester'] ?? 'Autumn-E26'));
$selectedSemester = in_array($requestedSemester, $semesterOptions, true) ? $requestedSemester : ($semesterOptions[0] ?? 'Autumn-E26');

/* Update catalog course details from the course details popup. */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_course_details') {
    $postedToken = (string)($_POST['csrf_token'] ?? '');
    $courseId = filter_var($_POST['course_id'] ?? null, FILTER_VALIDATE_INT);
    $postedSemester = canonicalSemester(trim((string)($_POST['semester'] ?? '')));
    $courseCode = trim((string)($_POST['course_code'] ?? ''));
    $courseName = trim((string)($_POST['course_name'] ?? ''));
    $department = trim((string)($_POST['department'] ?? ''));
    $termNumberRaw = trim((string)($_POST['term_number'] ?? ''));
    $batch = trim((string)($_POST['batch'] ?? ''));
    $education = trim(preg_replace('/\s+/u', ' ', (string)($_POST['education'] ?? '')) ?? '');
    $courseType = trim((string)($_POST['course_type'] ?? ''));
    $creditsRaw = trim((string)($_POST['credits'] ?? ''));

    if (!hash_equals($csrfToken, $postedToken)) {
        $_SESSION['admin_courses_message'] = 'The form expired. Please refresh and try again.';
        $_SESSION['admin_courses_message_type'] = 'error';
    } elseif (!$courseId || $postedSemester !== $selectedSemester) {
        $_SESSION['admin_courses_message'] = 'Invalid course or semester selection.';
        $_SESSION['admin_courses_message_type'] = 'error';
    } elseif ($courseCode === '' || $courseName === '' || $department === '' || $courseType === '' || $creditsRaw === '') {
        $_SESSION['admin_courses_message'] = 'Please complete all required course fields.';
        $_SESSION['admin_courses_message_type'] = 'error';
    } elseif (strlen($courseCode) > 50 || strlen($courseName) > 255 || strlen($department) > 150 || strlen($courseType) > 100) {
        $_SESSION['admin_courses_message'] = 'One or more course fields are too long.';
        $_SESSION['admin_courses_message_type'] = 'error';
    } elseif (!in_array($department, $departmentOptions, true)) {
        $_SESSION['admin_courses_message'] = 'Please select a valid faculty.';
        $_SESSION['admin_courses_message_type'] = 'error';
    } elseif ($termNumberRaw !== '' && (!ctype_digit($termNumberRaw) || (int)$termNumberRaw < 1 || (int)$termNumberRaw > 6)) {
        $_SESSION['admin_courses_message'] = 'Academic semester must be between 1. Semester and 6. Semester.';
        $_SESSION['admin_courses_message_type'] = 'error';
    } elseif ($batch !== '' && !in_array($batch, ['Bachelor', 'Master'], true)) {
        $_SESSION['admin_courses_message'] = 'Batch must be Bachelor or Master.';
        $_SESSION['admin_courses_message_type'] = 'error';
    } elseif (mb_strlen($education) > 150) {
        $_SESSION['admin_courses_message'] = 'Education must be 150 characters or fewer.';
        $_SESSION['admin_courses_message_type'] = 'error';
    } elseif (!is_numeric($creditsRaw) || (float)$creditsRaw <= 0 || (float)$creditsRaw > 30) {
        $_SESSION['admin_courses_message'] = 'Credits must be a number greater than 0 and no more than 30.';
        $_SESSION['admin_courses_message_type'] = 'error';
    } else {
        try {
            // Check the course code before UPDATE so a duplicate gets a clear message.
            $duplicateCheck = $pdo->prepare(
                'SELECT 1 FROM courses WHERE lower(course_code) = lower(?) AND course_id <> ? LIMIT 1'
            );
            $duplicateCheck->execute([$courseCode, $courseId]);
            if ($duplicateCheck->fetchColumn()) {
                throw new RuntimeException('That course code is already used by another course. Please enter a unique course code.');
            }

            $courseExists = $pdo->prepare('SELECT 1 FROM courses WHERE course_id = ?');
            $courseExists->execute([$courseId]);
            if (!$courseExists->fetchColumn()) {
                throw new RuntimeException('The course could not be found. Please refresh the page and try again.');
            }

            $updateCourse = $pdo->prepare('
                UPDATE courses
                   SET course_code = ?,
                       course_name = ?,
                       department = ?,
                       term_number = ?,
                       batch = ?,
                       education = ?,
                       course_type = ?,
                       credits = ?
                 WHERE course_id = ?
            ');
            $updateCourse->execute([
                $courseCode,
                $courseName,
                $department,
                $termNumberRaw === '' ? null : (int)$termNumberRaw,
                $batch === '' ? null : $batch,
                $education === '' ? null : $education,
                $courseType,
                (float)$creditsRaw,
                (int)$courseId
            ]);

            $_SESSION['admin_courses_message'] = 'Course details updated successfully.';
            $_SESSION['admin_courses_message_type'] = 'success';
        } catch (RuntimeException $e) {
            $_SESSION['admin_courses_message'] = $e->getMessage();
            $_SESSION['admin_courses_message_type'] = 'error';
        } catch (PDOException $e) {
            // Keep technical database details out of the page, but log them for diagnosis.
            error_log('SDU course details update failed: ' . $e->getMessage());
            if ($e->getCode() === '23505' || (isset($e->errorInfo[0]) && $e->errorInfo[0] === '23505')) {
                $_SESSION['admin_courses_message'] = 'That course code is already used by another course. Please enter a unique course code.';
            } else {
                $_SESSION['admin_courses_message'] = 'The course details could not be saved because the database rejected one of the values. Please check the entered fields and try again.';
            }
            $_SESSION['admin_courses_message_type'] = 'error';
        } catch (Throwable $e) {
            error_log('SDU course details update failed: ' . $e->getMessage());
            $_SESSION['admin_courses_message'] = 'An unexpected error occurred while saving the course details.';
            $_SESSION['admin_courses_message_type'] = 'error';
        }
    }

    $returnView = (($_POST['return_view'] ?? '') === 'muted') ? 'muted' : 'active';
    header('Location: admin-all-courses.php?semester=' . urlencode($selectedSemester) . '&view=' . $returnView);
    exit;
}

/* Handle lecturer assignment */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'assign_lecturer') {
    $postedToken = $_POST['csrf_token'] ?? '';
    $courseId = filter_var($_POST['course_id'] ?? null, FILTER_VALIDATE_INT);
    $lecturerId = filter_var($_POST['lecturer_id'] ?? null, FILTER_VALIDATE_INT);
    $postedSemester = trim($_POST['semester'] ?? '');

    if (!hash_equals($csrfToken, $postedToken)) {
        $_SESSION['admin_courses_message'] = 'The form expired. Please try assigning the lecturer again.';
        $_SESSION['admin_courses_message_type'] = 'error';
    } elseif (!$courseId || !$lecturerId || canonicalSemester($postedSemester) !== $selectedSemester) {
        $_SESSION['admin_courses_message'] = 'Please select a valid course, semester, and lecturer.';
        $_SESSION['admin_courses_message_type'] = 'error';
    } else {
        try {
            $pdo->beginTransaction();

            // Lock the course row to prevent two admins assigning it at the same time.
            $courseLock = $pdo->prepare("SELECT course_id, department FROM courses WHERE course_id = ? FOR UPDATE");
            $courseLock->execute([$courseId]);
            $lockedCourse = $courseLock->fetch(PDO::FETCH_ASSOC);
            if (!$lockedCourse) {
                throw new RuntimeException('The selected course could not be found.');
            }
            $courseDepartment = trim((string)($lockedCourse['department'] ?? ''));
            if ($courseDepartment === '') {
                throw new RuntimeException('Please set the course faculty before assigning a lecturer.');
            }

            // A course may only be assigned in a semester where it is offered.
            $offeringCheck = $pdo->prepare("SELECT 1 FROM course_offerings WHERE course_id = ? AND is_muted = FALSE AND (CASE WHEN semester ~* '^(autumn|fall)([ -]?[ef])?[ -]?[0-9]{2}$' THEN 'Autumn-E' || right(semester,2) WHEN semester ~* '^(spring|winter)([ -]?[ef])?[ -]?[0-9]{2}$' THEN 'Spring-F' || right(semester,2) ELSE semester END) = ? LIMIT 1");
            $offeringCheck->execute([$courseId, $selectedSemester]);
            if (!$offeringCheck->fetchColumn()) {
                throw new RuntimeException('This course is not listed as offered in the selected semester.');
            }

            $lecturerCheck = $pdo->prepare("SELECT user_id FROM users WHERE user_id = ? AND role_id = 2 AND department = ?");
            $lecturerCheck->execute([$lecturerId, $courseDepartment]);
            if (!$lecturerCheck->fetchColumn()) {
                throw new RuntimeException('Please choose a lecturer from the course faculty.');
            }

            $existingAssignment = $pdo->prepare("SELECT user_id FROM lecturer_courses WHERE course_id = ? AND (CASE WHEN semester ~* '^(autumn|fall)([ -]?[ef])?[ -]?[0-9]{2}$' THEN 'Autumn-E' || right(semester,2) WHEN semester ~* '^(spring|winter)([ -]?[ef])?[ -]?[0-9]{2}$' THEN 'Spring-F' || right(semester,2) ELSE semester END) = ? LIMIT 1");
            $existingAssignment->execute([$courseId, $selectedSemester]);
            $existingLecturer = $existingAssignment->fetchColumn();

            if ($existingLecturer !== false) {
                if ((int)$existingLecturer === (int)$lecturerId) {
                    throw new RuntimeException('This course is already assigned to the selected lecturer.');
                }

                // Reassign this course offering. Lecturer name, username, and email
                // are joined from the users table and will update automatically.
                $updateAssignment = $pdo->prepare("
                    UPDATE lecturer_courses
                    SET user_id = ?, semester = ?
                    WHERE course_id = ?
                      AND (CASE
                          WHEN semester ~* '^(autumn|fall)([ -]?[ef])?[ -]?[0-9]{2}$' THEN 'Autumn-E' || right(semester, 2)
                          WHEN semester ~* '^(spring|winter)([ -]?[ef])?[ -]?[0-9]{2}$' THEN 'Spring-F' || right(semester, 2)
                          ELSE semester
                      END) = ?
                ");
                $updateAssignment->execute([$lecturerId, $selectedSemester, $courseId, $selectedSemester]);
                if ($updateAssignment->rowCount() < 1) {
                    throw new RuntimeException('The existing lecturer assignment could not be updated.');
                }
            } else {
                $insert = $pdo->prepare("INSERT INTO lecturer_courses (user_id, course_id, semester) VALUES (?, ?, ?)");
                $insert->execute([$lecturerId, $courseId, $selectedSemester]);
            }

            $pdo->commit();
            $_SESSION['admin_courses_message'] = $existingLecturer !== false
                ? 'Lecturer assignment changed successfully.'
                : 'Lecturer successfully assigned to the course.';
            $_SESSION['admin_courses_message_type'] = 'success';
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $_SESSION['admin_courses_message'] = $e instanceof RuntimeException
                ? $e->getMessage()
                : 'Could not assign the lecturer. Please check the database and try again.';
            $_SESSION['admin_courses_message_type'] = 'error';
        }
    }

    header('Location: admin-all-courses.php?semester=' . urlencode($selectedSemester));
    exit;
}

/* Mute or restore one course offering for the selected semester. */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array(($_POST['action'] ?? ''), ['mute_course', 'unmute_course'], true)) {
    $postedToken = $_POST['csrf_token'] ?? '';
    $courseId = filter_var($_POST['course_id'] ?? null, FILTER_VALIDATE_INT);
    $postedSemester = canonicalSemester(trim($_POST['semester'] ?? ''));
    $action = $_POST['action'];
    if (!hash_equals($csrfToken, $postedToken)) {
        $_SESSION['admin_courses_message'] = 'The form expired. Please refresh and try again.';
        $_SESSION['admin_courses_message_type'] = 'error';
    } elseif (!$courseId || $postedSemester !== $selectedSemester) {
        $_SESSION['admin_courses_message'] = 'Invalid course or semester selection.';
        $_SESSION['admin_courses_message_type'] = 'error';
    } else {
        try {
            $offeringUpdate = $pdo->prepare("UPDATE course_offerings SET is_muted = ? WHERE course_id = ? AND (CASE WHEN semester ~* '^(autumn|fall)([ -]?[ef])?[ -]?[0-9]{2}$' THEN 'Autumn-E' || right(semester,2) WHEN semester ~* '^(spring|winter)([ -]?[ef])?[ -]?[0-9]{2}$' THEN 'Spring-F' || right(semester,2) ELSE semester END) = ?");
            $targetMutedValue = ($action === 'mute_course') ? 'true' : 'false';
            $offeringUpdate->execute([$targetMutedValue, $courseId, $selectedSemester]);
            $verifyOffering = $pdo->prepare("SELECT is_muted FROM course_offerings WHERE course_id = ? AND (CASE WHEN semester ~* '^(autumn|fall)([ -]?[ef])?[ -]?[0-9]{2}$' THEN 'Autumn-E' || right(semester,2) WHEN semester ~* '^(spring|winter)([ -]?[ef])?[ -]?[0-9]{2}$' THEN 'Spring-F' || right(semester,2) ELSE semester END) = ? LIMIT 1");
            $verifyOffering->execute([$courseId, $selectedSemester]);
            $verifiedMuted = $verifyOffering->fetchColumn();
            $verifiedMuted = in_array(strtolower((string)$verifiedMuted), ['t', 'true', '1'], true);
            if ($verifiedMuted !== ($action === 'mute_course')) throw new RuntimeException('The course offering status was not changed. Please check the database.');
            $_SESSION['admin_courses_message'] = $action === 'mute_course' ? 'Course offering muted. It is stored and can be restored from Muted Courses.' : 'Course offering restored to the active course list.';
            $_SESSION['admin_courses_message_type'] = 'success';
        } catch (Throwable $e) {
            $_SESSION['admin_courses_message'] = $e instanceof RuntimeException ? $e->getMessage() : 'Could not update the course offering. Run the mute migration SQL first.';
            $_SESSION['admin_courses_message_type'] = 'error';
        }
    }
    $returnView = ($_POST['return_view'] ?? '') === 'muted' ? 'muted' : 'active';
    header('Location: admin-all-courses.php?semester=' . urlencode($selectedSemester) . '&view=' . $returnView);
    exit;
}

/* Permanently delete a course and its course-specific records in one transaction. */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_course') {
    $postedToken = (string)($_POST['csrf_token'] ?? '');
    $courseId = filter_var($_POST['course_id'] ?? null, FILTER_VALIDATE_INT);
    $postedSemester = canonicalSemester(trim((string)($_POST['semester'] ?? '')));

    if (!hash_equals($csrfToken, $postedToken)) {
        $_SESSION['admin_courses_message'] = 'The form expired. Please refresh and try again.';
        $_SESSION['admin_courses_message_type'] = 'error';
    } elseif (!$courseId || $postedSemester !== $selectedSemester) {
        $_SESSION['admin_courses_message'] = 'Invalid course or semester selection.';
        $_SESSION['admin_courses_message_type'] = 'error';
    } else {
        try {
            $pdo->beginTransaction();

            // Lock the course row so it cannot be changed while its records are deleted.
            $lock = $pdo->prepare(
                "SELECT course_id, course_code FROM courses WHERE course_id = ? FOR UPDATE"
            );
            $lock->execute([$courseId]);
            $courseToDelete = $lock->fetch(PDO::FETCH_ASSOC);

            if (!$courseToDelete) {
                throw new RuntimeException('Course not found. It may already have been deleted.');
            }

            // These three tables use restrictive foreign keys to courses,
            // so their course-specific rows must be deleted explicitly first.
            // User accounts are NOT deleted.
            $deleteLecturerAssignments = $pdo->prepare(
                "DELETE FROM lecturer_courses WHERE course_id = ?"
            );
            $deleteLecturerAssignments->execute([$courseId]);

            $deleteChangeRequests = $pdo->prepare(
                "DELETE FROM requirement_change_requests WHERE course_id = ?"
            );
            $deleteChangeRequests->execute([$courseId]);

            $deleteRequirements = $pdo->prepare(
                "DELETE FROM course_requirements WHERE course_id = ?"
            );
            $deleteRequirements->execute([$courseId]);

            // The schema defines ON DELETE CASCADE for course_offerings,
            // classroom_requests and classroom_allocations. PostgreSQL removes
            // those course-specific records when the course row is deleted.
            $deleteCourse = $pdo->prepare(
                "DELETE FROM courses WHERE course_id = ?"
            );
            $deleteCourse->execute([$courseId]);

            if ($deleteCourse->rowCount() !== 1) {
                throw new RuntimeException('The course was not deleted. Please refresh and try again.');
            }

            $pdo->commit();

            $_SESSION['admin_courses_message'] =
                'Course ' . $courseToDelete['course_code'] .
                ' and its related course records were permanently deleted.';
            $_SESSION['admin_courses_message_type'] = 'success';
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('SDU course deletion failed: ' . $e->getMessage());

            $_SESSION['admin_courses_message'] = $e instanceof RuntimeException
                ? $e->getMessage()
                : 'The course could not be deleted. No changes were saved. Check the server error log for details.';
            $_SESSION['admin_courses_message_type'] = 'error';
        }
    }

    header('Location: admin-all-courses.php?semester=' . urlencode($selectedSemester));
    exit;
}


/* Update Admin-defined student capacity for one course offering. */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_course_capacity') {
    $postedToken = $_POST['csrf_token'] ?? '';
    $courseId = filter_var($_POST['course_id'] ?? null, FILTER_VALIDATE_INT);
    $postedSemester = canonicalSemester(trim($_POST['semester'] ?? ''));
    $capacity = filter_var($_POST['student_capacity'] ?? null, FILTER_VALIDATE_INT);
    if (!hash_equals($csrfToken, $postedToken)) {
        $_SESSION['admin_courses_message'] = 'The form expired. Please refresh and try again.';
        $_SESSION['admin_courses_message_type'] = 'error';
    } elseif (!$courseId || $postedSemester !== $selectedSemester || $capacity === false || $capacity < 1 || $capacity > 10000) {
        $_SESSION['admin_courses_message'] = 'Enter a valid course capacity between 1 and 10,000 students.';
        $_SESSION['admin_courses_message_type'] = 'error';
    } else {
        try {
            $capacityUpdate = $pdo->prepare("UPDATE course_offerings SET student_capacity = ? WHERE course_id = ? AND (CASE WHEN semester ~* '^(autumn|fall)([ -]?[ef])?[ -]?[0-9]{2}$' THEN 'Autumn-E' || right(semester,2) WHEN semester ~* '^(spring|winter)([ -]?[ef])?[ -]?[0-9]{2}$' THEN 'Spring-F' || right(semester,2) ELSE semester END) = ?");
            $capacityUpdate->execute([(int)$capacity, $courseId, $selectedSemester]);
            if ($capacityUpdate->rowCount() < 1) throw new RuntimeException('The course offering was not found for the selected semester.');
            $_SESSION['admin_courses_message'] = 'Course capacity updated to ' . (int)$capacity . ' students.';
            $_SESSION['admin_courses_message_type'] = 'success';
        } catch (Throwable $e) {
            $_SESSION['admin_courses_message'] = $e instanceof RuntimeException ? $e->getMessage() : 'Could not update course capacity. Run the capacity migration SQL first.';
            $_SESSION['admin_courses_message_type'] = 'error';
        }
    }
    $capacityReturnView = ($_POST['return_view'] ?? '') === 'muted' ? 'muted' : 'active';
    header('Location: admin-all-courses.php?semester=' . urlencode($selectedSemester) . '&view=' . $capacityReturnView);
    exit;
}

/* Load active or muted course offerings for the selected semester. */
$courseView = (($_GET['view'] ?? 'active') === 'muted') ? 'muted' : 'active';
$mutedFilter = $courseView === 'muted';
$coursesStmt = $pdo->prepare("
    SELECT DISTINCT ON (c.course_id)
        c.course_id,
        c.course_code,
        c.course_name,
        c.department,
        c.term_number,
        c.term_parity,
        c.batch,
        c.education,
        c.course_type,
        c.credits,
        co.student_capacity,
        co.is_muted,
        lc.user_id AS assigned_user_id,
        u.full_name AS lecturer_name,
        u.username AS lecturer_username,
        u.email AS lecturer_email
    FROM course_offerings co
    JOIN courses c ON c.course_id = co.course_id
    LEFT JOIN lecturer_courses lc
      ON lc.course_id = co.course_id
     AND (CASE
        WHEN lc.semester ~* '^(autumn|fall)([ -]?[ef])?[ -]?[0-9]{2}$' THEN 'Autumn-E' || right(lc.semester, 2)
        WHEN lc.semester ~* '^(spring|winter)([ -]?[ef])?[ -]?[0-9]{2}$' THEN 'Spring-F' || right(lc.semester, 2)
        ELSE lc.semester END)
       = (CASE
        WHEN co.semester ~* '^(autumn|fall)([ -]?[ef])?[ -]?[0-9]{2}$' THEN 'Autumn-E' || right(co.semester, 2)
        WHEN co.semester ~* '^(spring|winter)([ -]?[ef])?[ -]?[0-9]{2}$' THEN 'Spring-F' || right(co.semester, 2)
        ELSE co.semester END)
    LEFT JOIN users u ON u.user_id = lc.user_id
    WHERE (CASE
        WHEN co.semester ~* '^(autumn|fall)([ -]?[ef])?[ -]?[0-9]{2}$' THEN 'Autumn-E' || right(co.semester, 2)
        WHEN co.semester ~* '^(spring|winter)([ -]?[ef])?[ -]?[0-9]{2}$' THEN 'Spring-F' || right(co.semester, 2)
        ELSE co.semester END) = :semester
      AND co.is_muted = :is_muted
    ORDER BY c.course_id, co.offering_id
");
$coursesStmt->execute(['semester' => $selectedSemester, 'is_muted' => ($mutedFilter ? 'true' : 'false')]);
$courses = $coursesStmt->fetchAll(PDO::FETCH_ASSOC);
// Normalize PostgreSQL boolean values ('t'/'f' or true/false) for PHP rendering.
foreach ($courses as &$courseRow) {
    $courseRow['is_muted'] = in_array(strtolower((string)$courseRow['is_muted']), ['t', 'true', '1'], true);
}
unset($courseRow);

/* Load actual classroom allocations for the selected semester.
   The allocation table is the source of truth for where and when each course meets. */
$allocationsByCourse = [];
try {
    $allocationStmt = $pdo->prepare("
        SELECT
            ca.course_id,
            ca.day,
            ca.slot,
            ca.semester,
            cr.room_number,
            cr.building_name,
            cr.campus
        FROM classroom_allocations ca
        JOIN classrooms cr ON cr.classroom_id = ca.classroom_id
        WHERE (CASE
            WHEN ca.semester ~* '^(autumn|fall)([ -]?[ef])?[ -]?[0-9]{2}$' THEN 'Autumn-E' || right(ca.semester, 2)
            WHEN ca.semester ~* '^(spring|winter)([ -]?[ef])?[ -]?[0-9]{2}$' THEN 'Spring-F' || right(ca.semester, 2)
            ELSE ca.semester
        END) = :semester
        ORDER BY
            CASE ca.day
                WHEN 'Monday' THEN 1 WHEN 'Tuesday' THEN 2
                WHEN 'Wednesday' THEN 3 WHEN 'Thursday' THEN 4
                WHEN 'Friday' THEN 5 ELSE 6
            END,
            CASE ca.slot WHEN 'morning' THEN 1 WHEN 'afternoon' THEN 2 ELSE 3 END,
            cr.room_number
    ");
    $allocationStmt->execute(['semester' => $selectedSemester]);
    foreach ($allocationStmt->fetchAll(PDO::FETCH_ASSOC) as $allocationRow) {
        $courseKey = (string)$allocationRow['course_id'];
        if (!isset($allocationsByCourse[$courseKey])) {
            $allocationsByCourse[$courseKey] = [];
        }
        $allocationsByCourse[$courseKey][] = [
            'day' => $allocationRow['day'] ?? '',
            'slot' => $allocationRow['slot'] ?? '',
            'room_number' => $allocationRow['room_number'] ?? '',
            'building_name' => $allocationRow['building_name'] ?? '',
            'campus' => $allocationRow['campus'] ?? ''
        ];
    }
} catch (PDOException $e) {
    // If allocation tables are not available, course details will show "Not allocated yet".
}

/* Lecturer directory for the assignment popup */
$lecturersStmt = $pdo->query("
    SELECT user_id, full_name, username, email, department
    FROM users
    WHERE role_id = 2
      AND department IS NOT NULL
      AND trim(department) <> ''
    ORDER BY full_name, username
");
$lecturers = $lecturersStmt->fetchAll(PDO::FETCH_ASSOC);

function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$assignedCount = 0;
foreach ($courses as $course) {
    if (!empty($course['assigned_user_id'])) $assignedCount++;
}
$unassignedCount = count($courses) - $assignedCount;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>All Courses | SDU Admin</title>
<style>
*{box-sizing:border-box}body{margin:0;font-family:Arial,sans-serif;background:#f4f6f9;color:#263746}
.sidebar{width:240px;height:100vh;position:fixed;top:0;left:0;background:#183153;color:white;padding:25px 15px;overflow-y:auto}
.sidebar h2{text-align:center;font-size:20px;margin:0 0 30px}.nav{display:block;padding:13px 15px;margin-bottom:8px;color:white;text-decoration:none;border-radius:6px}.nav:hover,.nav.active{background:#294b75}
.main{margin-left:240px;padding:30px;min-width:0}.topbar,.panel,.summary-card{background:white;border-radius:9px;box-shadow:0 2px 7px rgba(0,0,0,.05)}
.topbar{padding:20px 25px;margin-bottom:22px}.topbar h1{margin:0 0 8px;font-size:26px}.topbar p{margin:0;color:#66717d}
.semester-row{display:flex;align-items:end;justify-content:space-between;gap:16px;flex-wrap:wrap;margin-bottom:20px}.semester-field{width:min(360px,100%)}label{display:block;font-weight:bold;margin-bottom:8px}select,input{font:inherit}select{width:100%;padding:11px;border:1px solid #cbd5df;border-radius:7px;background:white}
.button{display:inline-flex;align-items:center;justify-content:center;gap:7px;border:0;border-radius:7px;padding:11px 16px;background:#183153;color:white;text-decoration:none;font-weight:bold;font-size:14px;cursor:pointer;white-space:nowrap}.button:hover{background:#294b75}.button.secondary{background:#edf2f7;color:#183153}.button.secondary:hover{background:#dfe8f1}.button.assign{background:#176c45}.button.assign:hover{background:#125536}.button.delete{background:#a83232}.button.delete:hover{background:#842525}
.summary{display:grid;grid-template-columns:repeat(3,minmax(150px,1fr));gap:15px;margin-bottom:20px}.summary-card{padding:18px}.summary-card span{display:block;color:#687786;font-size:13px;margin-bottom:7px}.summary-card strong{font-size:25px;color:#183153}
.panel{padding:20px;margin-bottom:20px}.panel h2{margin:0 0 16px;color:#183153}.course-list-heading{display:flex;justify-content:space-between;align-items:center;gap:15px;flex-wrap:wrap;margin-bottom:15px}.course-list-heading h2{margin:0}.course-view-tabs{display:flex;gap:8px;flex-wrap:wrap}.course-detail-button{display:block;text-align:left;border:0;background:transparent;padding:0;cursor:pointer;font:inherit}.course-detail-button:hover .course-code{text-decoration:underline}.course-open-hint{display:block;font-size:11px;color:#176c45;margin-top:5px}.muted-status{background:#e9e9ed;color:#555;margin-top:6px}.course-details-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.course-detail-item{border:1px solid #e1e7ee;border-radius:8px;padding:13px}.course-detail-item span{display:block;color:#66717d;font-size:12px;margin-bottom:5px}.course-detail-item strong{color:#183153;overflow-wrap:anywhere}.course-allocation-list{display:grid;gap:9px;margin-top:8px}.course-allocation-row{display:grid;grid-template-columns:1fr 1.5fr 1fr 1fr;gap:10px;align-items:center;padding:11px;border-radius:7px;background:#f3f6fa;border:1px solid #e1e7ee}.course-allocation-row strong{font-size:14px}.course-allocation-row span{margin:0;font-size:13px;color:#536477}.course-edit-input{width:100%;padding:9px 10px;border:1px solid #b9c7d5;border-radius:6px;font:inherit;color:#263746;background:#fff}.course-edit-input:focus{outline:2px solid #9ab9d8;border-color:#183153}.course-edit-actions{display:none;gap:10px;justify-content:flex-end;margin-top:16px;padding-top:15px;border-top:1px solid #e4eaf0}.course-edit-actions.visible{display:flex}.course-detail-item.editing{background:#f8fafc}.course-edit-actions .button.cancel{background:#edf2f7;color:#183153}.course-detail-actions{align-items:center}.course-detail-actions form{margin:0}.course-filter-search-row{display:flex;align-items:end;justify-content:space-between;gap:18px;margin:0 0 18px;flex-wrap:wrap}
.department-filter{flex:0 1 330px;min-width:220px;margin:0}
.department-filter label,.course-search label{display:block;margin-bottom:8px;font-size:13px;color:#46586b}
.department-filter select{width:100%;padding:12px 14px;border:1px solid #cbd5df;border-radius:7px;background:#fff}
.course-search{position:relative;flex:1 1 420px;max-width:620px;margin:0}
.course-search label{margin-bottom:8px}.course-search-input{width:100%;padding:12px 14px;border:1px solid #cbd5df;border-radius:7px;background:#fff}.course-suggestions{display:none;position:absolute;top:100%;left:0;right:0;z-index:30;background:#fff;border:1px solid #cbd5df;border-radius:7px;box-shadow:0 8px 22px rgba(0,0,0,.12);max-height:300px;overflow-y:auto}.course-suggestions.open{display:block}.course-suggestion{display:block;width:100%;text-align:left;padding:11px 14px;border:0;border-bottom:1px solid #edf1f5;background:#fff;color:#183153;cursor:pointer;font:inherit}.course-suggestion:last-child{border-bottom:0}.course-suggestion:hover,.course-suggestion:focus{background:#eef5fb;outline:none}.course-suggestion strong{display:block}.course-suggestion span{display:block;font-size:13px;color:#66717d;margin-top:3px}.course-search-empty{padding:12px 14px;color:#66717d;font-size:14px}.course-row-highlight{animation:courseHighlight 2.2s ease-out}@keyframes courseHighlight{0%,35%{background:#fff1b8}100%{background:transparent}}.table-wrap{overflow-x:auto}table{width:100%;border-collapse:collapse;min-width:900px}th,td{text-align:left;padding:13px 11px;border-bottom:1px solid #e4eaf0;vertical-align:middle}th{background:#183153;color:white;font-size:13px}tbody tr:hover{background:#f8fafc}.course-code{font-weight:bold;color:#183153}.course-name{display:block;color:#66717d;font-size:13px;margin-top:4px}.assigned-name{font-weight:bold}.lecturer-detail{display:block;color:#66717d;font-size:12px;margin-top:4px;line-height:1.4}.status{display:inline-block;padding:6px 10px;border-radius:20px;font-size:12px;font-weight:bold}.status.assigned{background:#e4f4eb;color:#176c45}.status.unassigned{background:#fff2d9;color:#865c10}.empty{padding:25px;text-align:center;color:#66717d}
.message{padding:13px 16px;border-radius:7px;margin-bottom:18px}.message.success{background:#e4f4eb;color:#176c45}.message.error{background:#fde8e8;color:#9a2828}
.modal-backdrop{display:none;position:fixed;inset:0;background:rgba(12,25,42,.62);z-index:1000;padding:20px;overflow-y:auto;align-items:center;justify-content:center}.modal-backdrop.open{display:flex}.modal{background:white;width:min(760px,100%);max-height:calc(100vh - 40px);max-height:calc(100dvh - 40px);overflow-y:auto;border-radius:12px;padding:24px;box-shadow:0 15px 45px #0003}.modal-head{display:flex;justify-content:space-between;align-items:start;gap:15px;border-bottom:1px solid #e4eaf0;padding-bottom:15px;margin-bottom:18px}.modal-head h2{margin:0;color:#183153}.course-modal-head-actions{display:flex;align-items:center;gap:9px;flex-shrink:0}.course-modal-head-actions #courseEditButtonWrap{display:flex;margin:0!important}.close{border:0;background:#edf2f7;color:#183153;border-radius:7px;width:38px;height:38px;font-size:24px;cursor:pointer;flex-shrink:0}.search{width:100%;padding:12px 14px;border:1px solid #cbd5df;border-radius:7px;margin-bottom:15px}.lecturer-list{display:grid;gap:10px}.lecturer-option{border:1px solid #dce4ec;border-radius:9px;padding:14px;display:flex;justify-content:space-between;align-items:center;gap:15px}.lecturer-option:hover{background:#f8fafc}.lecturer-info strong{display:block;color:#183153;margin-bottom:5px}.lecturer-info span{display:block;color:#66717d;font-size:13px;line-height:1.5}.modal-footer{display:flex;justify-content:flex-end;gap:10px;margin-top:20px;padding-top:15px;border-top:1px solid #e4eaf0}.no-results{padding:20px;text-align:center;color:#66717d}
.course-classification-info{min-width:170px}.course-classification-info strong{display:block;color:#183153;font-size:13px;overflow-wrap:anywhere}.course-classification-info span{display:block;color:#66717d;font-size:12px;margin-top:5px}@media(max-width:850px){.sidebar{width:100%;height:auto;position:relative}.sidebar a{display:inline-block}.main{margin-left:0;padding:15px}.summary{grid-template-columns:1fr}.topbar{padding:18px}}
@media(max-width:550px){.lecturer-option{align-items:flex-start;flex-direction:column}.modal-footer{flex-direction:column}.modal-footer .button{width:100%}.course-details-grid{grid-template-columns:1fr}.course-detail-actions form{width:100%}.course-detail-actions form button{width:100%}.course-allocation-row{grid-template-columns:1fr 1fr}}
</style>
</head>
<body>
<?php include __DIR__ . '/admin-sidebar.php'; ?>

<main class="main">
    <header class="topbar">
        <h1>All Courses</h1>
        <p>Welcome, <?= e($adminName) ?>. View courses and manage lecturer assignments.</p>
    </header>

    <?php if ($message !== ''): ?>
        <div class="message <?= e($messageType) ?>" role="status"><?= e($message) ?></div>
    <?php endif; ?>

    <div class="semester-row">
        <form class="semester-field" method="GET" action="admin-all-courses.php">
            <label for="semester">Semester</label>
            <select id="semester" name="semester" onchange="this.form.submit()">
                <?php foreach ($semesterOptions as $semesterOption): ?>
                    <option value="<?= e($semesterOption) ?>" <?= $semesterOption === $selectedSemester ? 'selected' : '' ?>><?= e($semesterOption) ?></option>
                <?php endforeach; ?>
            </select>
        </form>
        <a class="button" href="admin-add-courses.php"><span aria-hidden="true">＋</span> Add Courses</a>
    </div>

    <div class="summary">
        <div class="summary-card"><span>Total Courses</span><strong><?= count($courses) ?></strong></div>
        <div class="summary-card"><span>Assigned Lecturers</span><strong><?= $assignedCount ?></strong></div>
        <div class="summary-card"><span>Unassigned Courses</span><strong><?= $unassignedCount ?></strong></div>
    </div>

    <section class="panel">
        <div class="course-list-heading"><h2><?= $courseView === 'muted' ? 'Muted Courses' : 'Course List' ?> — <?= e($selectedSemester) ?></h2>
            <div class="course-view-tabs"><a class="button <?= $courseView === 'active' ? '' : 'secondary' ?>" href="admin-all-courses.php?semester=<?= urlencode($selectedSemester) ?>&view=active">Offered Courses</a><a class="button <?= $courseView === 'muted' ? '' : 'secondary' ?>" href="admin-all-courses.php?semester=<?= urlencode($selectedSemester) ?>&view=muted">Muted Courses</a></div></div>
        <?php if ($courses): ?>
            <div class="course-filter-search-row">
                <form class="department-filter" method="get" action="admin-all-courses.php" onsubmit="return false;">
                    <label for="departmentFilter">Faculty</label>
                    <select id="departmentFilter" aria-label="Filter courses by faculty">
                        <option value="">All faculties</option>
                        <?php foreach ($departmentOptions as $departmentOption): ?>
                            <option value="<?= e($departmentOption) ?>"><?= e($departmentOption) ?></option>
                        <?php endforeach; ?>
                    </select>
                </form>
                <div class="course-search" id="courseSearchArea">
                    <label for="courseSearchInput">Search <?= $courseView === 'muted' ? 'muted' : 'offered' ?> courses</label>
                    <input type="search" id="courseSearchInput" class="course-search-input" placeholder="Start typing a course code or name..." autocomplete="off" aria-autocomplete="list" aria-controls="courseSearchSuggestions">
                    <div class="course-suggestions" id="courseSearchSuggestions" role="listbox"></div>
                </div>
            </div>
        <?php endif; ?>
        <?php if (!$courses): ?>
            <div class="empty">No courses have been added yet.</div>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Course Details</th><th>Faculty / Batch / Course Type</th><th>Credits</th><th>Course Capacity</th><th>Assigned Lecturer</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>
                    <?php foreach ($courses as $course): ?>
                        <tr id="course-row-<?= (int)$course['course_id'] ?>" data-course-search="<?= e(strtolower($course['course_code'] . ' ' . $course['course_name'])) ?>" data-course-department="<?= e($course['department'] ?? '') ?>" data-course-id="<?= (int)$course['course_id'] ?>" data-course-details="<?= e(json_encode(['course_id'=>(int)$course['course_id'],'course_code'=>$course['course_code'],'course_name'=>$course['course_name'],'department'=>$course['department'] ?? '—','term_number'=>$course['term_number'] ?? null,'batch'=>$course['batch'] ?? null,'education'=>$course['education'] ?? null,'term_parity'=>$course['term_parity'] ?? null,'course_type'=>$course['course_type'] ?? null,'credits'=>$course['credits'] ?? '—','student_capacity'=>$course['student_capacity'] ?? null,'semester'=>$selectedSemester,'lecturer_name'=>$course['lecturer_name'] ?? 'Not assigned','lecturer_username'=>$course['lecturer_username'] ?? '—','lecturer_email'=>$course['lecturer_email'] ?? '—','assigned'=>!empty($course['assigned_user_id']),'muted'=>!empty($course['is_muted']),'allocations'=>$allocationsByCourse[(string)$course['course_id']] ?? []], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT)) ?>">
                            <td><button type="button" class="course-detail-button" data-open-course><span class="course-code"><?= e($course['course_code']) ?></span><span class="course-name"><?= e($course['course_name']) ?></span><span class="course-open-hint">View details</span></button></td>
                            <td class="course-classification-info">
                                <strong><?= e($course['department'] ?: 'Faculty not set') ?></strong>
                                <span><?= e($course['batch'] ?: 'Batch not set') ?></span>
                                <span><?= e($course['course_type'] ?: 'Course type not set') ?></span>
                            </td>
                            <td><?= e($course['credits'] ?? '—') ?></td>
                            <td><?= !empty($course['student_capacity']) ? e($course['student_capacity']) . ' students' : '<span class="lecturer-detail">Not set</span>' ?></td>
                            <td>
                                <?php if (!empty($course['assigned_user_id'])): ?>
                                    <span class="assigned-name"><?= e($course['lecturer_name'] ?? 'Lecturer') ?></span>
                                    <span class="lecturer-detail"><?= e($course['lecturer_username'] ?? '') ?><?= !empty($course['lecturer_email']) ? ' · ' . e($course['lecturer_email']) : '' ?></span>
                                <?php else: ?>
                                    <span class="lecturer-detail">Not assigned</span>
                                <?php endif; ?>
                            </td>
                            <td><span class="status <?= !empty($course['assigned_user_id']) ? 'assigned' : 'unassigned' ?>"><?= !empty($course['assigned_user_id']) ? 'Assigned' : 'Unassigned' ?></span><?php if (!empty($course['is_muted'])): ?><span class="status muted-status">Muted</span><?php endif; ?></td>
                            <td>
                                <?php if (empty($course['assigned_user_id']) && empty($course['is_muted'])): ?>
                                    <button type="button" class="button assign js-open-lecturer-modal" data-course-id="<?= (int)$course['course_id'] ?>" data-course-name="<?= e($course['course_code'] . ' — ' . $course['course_name']) ?>" data-change="0">Assign Lecturer</button>
                                <?php elseif (!empty($course['assigned_user_id']) && empty($course['is_muted'])): ?>
                                    <button type="button" class="button assign js-open-lecturer-modal" data-course-id="<?= (int)$course['course_id'] ?>" data-course-name="<?= e($course['course_code'] . ' — ' . $course['course_name']) ?>" data-change="1">Change Lecturer</button>
                                <?php elseif (!empty($course['assigned_user_id'])): ?>
                                    <span class="lecturer-detail">Muted offering</span>
                                <?php else: ?>
                                    <span class="lecturer-detail">Muted offering</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</main>

<div class="modal-backdrop" id="courseDetailsModal" role="dialog" aria-modal="true" aria-labelledby="courseDetailsTitle">
    <div class="modal course-details-modal">
        <div class="modal-head"><div><h2 id="courseDetailsTitle">Course Details</h2><p class="lecturer-detail">Full course information and offering controls</p></div><div class="course-modal-head-actions"><div id="courseEditButtonWrap"><button type="button" class="button" id="editCourseButton">Edit</button></div><button type="button" class="close" onclick="closeCourseDetails()" aria-label="Close">×</button></div></div>
        <form method="POST" action="admin-all-courses.php?semester=<?= urlencode($selectedSemester) ?>&view=<?= e($courseView) ?>" id="courseDetailsEditForm">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="action" value="update_course_details">
            <input type="hidden" name="course_id" id="courseEditId" value="">
            <input type="hidden" name="semester" value="<?= e($selectedSemester) ?>">
            <input type="hidden" name="return_view" value="<?= e($courseView) ?>">
            <datalist id="courseDepartmentSuggestions">
                <?php foreach ($departmentOptions as $departmentOption): ?>
                    <option value="<?= e($departmentOption) ?>"></option>
                <?php endforeach; ?>
            </datalist>
            <div class="course-details-grid" id="courseDetailsGrid"></div>
            <div class="course-edit-actions" id="courseEditActions">
                <button type="submit" class="button assign">Save Changes</button>
                <button type="button" class="button cancel" id="cancelCourseEdit">Cancel</button>
            </div>
        </form>
        <form method="POST" action="admin-all-courses.php?semester=<?= urlencode($selectedSemester) ?>&view=<?= e($courseView) ?>" class="capacity-editor" onsubmit="return confirm('Save this course capacity for the selected semester?')" style="margin-top:18px;padding:15px;border:1px solid #dce4ec;border-radius:8px;background:#f8fafc;display:flex;align-items:end;gap:12px;flex-wrap:wrap">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="action" value="update_course_capacity"><input type="hidden" name="course_id" id="courseCapacityId" value=""><input type="hidden" name="semester" value="<?= e($selectedSemester) ?>"><input type="hidden" name="return_view" value="<?= e($courseView) ?>">
            <div style="flex:1;min-width:180px"><label for="courseCapacityInput" style="display:block;font-weight:bold;margin-bottom:7px">Course Capacity (Students)</label><input type="number" id="courseCapacityInput" name="student_capacity" min="1" max="10000" step="1" required style="width:100%;padding:11px;border:1px solid #cbd5df;border-radius:7px;font:inherit" placeholder="e.g. 80"><small class="lecturer-detail">Admin sets the expected enrollment for this semester offering.</small></div>
            <button type="submit" class="button assign">Save Capacity</button>
        </form>
        <div class="modal-footer course-detail-actions">
            <form method="POST" action="admin-all-courses.php?semester=<?= urlencode($selectedSemester) ?>&view=<?= e($courseView) ?>" id="courseMuteForm" onsubmit="return confirmCourseMute()">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="action" id="courseMuteAction" value="mute_course"><input type="hidden" name="course_id" id="courseActionId" value=""><input type="hidden" name="semester" value="<?= e($selectedSemester) ?>"><input type="hidden" name="return_view" value="<?= e($courseView) ?>"><button type="submit" class="button secondary" id="courseMuteButton">Mute</button>
            </form>
            <form method="POST" action="admin-all-courses.php?semester=<?= urlencode($selectedSemester) ?>&view=<?= e($courseView) ?>" id="courseDeleteForm" onsubmit="return confirmCourseDelete()">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="action" value="delete_course"><input type="hidden" name="course_id" id="courseDeleteId" value=""><input type="hidden" name="semester" value="<?= e($selectedSemester) ?>"><button type="submit" class="button delete">Delete</button>
            </form>
            <button type="button" class="button secondary" onclick="closeCourseDetails()">Close</button>
        </div>
    </div>
</div>

<div class="modal-backdrop" id="assignModal" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
    <div class="modal">
        <div class="modal-head">
            <div><h2 id="modalTitle">Assign Lecturer</h2><p id="modalCourseName" class="lecturer-detail"></p></div>
            <button type="button" class="close" onclick="closeAssignModal()" aria-label="Close">×</button>
        </div>
        <p class="lecturer-detail" id="lecturerModalHelp" style="font-size:14px;margin:0 0 12px">Lecturers from this course’s faculty are listed below. Search by name, username, or email, then select <strong>Assign</strong>.</p>
        <input type="search" class="search" id="lecturerSearch" placeholder="Search by name, username, or email..." autocomplete="off">
        <div class="lecturer-list" id="lecturerList">
            <?php if (!$lecturers): ?>
                <div class="no-results">No lecturer accounts with a faculty are registered yet.</div>
            <?php else: ?>
                <?php foreach ($lecturers as $lecturer): ?>
                    <div class="lecturer-option" data-department="<?= e($lecturer['department']) ?>" data-search="<?= e(strtolower($lecturer['full_name'] . ' ' . $lecturer['username'] . ' ' . ($lecturer['email'] ?? '') . ' ' . $lecturer['department'])) ?>">
                        <div class="lecturer-info">
                            <strong><?= e($lecturer['full_name']) ?></strong>
                            <span>Faculty: <?= e($lecturer['department']) ?></span>
                            <span>Username: <?= e($lecturer['username']) ?></span>
                            <span>Email: <?= e($lecturer['email'] ?? 'Not provided') ?></span>
                        </div>
                        <form method="POST" action="admin-all-courses.php?semester=<?= urlencode($selectedSemester) ?>">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="action" value="assign_lecturer">
                            <input type="hidden" name="course_id" class="modal-course-id" value="">
                            <input type="hidden" name="lecturer_id" value="<?= (int)$lecturer['user_id'] ?>">
                            <input type="hidden" name="semester" value="<?= e($selectedSemester) ?>">
                            <button type="submit" class="button assign" onclick="return confirmLecturerSelection(this)">Assign</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <div class="modal-footer"><button type="button" class="button secondary" onclick="closeAssignModal()">Cancel</button></div>
    </div>
</div>

<script>
// Course details popup and offering controls.
const courseDetailsModal = document.getElementById('courseDetailsModal');
let activeCourseDetails = null;
function openCourseDetails(row) {
    if (!row) return;
    try { activeCourseDetails = JSON.parse(row.dataset.courseDetails || '{}'); } catch (_) { return; }
    const c = activeCourseDetails;
    document.getElementById('courseDetailsTitle').textContent = c.course_code + ' — Course Details';
    const fields = [
        {label:'Course ID', value:c.course_id},
        {label:'Course Code', value:c.course_code, name:'course_code', required:true},
        {label:'Course Name', value:c.course_name, name:'course_name', required:true},
        {label:'Faculty', value:c.department, name:'department', type:'faculty', required:true},
        {label:'Academic Semester', value:c.term_number, name:'term_number', type:'semester'},
        {label:'Batch', value:c.batch, name:'batch', type:'batch'},
        {label:'Education', value:c.education, name:'education', maxLength:150},
        {label:'Semester Parity (calculated automatically)', value:c.term_parity},
        {label:'Course Type', value:c.course_type, name:'course_type', required:true},
        {label:'Credits', value:c.credits, name:'credits', type:'number', step:'0.5', required:true},
        {label:'Course Capacity (Students)', value:c.student_capacity},
        {label:'Semester Offering', value:c.semester},
        {label:'Assigned Lecturer', value:c.lecturer_name},
        {label:'Lecturer Username', value:c.lecturer_username},
        {label:'Lecturer Email', value:c.lecturer_email},
        {label:'Offering Status', value:c.muted ? 'Muted (not currently offered)' : 'Currently offered'}
    ];
    const grid = document.getElementById('courseDetailsGrid');
    grid.replaceChildren();
    fields.forEach(field => {
        const item = document.createElement('div'); item.className = 'course-detail-item';
        const labelEl = document.createElement('span'); labelEl.textContent = field.label;
        let valueEl;
        if (field.name) {
            if (field.type === 'faculty' || field.type === 'semester' || field.type === 'batch') {
                // Fixed choices: the six SDU faculties, 1.–6. Semester or Bachelor/Master (both optional).
                valueEl = document.createElement('select');
                valueEl.className = 'course-edit-input';
                const current = field.value == null ? '' : String(field.value);
                const choices = field.type === 'faculty'
                    ? [...document.querySelectorAll('#courseDepartmentSuggestions option')].map(o => [o.value, o.value])
                    : field.type === 'batch'
                        ? [['Bachelor', 'Bachelor'], ['Master', 'Master']]
                        : [1, 2, 3, 4, 5, 6].map(n => [String(n), n + '. Semester']);
                choices.unshift(['', field.type === 'faculty' ? 'Select faculty' : 'Not set']);
                if (current !== '' && !choices.some(([v]) => v === current)) choices.push([current, current]);
                choices.forEach(([v, text]) => valueEl.add(new Option(text, v, false, v === current)));
            } else {
                valueEl = document.createElement('input');
                valueEl.type = field.type || 'text';
                if (field.step) valueEl.step = field.step;
                if (field.name === 'credits') { valueEl.min = '0.5'; valueEl.max = '30'; }
                if (field.maxLength) valueEl.maxLength = field.maxLength;
                valueEl.className = 'course-edit-input';
                valueEl.value = field.value == null ? '' : String(field.value);
            }
            valueEl.name = field.name;
            valueEl.required = Boolean(field.required);
            valueEl.disabled = true;
            valueEl.dataset.courseEditField = '1';
        } else {
            valueEl = document.createElement('strong');
            valueEl.textContent = field.value == null || field.value === '' ? '—' : String(field.value);
        }
        item.append(labelEl, valueEl); grid.appendChild(item);
    });
    document.getElementById('courseEditId').value = c.course_id;
    setCourseEditMode(false);

    // Classroom & Schedule: show every allocation recorded for this course/semester.
    const scheduleItem = document.createElement('div');
    scheduleItem.className = 'course-detail-item course-allocation-item';
    scheduleItem.style.gridColumn = '1 / -1';

    const scheduleLabel = document.createElement('span');
    scheduleLabel.textContent = 'Classroom & Schedule';
    scheduleItem.appendChild(scheduleLabel);

    const allocations = Array.isArray(c.allocations) ? c.allocations : [];
    if (allocations.length === 0) {
        const notAllocated = document.createElement('strong');
        notAllocated.textContent = 'Not allocated yet';
        scheduleItem.appendChild(notAllocated);
    } else {
        const allocationList = document.createElement('div');
        allocationList.className = 'course-allocation-list';

        allocations.forEach(allocation => {
            const allocationRow = document.createElement('div');
            allocationRow.className = 'course-allocation-row';

            const room = document.createElement('strong');
            room.textContent = allocation.room_number ? String(allocation.room_number) : 'Room not specified';

            const building = document.createElement('span');
            const buildingParts = [allocation.building_name, allocation.campus].filter(Boolean);
            building.textContent = buildingParts.length ? buildingParts.join(' · ') : 'Building not specified';

            const day = document.createElement('span');
            day.textContent = allocation.day || 'Day not specified';

            const time = document.createElement('span');
            const slotTimes = {
                morning: '08:00–12:00',
                afternoon: '12:00–16:00'
            };
            time.textContent = slotTimes[String(allocation.slot || '').toLowerCase()] || (allocation.slot || 'Time not specified');

            allocationRow.append(room, building, day, time);
            allocationList.appendChild(allocationRow);
        });
        scheduleItem.appendChild(allocationList);
    }
    grid.appendChild(scheduleItem);

    document.getElementById('courseActionId').value = c.course_id;
    document.getElementById('courseCapacityId').value = c.course_id;
    document.getElementById('courseCapacityInput').value = c.student_capacity == null ? '' : c.student_capacity;
    document.getElementById('courseDeleteId').value = c.course_id;
    document.getElementById('courseMuteAction').value = c.muted ? 'unmute_course' : 'mute_course';
    document.getElementById('courseMuteButton').textContent = c.muted ? 'Unmute' : 'Mute';
    courseDetailsModal.classList.add('open');
    document.body.style.overflow = 'hidden';
}
function closeCourseDetails() { courseDetailsModal.classList.remove('open'); document.body.style.overflow = ''; }
function setCourseEditMode(editing) {
    document.querySelectorAll('#courseDetailsGrid [data-course-edit-field]').forEach(field => field.disabled = !editing);
    document.querySelectorAll('#courseDetailsGrid .course-detail-item').forEach(item => {
        if (item.querySelector('[data-course-edit-field]')) item.classList.toggle('editing', editing);
    });
    document.getElementById('courseEditActions').classList.toggle('visible', editing);
    document.getElementById('courseEditButtonWrap').style.display = editing ? 'none' : 'flex';
    document.getElementById('courseCapacityInput').disabled = editing;
    document.querySelectorAll('#courseMuteForm button, #courseDeleteForm button').forEach(button => button.disabled = editing);
}
document.getElementById('editCourseButton').addEventListener('click', () => setCourseEditMode(true));
document.getElementById('cancelCourseEdit').addEventListener('click', () => {
    if (activeCourseDetails) openCourseDetails(document.getElementById('course-row-' + activeCourseDetails.course_id));
});

function confirmCourseMute() {
    if (!activeCourseDetails) return false;
    const isMuted = activeCourseDetails.muted;
    return confirm((isMuted ? 'Restore ' : 'Mute ') + activeCourseDetails.course_code + (isMuted ? ' to the offered courses list?' : ' for <?= e($selectedSemester) ?>? It will remain stored and can be restored later.'));
}
function confirmCourseDelete() {
    if (!activeCourseDetails) return false;
    return confirm('Permanently delete ' + activeCourseDetails.course_code + ' from the course catalog? Its lecturer assignments, requirements, change requests, offerings, classroom requests, and classroom allocations will also be deleted. Lecturer accounts, classrooms, and other courses will remain. This cannot be undone.');
}
document.querySelectorAll('tr[data-course-details] [data-open-course]').forEach(button => button.addEventListener('click', () => openCourseDetails(button.closest('tr'))));
courseDetailsModal.addEventListener('click', event => { if (event.target === courseDetailsModal) closeCourseDetails(); });

// Course search suggestions: search within the currently selected semester.
const courseSearchInput = document.getElementById('courseSearchInput');
const courseSearchSuggestions = document.getElementById('courseSearchSuggestions');
const courseRows = Array.from(document.querySelectorAll('tbody tr[data-course-search]'));
const departmentFilter = document.getElementById('departmentFilter');
function applyDepartmentFilter() {
    if (!departmentFilter) return;
    const selectedDepartment = departmentFilter.value;
    courseRows.forEach(row => {
        row.hidden = selectedDepartment !== '' && row.dataset.courseDepartment !== selectedDepartment;
    });
}
if (departmentFilter) departmentFilter.addEventListener('change', () => { applyDepartmentFilter(); closeCourseSuggestions(); });
applyDepartmentFilter();
function closeCourseSuggestions() {
    if (courseSearchSuggestions) {
        courseSearchSuggestions.classList.remove('open');
        courseSearchSuggestions.innerHTML = '';
    }
}
function showCourseSuggestions() {
    if (!courseSearchInput || !courseSearchSuggestions) return;
    const query = courseSearchInput.value.trim().toLowerCase();
    courseSearchSuggestions.innerHTML = '';
    if (!query) {
        closeCourseSuggestions();
        return;
    }
    const selectedDepartment = departmentFilter ? departmentFilter.value : '';
    const matches = courseRows.filter(row => (selectedDepartment === '' || row.dataset.courseDepartment === selectedDepartment) && row.dataset.courseSearch.includes(query)).slice(0, 12);
    if (!matches.length) {
        const empty = document.createElement('div');
        empty.className = 'course-search-empty';
        empty.textContent = 'No courses match your search and selected faculty.';
        courseSearchSuggestions.appendChild(empty);
    } else {
        matches.forEach(row => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'course-suggestion';
            button.setAttribute('role', 'option');
            const code = row.querySelector('.course-code')?.textContent || '';
            const name = row.querySelector('.course-name')?.textContent || '';
            const strong = document.createElement('strong');
            strong.textContent = code;
            const span = document.createElement('span');
            span.textContent = name;
            button.append(strong, span);
            button.addEventListener('click', () => {
                closeCourseSuggestions();
                courseSearchInput.value = code + ' — ' + name;
                row.scrollIntoView({ behavior: 'smooth', block: 'center' });
                row.classList.remove('course-row-highlight');
                void row.offsetWidth;
                row.classList.add('course-row-highlight');
                setTimeout(() => row.classList.remove('course-row-highlight'), 2300);
            });
            courseSearchSuggestions.appendChild(button);
        });
    }
    courseSearchSuggestions.classList.add('open');
}
if (courseSearchInput) {
    courseSearchInput.addEventListener('input', showCourseSuggestions);
    courseSearchInput.addEventListener('focus', showCourseSuggestions);
    courseSearchInput.addEventListener('keydown', event => {
        if (event.key === 'Escape') closeCourseSuggestions();
        if (event.key === 'Enter') {
            const firstSuggestion = courseSearchSuggestions.querySelector('.course-suggestion');
            if (firstSuggestion) { event.preventDefault(); firstSuggestion.click(); }
        }
    });
    document.addEventListener('click', event => {
        if (!event.target.closest('#courseSearchArea')) closeCourseSuggestions();
    });
}

const assignModal = document.getElementById('assignModal');
const lecturerSearch = document.getElementById('lecturerSearch');
let changingLecturer = false;
let activeCourseDepartment = '';
function openAssignModal(courseId, courseName, isChange = false) {
    changingLecturer = Boolean(isChange);
    const courseRow = document.getElementById('course-row-' + courseId);
    activeCourseDepartment = (courseRow?.dataset.courseDepartment || '').trim();
    document.getElementById('modalTitle').textContent = changingLecturer ? 'Change Lecturer' : 'Assign Lecturer';
    document.getElementById('modalCourseName').textContent = courseName;
    document.getElementById('lecturerModalHelp').innerHTML = changingLecturer
        ? 'Choose the replacement lecturer. Their name, username, and email will be fetched automatically from the lecturer account.'
        : 'Lecturers from this course’s faculty are listed below. Search by name, username, or email, then select <strong>Assign</strong>.';
    document.querySelectorAll('.modal-course-id').forEach(input => input.value = courseId);
    document.querySelectorAll('.lecturer-option form button').forEach(button => {
        button.textContent = changingLecturer ? 'Change to this lecturer' : 'Assign';
    });
    lecturerSearch.value = '';
    filterLecturers();
    assignModal.classList.add('open');
    document.body.style.overflow = 'hidden';
    lecturerSearch.focus();
}
// Explicit globals used by the Assign/Change buttons and popup forms.
window.openAssignModal = openAssignModal;

// Use data attributes and a normal event listener. This avoids HTML attribute
// quoting problems when course names contain quotation marks or apostrophes.
document.querySelectorAll('.js-open-lecturer-modal').forEach(button => {
    button.addEventListener('click', () => {
        const courseId = Number(button.dataset.courseId);
        const courseName = button.dataset.courseName || '';
        const isChange = button.dataset.change === '1';
        if (!Number.isInteger(courseId) || courseId <= 0) {
            alert('Could not identify this course. Please refresh the page and try again.');
            return;
        }
        openAssignModal(courseId, courseName, isChange);
    });
});

function confirmLecturerSelection(button) {
    const lecturerName = button.closest('.lecturer-option')?.querySelector('.lecturer-info strong')?.textContent || 'this lecturer';
    return confirm(changingLecturer
        ? 'Change the course lecturer to ' + lecturerName + ' for <?= e($selectedSemester) ?>?'
        : 'Assign this course to ' + lecturerName + ' for <?= e($selectedSemester) ?>?');
}
window.confirmLecturerSelection = confirmLecturerSelection;
function closeAssignModal() {
    assignModal.classList.remove('open');
    document.body.style.overflow = '';
}
window.closeAssignModal = closeAssignModal;
function filterLecturers() {
    const search = lecturerSearch.value.trim().toLowerCase();
    let shown = 0;
    let inFaculty = 0;
    document.querySelectorAll('.lecturer-option').forEach(option => {
        const sameDepartment = (option.dataset.department || '').trim() === activeCourseDepartment;
        if (sameDepartment) inFaculty++;
        const match = sameDepartment && option.dataset.search.includes(search);
        option.style.display = match ? 'flex' : 'none';
        if (match) shown++;
    });
    let noResults = document.getElementById('lecturerNoResults');
    if (!noResults) {
        noResults = document.createElement('div');
        noResults.id = 'lecturerNoResults';
        noResults.className = 'no-results';
        document.getElementById('lecturerList').appendChild(noResults);
    }
    // Say why the list is empty: no lecturer in this faculty at all, or only no search match.
    noResults.textContent = inFaculty === 0
        ? 'No lecturers belong to ' + (activeCourseDepartment || 'this course’s faculty') + ' yet. Add a lecturer with this faculty under Lecturers List.'
        : 'No lecturers match your search.';
    noResults.style.display = shown ? 'none' : 'block';
}
lecturerSearch.addEventListener('input', filterLecturers);
assignModal.addEventListener('click', event => { if (event.target === assignModal) closeAssignModal(); });
document.addEventListener('keydown', event => { if (event.key === 'Escape') { closeAssignModal(); closeCourseDetails(); } });
</script>
</body>
</html>