<?php
session_name("SDU_ADMIN_SESSION");
session_start();
require_once "db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
    header("Location: login.php");
    exit;
}
$adminName = $_SESSION['full_name'] ?? 'Administrator';
function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Planner Dashboard - SDU Timetable System</title>
<style>
*{box-sizing:border-box}body{margin:0;font-family:Arial,sans-serif;background:#f4f6f9;color:#333}
.sidebar{width:240px;height:100vh;position:fixed;top:0;left:0;background:#183153;color:white;padding:25px 15px;overflow-y:auto}
.sidebar h2{font-size:20px;margin-bottom:30px;text-align:center}.nav{display:block;padding:13px 15px;margin-bottom:8px;color:white;text-decoration:none;border-radius:6px}
.nav:hover,.nav.active{background:#294b75}.main{margin-left:240px;padding:30px}
.topbar{background:white;padding:20px 25px;border-radius:8px;margin-bottom:25px;box-shadow:0 2px 6px rgba(0,0,0,.05)}
.topbar h1{margin:0 0 8px;font-size:26px}.topbar p{margin:0;color:#666}
.cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:20px}
.card{background:white;padding:25px;border-radius:8px;box-shadow:0 2px 6px rgba(0,0,0,.05)}
.card h3{margin-top:0;color:#183153}.card p{color:#666;line-height:1.5}
.card .status{display:inline-block;margin-top:10px;padding:7px 12px;background:#e8eef5;color:#183153;border-radius:5px;font-size:13px}
.card-button{display:inline-block;margin-top:12px;padding:10px 16px;background:#183153;color:white;text-decoration:none;border-radius:6px;font-size:14px}
.card-button:hover{background:#294b75}
@media(max-width:700px){.sidebar{width:100%;height:auto;position:relative}.main{margin-left:0;padding:15px}}
</style></head><body>
<?php include __DIR__ . '/admin-sidebar.php'; ?>
<div class="main">
<div class="topbar"><h1>Planner Dashboard</h1><p>Welcome, <?php echo e($adminName); ?>.</p></div>
<div class="cards">
<div class="card"><h3>All Courses</h3><p>View all courses, check their assigned lecturers, and assign a lecturer to courses that have not yet been assigned.</p><a class="card-button" href="admin-all-courses.php">Manage Courses</a></div>
<div class="card"><h3>Requests Modification</h3><p>Review lecturers' requests to change their submitted classroom or preferred times.</p><a class="card-button" href="admin-change-requests.php">Review Requests</a></div>
<div class="card"><h3>Alloc. Classroom Requests</h3><p>Review lecturer classroom requests, compare matching room suggestions, and allocate a classroom at a preferred time.</p><a class="card-button" href="admin-classroom-requests.php">Allocate Classroom</a></div>
<div class="card"><h3>All Classrooms</h3><p>Browse all classrooms by building, search for a room, and select a classroom button.</p><a class="card-button" href="admin-all-classrooms.php">View All Classrooms</a></div>
<div class="card"><h3>Lecturers List</h3><p>Create lecturer accounts, enter their name, username, email, department and password, and view the lecturer list.</p><a class="card-button" href="admin-lecturers.php">Lecturers List</a></div>
<div class="card"><h3>System Management</h3><p>Manage system settings, including the course requirement submission deadline.</p><a class="card-button" href="admin-system-management.php">System Management</a></div>
</div></div></body></html>
