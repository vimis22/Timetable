<?php
session_name("SDU_LECTURER_SESSION");
session_start();
require_once "db.php";

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'Lecturer') {
    header("Location: login.php");
    exit;
}

$userId = (int)$_SESSION['user_id'];
$days = ['Monday','Tuesday','Wednesday','Thursday','Friday'];
$slotLabels = ['morning' => '08:00–12:00', 'afternoon' => '12:00–16:00'];

$semesterStmt = $pdo->prepare("SELECT DISTINCT ca.semester
    FROM public.classroom_allocations ca
    JOIN public.classroom_requests cr ON cr.request_id = ca.request_id
    WHERE cr.user_id = ? AND cr.status = 'Allocated'
    ORDER BY ca.semester DESC");
$semesterStmt->execute([$userId]);
$semesters = $semesterStmt->fetchAll(PDO::FETCH_COLUMN);

$selectedSemester = trim((string)($_GET['semester'] ?? ''));
if ($selectedSemester === '' || !in_array($selectedSemester, $semesters, true)) {
    $selectedSemester = $semesters[0] ?? '';
}

$allocations = [];
if ($selectedSemester !== '') {
    $stmt = $pdo->prepare("SELECT
            ca.allocation_id,
            ca.semester,
            ca.day,
            ca.slot,
            c.course_code,
            c.course_name,
            cl.room_number,
            cl.building_name,
            cl.campus,
            cl.capacity
        FROM public.classroom_allocations ca
        JOIN public.classroom_requests cr
          ON cr.request_id = ca.request_id
         AND cr.user_id = :user_id
         AND cr.status = 'Allocated'
        JOIN public.courses c ON c.course_id = ca.course_id
        JOIN public.classrooms cl ON cl.classroom_id = ca.classroom_id
        WHERE LOWER(ca.semester) = LOWER(:semester)
        ORDER BY
            CASE ca.day WHEN 'Monday' THEN 1 WHEN 'Tuesday' THEN 2 WHEN 'Wednesday' THEN 3
                WHEN 'Thursday' THEN 4 WHEN 'Friday' THEN 5 ELSE 6 END,
            CASE ca.slot WHEN 'morning' THEN 1 ELSE 2 END,
            c.course_code");
    $stmt->execute(['user_id' => $userId, 'semester' => $selectedSemester]);
    $allocations = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function h($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Classrooms | SDU</title>
<style>
*{box-sizing:border-box}body{margin:0;font-family:Arial,sans-serif;background:#eef4f8;color:#14212b}.app{display:flex;min-height:100vh}
.logo small{display:block;font-size:12px;font-weight:normal;margin-top:5px}
.nav{display:block;padding:13px 10px;margin:8px 0;border-radius:8px;color:white;text-decoration:none}.nav.active,.nav:hover{background:#087783}.logout{margin-top:45px}
header{background:white;padding:25px 30px;border-bottom:1px solid #dce6eb}header h1{margin:0 0 8px;font-size:26px}.muted{color:#60727c;font-size:14px;line-height:1.5}.content{padding:25px;max-width:1200px;margin:auto}
.panel{background:white;border-radius:12px;padding:22px;margin-bottom:22px;box-shadow:0 3px 12px #18384412}.panel h2{margin-top:0}.field{max-width:360px;margin:15px 0}label{display:block;font-weight:bold;margin-bottom:7px}select{width:100%;padding:11px;border:1px solid #ccd8df;border-radius:7px;background:white;font-size:15px}
.table-wrap{overflow-x:auto}table{width:100%;border-collapse:collapse}th,td{text-align:left;padding:13px 9px;border-bottom:1px solid #e3eaee;vertical-align:middle}th{background:#00636e;color:white}.course-code{font-weight:bold;color:#00545e}.course-name{display:block;margin-top:5px;color:#60727c;font-size:13px}.status{color:#60727c;font-size:13px}
.empty-message{padding:20px;background:#edf7f8;border-radius:8px;color:#24434b;line-height:1.6}
@media(max-width:700px){.content{padding:12px}header{padding:18px}.panel{padding:13px}table{font-size:12px}th,td{padding:8px 4px}.nav{font-size:13px}}
</style>
    <link rel="stylesheet" href="lecturer-sidebar.css">
</head>
<body>
<div class="app">
<?php include __DIR__ . '/lecturer-sidebar.php'; ?>
<main class="main">
<header><h1>My Classrooms</h1><div class="muted">Classrooms and times allocated to your courses by Admin.</div></header>
<div class="content">
<section class="panel">
<h2>Allocated Classrooms</h2>
<form method="GET" action="lecturer-classrooms.php"><div class="field"><label for="semester">Semester</label>
<select name="semester" id="semester" onchange="this.form.submit()">
<?php if (!$semesters): ?><option value="">No allocated semesters</option>
<?php else: foreach ($semesters as $semester): ?><option value="<?= h($semester) ?>" <?= $semester === $selectedSemester ? 'selected' : '' ?>><?= h($semester) ?></option><?php endforeach; endif; ?>
</select></div></form>
<div class="table-wrap"><table><thead><tr><th>Course</th><th>Classroom</th><th>Building / Campus</th><th>Capacity</th><th>Day</th><th>Time</th></tr></thead><tbody>
<?php if (!$allocations): ?><tr><td colspan="6"><div class="empty-message">No classrooms have been allocated to your courses for this semester yet.</div></td></tr>
<?php else: foreach ($allocations as $allocation): ?>
<tr>
<td><span class="course-code"><?= h($allocation['course_code']) ?></span><span class="course-name"><?= h($allocation['course_name']) ?></span></td>
<td><?= h($allocation['room_number']) ?></td>
<td><?= h(trim(($allocation['building_name'] ?? '') . (($allocation['campus'] ?? '') !== '' ? ' / ' . $allocation['campus'] : ''))) ?></td>
<td><?= h($allocation['capacity']) ?> students</td>
<td><?= h($allocation['day']) ?></td>
<td><?= h($slotLabels[$allocation['slot']] ?? $allocation['slot']) ?></td>
</tr>
<?php endforeach; endif; ?>
</tbody></table></div>
</section>
</div>
</main>
</div>
</body>
</html>
