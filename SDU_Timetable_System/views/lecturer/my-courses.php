<?php
/**
 * @var string[] $semesters
 * @var string   $selectedSemester
 * @var array[]  $courses  Each course may carry a prepared 'requirements' array.
 */
use App\Core\View;

View::partial('layouts/header', [
    'title' => 'My Courses | SDU',
    'styles' => ['assets/css/lecturer-sidebar.css', 'assets/css/pages/my-courses.css'],
]);
View::partial('partials/lecturer-sidebar');
?>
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
<?php else: ?><button type="button" class="button secondary see-requirements" data-modal="<?= e($course['modal_id']) ?>">See Requirements</button><?php endif; ?></td></tr>
<?php endforeach; endif; ?>
</tbody></table></div>
</section>
<div class="grid"><div class="summary-card"><h2><?= count($courses) ?></h2>My Courses</div><div class="summary-card"><h2>—</h2>Total Students<p class="muted">Student enrollment data is not connected yet.</p></div><div class="summary-card"><h2>—</h2>Class Sessions / Week<p class="muted">Course schedules are not recorded yet.</p></div></div>
</div>
</main>


<?php foreach ($courses as $course): if ($course['requirements'] === null) continue;
    $req = $course['requirements'];
    $modalId = $course['modal_id'];
?>
<div class="req-backdrop" id="<?= e($modalId) ?>" role="dialog" aria-modal="true" aria-labelledby="<?= e($modalId) ?>-title">
<div class="req-modal"><div class="req-modal-head"><div><h2 id="<?= e($modalId) ?>-title">Submitted Requirements</h2><p class="muted" style="margin:7px 0 0"><?= e($course['course_code']) ?> — <?= e($course['course_name']) ?> · <?= e($course['semester']) ?></p></div><button type="button" class="req-close" aria-label="Close">&times;</button></div>
<div class="req-summary">
<div class="req-item full"><div class="req-label">Preferred teaching times (priority order)</div><div class="req-value req-time-list">
<?php if (empty($req['times'])): ?>Not set<?php else: foreach ($req['times'] as $time): ?>
<span class="req-time-pill" style="background:<?= e($time['background']) ?>;color:<?= e($time['color']) ?>;border-color:<?= e($time['background']) ?>">Priority <?= $time['priority'] ?>: <?= e($time['day']) ?>, <?= e($time['slot_text']) ?></span>
<?php endforeach; endif; ?></div></div>
<div class="req-item"><div class="req-label">Classroom Type</div><div class="req-value"><?= e($course['classroom_type'] ?: 'Not specified') ?></div></div>
<div class="req-item"><div class="req-label">Minimum Capacity</div><div class="req-value"><?= $course['minimum_capacity'] !== null && $course['minimum_capacity'] !== '' ? e($course['minimum_capacity']) . ' students' : 'Not specified' ?></div></div>
<div class="req-item"><div class="req-label">Preferred Building</div><div class="req-value"><?= e($course['preferred_building'] ?: 'No preference') ?></div></div>
<div class="req-item"><div class="req-label">Seat Distribution</div><div class="req-value"><?= $course['seat_columns'] ? e($course['seat_columns']) . ' column(s)' : 'Not specified' ?></div></div>
<div class="req-item full"><div class="req-label">Required Equipment</div><div class="req-value">
<?= $req['equipment_text'] !== '' ? e($req['equipment_text']) : 'None selected' ?>
</div></div>
<div class="req-item full"><div class="req-label">Special Requirements</div><div class="req-value"><?= trim((string)($course['special_requirements'] ?? '')) !== '' ? nl2br(e($course['special_requirements'])) : 'None' ?></div></div>
</div>
<div class="req-modal-actions"><button type="button" class="button secondary req-close-action">Close</button><a class="button" href="<?= e($req['change_url']) ?>">Request Changes</a></div>
</div></div>
<?php endforeach; ?>
<?php View::partial('layouts/footer', ['scripts' => ['assets/js/pages/my-courses.js']]); ?>
