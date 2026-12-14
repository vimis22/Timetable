<?php
/**
 * @var string   $adminName
 * @var string   $message
 * @var string   $messageType
 * @var bool     $showDeletedNotice
 * @var bool     $openAddModal          Re-open the Add Lecturer modal (failed submit).
 * @var array    $old                   Previously submitted form values.
 * @var string   $csrfToken
 * @var array[]  $allLecturers
 * @var array[]  $lecturers             Lecturers after filtering.
 * @var string[] $departmentOptions
 * @var string   $departmentFilter
 * @var string   $lecturerSearch
 * @var array    $lecturerCourseDetails lecturerId => term => courses (for the modal).
 */
use App\Core\View;

View::partial('layouts/header', [
    'title' => 'Lecturers List - SDU Timetable System',
    'styles' => ['assets/css/pages/admin-lecturers.css', 'assets/css/admin-sidebar.css'],
]);
View::partial('partials/admin-sidebar');
?>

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
<?php if ($showDeletedNotice): ?>
<div class="message success">Lecturer account and lecturer-owned records were deleted successfully.</div>
<?php endif; ?>

<div class="modal-backdrop" id="addLecturerModal" aria-hidden="true" data-open-on-load="<?= $openAddModal ? '1' : '0' ?>">
<div class="modal" role="dialog" aria-modal="true" aria-labelledby="addLecturerTitle">
<div class="modal-heading"><div><h2 id="addLecturerTitle">Add Lecturer</h2><p class="hint">Create a lecturer account. The password will be securely hashed.</p></div>
<button type="button" class="modal-close" id="closeAddLecturerX" aria-label="Close">&times;</button></div>
<form method="post" autocomplete="off" id="addLecturerForm">
<input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
<div class="form-grid">
<div class="field">
<label for="full_name">Full Name</label>
<input type="text" id="full_name" name="full_name" maxlength="150" required value="<?= e($old['full_name'] ?? '') ?>">
</div>
<div class="field">
<label for="username">Username</label>
<input type="text" id="username" name="username" maxlength="80" required value="<?= e($old['username'] ?? '') ?>">
</div>
<div class="field">
<label for="email">Email Address</label>
<input type="email" id="email" name="email" maxlength="254" required value="<?= e($old['email'] ?? '') ?>">
</div>
<div class="field">
<label for="department">Department</label>
<input type="text" id="department" name="department" list="departmentSuggestions" maxlength="120"
       placeholder="Enter or select a department" required value="<?= e($old['department'] ?? '') ?>">
<datalist id="departmentSuggestions">
<option value="CSE">
<option value="Department of Mathematics and Computer Science">
<?php foreach ($departmentOptions as $departmentOption): ?>
<option value="<?= e($departmentOption) ?>">
<?php endforeach; ?>
</datalist>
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
<p class="hint">Filter by department or search lecturer names and email addresses. Search suggestions appear as you type.</p>

<form method="get" class="list-filters">
<div class="field">
<label for="department_filter">Filter by Department</label>
<select id="department_filter" name="department_filter">
<option value="">All Departments</option>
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
<div class="empty-classrooms">No lecturers match the selected department or search.</div>
<?php else: ?>
<div class="lecturer-card-grid">
<?php foreach ($lecturers as $lecturer): ?>
<button type="button" class="lecturer-card-button"
        data-lecturer-id="<?= (int)$lecturer['user_id'] ?>"
        data-lecturer-name="<?= e($lecturer['full_name'] ?? '') ?>">
<span class="lecturer-card-name"><?= e($lecturer['full_name'] ?? '') ?></span>
<span class="lecturer-card-email"><?= e($lecturer['email'] ?? '') ?></span>
<span class="lecturer-card-department"><?= e($lecturer['department'] ?? 'Department not assigned') ?></span>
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
<input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
<input type="hidden" name="action" value="delete_lecturer">
<input type="hidden" name="lecturer_id" id="deleteLecturerId" value="">
<div class="delete-confirm-actions">
<button type="button" class="secondary" id="cancelDeleteLecturer">Cancel</button>
<button type="submit" class="delete-lecturer-button">Proceed</button>
</div>
</form>
</div>
</div>
<script type="application/json" id="lecturerCourseDetailsData"><?= json_encode($lecturerCourseDetails, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?></script>
</main>
<?php View::partial('layouts/footer', ['scripts' => ['assets/js/pages/admin-lecturers.js']]); ?>
