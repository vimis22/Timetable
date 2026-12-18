<?php
session_name("SDU_LECTURER_SESSION");
session_start();
require_once "db.php";

/* Only logged-in lecturers can access this page */
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'Lecturer') {
    header("Location: login.php");
    exit;
}

$userId = (int) $_SESSION['user_id'];

/* Load semesters assigned to this lecturer */
$semesterStmt = $pdo->prepare("SELECT DISTINCT semester FROM lecturer_courses WHERE user_id = :user_id ORDER BY semester");
$semesterStmt->execute(['user_id' => $userId]);
$semesters = $semesterStmt->fetchAll(PDO::FETCH_COLUMN);

$selectedSemester = $_GET['semester'] ?? ($semesters[0] ?? '');
if (!in_array($selectedSemester, $semesters, true)) {
    $selectedSemester = $semesters[0] ?? '';
}

/* Load assigned courses and any requirements already submitted */
$courses = [];
if ($selectedSemester !== '') {
    $courseStmt = $pdo->prepare("
        SELECT c.course_id, c.course_code, c.course_name, c.department, c.credits,
               lc.semester,
               co.student_capacity AS course_capacity,
               cr.requirement_id,
               cr.preferred_times,
               cr.classroom_type,
               cr.minimum_capacity,
               cr.required_equipment,
               cr.equipment_quantities,
               cr.preferred_building,
               cr.seat_columns,
               cr.special_requirements,
               alloc.schedule_text,
               alloc.classroom_text
        FROM lecturer_courses lc
        JOIN courses c ON c.course_id = lc.course_id
        LEFT JOIN course_offerings co
          ON co.course_id = lc.course_id
         AND LOWER(co.semester) = LOWER(lc.semester)
        LEFT JOIN course_requirements cr
          ON cr.user_id = lc.user_id
         AND cr.course_id = lc.course_id
         AND LOWER(cr.semester) = LOWER(lc.semester)
        LEFT JOIN LATERAL (
            SELECT
                string_agg(x.schedule_label, ' | ' ORDER BY x.day_order, x.slot_order) AS schedule_text,
                string_agg(x.room_label, ' | ' ORDER BY x.day_order, x.slot_order) AS classroom_text
            FROM (
                SELECT DISTINCT
                    ca.day,
                    CASE ca.day WHEN 'Monday' THEN 1 WHEN 'Tuesday' THEN 2 WHEN 'Wednesday' THEN 3
                        WHEN 'Thursday' THEN 4 WHEN 'Friday' THEN 5 ELSE 6 END AS day_order,
                    CASE ca.slot WHEN 'morning' THEN 1 ELSE 2 END AS slot_order,
                    ca.day || ' ' || CASE ca.slot WHEN 'morning' THEN '08:00–12:00' ELSE '12:00–16:00' END AS schedule_label,
                    cl.room_number || CASE WHEN COALESCE(cl.building_name,'') <> '' THEN ' (' || cl.building_name || ')' ELSE '' END AS room_label
                FROM classroom_allocations ca
                JOIN classroom_requests cra
                  ON cra.request_id = ca.request_id
                 AND cra.user_id = lc.user_id
                 AND cra.status = 'Allocated'
                JOIN classrooms cl ON cl.classroom_id = ca.classroom_id
                WHERE ca.course_id = lc.course_id
                  AND LOWER(ca.semester) = LOWER(lc.semester)
            ) x
        ) alloc ON TRUE
        WHERE lc.user_id = :user_id
          AND LOWER(lc.semester) = LOWER(:semester)
        ORDER BY c.course_code
    ");
    $courseStmt->execute(['user_id' => $userId, 'semester' => $selectedSemester]);
    $courses = $courseStmt->fetchAll(PDO::FETCH_ASSOC);
}

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function decodeJsonValue($value, $fallback = []) {
    if (is_array($value)) return $value;
    if ($value === null || $value === '') return $fallback;
    $decoded = json_decode((string)$value, true);
    return is_array($decoded) ? $decoded : $fallback;
}

/* Link to requirements for the first assigned course */
$requirementsLink = 'course-requirements.php';
if (!empty($courses)) {
    $requirementsLink .= '?course_id=' . urlencode((string)$courses[0]['course_id'])
        . '&semester=' . urlencode((string)$courses[0]['semester']);
}

$equipmentLabels = [
    'Projector' => 'Projector',
    'Smartboard' => 'Smartboard',
    'Whiteboard' => 'Whiteboard',
    'Blackboard' => 'Blackboard',
    'Video conferencing' => 'Video conferencing',
    'Microphone' => 'Microphone',
    'Document camera' => 'Document camera',
    'Lecture recording' => 'Lecture recording',
    'Windows (daylight)' => 'Windows (daylight)',
    'Wheelchair access' => 'Wheelchair access'
];
$dayOrder = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
$slotLabels = ['morning' => '08:00–12:00', 'afternoon' => '12:00–16:00'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Courses | SDU</title>
<link rel="stylesheet" href="lecturer-sidebar.css">
<style>
*{box-sizing:border-box}body{margin:0;font-family:Arial,sans-serif;background:#eef4f8;color:#14212b}
.main{min-width:0}header{background:white;padding:25px 30px;border-bottom:1px solid #dce6eb}header h1{margin:0 0 8px;font-size:26px}.muted{color:#60727c;font-size:14px}.content{padding:25px;max-width:1200px;margin:auto}
.panel{background:white;border-radius:12px;padding:22px;margin-bottom:22px;box-shadow:0 3px 12px #18384412}.panel h2{margin-top:0}.semester-bar{max-width:360px;margin:15px 0}.field{margin:16px 0}label{display:block;font-weight:bold;margin-bottom:7px}select{width:100%;padding:11px;border:1px solid #ccd8df;border-radius:7px;background:white;font-size:15px}
.table-wrap{overflow-x:auto}table{width:100%;border-collapse:collapse}th,td{text-align:left;padding:13px 9px;border-bottom:1px solid #e3eaee;vertical-align:middle}th{background:#00636e;color:white}.course-code{font-weight:bold;color:#00545e}.course-name{display:block;margin-top:5px;color:#60727c;font-size:13px}
.button{display:inline-block;background:#00545e;color:white;border:0;padding:11px 15px;border-radius:7px;cursor:pointer;font-weight:bold;font-size:13px;text-decoration:none;white-space:nowrap}.button:hover{background:#087b87}.button.secondary{background:white;color:#00545e;border:1px solid #087b87}.button.secondary:hover{background:#e3f5f5}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:15px}.summary-card{background:white;border-radius:12px;padding:22px;box-shadow:0 3px 12px #18384412}.summary-card h2{margin:0 0 8px;color:#00545e;font-size:28px}.empty-message{padding:20px;background:#edf7f8;border-radius:8px;color:#24434b;line-height:1.6}.status{color:#60727c;font-size:13px}
/* Read-only requirements modal */
.req-backdrop{display:none;position:fixed;inset:0;z-index:1000;background:rgba(8,25,35,.62);padding:20px;overflow-y:auto;box-sizing:border-box;align-items:flex-start;justify-content:center}
.req-backdrop.open{display:flex}.req-modal{width:min(760px,100%);max-height:calc(100vh - 40px);max-height:calc(100dvh - 40px);overflow-y:auto;overscroll-behavior:contain;background:#fff;border-radius:14px;padding:25px;box-shadow:0 18px 55px #0003;box-sizing:border-box;margin:auto 0}
.req-modal-head{display:flex;align-items:flex-start;justify-content:space-between;gap:15px;border-bottom:1px solid #e4ebef;padding-bottom:15px;margin-bottom:18px}.req-modal-head h2{margin:0;color:#00545e}.req-close{border:0;background:#edf4f6;color:#23434b;border-radius:8px;font-size:26px;width:38px;height:38px;cursor:pointer;flex-shrink:0;line-height:1}
.req-summary{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.req-item{border:1px solid #e0e9ed;border-radius:9px;padding:13px;background:#fbfdfe;min-width:0}.req-item.full{grid-column:1/-1}.req-label{font-size:12px;text-transform:uppercase;letter-spacing:.04em;color:#60727c;font-weight:bold;margin-bottom:7px}.req-value{color:#1c3038;line-height:1.5;overflow-wrap:anywhere}.req-time-list{display:flex;flex-wrap:wrap;gap:8px}.req-time-pill{border-radius:7px;padding:8px 10px;font-size:13px;font-weight:bold;background:#e5f3eb;color:#075b42;border:1px solid #b8ddc9}.req-modal-actions{display:flex;justify-content:flex-end;gap:10px;margin-top:22px;padding-top:15px;border-top:1px solid #e4ebef}
@media(max-width:700px){.sidebar{width:125px;padding:12px 8px}.logo{font-size:18px;margin-bottom:25px}.content{padding:12px}header{padding:18px}.panel,.summary-card{padding:13px}table{font-size:12px}th,td{padding:8px 4px}.nav{font-size:13px}.req-backdrop{padding:10px}.req-modal{max-height:calc(100vh - 20px);max-height:calc(100dvh - 20px);padding:18px}.req-summary{grid-template-columns:1fr}.req-item.full{grid-column:auto}.req-modal-actions{flex-direction:column}.req-modal-actions .button{width:100%;text-align:center}}
</style>
</head>
<body>
<?php include "lecturer-sidebar.php"; ?>
<main class="main">
<header><h1>My Courses</h1><div class="muted">My Allocated Courses</div></header>
<div class="content">
<section class="panel">
<h2>My Allocated Courses</h2>
<form method="GET" action="my-courses.php"><div class="field semester-bar"><label for="semester">Current Term / Semester</label>
<select name="semester" id="semester" onchange="this.form.submit()">
<?php if (empty($semesters)): ?><option value="">No assigned semesters</option>
<?php else: foreach ($semesters as $semester): ?><option value="<?= e($semester) ?>" <?= $semester === $selectedSemester ? 'selected' : '' ?>><?= e($semester) ?></option><?php endforeach; endif; ?>
</select></div></form>
<p class="muted">Classroom and schedule details appear here after Admin allocates a classroom and time to your course.</p>
<div class="table-wrap"><table><thead><tr><th>Course</th><th>Schedule</th><th>Course Capacity</th><th>Classroom</th><th>Action</th></tr></thead><tbody>
<?php if (empty($courses)): ?><tr><td colspan="5"><div class="empty-message">No courses are assigned to you for this semester.</div></td></tr>
<?php else: foreach ($courses as $course): $hasRequirements = !empty($course['requirement_id']); ?>
<tr><td><span class="course-code"><?= e($course['course_code']) ?></span><span class="course-name"><?= e($course['course_name']) ?></span></td>
<td><?= !empty($course['schedule_text']) ? e($course['schedule_text']) : '<span class="status">Not scheduled</span>' ?></td><td><?= !empty($course['course_capacity']) ? e($course['course_capacity']) . ' students' : '<span class="status">Not set by Admin</span>' ?></td><td><?= !empty($course['classroom_text']) ? e($course['classroom_text']) : '<span class="status">Not assigned</span>' ?></td>
<td><?php if (!$hasRequirements): ?><a class="button" href="course-requirements.php?course_id=<?= urlencode((string)$course['course_id']) ?>&amp;semester=<?= urlencode((string)$course['semester']) ?>">Set Requirements</a>
<?php else: ?><button type="button" class="button secondary see-requirements" data-modal="requirements-<?= (int)$course['course_id'] ?>-<?= e(rawurlencode((string)$course['semester'])) ?>">See Requirements</button><?php endif; ?></td></tr>
<?php endforeach; endif; ?>
</tbody></table></div>
</section>
<div class="grid"><div class="summary-card"><h2><?= count($courses) ?></h2>My Courses</div><div class="summary-card"><h2>—</h2>Total Students<p class="muted">Student enrollment data is not connected yet.</p></div><div class="summary-card"><h2>—</h2>Class Sessions / Week<p class="muted">Course schedules are not recorded yet.</p></div></div>
</div>
</main>

<?php foreach ($courses as $course): if (empty($course['requirement_id'])) continue;
    $times = decodeJsonValue($course['preferred_times'] ?? null, []);
    $equipment = decodeJsonValue($course['required_equipment'] ?? null, []);
    $quantities = decodeJsonValue($course['equipment_quantities'] ?? null, []);
    $modalId = 'requirements-' . (int)$course['course_id'] . '-' . rawurlencode((string)$course['semester']);
    $changeUrl = 'course-requirements.php?course_id=' . urlencode((string)$course['course_id']) . '&semester=' . urlencode((string)$course['semester']) . '&open_request=1';
?>
<div class="req-backdrop" id="<?= e($modalId) ?>" role="dialog" aria-modal="true" aria-labelledby="<?= e($modalId) ?>-title">
<div class="req-modal"><div class="req-modal-head"><div><h2 id="<?= e($modalId) ?>-title">Submitted Requirements</h2><p class="muted" style="margin:7px 0 0"><?= e($course['course_code']) ?> — <?= e($course['course_name']) ?> · <?= e($course['semester']) ?></p></div><button type="button" class="req-close" aria-label="Close">&times;</button></div>
<div class="req-summary">
<div class="req-item full"><div class="req-label">Preferred teaching times (priority order)</div><div class="req-value req-time-list">
<?php if (empty($times)): ?>Not set<?php else: foreach ($times as $index => $time): $day = $time['day'] ?? ''; $slot = $time['slot'] ?? ''; $slotText = $slotLabels[$slot] ?? $slot; $priorityColors = ['#075b42','#279b68','#a9dcc0']; $priorityTextColors = ['#fff','#fff','#174b35']; ?>
<span class="req-time-pill" style="background:<?= e($priorityColors[min((int)$index,2)]) ?>;color:<?= e($priorityTextColors[min((int)$index,2)]) ?>;border-color:<?= e($priorityColors[min((int)$index,2)]) ?>">Priority <?= (int)$index+1 ?>: <?= e($day) ?>, <?= e($slotText) ?></span>
<?php endforeach; endif; ?></div></div>
<div class="req-item"><div class="req-label">Classroom Type</div><div class="req-value"><?= e($course['classroom_type'] ?: 'Not specified') ?></div></div>
<div class="req-item"><div class="req-label">Minimum Capacity</div><div class="req-value"><?= $course['minimum_capacity'] !== null && $course['minimum_capacity'] !== '' ? e($course['minimum_capacity']) . ' students' : 'Not specified' ?></div></div>
<div class="req-item"><div class="req-label">Preferred Building / Area</div><div class="req-value"><?= e($course['preferred_building'] ?: 'No preference') ?></div></div>
<div class="req-item"><div class="req-label">Seat Distribution</div><div class="req-value"><?= $course['seat_columns'] ? e($course['seat_columns']) . ' column(s)' : 'Not specified' ?></div></div>
<div class="req-item full"><div class="req-label">Required Equipment</div><div class="req-value">
<?php $equipmentLines = []; foreach ($equipment as $item) { if (!is_string($item)) continue; $qty = $quantities[$item] ?? null; $equipmentLines[] = ($equipmentLabels[$item] ?? $item) . ($qty !== null && $qty !== '' ? ' (quantity: ' . $qty . ')' : ''); } echo $equipmentLines ? e(implode(', ', $equipmentLines)) : 'None selected'; ?>
</div></div>
<div class="req-item full"><div class="req-label">Special Requirements</div><div class="req-value"><?= trim((string)($course['special_requirements'] ?? '')) !== '' ? nl2br(e($course['special_requirements'])) : 'None' ?></div></div>
</div>
<div class="req-modal-actions"><button type="button" class="button secondary req-close-action">Close</button><a class="button" href="<?= e($changeUrl) ?>">Request Changes</a></div>
</div></div>
<?php endforeach; ?>
<script>
(function(){
 let activeModal=null;
 function openModal(modal){if(!modal)return;activeModal=modal;modal.classList.add('open');document.body.style.overflow='hidden';const close=modal.querySelector('.req-close');if(close)close.focus();}
 function closeModal(modal){if(!modal)return;modal.classList.remove('open');activeModal=null;document.body.style.overflow='';}
 document.querySelectorAll('.see-requirements').forEach(button=>button.addEventListener('click',()=>openModal(document.getElementById(button.dataset.modal))));
 document.querySelectorAll('.req-backdrop').forEach(modal=>{
   modal.querySelectorAll('.req-close,.req-close-action').forEach(button=>button.addEventListener('click',()=>closeModal(modal)));
   modal.addEventListener('click',event=>{if(event.target===modal)closeModal(modal);});
 });
 document.addEventListener('keydown',event=>{if(event.key==='Escape'&&activeModal)closeModal(activeModal);});
})();
</script>
</body>
</html>