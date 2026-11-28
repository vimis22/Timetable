<?php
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

/* Semester list comes from course offerings, so unassigned courses are included too. */
function canonicalSemester(string $value): string {
    $value = trim($value);
    if (preg_match('/^(autumn|fall)(?:\s*[- ]?f)?\s*[- ]?(\d{2})$/i', $value, $m)) return 'Autumn-F' . $m[2];
    if (preg_match('/^winter(?:\s*[- ]?e)?\s*[- ]?(\d{2})$/i', $value, $m)) return 'Winter-E' . $m[1];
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
if (empty($semesterOptions)) $semesterOptions = ['Autumn-F26'];

$requestedSemester = canonicalSemester(trim($_GET['semester'] ?? 'Autumn-F26'));
$selectedSemester = in_array($requestedSemester, $semesterOptions, true) ? $requestedSemester : ($semesterOptions[0] ?? 'Autumn-F26');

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
            $courseLock = $pdo->prepare("SELECT course_id FROM courses WHERE course_id = ? FOR UPDATE");
            $courseLock->execute([$courseId]);
            if (!$courseLock->fetchColumn()) {
                throw new RuntimeException('The selected course could not be found.');
            }

            // A course may only be assigned in a semester where it is offered.
            $offeringCheck = $pdo->prepare("SELECT 1 FROM course_offerings WHERE course_id = ? AND is_muted = FALSE AND (CASE WHEN semester ~* '^(autumn|fall)([ -]?f)?[ -]?[0-9]{2}$' THEN 'Autumn-F' || right(semester,2) WHEN semester ~* '^winter([ -]?e)?[ -]?[0-9]{2}$' THEN 'Winter-E' || right(semester,2) ELSE semester END) = ? LIMIT 1");
            $offeringCheck->execute([$courseId, $selectedSemester]);
            if (!$offeringCheck->fetchColumn()) {
                throw new RuntimeException('This course is not listed as offered in the selected semester.');
            }

            $lecturerCheck = $pdo->prepare("SELECT user_id FROM users WHERE user_id = ? AND role_id = 2");
            $lecturerCheck->execute([$lecturerId]);
            if (!$lecturerCheck->fetchColumn()) {
                throw new RuntimeException('Please choose an existing lecturer account.');
            }

            $existingAssignment = $pdo->prepare("SELECT user_id FROM lecturer_courses WHERE course_id = ? AND (CASE WHEN semester ~* '^(autumn|fall)([ -]?f)?[ -]?[0-9]{2}$' THEN 'Autumn-F' || right(semester,2) WHEN semester ~* '^winter([ -]?e)?[ -]?[0-9]{2}$' THEN 'Winter-E' || right(semester,2) ELSE semester END) = ? LIMIT 1");
            $existingAssignment->execute([$courseId, $selectedSemester]);
            $existingLecturer = $existingAssignment->fetchColumn();

            if ($existingLecturer !== false) {
                throw new RuntimeException('This course has already been assigned to a lecturer for the selected semester.');
            }

            $insert = $pdo->prepare("INSERT INTO lecturer_courses (user_id, course_id, semester) VALUES (?, ?, ?)");
            $insert->execute([$lecturerId, $courseId, $selectedSemester]);

            $pdo->commit();
            $_SESSION['admin_courses_message'] = 'Lecturer successfully assigned to the course.';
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
            $offeringUpdate = $pdo->prepare("UPDATE course_offerings SET is_muted = ? WHERE course_id = ? AND (CASE WHEN semester ~* '^(autumn|fall)([ -]?f)?[ -]?[0-9]{2}$' THEN 'Autumn-F' || right(semester,2) WHEN semester ~* '^winter([ -]?e)?[ -]?[0-9]{2}$' THEN 'Winter-E' || right(semester,2) ELSE semester END) = ?");
            $targetMutedValue = ($action === 'mute_course') ? 'true' : 'false';
            $offeringUpdate->execute([$targetMutedValue, $courseId, $selectedSemester]);
            $verifyOffering = $pdo->prepare("SELECT is_muted FROM course_offerings WHERE course_id = ? AND (CASE WHEN semester ~* '^(autumn|fall)([ -]?f)?[ -]?[0-9]{2}$' THEN 'Autumn-F' || right(semester,2) WHEN semester ~* '^winter([ -]?e)?[ -]?[0-9]{2}$' THEN 'Winter-E' || right(semester,2) ELSE semester END) = ? LIMIT 1");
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

/* Delete a catalog course only when no lecturer/requirements/requests depend on it. */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_course') {
    $postedToken = $_POST['csrf_token'] ?? '';
    $courseId = filter_var($_POST['course_id'] ?? null, FILTER_VALIDATE_INT);
    $postedSemester = canonicalSemester(trim($_POST['semester'] ?? ''));
    if (!hash_equals($csrfToken, $postedToken)) {
        $_SESSION['admin_courses_message'] = 'The form expired. Please refresh and try again.';
        $_SESSION['admin_courses_message_type'] = 'error';
    } elseif (!$courseId || $postedSemester !== $selectedSemester) {
        $_SESSION['admin_courses_message'] = 'Invalid course or semester selection.';
        $_SESSION['admin_courses_message_type'] = 'error';
    } else {
        try {
            $pdo->beginTransaction();
            $lock = $pdo->prepare("SELECT course_id, course_code FROM courses WHERE course_id = ? FOR UPDATE");
            $lock->execute([$courseId]);
            $courseToDelete = $lock->fetch(PDO::FETCH_ASSOC);
            if (!$courseToDelete) throw new RuntimeException('Course not found.');

            $checks = [
                'lecturer_courses' => 'SELECT 1 FROM lecturer_courses WHERE course_id = ? LIMIT 1',
                'course_requirements' => 'SELECT 1 FROM course_requirements WHERE course_id = ? LIMIT 1',
                'requirement_change_requests' => 'SELECT 1 FROM requirement_change_requests WHERE course_id = ? LIMIT 1'
            ];
            foreach ($checks as $table => $sql) {
                $check = $pdo->prepare($sql);
                $check->execute([$courseId]);
                if ($check->fetchColumn()) {
                    throw new RuntimeException('Cannot delete ' . $courseToDelete['course_code'] . ' because it has lecturer assignments, requirements, or change requests.');
                }
            }

            $deleteOffering = $pdo->prepare("DELETE FROM course_offerings WHERE course_id = ?");
            $deleteOffering->execute([$courseId]);
            $deleteCourse = $pdo->prepare("DELETE FROM courses WHERE course_id = ?");
            $deleteCourse->execute([$courseId]);
            $pdo->commit();
            $_SESSION['admin_courses_message'] = 'Course ' . $courseToDelete['course_code'] . ' was deleted from the catalog.';
            $_SESSION['admin_courses_message_type'] = 'success';
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $_SESSION['admin_courses_message'] = $e instanceof RuntimeException ? $e->getMessage() : 'Course could not be deleted. Check whether another table references it.';
            $_SESSION['admin_courses_message_type'] = 'error';
        }
    }
    header('Location: admin-all-courses.php?semester=' . urlencode($selectedSemester));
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
        c.credits,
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
        WHEN lc.semester ~* '^(autumn|fall)([ -]?f)?[ -]?[0-9]{2}$' THEN 'Autumn-F' || right(lc.semester, 2)
        WHEN lc.semester ~* '^winter([ -]?e)?[ -]?[0-9]{2}$' THEN 'Winter-E' || right(lc.semester, 2)
        ELSE lc.semester END)
       = (CASE
        WHEN co.semester ~* '^(autumn|fall)([ -]?f)?[ -]?[0-9]{2}$' THEN 'Autumn-F' || right(co.semester, 2)
        WHEN co.semester ~* '^winter([ -]?e)?[ -]?[0-9]{2}$' THEN 'Winter-E' || right(co.semester, 2)
        ELSE co.semester END)
    LEFT JOIN users u ON u.user_id = lc.user_id
    WHERE (CASE
        WHEN co.semester ~* '^(autumn|fall)([ -]?f)?[ -]?[0-9]{2}$' THEN 'Autumn-F' || right(co.semester, 2)
        WHEN co.semester ~* '^winter([ -]?e)?[ -]?[0-9]{2}$' THEN 'Winter-E' || right(co.semester, 2)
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

/* Lecturer directory for the assignment popup */
$lecturersStmt = $pdo->query("
    SELECT user_id, full_name, username, email
    FROM users
    WHERE role_id = 2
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
.panel{padding:20px;margin-bottom:20px}.panel h2{margin:0 0 16px;color:#183153}.course-list-heading{display:flex;justify-content:space-between;align-items:center;gap:15px;flex-wrap:wrap;margin-bottom:15px}.course-list-heading h2{margin:0}.course-view-tabs{display:flex;gap:8px;flex-wrap:wrap}.course-detail-button{display:block;text-align:left;border:0;background:transparent;padding:0;cursor:pointer;font:inherit}.course-detail-button:hover .course-code{text-decoration:underline}.course-open-hint{display:block;font-size:11px;color:#176c45;margin-top:5px}.muted-status{background:#e9e9ed;color:#555;margin-top:6px}.course-details-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.course-detail-item{border:1px solid #e1e7ee;border-radius:8px;padding:13px}.course-detail-item span{display:block;color:#66717d;font-size:12px;margin-bottom:5px}.course-detail-item strong{color:#183153;overflow-wrap:anywhere}.course-detail-actions{align-items:center}.course-detail-actions form{margin:0}.course-search{position:relative;margin:0 0 18px;max-width:620px}.course-search label{margin-bottom:8px}.course-search-input{width:100%;padding:12px 14px;border:1px solid #cbd5df;border-radius:7px;background:#fff}.course-suggestions{display:none;position:absolute;top:100%;left:0;right:0;z-index:30;background:#fff;border:1px solid #cbd5df;border-radius:7px;box-shadow:0 8px 22px rgba(0,0,0,.12);max-height:300px;overflow-y:auto}.course-suggestions.open{display:block}.course-suggestion{display:block;width:100%;text-align:left;padding:11px 14px;border:0;border-bottom:1px solid #edf1f5;background:#fff;color:#183153;cursor:pointer;font:inherit}.course-suggestion:last-child{border-bottom:0}.course-suggestion:hover,.course-suggestion:focus{background:#eef5fb;outline:none}.course-suggestion strong{display:block}.course-suggestion span{display:block;font-size:13px;color:#66717d;margin-top:3px}.course-search-empty{padding:12px 14px;color:#66717d;font-size:14px}.course-row-highlight{animation:courseHighlight 2.2s ease-out}@keyframes courseHighlight{0%,35%{background:#fff1b8}100%{background:transparent}}.table-wrap{overflow-x:auto}table{width:100%;border-collapse:collapse;min-width:900px}th,td{text-align:left;padding:13px 11px;border-bottom:1px solid #e4eaf0;vertical-align:middle}th{background:#183153;color:white;font-size:13px}tbody tr:hover{background:#f8fafc}.course-code{font-weight:bold;color:#183153}.course-name{display:block;color:#66717d;font-size:13px;margin-top:4px}.assigned-name{font-weight:bold}.lecturer-detail{display:block;color:#66717d;font-size:12px;margin-top:4px;line-height:1.4}.status{display:inline-block;padding:6px 10px;border-radius:20px;font-size:12px;font-weight:bold}.status.assigned{background:#e4f4eb;color:#176c45}.status.unassigned{background:#fff2d9;color:#865c10}.empty{padding:25px;text-align:center;color:#66717d}
.message{padding:13px 16px;border-radius:7px;margin-bottom:18px}.message.success{background:#e4f4eb;color:#176c45}.message.error{background:#fde8e8;color:#9a2828}
.modal-backdrop{display:none;position:fixed;inset:0;background:rgba(12,25,42,.62);z-index:1000;padding:20px;overflow-y:auto;align-items:center;justify-content:center}.modal-backdrop.open{display:flex}.modal{background:white;width:min(760px,100%);max-height:calc(100vh - 40px);max-height:calc(100dvh - 40px);overflow-y:auto;border-radius:12px;padding:24px;box-shadow:0 15px 45px #0003}.modal-head{display:flex;justify-content:space-between;align-items:start;gap:15px;border-bottom:1px solid #e4eaf0;padding-bottom:15px;margin-bottom:18px}.modal-head h2{margin:0;color:#183153}.close{border:0;background:#edf2f7;color:#183153;border-radius:7px;width:38px;height:38px;font-size:24px;cursor:pointer;flex-shrink:0}.search{width:100%;padding:12px 14px;border:1px solid #cbd5df;border-radius:7px;margin-bottom:15px}.lecturer-list{display:grid;gap:10px}.lecturer-option{border:1px solid #dce4ec;border-radius:9px;padding:14px;display:flex;justify-content:space-between;align-items:center;gap:15px}.lecturer-option:hover{background:#f8fafc}.lecturer-info strong{display:block;color:#183153;margin-bottom:5px}.lecturer-info span{display:block;color:#66717d;font-size:13px;line-height:1.5}.modal-footer{display:flex;justify-content:flex-end;gap:10px;margin-top:20px;padding-top:15px;border-top:1px solid #e4eaf0}.no-results{padding:20px;text-align:center;color:#66717d}
@media(max-width:850px){.sidebar{width:100%;height:auto;position:relative}.sidebar a{display:inline-block}.main{margin-left:0;padding:15px}.summary{grid-template-columns:1fr}.topbar{padding:18px}}
@media(max-width:550px){.lecturer-option{align-items:flex-start;flex-direction:column}.modal-footer{flex-direction:column}.modal-footer .button{width:100%}.course-details-grid{grid-template-columns:1fr}.course-detail-actions form{width:100%}.course-detail-actions form button{width:100%}}
</style>
</head>
<body>
<aside class="sidebar">
    <h2>SDU Admin</h2>
    <a class="nav" href="admin_dashboard.php">Dashboard</a>
    <a class="nav active" href="admin-all-courses.php">All Courses</a>
    <a class="nav" href="admin-change-requests.php">Change Requests</a>
    <a class="nav" href="logout.php">Logout</a>
</aside>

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
            <div class="course-search" id="courseSearchArea">
                <label for="courseSearchInput">Search <?= $courseView === 'muted' ? 'muted' : 'offered' ?> courses</label>
                <input type="search" id="courseSearchInput" class="course-search-input" placeholder="Start typing a course code or name..." autocomplete="off" aria-autocomplete="list" aria-controls="courseSearchSuggestions">
                <div class="course-suggestions" id="courseSearchSuggestions" role="listbox"></div>
            </div>
        <?php endif; ?>
        <?php if (!$courses): ?>
            <div class="empty">No courses have been added yet.</div>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Course Details</th><th>Department</th><th>Credits</th><th>Assigned Lecturer</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>
                    <?php foreach ($courses as $course): ?>
                        <tr id="course-row-<?= (int)$course['course_id'] ?>" data-course-search="<?= e(strtolower($course['course_code'] . ' ' . $course['course_name'])) ?>" data-course-id="<?= (int)$course['course_id'] ?>" data-course-details="<?= e(json_encode(['course_id'=>(int)$course['course_id'],'course_code'=>$course['course_code'],'course_name'=>$course['course_name'],'department'=>$course['department'] ?? '—','credits'=>$course['credits'] ?? '—','semester'=>$selectedSemester,'lecturer_name'=>$course['lecturer_name'] ?? 'Not assigned','lecturer_username'=>$course['lecturer_username'] ?? '—','lecturer_email'=>$course['lecturer_email'] ?? '—','assigned'=>!empty($course['assigned_user_id']),'muted'=>!empty($course['is_muted'])], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT)) ?>">
                            <td><button type="button" class="course-detail-button" data-open-course><span class="course-code"><?= e($course['course_code']) ?></span><span class="course-name"><?= e($course['course_name']) ?></span><span class="course-open-hint">View details</span></button></td>
                            <td><?= e($course['department'] ?? '—') ?></td>
                            <td><?= e($course['credits'] ?? '—') ?></td>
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
                                    <button type="button" class="button assign" onclick="openAssignModal(<?= (int)$course['course_id'] ?>, <?= json_encode($course['course_code'] . ' — ' . $course['course_name'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>)">Assign Lecturer</button>
                                <?php elseif (!empty($course['assigned_user_id'])): ?>
                                    <span class="lecturer-detail">Already assigned</span>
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
        <div class="modal-head"><div><h2 id="courseDetailsTitle">Course Details</h2><p class="lecturer-detail">Full course information and offering controls</p></div><button type="button" class="close" onclick="closeCourseDetails()" aria-label="Close">×</button></div>
        <div class="course-details-grid" id="courseDetailsGrid"></div>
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
        <p class="lecturer-detail" style="font-size:14px;margin:0 0 12px">Search the lecturer directory and select <strong>Assign</strong>. The course will be assigned to this lecturer for <?= e($selectedSemester) ?>.</p>
        <input type="search" class="search" id="lecturerSearch" placeholder="Search by name, username, or email..." autocomplete="off">
        <div class="lecturer-list" id="lecturerList">
            <?php if (!$lecturers): ?>
                <div class="no-results">No lecturer accounts were found.</div>
            <?php else: ?>
                <?php foreach ($lecturers as $lecturer): ?>
                    <div class="lecturer-option" data-search="<?= e(strtolower($lecturer['full_name'] . ' ' . $lecturer['username'] . ' ' . ($lecturer['email'] ?? ''))) ?>">
                        <div class="lecturer-info">
                            <strong><?= e($lecturer['full_name']) ?></strong>
                            <span>Username: <?= e($lecturer['username']) ?></span>
                            <span>Email: <?= e($lecturer['email'] ?? 'Not provided') ?></span>
                            <span>Lecturer ID: <?= (int)$lecturer['user_id'] ?></span>
                        </div>
                        <form method="POST" action="admin-all-courses.php?semester=<?= urlencode($selectedSemester) ?>">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="action" value="assign_lecturer">
                            <input type="hidden" name="course_id" class="modal-course-id" value="">
                            <input type="hidden" name="lecturer_id" value="<?= (int)$lecturer['user_id'] ?>">
                            <input type="hidden" name="semester" value="<?= e($selectedSemester) ?>">
                            <button type="submit" class="button assign" onclick="return confirm('Assign this lecturer to the selected course for <?= e($selectedSemester) ?>?')">Assign</button>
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
        ['Course ID', c.course_id], ['Course Code', c.course_code], ['Course Name', c.course_name],
        ['Department', c.department], ['Credits', c.credits], ['Semester Offering', c.semester],
        ['Assigned Lecturer', c.lecturer_name], ['Lecturer Username', c.lecturer_username],
        ['Lecturer Email', c.lecturer_email], ['Offering Status', c.muted ? 'Muted (not currently offered)' : 'Currently offered']
    ];
    const grid = document.getElementById('courseDetailsGrid');
    grid.replaceChildren();
    fields.forEach(([label, value]) => {
        const item = document.createElement('div'); item.className = 'course-detail-item';
        const labelEl = document.createElement('span'); labelEl.textContent = label;
        const valueEl = document.createElement('strong'); valueEl.textContent = value == null || value === '' ? '—' : String(value);
        item.append(labelEl, valueEl); grid.appendChild(item);
    });
    document.getElementById('courseActionId').value = c.course_id;
    document.getElementById('courseDeleteId').value = c.course_id;
    document.getElementById('courseMuteAction').value = c.muted ? 'unmute_course' : 'mute_course';
    document.getElementById('courseMuteButton').textContent = c.muted ? 'Unmute' : 'Mute';
    courseDetailsModal.classList.add('open');
    document.body.style.overflow = 'hidden';
}
function closeCourseDetails() { courseDetailsModal.classList.remove('open'); document.body.style.overflow = ''; }
function confirmCourseMute() {
    if (!activeCourseDetails) return false;
    const isMuted = activeCourseDetails.muted;
    return confirm((isMuted ? 'Restore ' : 'Mute ') + activeCourseDetails.course_code + (isMuted ? ' to the offered courses list?' : ' for <?= e($selectedSemester) ?>? It will remain stored and can be restored later.'));
}
function confirmCourseDelete() {
    if (!activeCourseDetails) return false;
    return confirm('Permanently delete ' + activeCourseDetails.course_code + ' from the course catalog? This is irreversible and will be blocked if related assignments, requirements, or change requests exist.');
}
document.querySelectorAll('tr[data-course-details] [data-open-course]').forEach(button => button.addEventListener('click', () => openCourseDetails(button.closest('tr'))));
courseDetailsModal.addEventListener('click', event => { if (event.target === courseDetailsModal) closeCourseDetails(); });

// Course search suggestions: search within the currently selected semester.
const courseSearchInput = document.getElementById('courseSearchInput');
const courseSearchSuggestions = document.getElementById('courseSearchSuggestions');
const courseRows = Array.from(document.querySelectorAll('tbody tr[data-course-search]'));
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
    const matches = courseRows.filter(row => row.dataset.courseSearch.includes(query)).slice(0, 12);
    if (!matches.length) {
        const empty = document.createElement('div');
        empty.className = 'course-search-empty';
        empty.textContent = 'No courses match your search in this semester.';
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
function openAssignModal(courseId, courseName) {
    document.getElementById('modalCourseName').textContent = courseName;
    document.querySelectorAll('.modal-course-id').forEach(input => input.value = courseId);
    lecturerSearch.value = '';
    filterLecturers();
    assignModal.classList.add('open');
    document.body.style.overflow = 'hidden';
    lecturerSearch.focus();
}
function closeAssignModal() {
    assignModal.classList.remove('open');
    document.body.style.overflow = '';
}
function filterLecturers() {
    const search = lecturerSearch.value.trim().toLowerCase();
    let shown = 0;
    document.querySelectorAll('.lecturer-option').forEach(option => {
        const match = option.dataset.search.includes(search);
        option.style.display = match ? 'flex' : 'none';
        if (match) shown++;
    });
    let noResults = document.getElementById('lecturerNoResults');
    if (!noResults) {
        noResults = document.createElement('div');
        noResults.id = 'lecturerNoResults';
        noResults.className = 'no-results';
        noResults.textContent = 'No lecturers match your search.';
        document.getElementById('lecturerList').appendChild(noResults);
    }
    noResults.style.display = shown ? 'none' : 'block';
}
lecturerSearch.addEventListener('input', filterLecturers);
assignModal.addEventListener('click', event => { if (event.target === assignModal) closeAssignModal(); });
document.addEventListener('keydown', event => { if (event.key === 'Escape') { closeAssignModal(); closeCourseDetails(); } });
</script>
</body>
</html>
