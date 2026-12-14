<?php
/**
 * @var string[] $semesters
 * @var string   $selectedSemester
 * @var array[]  $allocations
 */
use App\Core\View;
use App\Support\Schedule;

View::partial('layouts/header', [
    'title' => 'My Classrooms | SDU',
    'styles' => ['assets/css/pages/lecturer-classrooms.css', 'assets/css/lecturer-sidebar.css'],
]);
?>
<div class="app">
<?php View::partial('partials/lecturer-sidebar'); ?>
<main class="main">
<header><h1>My Classrooms</h1><div class="muted">Classrooms and times allocated to your courses by Admin.</div></header>
<div class="content">
<section class="panel">
<h2>Allocated Classrooms</h2>
<form method="GET" action="lecturer-classrooms.php"><div class="field"><label for="semester">Semester</label>
<select name="semester" id="semester" onchange="this.form.submit()">
<?php if (!$semesters): ?><option value="">No allocated semesters</option>
<?php else: foreach ($semesters as $semester): ?><option value="<?= e($semester) ?>" <?= $semester === $selectedSemester ? 'selected' : '' ?>><?= e($semester) ?></option><?php endforeach; endif; ?>
</select></div></form>
<div class="table-wrap"><table><thead><tr><th>Course</th><th>Classroom</th><th>Building / Campus</th><th>Capacity</th><th>Day</th><th>Time</th></tr></thead><tbody>
<?php if (!$allocations): ?><tr><td colspan="6"><div class="empty-message">No classrooms have been allocated to your courses for this semester yet.</div></td></tr>
<?php else: foreach ($allocations as $allocation): ?>
<tr>
<td><span class="course-code"><?= e($allocation['course_code']) ?></span><span class="course-name"><?= e($allocation['course_name']) ?></span></td>
<td><?= e($allocation['room_number']) ?></td>
<td><?= e(trim(($allocation['building_name'] ?? '') . (($allocation['campus'] ?? '') !== '' ? ' / ' . $allocation['campus'] : ''))) ?></td>
<td><?= e($allocation['capacity']) ?> students</td>
<td><?= e($allocation['day']) ?></td>
<td><?= e(Schedule::slotHours($allocation['slot'])) ?></td>
</tr>
<?php endforeach; endif; ?>
</tbody></table></div>
</section>
</div>
</main>
</div>
<?php View::partial('layouts/footer'); ?>
