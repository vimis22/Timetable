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

if (empty($_SESSION['admin_add_course_csrf'])) {
    $_SESSION['admin_add_course_csrf'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['admin_add_course_csrf'];
$adminName = $_SESSION['full_name'] ?? 'Administrator';
$message = '';
$messageType = '';
$courseCode = '';
$courseName = '';
$department = '';
$termNumber = '';
$batch = '';
$education = '';
$batchOptions = ['Bachelor', 'Master'];
$courseType = '';
$departmentOptions = ['SDU-TEK', 'SDU-HUM', 'SDU-SUND', 'SDU-NAT', 'SDU-SAMF', 'SDU-BS'];
$credits = '';
$studentCapacity = '';
$semesterInput = '';
$selectedTerm = 'Autumn';
$selectedYear = (string)date('y');

function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/* Store semester codes as Autumn-E26 (Autumn / Winter) or Spring-F27 (Spring / Summer): E = efterår, F = forår. */
function makeSemesterCode(string $termInput, string $yearInput): ?string {
    $termInput = strtolower(trim($termInput));
    $term = in_array($termInput, ['autumn', 'fall', 'autumn/fall', 'autumn/winter'], true) ? 'Autumn'
        : (in_array($termInput, ['spring', 'winter', 'spring/summer'], true) ? 'Spring' : null);
    if ($term === null || !preg_match('/^\d{2}$/', $yearInput)) return null;
    $letter = $term === 'Spring' ? 'F' : 'E';
    return $term . '-' . $letter . $yearInput;
}

/* Bulk semester setup: the admin selects which catalog courses will be offered. */
function semesterOrdinal(string $code): ?int {
    if (!preg_match('/^(Autumn-E|Spring-F)(\d{2})$/', $code, $m)) return null;
    $year = 2000 + (int)$m[2];
    $termRank = $m[1] === 'Spring-F' ? 0 : 1;
    return $year * 2 + $termRank;
}
function currentSemesterCode(): string {
    $year = (int)date('y');
    return ((int)date('n') >= 8) ? 'Autumn-E' . sprintf('%02d', $year) : 'Spring-F' . sprintf('%02d', $year);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'bulk_semester_setup') {
    $postedToken = $_POST['csrf_token'] ?? '';
    $term = trim($_POST['bulk_term'] ?? '');
    $year = trim($_POST['bulk_year'] ?? '');
    $semester = makeSemesterCode($term, $year);
    $currentCode = currentSemesterCode();
    $chosenOrdinal = $semester ? semesterOrdinal($semester) : null;
    $currentOrdinal = semesterOrdinal($currentCode);
    $selectedIds = array_values(array_unique(array_filter(array_map('intval', $_POST['offered_course_ids'] ?? []), fn($id) => $id > 0)));
    $postedCapacities = $_POST['offering_capacity'] ?? [];
    if (!is_array($postedCapacities)) $postedCapacities = [];
    $capacityMap = [];
    foreach ($postedCapacities as $rawId => $rawCapacity) {
        $id = filter_var($rawId, FILTER_VALIDATE_INT);
        $capacity = filter_var($rawCapacity, FILTER_VALIDATE_INT);
        if ($id && $capacity !== false && $capacity >= 1 && $capacity <= 10000) $capacityMap[(int)$id] = (int)$capacity;
    }

    if (!hash_equals($csrfToken, $postedToken)) {
        $message = 'The form expired. Please refresh and try again.'; $messageType = 'error';
    } elseif ($semester === null || $chosenOrdinal === null || $chosenOrdinal <= $currentOrdinal) {
        $message = 'Choose an upcoming semester only. Current or past semesters cannot be selected.'; $messageType = 'error';
    } elseif (array_diff($selectedIds, array_keys($capacityMap))) {
        $message = 'Enter a valid student capacity for every selected course.'; $messageType = 'error';
    } else {
        try {
            $pdo->beginTransaction();
            $allStmt = $pdo->query('SELECT course_id FROM courses ORDER BY course_code');
            $allIds = array_map('intval', $allStmt->fetchAll(PDO::FETCH_COLUMN));
            $selectedIds = array_values(array_intersect($selectedIds, $allIds));
            $findOffering = $pdo->prepare("SELECT offering_id FROM course_offerings WHERE course_id = ? AND (CASE WHEN semester ~* '^(autumn|fall)([ -]?[ef])?[ -]?[0-9]{2}$' THEN 'Autumn-E' || right(semester,2) WHEN semester ~* '^(spring|winter)([ -]?[ef])?[ -]?[0-9]{2}$' THEN 'Spring-F' || right(semester,2) ELSE semester END) = ? LIMIT 1");
            $updateOffering = $pdo->prepare("UPDATE course_offerings SET is_muted = ?, student_capacity = COALESCE(?, student_capacity) WHERE offering_id = ?");
            $insertOffering = $pdo->prepare("INSERT INTO course_offerings (course_id, semester, is_muted, student_capacity) VALUES (?, ?, ?, ?)");
            foreach ($allIds as $id) {
                $isOffered = in_array($id, $selectedIds, true);
                $mutedValue = $isOffered ? 'false' : 'true';
                $findOffering->execute([$id, $semester]);
                $offeringId = $findOffering->fetchColumn();
                if ($offeringId) $updateOffering->execute([$mutedValue, $capacityMap[$id] ?? null, (int)$offeringId]);
                else $insertOffering->execute([$id, $semester, $mutedValue, $capacityMap[$id] ?? null]);
            }
            $pdo->commit();
            $_SESSION['admin_add_course_message'] = 'Semester ' . $semester . ' was set up. Selected courses are offered; unselected courses are muted.';
            $_SESSION['admin_add_course_message_type'] = 'success';
            header('Location: admin-all-courses.php?semester=' . urlencode($semester)); exit;
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $message = 'Could not set up the semester. Check the course_offerings table and its unique constraint.'; $messageType = 'error';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') !== 'bulk_semester_setup') {
    $postedToken = $_POST['csrf_token'] ?? '';
    $courseCode = strtoupper(trim($_POST['course_code'] ?? ''));
    $courseName = trim($_POST['course_name'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $termNumber = trim($_POST['term_number'] ?? '');
    $batch = trim($_POST['batch'] ?? '');
    $education = trim(preg_replace('/\s+/u', ' ', (string)($_POST['education'] ?? '')) ?? '');
    $courseType = trim($_POST['course_type'] ?? '');
    $credits = trim($_POST['credits'] ?? '');
    $studentCapacity = trim($_POST['student_capacity'] ?? '');
    $selectedTerm = trim($_POST['term'] ?? 'Autumn');
    $selectedYear = trim($_POST['year'] ?? date('y'));
    $semesterInput = $selectedTerm . ' ' . $selectedYear;
    $semester = makeSemesterCode($selectedTerm, $selectedYear);

    if (!hash_equals($csrfToken, $postedToken)) {
        $message = 'The form expired. Please refresh the page and try again.';
        $messageType = 'error';
    } elseif ($courseCode === '' || $courseName === '' || $department === '' || $termNumber === '' || $batch === '' || $education === '' || $courseType === '' || $credits === '' || $studentCapacity === '' || $semester === null) {
        $message = 'Please fill in all fields and choose a valid period and year.';
        $messageType = 'error';
    } elseif (!preg_match('/^[A-Z0-9][A-Z0-9_-]{1,19}$/', $courseCode)) {
        $message = 'Course code must be 2–20 characters and may contain letters, numbers, hyphens, or underscores.';
        $messageType = 'error';
    } elseif (strlen($courseName) > 200 || strlen($department) > 150) {
        $message = 'Course name or faculty is too long.';
        $messageType = 'error';
    } elseif (!in_array($department, $departmentOptions, true)) {
        $message = 'Please select a valid faculty.';
        $messageType = 'error';
    } elseif (filter_var($termNumber, FILTER_VALIDATE_INT) === false || (int)$termNumber < 1 || (int)$termNumber > 6) {
        $message = 'Choose an academic semester from 1 to 6.';
        $messageType = 'error';
    } elseif (!in_array($batch, $batchOptions, true)) {
        $message = 'Choose Bachelor or Master for the batch.';
        $messageType = 'error';
    } elseif (mb_strlen($education) > 150) {
        $message = 'Education must be 150 characters or fewer.';
        $messageType = 'error';
    } elseif (!in_array($courseType, ['Mandatory', 'Elective'], true)) {
        $message = 'Choose Mandatory or Elective for the course type.';
        $messageType = 'error';
    } elseif (!filter_var($credits, FILTER_VALIDATE_INT) || (int)$credits < 1 || (int)$credits > 60) {
        $message = 'Credits must be a whole number between 1 and 60.';
        $messageType = 'error';
    } elseif (filter_var($studentCapacity, FILTER_VALIDATE_INT) === false || (int)$studentCapacity < 1 || (int)$studentCapacity > 10000) {
        $message = 'Course capacity must be a whole number between 1 and 10,000 students.';
        $messageType = 'error';
    } else {
        try {
            $pdo->beginTransaction();

            // A course code identifies one catalog course across semesters.
            $findCourse = $pdo->prepare("SELECT course_id, course_name, credits FROM courses WHERE UPPER(TRIM(course_code)) = ? LIMIT 1 FOR UPDATE");
            $findCourse->execute([$courseCode]);
            $existingCourse = $findCourse->fetch(PDO::FETCH_ASSOC);

            if ($existingCourse) {
                $sameDetails = trim((string)$existingCourse['course_name']) === $courseName
                    && (int)$existingCourse['credits'] === (int)$credits;
                if (!$sameDetails) {
                    throw new RuntimeException('This course code already exists with different course details. Please use the existing details or choose another course code.');
                }
                $courseId = (int)$existingCourse['course_id'];
                $updateClassification = $pdo->prepare("UPDATE courses SET department = ?, term_number = ?, batch = ?, education = ?, course_type = ? WHERE course_id = ?");
                $updateClassification->execute([$department, (int)$termNumber, $batch, $education, $courseType, $courseId]);
            } else {
                $insertCourse = $pdo->prepare("INSERT INTO courses (course_code, course_name, department, credits, term_number, batch, education, course_type) VALUES (?, ?, ?, ?, ?, ?, ?, ?) RETURNING course_id");
                $insertCourse->execute([$courseCode, $courseName, $department, (int)$credits, (int)$termNumber, $batch, $education, $courseType]);
                $courseId = (int)$insertCourse->fetchColumn();
            }

            // This table records which semester(s) the catalog course is offered in.
            $findOffering = $pdo->prepare("SELECT 1 FROM course_offerings WHERE course_id = ? AND (CASE WHEN semester ~* '^(autumn|fall)([ -]?[ef])?[ -]?[0-9]{2}$' THEN 'Autumn-E' || right(semester,2) WHEN semester ~* '^(spring|winter)([ -]?[ef])?[ -]?[0-9]{2}$' THEN 'Spring-F' || right(semester,2) ELSE semester END) = ? LIMIT 1");
            $findOffering->execute([$courseId, $semester]);
            if ($findOffering->fetchColumn()) {
                throw new RuntimeException('This course is already listed for ' . $semester . '.');
            }

            $insertOffering = $pdo->prepare("INSERT INTO course_offerings (course_id, semester, student_capacity) VALUES (?, ?, ?)");
            $insertOffering->execute([$courseId, $semester, (int)$studentCapacity]);

            $pdo->commit();
            $_SESSION['admin_add_course_message'] = 'Course ' . $courseCode . ' added for ' . $semester . ' successfully.';
            $_SESSION['admin_add_course_message_type'] = 'success';
            header('Location: admin-all-courses.php?semester=' . urlencode($semester));
            exit;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $message = $exception instanceof RuntimeException
                ? $exception->getMessage()
                : 'Could not save the course. Please confirm the course_offerings table has been created and check the database.';
            $messageType = 'error';
        }
    }
}
$bulkCourses = $pdo->query("SELECT c.course_id, c.course_code, c.course_name, c.department, c.credits, (SELECT co.student_capacity FROM course_offerings co WHERE co.course_id = c.course_id AND co.student_capacity IS NOT NULL ORDER BY co.offering_id DESC LIMIT 1) AS default_capacity FROM courses c ORDER BY c.course_code")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Add Courses | SDU Admin</title>
<style>
*{box-sizing:border-box}body{margin:0;font-family:Arial,sans-serif;background:#f4f6f9;color:#263746}.sidebar{width:240px;height:100vh;position:fixed;inset:0 auto 0 0;background:#183153;color:white;padding:25px 15px;overflow-y:auto}.sidebar h2{text-align:center;font-size:20px;margin:0 0 30px}.nav{display:block;padding:13px 15px;margin-bottom:8px;color:white;text-decoration:none;border-radius:6px}.nav:hover,.nav.active{background:#294b75}.main{margin-left:240px;padding:30px;min-width:0}.topbar,.panel{background:white;border-radius:9px;box-shadow:0 2px 7px rgba(0,0,0,.05)}.topbar{padding:20px 25px;margin-bottom:22px;display:flex;align-items:center;justify-content:space-between;gap:20px}.topbar-copy{min-width:0}.topbar-actions{display:flex;gap:10px;flex-shrink:0}.topbar h1{margin:0 0 8px;font-size:26px}.topbar p{margin:0;color:#66717d}.panel{padding:25px;max-width:850px}.panel h2{margin:0 0 8px;color:#183153}.intro{color:#66717d;line-height:1.5;margin:0 0 22px}.form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px}.field.full{grid-column:1/-1}.field label{display:block;font-weight:bold;margin-bottom:8px}.field input,.field select{width:100%;padding:12px;border:1px solid #cbd5df;border-radius:7px;font:inherit}.field input:focus{outline:2px solid #b9cde1;border-color:#183153}.hint{font-size:12px;color:#66717d;margin-top:6px}.actions{display:flex;gap:10px;justify-content:flex-end;margin-top:25px}.button{display:inline-flex;align-items:center;justify-content:center;gap:7px;border:0;border-radius:7px;padding:11px 16px;background:#183153;color:white;text-decoration:none;font-weight:bold;font-size:14px;cursor:pointer}.button:hover{background:#294b75}.button.secondary{background:#edf2f7;color:#183153}.button.secondary:hover{background:#dfe8f1}.message{padding:13px 16px;border-radius:7px;margin-bottom:18px;line-height:1.5}.message.error{background:#fde8e8;color:#9a2828}.message.success{background:#e4f4eb;color:#176c45}.modal-backdrop{display:none;position:fixed;inset:0;background:rgba(10,24,40,.58);z-index:1000;align-items:center;justify-content:center;padding:20px;overflow:auto}.modal-backdrop.open{display:flex}.bulk-modal{background:white;border-radius:12px;width:min(850px,100%);max-height:90vh;overflow:auto;padding:24px;box-shadow:0 20px 60px rgba(0,0,0,.25)}.bulk-modal-head{display:flex;justify-content:space-between;align-items:flex-start;gap:15px}.bulk-modal h2{margin:0 0 8px;color:#183153}.bulk-grid{display:grid;grid-template-columns:1fr 1fr;gap:15px;margin:20px 0}.bulk-course-list{border:1px solid #d7e0e9;border-radius:8px;max-height:42vh;overflow:auto;padding:10px}.bulk-course{display:flex;gap:10px;align-items:flex-start;padding:9px;border-bottom:1px solid #edf1f5}.bulk-course:last-child{border-bottom:0}.bulk-course input{width:auto;margin-top:3px}.bulk-course small{display:block;color:#66717d;margin-top:3px}.bulk-list-tools{display:flex;justify-content:space-between;align-items:center;margin:10px 0}.semester-preview{display:inline-block;margin-top:8px;padding:6px 10px;border-radius:6px;background:#e8eef5;color:#183153;font-size:13px;font-weight:bold}@media(max-width:800px){.sidebar{width:100%;height:auto;position:relative}.sidebar a{display:inline-block}.main{margin-left:0;padding:15px}.topbar{padding:18px}.panel{padding:18px}}@media(max-width:550px){.form-grid{grid-template-columns:1fr}.field.full{grid-column:auto}.actions{flex-direction:column}.actions .button{width:100%}}
</style>
</head>
<body>
<?php include __DIR__ . '/admin-sidebar.php'; ?>
<main class="main">
    <header class="topbar">
        <div class="topbar-copy"><h1>Add Courses</h1><p>Welcome, <?= e($adminName) ?>. Add a course to the course catalog and select the semester it will be offered.</p></div>
        <div class="topbar-actions"><button type="button" class="button" onclick="openBulkModal()">＋ Add All Courses</button></div>
    </header>

    <?php if ($message !== ''): ?><div class="message <?= e($messageType) ?>" role="alert"><?= e($message) ?></div><?php endif; ?>

    <section class="panel">
        <h2>Course Information</h2>
        <p class="intro">Enter the course details, academic classification, and the semester offering. Academic term parity is calculated automatically.</p>
        <form method="POST" action="admin-add-courses.php" autocomplete="off">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <div class="form-grid">
                <div class="field">
                    <label for="course_code">Course Code</label>
                    <input id="course_code" name="course_code" type="text" maxlength="20" required value="<?= e($courseCode) ?>" placeholder="e.g. DM803">
                </div>
                <div class="field">
                    <label for="course_name">Course Name</label>
                    <input id="course_name" name="course_name" type="text" maxlength="200" required value="<?= e($courseName) ?>" placeholder="Enter course name">
                </div>
                <div class="field">
                    <label for="department">Faculty</label>
                    <select id="department" name="department" required>
                        <option value="">Select faculty</option>
                        <?php foreach ($departmentOptions as $departmentOption): ?>
                            <option value="<?= e($departmentOption) ?>" <?= $department === $departmentOption ? 'selected' : '' ?>><?= e($departmentOption) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="term_number">Academic Semester</label>
                    <select id="term_number" name="term_number" required>
                        <option value="">Select semester</option>
                        <?php for ($academicTerm = 1; $academicTerm <= 6; $academicTerm++): ?>
                            <option value="<?= $academicTerm ?>" <?= (string)$termNumber === (string)$academicTerm ? 'selected' : '' ?>><?= $academicTerm ?>. Semester</option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="batch">Batch</label>
                    <select id="batch" name="batch" required>
                        <option value="">Select batch</option>
                        <?php foreach ($batchOptions as $batchOption): ?>
                            <option value="<?= e($batchOption) ?>" <?= $batch === $batchOption ? 'selected' : '' ?>><?= e($batchOption) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="course_type">Course Type</label>
                    <select id="course_type" name="course_type" required>
                        <option value="">Select type</option>
                        <option value="Mandatory" <?= $courseType === 'Mandatory' ? 'selected' : '' ?>>Mandatory</option>
                        <option value="Elective" <?= $courseType === 'Elective' ? 'selected' : '' ?>>Elective</option>
                    </select>
                </div>
                <div class="field full">
                    <label for="education">Education</label>
                    <input id="education" name="education" type="text" maxlength="150" required value="<?= e($education) ?>" placeholder="e.g. Software Engineering">
                </div>
                <div class="field">
                    <label for="credits">Credits</label>
                    <input id="credits" name="credits" type="number" min="1" max="60" step="1" required value="<?= e($credits) ?>" placeholder="e.g. 5">
                </div>
                <div class="field">
                    <label for="student_capacity">Course Capacity (Students)</label>
                    <input id="student_capacity" name="student_capacity" type="number" min="1" max="10000" step="1" required value="<?= e($studentCapacity) ?>" placeholder="e.g. 80">
                    <div class="hint">Expected number of students for this course offering.</div>
                </div>
                <div class="field">
                    <label for="term">Period</label>
                    <select id="term" name="term" required>
                        <option value="Autumn" <?= in_array(strtolower($selectedTerm), ['autumn','fall','autumn/fall'], true) ? 'selected' : '' ?>>Autumn / Winter</option>
                        <option value="Spring" <?= in_array(strtolower($selectedTerm), ['spring','winter'], true) ? 'selected' : '' ?>>Spring / Summer</option>
                    </select>
                </div>
                <div class="field">
                    <label for="year">Year</label>
                    <select id="year" name="year" required>
                        <?php for ($year = 2024; $year <= 2035; $year++): $yy = substr((string)$year, -2); ?>
                            <option value="<?= e($yy) ?>" <?= $selectedYear === $yy ? 'selected' : '' ?>><?= $year ?></option>
                        <?php endfor; ?>
                    </select>
                    <div class="hint">Saved as e.g. Autumn-E26 or Spring-F27.</div>
                </div>
                <div class="field full"><span class="semester-preview" id="semesterPreview"><?= e(makeSemesterCode($selectedTerm, $selectedYear) ?? ('Autumn-E' . $selectedYear)) ?></span></div>
            </div>
            <div class="actions">
                <a class="button secondary" href="admin-all-courses.php">Cancel</a>
                <button class="button" type="submit"><span aria-hidden="true">＋</span> Save Course</button>
            </div>
        </form>
    </section>
</main>
<div class="modal-backdrop" id="bulkSemesterModal" role="dialog" aria-modal="true" aria-labelledby="bulkModalTitle">
 <section class="bulk-modal">
  <div class="bulk-modal-head"><div><h2 id="bulkModalTitle">Set Up Upcoming Semester</h2><p class="intro">Choose the upcoming semester, then check the courses that will be offered. All courses start selected.</p></div><button type="button" class="button secondary" onclick="closeBulkModal()">✕</button></div>
  <form method="POST" action="admin-add-courses.php" id="bulkSemesterForm">
   <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="action" value="bulk_semester_setup">
   <div class="bulk-grid">
    <div class="field"><label for="bulkTerm">Period</label><select id="bulkTerm" name="bulk_term" required><option value="Spring">Spring / Summer</option><option value="Autumn">Autumn / Winter</option></select></div>
    <div class="field"><label for="bulkYear">Year</label><select id="bulkYear" name="bulk_year" required><?php for ($y=(int)date('Y'); $y<=((int)date('Y')+8); $y++): ?><option value="<?= e(substr((string)$y,-2)) ?>"><?= $y ?></option><?php endfor; ?></select><div class="hint">Only upcoming semesters can be saved. Saved as e.g. Spring-F27 or Autumn-E27.</div></div>
   </div>
   <div class="semester-preview" id="bulkSemesterPreview">Spring-F<?= e(date('y')) ?></div>
   <div class="bulk-list-tools"><strong><span id="bulkSelectedCount"><?= count($bulkCourses) ?></span> of <?= count($bulkCourses) ?> selected</strong><label style="display:flex;align-items:center;gap:8px;font-weight:normal;margin:0"><input type="checkbox" id="bulkSelectAll" checked style="width:auto"> Select all</label></div>
   <div class="bulk-course-list" id="bulkCourseList">
   <?php foreach ($bulkCourses as $bc): ?><div class="bulk-course"><label style="display:flex;gap:10px;align-items:flex-start;margin:0;flex:1"><input type="checkbox" name="offered_course_ids[]" value="<?= (int)$bc['course_id'] ?>" checked><span><strong><?= e($bc['course_code']) ?> — <?= e($bc['course_name']) ?></strong><small><?= e($bc['department'] ?? '') ?> · <?= e($bc['credits'] ?? '') ?> credits</small></span></label><div style="width:115px;flex-shrink:0"><label class="hint" for="bulk-capacity-<?= (int)$bc['course_id'] ?>">Capacity</label><input id="bulk-capacity-<?= (int)$bc['course_id'] ?>" type="number" name="offering_capacity[<?= (int)$bc['course_id'] ?>]" min="1" max="10000" step="1" value="<?= e($bc['default_capacity'] ?? '') ?>" placeholder="Students" style="width:100%;padding:8px;border:1px solid #cbd5df;border-radius:6px"></div></div><?php endforeach; ?>
   </div>
   <p class="hint">Any unchecked course will be saved as muted for this new semester. Existing semesters are not changed.</p>
   <div class="actions"><button type="button" class="button secondary" onclick="closeBulkModal()">Cancel</button><button type="submit" class="button" id="bulkSubmit">Create Semester Offering</button></div>
  </form>
 </section>
</div>
<script>
const bulkModal = document.getElementById('bulkSemesterModal');
function openBulkModal(){bulkModal.classList.add('open');document.body.style.overflow='hidden';updateBulkPreview();}
function closeBulkModal(){bulkModal.classList.remove('open');document.body.style.overflow='';}
const bulkTerm=document.getElementById('bulkTerm'), bulkYear=document.getElementById('bulkYear'), bulkPreview=document.getElementById('bulkSemesterPreview');
function updateBulkPreview(){const now=new Date();const cur=(now.getMonth()+1>=8?'Autumn-E':'Spring-F')+String(now.getFullYear()).slice(-2);const ord=x=>{const m=x.match(/^(Autumn-E|Spring-F)(\d{2})$/);return m?Number(m[2])*2+(m[1]==='Spring-F'?0:1):-1};[...bulkYear.options].forEach(o=>{const yy=Number(o.value),winter='Spring-F'+o.value,autumn='Autumn-E'+o.value;o.disabled=ord(winter)<=ord(cur)&&ord(autumn)<=ord(cur);});[...bulkTerm.options].forEach(o=>{const code=(o.value==='Spring'?'Spring-F':'Autumn-E')+bulkYear.value;o.disabled=ord(code)<=ord(cur);});if(bulkTerm.selectedOptions[0]?.disabled){const available=[...bulkTerm.options].find(o=>!o.disabled);if(available)bulkTerm.value=available.value;}const code=(bulkTerm.value==='Spring'?'Spring-F':'Autumn-E')+bulkYear.value;bulkPreview.textContent=code;const invalid=ord(code)<=ord(cur);document.getElementById('bulkSubmit').disabled=invalid;document.getElementById('bulkSubmit').title=invalid?'Select a future semester':'Create the semester offering';}
bulkTerm.addEventListener('change',updateBulkPreview);bulkYear.addEventListener('change',updateBulkPreview);
const bulkChecks=[...document.querySelectorAll('#bulkCourseList input[type=checkbox]')], bulkAll=document.getElementById('bulkSelectAll');
function updateBulkCount(){const n=bulkChecks.filter(c=>c.checked).length;document.getElementById('bulkSelectedCount').textContent=n;bulkAll.checked=n===bulkChecks.length;bulkAll.indeterminate=n>0&&n<bulkChecks.length;}
bulkAll.addEventListener('change',()=>{bulkChecks.forEach(c=>c.checked=bulkAll.checked);updateBulkCount();});bulkChecks.forEach(c=>c.addEventListener('change',updateBulkCount));
document.getElementById('bulkSemesterForm').addEventListener('submit',event=>{const missing=bulkChecks.filter(c=>c.checked&&!document.getElementById('bulk-capacity-'+c.value).value);if(missing.length){event.preventDefault();alert('Please enter a student capacity for each selected course.');document.getElementById('bulk-capacity-'+missing[0].value).focus();}});
bulkModal.addEventListener('click',e=>{if(e.target===bulkModal)closeBulkModal();});updateBulkPreview();

const termSelect = document.getElementById('term');
const yearSelect = document.getElementById('year');
const semesterPreview = document.getElementById('semesterPreview');
function updateSemesterPreview() {
    const term = termSelect.value === 'Spring' ? 'Spring-F' : 'Autumn-E';
    semesterPreview.textContent = term + yearSelect.value;
}
termSelect.addEventListener('change', updateSemesterPreview);
yearSelect.addEventListener('change', updateSemesterPreview);
updateSemesterPreview();
</script>
</body>
</html>