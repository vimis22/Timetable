<?php
/**
 * @var string $adminName
 */
use App\Core\View;

View::partial('layouts/header', [
    'title' => 'Planner Dashboard - SDU Timetable System',
    'styles' => ['assets/css/pages/admin-dashboard.css', 'assets/css/admin-sidebar.css'],
]);
View::partial('partials/admin-sidebar');
?>
<div class="main">
<div class="topbar"><h1>Planner Dashboard</h1><p>Welcome, <?= e($adminName) ?>.</p></div>
<div class="cards">
<div class="card"><h3>All Courses</h3><p>View all courses, check their assigned lecturers, and assign a lecturer to courses that have not yet been assigned.</p><a class="card-button" href="admin-all-courses.php">Manage Courses</a></div>
<div class="card"><h3>Requests Modification</h3><p>Review lecturers' requests to change their submitted classroom or preferred times.</p><a class="card-button" href="admin-change-requests.php">Review Requests</a></div>
<div class="card"><h3>Alloc. Classroom Requests</h3><p>Review lecturer classroom requests, compare matching room suggestions, and allocate a classroom at a preferred time.</p><a class="card-button" href="admin-classroom-requests.php">Allocate Classroom</a></div>
<div class="card"><h3>All Classrooms</h3><p>Browse all classrooms by building, search for a room, and select a classroom button.</p><a class="card-button" href="admin-all-classrooms.php">View All Classrooms</a></div>
<div class="card"><h3>Lecturers List</h3><p>Create lecturer accounts, enter their name, username, email, department and password, and view the lecturer list.</p><a class="card-button" href="admin-lecturers.php">Lecturers List</a></div>
<div class="card"><h3>System Management</h3><p>Manage system settings, including the course requirement submission deadline.</p><a class="card-button" href="admin-system-management.php">System Management</a></div>
</div></div>
<?php View::partial('layouts/footer'); ?>
