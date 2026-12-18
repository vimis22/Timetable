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
$message = '';
$messageType = 'success';
$facultyOptions = ['SDU-TEK', 'SDU-HUM', 'SDU-SUND', 'SDU-NAT', 'SDU-SAMF', 'SDU-BS'];

function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

if (empty($_SESSION['csrf_add_lecturer'])) {
    $_SESSION['csrf_add_lecturer'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_lecturer') {
    if (!hash_equals($_SESSION['csrf_add_lecturer'], $_POST['csrf_token'] ?? '')) {
        $message = 'Security check failed. Please refresh the page and try again.';
        $messageType = 'error';
    } else {
        $lecturerIdToDelete = filter_var($_POST['lecturer_id'] ?? null, FILTER_VALIDATE_INT);
        try {
            if (!$lecturerIdToDelete) {
                throw new RuntimeException('Invalid lecturer selected.');
            }

            $pdo->beginTransaction();

            // Only allow deleting lecturer accounts, never administrator accounts.
            $checkLecturer = $pdo->prepare("SELECT user_id FROM users WHERE user_id = ? AND role_id = 2 FOR UPDATE");
            $checkLecturer->execute([$lecturerIdToDelete]);
            if (!$checkLecturer->fetchColumn()) {
                throw new RuntimeException('The lecturer account was not found.');
            }

            // Remove classroom allocations tied to this lecturer's classroom requests first.
            $deleteAllocations = $pdo->prepare("
                DELETE FROM classroom_allocations
                WHERE request_id IN (
                    SELECT request_id FROM classroom_requests WHERE user_id = ?
                )
            ");
            $deleteAllocations->execute([$lecturerIdToDelete]);

            // Remove lecturer-specific submitted requests, requirements and course assignments.
            $deleteRequests = $pdo->prepare("DELETE FROM classroom_requests WHERE user_id = ?");
            $deleteRequests->execute([$lecturerIdToDelete]);

            $deleteRequirements = $pdo->prepare("DELETE FROM course_requirements WHERE user_id = ?");
            $deleteRequirements->execute([$lecturerIdToDelete]);

            $deleteAssignments = $pdo->prepare("DELETE FROM lecturer_courses WHERE user_id = ?");
            $deleteAssignments->execute([$lecturerIdToDelete]);

            // Remove other direct user-owned rows in project tables when present.
            // This also cleans up lecturer-owned request/history rows with a user_id FK.
            $ownedTablesStmt = $pdo->query("
                SELECT table_name
                FROM information_schema.columns
                WHERE table_schema = current_schema()
                  AND column_name = 'user_id'
                  AND table_name NOT IN ('users', 'classroom_requests', 'course_requirements', 'lecturer_courses')
                GROUP BY table_name
            ");
            $ownedTables = $ownedTablesStmt->fetchAll(PDO::FETCH_COLUMN);
            foreach ($ownedTables as $ownedTable) {
                // Quote table identifiers obtained from the current schema metadata.
                $quotedTable = '"' . str_replace('"', '""', $ownedTable) . '"';
                $deleteOwned = $pdo->prepare("DELETE FROM {$quotedTable} WHERE user_id = ?");
                $deleteOwned->execute([$lecturerIdToDelete]);
            }

            $deleteUser = $pdo->prepare("DELETE FROM users WHERE user_id = ? AND role_id = 2");
            $deleteUser->execute([$lecturerIdToDelete]);
            if ($deleteUser->rowCount() !== 1) {
                throw new RuntimeException('The lecturer account could not be deleted.');
            }

            $pdo->commit();
            header("Location: admin-lecturers.php?deleted=1");
            exit;
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $message = 'Could not delete this lecturer because related database records may still be linked. No changes were committed. Please check the database constraints.';
            $messageType = 'error';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_add_lecturer'], $_POST['csrf_token'] ?? '')) {
        $message = 'Security check failed. Please refresh the page and try again.';
        $messageType = 'error';
    } else {
        $fullName = trim($_POST['full_name'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $department = trim($_POST['department'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if ($fullName === '' || $username === '' || $email === '' || $department === '' || $password === '') {
            $message = 'Please fill in all fields.';
            $messageType = 'error';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = 'Please enter a valid email address.';
            $messageType = 'error';
        } elseif (!in_array($department, $facultyOptions, true)) {
            $message = 'Please select a valid faculty.';
            $messageType = 'error';
        } elseif (strlen($password) < 8) {
            $message = 'Password must be at least 8 characters long.';
            $messageType = 'error';
        } elseif ($password !== $confirmPassword) {
            $message = 'The password and confirmation do not match.';
            $messageType = 'error';
        } else {
            try {
                // Detect the existing password column name in this project's users table.
                $columnStmt = $pdo->query("
                    SELECT column_name
                    FROM information_schema.columns
                    WHERE table_schema = current_schema()
                      AND table_name = 'users'
                ");
                $userColumns = $columnStmt->fetchAll(PDO::FETCH_COLUMN);
                $passwordColumn = in_array('password_hash', $userColumns, true)
                    ? 'password_hash'
                    : (in_array('password', $userColumns, true) ? 'password' : null);

                $requiredColumns = ['username', 'full_name', 'email', 'role_id', 'department'];
                $missingColumns = array_diff($requiredColumns, $userColumns);

                if (!$passwordColumn || !empty($missingColumns)) {
                    throw new RuntimeException('The users table does not have the expected lecturer account columns.');
                }

                $usernameCheck = $pdo->prepare("
                    SELECT user_id
                    FROM users
                    WHERE LOWER(username) = LOWER(:username)
                    LIMIT 1
                ");
                $usernameCheck->execute(['username' => $username]);

                $emailCheck = $pdo->prepare("
                    SELECT user_id
                    FROM users
                    WHERE LOWER(email) = LOWER(:email)
                    LIMIT 1
                ");
                $emailCheck->execute(['email' => $email]);

                if ($usernameCheck->fetchColumn()) {
                    $message = 'This username is already taken. Please choose a different username.';
                    $messageType = 'error';
                } elseif ($emailCheck->fetchColumn()) {
                    $message = 'This email address is already registered. Please use another email.';
                    $messageType = 'error';
                } else {
                    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                    $insertSql = "
                        INSERT INTO users
                            (username, {$passwordColumn}, full_name, email, role_id, department)
                        VALUES
                            (:username, :password_value, :full_name, :email, 2, :department)
                    ";
                    $insertStmt = $pdo->prepare($insertSql);
                    $insertStmt->execute([
                        'username' => $username,
                        'password_value' => $hashedPassword,
                        'full_name' => $fullName,
                        'email' => $email,
                        'department' => $department
                    ]);

                    $message = 'Lecturer account created successfully.';
                    $messageType = 'success';

                    // Clear submitted values after successful creation.
                    $_POST = [];
                }
            } catch (Throwable $ex) {
                $message = 'Could not create the lecturer account. Please check the users table structure and try again.';
                $messageType = 'error';
            }
        }
    }
}

// Load all lecturer accounts, then apply the list's faculty and search filters.
$allLecturers = [];
try {
    $lecturerStmt = $pdo->prepare("
        SELECT user_id, full_name, username, email, department
        FROM users
        WHERE role_id = 2
        ORDER BY full_name, username
    ");
    $lecturerStmt->execute();
    $allLecturers = $lecturerStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $ex) {
    $allLecturers = [];
}

$departmentFilter = trim($_GET['department_filter'] ?? '');
$lecturerSearch = trim($_GET['lecturer_search'] ?? '');

// The six SDU faculties, plus any other value still stored on a lecturer account.
$departmentOptions = array_combine($facultyOptions, $facultyOptions);
foreach ($allLecturers as $lecturer) {
    $dept = trim((string)($lecturer['department'] ?? ''));
    if ($dept !== '') {
        $departmentOptions[$dept] = $dept;
    }
}
$departmentOptions = array_values($departmentOptions);

$lecturers = array_values(array_filter($allLecturers, function ($lecturer) use ($departmentFilter, $lecturerSearch) {
    $lecturerDepartment = trim((string)($lecturer['department'] ?? ''));

    if ($departmentFilter !== '' && strcasecmp($lecturerDepartment, $departmentFilter) !== 0) {
        return false;
    }

    if ($lecturerSearch !== '') {
        $name = (string)($lecturer['full_name'] ?? '');
        $email = (string)($lecturer['email'] ?? '');
        if (stripos($name, $lecturerSearch) === false &&
            stripos($email, $lecturerSearch) === false) {
            return false;
        }
    }
    return true;
}));

// Load each lecturer's assigned courses, grouped by semester/term, with allocated schedule and room.
$lecturerCourseDetails = [];
try {
    $detailsStmt = $pdo->query("
        SELECT
            lc.user_id,
            lc.semester,
            c.course_code,
            c.course_name,
            ca.day,
            ca.slot,
            cl.room_number,
            cl.building_name,
            cl.campus
        FROM lecturer_courses lc
        JOIN courses c ON c.course_id = lc.course_id
        LEFT JOIN classroom_allocations ca
          ON ca.course_id = lc.course_id
         AND (CASE
            WHEN ca.semester ~* '^(autumn|fall)([ -]?[ef])?[ -]?[0-9]{2}$' THEN 'Autumn-E' || right(ca.semester, 2)
            WHEN ca.semester ~* '^(spring|winter)([ -]?[ef])?[ -]?[0-9]{2}$' THEN 'Spring-F' || right(ca.semester, 2)
            ELSE ca.semester
         END) = (CASE
            WHEN lc.semester ~* '^(autumn|fall)([ -]?[ef])?[ -]?[0-9]{2}$' THEN 'Autumn-E' || right(lc.semester, 2)
            WHEN lc.semester ~* '^(spring|winter)([ -]?[ef])?[ -]?[0-9]{2}$' THEN 'Spring-F' || right(lc.semester, 2)
            ELSE lc.semester
         END)
        LEFT JOIN classrooms cl ON cl.classroom_id = ca.classroom_id
        ORDER BY lc.user_id, lc.semester, c.course_code,
            CASE ca.day WHEN 'Monday' THEN 1 WHEN 'Tuesday' THEN 2 WHEN 'Wednesday' THEN 3 WHEN 'Thursday' THEN 4 WHEN 'Friday' THEN 5 ELSE 6 END,
            CASE ca.slot WHEN 'morning' THEN 1 WHEN 'afternoon' THEN 2 ELSE 3 END
    ");
    foreach ($detailsStmt->fetchAll(PDO::FETCH_ASSOC) as $detailRow) {
        $lecturerId = (string)$detailRow['user_id'];
        $term = trim((string)($detailRow['semester'] ?? 'Term not specified'));
        if ($term === '') $term = 'Term not specified';

        // Normalize common semester spellings to the display format used by the system.
        if (preg_match('/^(autumn|fall)([ -]?[ef])?[ -]?(\\d{2})$/i', $term, $m)) {
            $term = 'Autumn-E' . $m[3];
        } elseif (preg_match('/^(spring|winter)([ -]?[ef])?[ -]?(\\d{2})$/i', $term, $m)) {
            $term = 'Spring-F' . $m[3];
        }

        if (!isset($lecturerCourseDetails[$lecturerId][$term])) {
            $lecturerCourseDetails[$lecturerId][$term] = [];
        }
        $courseCode = (string)($detailRow['course_code'] ?? '');
        $courseKey = $courseCode;
        if (!isset($lecturerCourseDetails[$lecturerId][$term][$courseKey])) {
            $lecturerCourseDetails[$lecturerId][$term][$courseKey] = [
                'course_code' => $courseCode,
                'course_name' => (string)($detailRow['course_name'] ?? ''),
                'schedules' => []
            ];
        }

        if (!empty($detailRow['day']) && !empty($detailRow['slot'])) {
            $slotLabel = strtolower((string)$detailRow['slot']) === 'morning'
                ? '08:00–12:00'
                : (strtolower((string)$detailRow['slot']) === 'afternoon' ? '12:00–16:00' : (string)$detailRow['slot']);
            $schedule = (string)$detailRow['day'] . ' · ' . $slotLabel;
            $room = trim((string)($detailRow['building_name'] ?? '') . ' ' . (string)($detailRow['room_number'] ?? ''));
            if (trim((string)($detailRow['campus'] ?? '')) !== '') {
                $room .= ' · ' . trim((string)$detailRow['campus']);
            }
            $lecturerCourseDetails[$lecturerId][$term][$courseKey]['schedules'][] = [
                'schedule' => $schedule,
                'classroom' => ($room !== '' ? $room : 'Room not specified'),
                'room_number' => (string)($detailRow['room_number'] ?? ''),
                'building_name' => (string)($detailRow['building_name'] ?? '')
            ];
        }
    }

    foreach ($lecturerCourseDetails as &$termGroups) {
        foreach ($termGroups as &$courseRows) {
            $courseRows = array_values($courseRows);
        }
        unset($courseRows);
    }
    unset($termGroups);
} catch (Throwable $ex) {
    $lecturerCourseDetails = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Lecturers List - SDU Timetable System</title>
<style>
*{box-sizing:border-box}
body{margin:0;font-family:Arial,sans-serif;background:#f4f6f9;color:#333}
.sidebar{width:240px;height:100vh;position:fixed;top:0;left:0;background:#183153;color:white;padding:25px 15px;overflow-y:auto}
.sidebar h2{font-size:20px;margin-bottom:30px;text-align:center}
.nav{display:block;padding:13px 15px;margin-bottom:8px;color:white;text-decoration:none;border-radius:6px}
.nav:hover,.nav.active{background:#294b75}
.main{margin-left:240px;padding:30px}
.topbar,.panel{background:white;padding:24px 28px;border-radius:8px;margin-bottom:24px;box-shadow:0 2px 6px rgba(0,0,0,.05)}
.topbar h1{margin:0 0 8px;font-size:26px}.topbar p{margin:0;color:#666}
.panel h2{margin:0 0 8px;color:#183153}
.hint{color:#666;line-height:1.5;margin-top:0}
.form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:17px}
.field label{display:block;font-weight:700;margin-bottom:7px}
.field input,.field select{width:100%;padding:12px;border:1px solid #cbd5e1;border-radius:6px;font:inherit;background:white}
.field input:focus,.field select:focus{outline:2px solid #9bb9dc;border-color:#183153}
.actions{margin-top:20px;display:flex;gap:10px;flex-wrap:wrap}
button,.button{border:0;border-radius:6px;padding:11px 17px;font:inherit;cursor:pointer;text-decoration:none;display:inline-block}
.primary{background:#183153;color:white}.primary:hover{background:#294b75}
.secondary{background:#e8eef5;color:#183153}
.message{padding:13px 16px;border-radius:6px;margin-bottom:20px}
.message.success{background:#e8f6ee;color:#176b3a}.message.error{background:#fdecec;color:#a52222}
.table-wrap{overflow-x:auto}
table{width:100%;border-collapse:collapse;min-width:650px}
th,td{text-align:left;padding:13px 14px;border-bottom:1px solid #e5eaf0}
th{background:#f2f5f9;color:#183153}
.empty{text-align:center;color:#666;padding:25px}
.list-filters{display:flex;gap:12px;align-items:end;flex-wrap:wrap;margin:18px 0}.list-filters .field{min-width:220px;flex:1}.list-filters .field input,.list-filters .field select{width:100%;padding:11px;border:1px solid #cbd5e1;border-radius:6px;font:inherit;background:#fff}.filter-actions{display:flex;gap:8px}
@media(max-width:800px){.form-grid{grid-template-columns:1fr}}
@media(max-width:700px){.sidebar{width:100%;height:auto;position:relative}.main{margin-left:0;padding:15px}}


.topbar-row{display:flex;align-items:center;justify-content:space-between;gap:20px}
.topbar-row h1{margin:0 0 8px}.topbar-row p{margin:0;color:#666}
.add-lecturer-button{white-space:nowrap;padding:12px 18px}
.modal-backdrop{display:none;position:fixed;inset:0;background:rgba(15,23,42,.58);z-index:1000;align-items:center;justify-content:center;padding:20px}
.modal-backdrop.open{display:flex}
.modal{background:#fff;width:min(760px,100%);max-height:90vh;overflow:auto;border-radius:12px;padding:25px;box-shadow:0 20px 60px rgba(0,0,0,.25)}
.modal-heading{display:flex;justify-content:space-between;align-items:flex-start;gap:15px;margin-bottom:20px}
.modal-heading h2{margin:0 0 8px;color:#183153}.modal-heading .hint{margin:0}
.modal-close{border:0;background:transparent;font-size:30px;line-height:1;cursor:pointer;color:#64748b}
.list-filters{display:flex;gap:12px;align-items:end;flex-wrap:wrap;margin:18px 0}
.list-filters .field{min-width:220px;flex:1}
.list-filters .field input,.list-filters .field select{width:100%;padding:11px;border:1px solid #cbd5e1;border-radius:6px;font:inherit;background:#fff}
.filter-actions{display:flex;gap:8px}
@media(max-width:700px){.topbar-row{align-items:flex-start;flex-direction:column}.modal{padding:18px}.list-filters .field{min-width:100%}}

.lecturer-name-button{background:none;border:0;padding:0;color:#1d4e89;font-weight:700;text-decoration:underline;text-underline-offset:3px;cursor:pointer;text-align:left}
.lecturer-name-button:hover{color:#183153}
.course-modal{width:min(1000px,100%);max-height:90vh}
.term-row{display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin:18px 0}
.term-row label{font-weight:700;color:#183153}
.term-row select{min-width:220px;padding:10px;border:1px solid #cbd5e1;border-radius:6px;font:inherit}
.course-details-table{min-width:760px}
.course-details-table td{vertical-align:top}
.schedule-line{margin:0 0 5px}.course-details-empty{padding:25px;text-align:center;color:#64748b}


/* Lecturer directory cards match the clickable classroom tiles in All Classrooms. */
.lecturer-card-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:12px}
.lecturer-card-button{display:flex;flex-direction:column;align-items:flex-start;justify-content:center;min-height:96px;padding:14px;background:#f7f9fc;border:1px solid #d7e0eb;border-radius:7px;color:#183153;text-align:left;cursor:pointer;transition:background .15s,border-color .15s,transform .15s;width:100%}
.lecturer-card-button:hover{background:#eaf1f9;border-color:#7899c1;transform:translateY(-1px)}
.lecturer-card-button:focus-visible{outline:3px solid #8eb2df;outline-offset:2px}
.lecturer-card-name{font-size:16px;font-weight:bold}
.lecturer-card-email{font-size:12px;color:#526579;margin-top:6px;overflow-wrap:anywhere}
.lecturer-card-department{font-size:12px;color:#68788b;margin-top:4px}

.lecturer-modal-actions{display:flex;align-items:center;gap:14px}
.delete-lecturer-button{background:#b42318;color:#fff;border:0;border-radius:6px;padding:10px 16px;font:inherit;font-weight:700;cursor:pointer}
.delete-lecturer-button:hover{background:#8f1d14}
.delete-confirm-modal{width:min(480px,100%)}
.delete-confirm-modal h2{margin:0 0 12px;color:#991b1b}
.delete-confirm-modal p{line-height:1.55;color:#475569}
.delete-confirm-actions{display:flex;justify-content:flex-end;gap:10px;margin-top:22px}
.confirm-delete-backdrop{z-index:1100}

.view-switch{display:flex;gap:8px;margin:0 0 16px}
.view-switch button{padding:9px 18px;border:1px solid #cbd5e1;background:#f1f5f9;color:#183153;border-radius:7px;font-weight:700}
.view-switch button.active{background:#183153;color:#fff;border-color:#183153}
.view-panel{display:none}.view-panel.active{display:block}
.grid-timetable-wrap{overflow-x:auto}
.grid-timetable{width:100%;min-width:780px;table-layout:fixed;border-collapse:separate;border-spacing:3px}
.grid-timetable th{background:#183153;color:#fff;text-align:center;padding:11px 6px;border-radius:5px}
.grid-timetable th:first-child{width:92px}
.grid-timetable td{height:58px;padding:5px;border:1px solid #dce4ed;background:#fbfcfe;text-align:center;vertical-align:middle;border-radius:5px}
.grid-timetable td.grid-time{background:#f1f5f9;color:#475569;font-size:12px;font-weight:700;white-space:nowrap}
.grid-timetable td.grid-session{padding:10px 7px;border:1px solid rgba(24,49,83,.16);vertical-align:middle}
.grid-session-content{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:5px;overflow-wrap:anywhere}
.grid-course-code{font-size:14px;font-weight:800;color:#183153}
.grid-course-name{font-size:13px;font-weight:700;color:#263f49}
.grid-course-room{font-size:12px;line-height:1.45;color:#344b55}
.grid-course-time{font-size:11px;font-weight:700;color:#183153;background:rgba(255,255,255,.65);padding:4px 8px;border-radius:20px}
.grid-empty{color:#cbd5e1;font-size:12px}
.grid-no-data{padding:24px;text-align:center;color:#64748b;background:#f8fafc;border-radius:7px}

</style>
</head>
<body>
<?php include __DIR__ . '/admin-sidebar.php'; ?>

<main class="main">
<header class="topbar">
<div class="topbar-row">
<div><h1>Lecturers List</h1><p>Welcome, <?= e($adminName) ?>. View, filter, and search lecturer accounts.</p></div>
<button type="button" class="primary add-lecturer-button" id="openAddLecturer">ADD LECTURER</button>
</div>
</header>

<?php if ($message !== ''): ?>
<div class="message <?= e($messageType) ?>"><?= e($message) ?></div>
<?php endif; ?>
<?php if (($_GET['deleted'] ?? '') === '1'): ?>
<div class="message success">Lecturer account and lecturer-owned records were deleted successfully.</div>
<?php endif; ?>

<div class="modal-backdrop" id="addLecturerModal" aria-hidden="true">
<div class="modal" role="dialog" aria-modal="true" aria-labelledby="addLecturerTitle">
<div class="modal-heading"><div><h2 id="addLecturerTitle">Add Lecturer</h2><p class="hint">Create a lecturer account. The password will be securely hashed.</p></div>
<button type="button" class="modal-close" id="closeAddLecturerX" aria-label="Close">&times;</button></div>
<form method="post" autocomplete="off" id="addLecturerForm">
<input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_add_lecturer']) ?>">
<div class="form-grid">
<div class="field">
<label for="full_name">Full Name</label>
<input type="text" id="full_name" name="full_name" maxlength="150" required value="<?= e($_POST['full_name'] ?? '') ?>">
</div>
<div class="field">
<label for="username">Username</label>
<input type="text" id="username" name="username" maxlength="80" required value="<?= e($_POST['username'] ?? '') ?>">
</div>
<div class="field">
<label for="email">Email Address</label>
<input type="email" id="email" name="email" maxlength="254" required value="<?= e($_POST['email'] ?? '') ?>">
</div>
<div class="field">
<label for="department">Faculty</label>
<select id="department" name="department" required>
<option value="">Select faculty</option>
<?php foreach ($facultyOptions as $facultyOption): ?>
<option value="<?= e($facultyOption) ?>" <?= (($_POST['department'] ?? '') === $facultyOption) ? 'selected' : '' ?>><?= e($facultyOption) ?></option>
<?php endforeach; ?>
</select>
</div>
<div class="field">
<label for="password">Password</label>
<input type="password" id="password" name="password" minlength="8" required autocomplete="new-password">
</div>
<div class="field">
<label for="confirm_password">Confirm Password</label>
<input type="password" id="confirm_password" name="confirm_password" minlength="8" required autocomplete="new-password">
</div>
</div>
<div class="actions">
<button type="submit" class="primary">Create Lecturer</button>
<button type="button" class="secondary" id="closeAddLecturer">Cancel</button>
</div>
</form>
</div>
</div>

<section class="panel">
<h2>Lecturers List (<?= count($lecturers) ?> of <?= count($allLecturers) ?>)</h2>
<p class="hint">Filter by faculty or search lecturer names and email addresses. Search suggestions appear as you type.</p>

<form method="get" class="list-filters">
<div class="field">
<label for="department_filter">Filter by Faculty</label>
<select id="department_filter" name="department_filter">
<option value="">All Faculties</option>
<?php foreach ($departmentOptions as $departmentOption): ?>
<option value="<?= e($departmentOption) ?>" <?= strcasecmp($departmentFilter, $departmentOption) === 0 ? 'selected' : '' ?>><?= e($departmentOption) ?></option>
<?php endforeach; ?>
</select>
</div>
<div class="field">
<label for="lecturer_search">Search Name or Email</label>
<input type="search" id="lecturer_search" name="lecturer_search" list="lecturerSearchSuggestions"
       placeholder="Type lecturer name or email" value="<?= e($lecturerSearch) ?>" autocomplete="off">
<datalist id="lecturerSearchSuggestions">
<?php foreach ($allLecturers as $suggestionLecturer): ?>
<option value="<?= e($suggestionLecturer['full_name'] ?? '') ?>">
<option value="<?= e($suggestionLecturer['email'] ?? '') ?>">
<?php endforeach; ?>
</datalist>
</div>
<div class="filter-actions">
<button type="submit" class="primary">Search</button>
<a class="button secondary" href="admin-add-lecturer.php">Reset</a>
</div>
</form>

<?php if (!$lecturers): ?>
<div class="empty-classrooms">No lecturers match the selected faculty or search.</div>
<?php else: ?>
<div class="lecturer-card-grid">
<?php foreach ($lecturers as $lecturer): ?>
<button type="button" class="lecturer-card-button"
        data-lecturer-id="<?= (int)$lecturer['user_id'] ?>"
        data-lecturer-name="<?= e($lecturer['full_name'] ?? '') ?>">
<span class="lecturer-card-name"><?= e($lecturer['full_name'] ?? '') ?></span>
<span class="lecturer-card-email"><?= e($lecturer['email'] ?? '') ?></span>
<span class="lecturer-card-department"><?= e($lecturer['department'] ?? 'Faculty not assigned') ?></span>
</button>
<?php endforeach; ?>
</div>
<?php endif; ?>
</section>
<div class="modal-backdrop" id="lecturerCoursesModal" aria-hidden="true">
<div class="modal course-modal" role="dialog" aria-modal="true" aria-labelledby="lecturerCoursesTitle">
<div class="modal-heading">
<div><h2 id="lecturerCoursesTitle">Lecturer Courses</h2><p class="hint" id="lecturerCoursesSubtitle">Assigned courses by term</p></div>
<div class="lecturer-modal-actions">
<button type="button" class="delete-lecturer-button" id="openDeleteLecturer">Delete</button>
<button type="button" class="modal-close" id="closeLecturerCourses" aria-label="Close">&times;</button>
</div>
</div>
<div class="term-row">
<label for="lecturerTermSelect">Term</label>
<select id="lecturerTermSelect"></select>
</div>
<div class="view-switch" role="group" aria-label="Course display mode">
<button type="button" id="gridViewButton" class="active" aria-pressed="true">Grid</button>
<button type="button" id="listViewButton" aria-pressed="false">List</button>
</div>
<div id="gridViewPanel" class="view-panel active">
<div class="grid-timetable-wrap">
<table class="grid-timetable">
<thead><tr><th>Time</th><th>Monday</th><th>Tuesday</th><th>Wednesday</th><th>Thursday</th><th>Friday</th></tr></thead>
<tbody id="lecturerGridRows"></tbody>
</table>
</div>
</div>
<div id="listViewPanel" class="view-panel">
<div class="table-wrap">
<table class="course-details-table">
<thead><tr><th>Course Code</th><th>Course Title</th><th>Schedule</th><th>Classroom</th></tr></thead>
<tbody id="lecturerCourseRows"><tr><td colspan="4" class="course-details-empty">Select a lecturer to view assigned courses.</td></tr></tbody>
</table>
</div>
</div>
</div>
</div>

<div class="modal-backdrop confirm-delete-backdrop" id="confirmDeleteLecturerModal" aria-hidden="true">
<div class="modal delete-confirm-modal" role="alertdialog" aria-modal="true" aria-labelledby="confirmDeleteLecturerTitle">
<h2 id="confirmDeleteLecturerTitle">Delete Lecturer?</h2>
<p id="confirmDeleteLecturerText">Are you sure you want to delete this lecturer? This will permanently remove the lecturer account and related lecturer records. This action cannot be undone.</p>
<form method="post" id="confirmDeleteLecturerForm">
<input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_add_lecturer']) ?>">
<input type="hidden" name="action" value="delete_lecturer">
<input type="hidden" name="lecturer_id" id="deleteLecturerId" value="">
<div class="delete-confirm-actions">
<button type="button" class="secondary" id="cancelDeleteLecturer">Cancel</button>
<button type="submit" class="delete-lecturer-button">Proceed</button>
</div>
</form>
</div>
</div>
<script>
const lecturerCourseDetails = <?php
echo json_encode($lecturerCourseDetails, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
?>;
(function(){
 const modal=document.getElementById('lecturerCoursesModal');
 const closeBtn=document.getElementById('closeLecturerCourses');
 const termSelect=document.getElementById('lecturerTermSelect');
 const tbody=document.getElementById('lecturerCourseRows');
 const title=document.getElementById('lecturerCoursesTitle');
 const subtitle=document.getElementById('lecturerCoursesSubtitle');
 function safeText(value){return String(value==null?'':value);}
 const gridBody=document.getElementById('lecturerGridRows');
 const gridPanel=document.getElementById('gridViewPanel');
 const listPanel=document.getElementById('listViewPanel');
 const gridButton=document.getElementById('gridViewButton');
 const listButton=document.getElementById('listViewButton');
 function setView(view){
   gridPanel.classList.toggle('active',view==='grid');
   listPanel.classList.toggle('active',view==='list');
   gridButton.classList.toggle('active',view==='grid');
   listButton.classList.toggle('active',view==='list');
   gridButton.setAttribute('aria-pressed',view==='grid'?'true':'false');
   listButton.setAttribute('aria-pressed',view==='list'?'true':'false');
 }
 gridButton.addEventListener('click',function(){setView('grid');});
 listButton.addEventListener('click',function(){setView('list');});
 const days=['Monday','Tuesday','Wednesday','Thursday','Friday'];
 const hours=[['08:00','09:00'],['09:00','10:00'],['10:00','11:00'],['11:00','12:00'],['12:00','13:00'],['13:00','14:00'],['14:00','15:00'],['15:00','16:00']];
 const colours=['#d9f0b4','#cfe8f7','#f8dfb8','#e7d8f5','#f6d5dc','#ccece6','#f2e7ad','#d9e0fa'];
 function parseSchedule(value){
   const match=safeText(value).match(/^(Monday|Tuesday|Wednesday|Thursday|Friday)\s*[·-]\s*(\d{2}:\d{2})\s*[–-]\s*(\d{2}:\d{2})$/i);
   if(!match)return null;
   return {day:match[1].charAt(0).toUpperCase()+match[1].slice(1).toLowerCase(),start:match[2],end:match[3]};
 }
 function renderGrid(courses){
   gridBody.innerHTML='';
   const byDay={},occupied={},colourMap={};days.forEach(function(day){byDay[day]={};occupied[day]=[];});
   let colourIndex=0;
   courses.forEach(function(course){
     const code=safeText(course.course_code);
     if(!colourMap[code]){colourMap[code]=colours[colourIndex%colours.length];colourIndex++;}
     (course.schedules||[]).forEach(function(item){
       const parsed=parseSchedule(item.schedule);if(!parsed)return;
       const start=hours.findIndex(function(hour){return hour[0]===parsed.start;});
       const end=hours.findIndex(function(hour){return hour[1]===parsed.end;});
       if(start<0||end<=start)return;
       (byDay[parsed.day][start]||(byDay[parsed.day][start]=[])).push({course:course,room:item.room_number||item.classroom,building:item.building_name||'',start:parsed.start,end:parsed.end,span:end-start,colour:colourMap[code]});
     });
   });
   hours.forEach(function(hour,index){
     const tr=document.createElement('tr'),time=document.createElement('td');
     time.className='grid-time';time.textContent=hour[0]+' – '+hour[1];tr.appendChild(time);
     days.forEach(function(day){
       if(occupied[day][index])return;
       const sessions=byDay[day][index]||[];
       if(!sessions.length){const td=document.createElement('td');td.className='grid-empty';td.innerHTML='&nbsp;';tr.appendChild(td);return;}
       const session=sessions[0],td=document.createElement('td');td.className='grid-session';td.rowSpan=session.span;td.style.background=session.colour;
       const content=document.createElement('div');content.className='grid-session-content';
       const code=document.createElement('div');code.className='grid-course-code';code.textContent=safeText(session.course.course_code);
       const name=document.createElement('div');name.className='grid-course-name';name.textContent=safeText(session.course.course_name);
       const room=document.createElement('div');room.className='grid-course-room';room.textContent='Classroom: '+safeText(session.room||'Not allocated')+' | Building: '+safeText(session.building||'Not specified');
       const timeLabel=document.createElement('span');timeLabel.className='grid-course-time';timeLabel.textContent=session.start+' – '+session.end;
       content.appendChild(code);content.appendChild(name);content.appendChild(room);content.appendChild(timeLabel);td.appendChild(content);tr.appendChild(td);
       for(let n=0;n<session.span;n++)occupied[day][index+n]=true;
     });
     gridBody.appendChild(tr);
   });
 }
 function renderTerm(lecturerId){
   const groups=lecturerCourseDetails[lecturerId]||{},term=termSelect.value,courses=groups[term]||[];
   tbody.innerHTML='';
   if(!courses.length){
     const tr=document.createElement('tr'),td=document.createElement('td');td.colSpan=4;td.className='course-details-empty';td.textContent='No courses assigned for this term.';
     tr.appendChild(td);tbody.appendChild(tr);renderGrid([]);return;
   }
   courses.forEach(function(course){
     const tr=document.createElement('tr'),code=document.createElement('td'),name=document.createElement('td'),schedule=document.createElement('td'),classroom=document.createElement('td');
     code.textContent=safeText(course.course_code);name.textContent=safeText(course.course_name);
     const allocations=course.schedules||[];
     if(!allocations.length){schedule.textContent='Not scheduled';classroom.textContent='Not allocated';}
     else allocations.forEach(function(item){
       const sl=document.createElement('div');sl.className='schedule-line';sl.textContent=safeText(item.schedule);schedule.appendChild(sl);
       const cl=document.createElement('div');cl.className='schedule-line';cl.textContent=safeText(item.classroom);classroom.appendChild(cl);
     });
     tr.appendChild(code);tr.appendChild(name);tr.appendChild(schedule);tr.appendChild(classroom);tbody.appendChild(tr);
   });
   renderGrid(courses);
 }
function openLecturer(button){
   const id=button.dataset.lecturerId;
   const name=button.dataset.lecturerName||'Lecturer';
   const groups=lecturerCourseDetails[id]||{};
   const terms=Object.keys(groups).sort(function(a,b){return a.localeCompare(b,undefined,{numeric:true});});
   title.textContent=name+' — Assigned Courses';
   subtitle.textContent='Courses assigned to this lecturer, grouped by term.';
   termSelect.innerHTML='';
   if(!terms.length){
     const option=document.createElement('option');option.value='';option.textContent='No assigned terms';termSelect.appendChild(option);
   }else{
     terms.forEach(function(term){const option=document.createElement('option');option.value=term;option.textContent=term;termSelect.appendChild(option);});
   }
   termSelect.onchange=function(){renderTerm(id);};
   renderTerm(id);
   modal.classList.add('open');modal.setAttribute('aria-hidden','false');
 }
 document.querySelectorAll('.lecturer-card-button').forEach(function(button){button.addEventListener('click',function(){openLecturer(button);});});
 function closeModal(){modal.classList.remove('open');modal.setAttribute('aria-hidden','true');}
 closeBtn.addEventListener('click',closeModal);
 modal.addEventListener('click',function(e){if(e.target===modal)closeModal();});

 const deleteBackdrop=document.getElementById('confirmDeleteLecturerModal');
 const deleteOpen=document.getElementById('openDeleteLecturer');
 const deleteCancel=document.getElementById('cancelDeleteLecturer');
 const deleteIdField=document.getElementById('deleteLecturerId');
 const deleteText=document.getElementById('confirmDeleteLecturerText');
 let activeLecturerId='';
 let activeLecturerName='';
 // Store selected lecturer when opening the course popup.
 const originalOpenLecturer=openLecturer;
 openLecturer=function(button){
   activeLecturerId=button.dataset.lecturerId;
   activeLecturerName=button.dataset.lecturerName||'Lecturer';
   originalOpenLecturer(button);
 };
 deleteOpen.addEventListener('click',function(){
   if(!activeLecturerId)return;
   deleteIdField.value=activeLecturerId;
   deleteText.textContent='Are you sure you want to permanently delete '+activeLecturerName+'? The lecturer account, course assignments, classroom requests, requirements, and related lecturer-owned records will be removed. This action cannot be undone.';
   deleteBackdrop.classList.add('open');deleteBackdrop.setAttribute('aria-hidden','false');
 });
 function closeDeleteConfirm(){deleteBackdrop.classList.remove('open');deleteBackdrop.setAttribute('aria-hidden','true');}
 deleteCancel.addEventListener('click',closeDeleteConfirm);
 deleteBackdrop.addEventListener('click',function(e){if(e.target===deleteBackdrop)closeDeleteConfirm();});
 document.addEventListener('keydown',function(e){if(e.key==='Escape'){closeModal();closeDeleteConfirm();}});
})();
</script>
</main>
<script>
(function(){
 const modal=document.getElementById('addLecturerModal');
 const openBtn=document.getElementById('openAddLecturer');
 const closeBtns=[document.getElementById('closeAddLecturer'),document.getElementById('closeAddLecturerX')];
 function openModal(){modal.classList.add('open');modal.setAttribute('aria-hidden','false');}
 function closeModal(){modal.classList.remove('open');modal.setAttribute('aria-hidden','true');}
 openBtn.addEventListener('click',openModal);
 closeBtns.forEach(function(btn){if(btn)btn.addEventListener('click',closeModal);});
 modal.addEventListener('click',function(e){if(e.target===modal)closeModal();});
 document.addEventListener('keydown',function(e){if(e.key==='Escape')closeModal();});
 if(<?php echo json_encode($_SERVER['REQUEST_METHOD']==='POST' && $messageType==='error'); ?>){openModal();}
})();
</script>
</body>
</html>
