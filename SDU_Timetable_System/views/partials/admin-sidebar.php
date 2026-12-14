<?php
/**
 * Shared navigation for all admin pages, plus the logout confirmation dialog.
 * Styles: assets/css/admin-sidebar.css (include it in the page head).
 */
$adminSidebarPage = App\Core\Router::currentPage();
$adminSidebarSections = [
    'courses'            => ['admin-all-courses.php', 'admin-add-courses.php', 'admin-course-classification.php'],
    'change-requests'    => ['admin-change-requests.php'],
    'classroom-requests' => ['admin-classroom-requests.php'],
    'classrooms'         => ['admin-all-classrooms.php'],
    'lecturers'          => ['admin-lecturers.php', 'admin-add-lecturer.php'],
    'system-management'  => ['admin-system-management.php'],
];
$adminSidebarActive = 'dashboard';
foreach ($adminSidebarSections as $section => $files) {
    if (in_array($adminSidebarPage, $files, true)) {
        $adminSidebarActive = $section;
        break;
    }
}
?>
<aside class="sidebar">
<h2>SDU Planner</h2>
<a class="nav <?= $adminSidebarActive === 'dashboard' ? 'active' : '' ?>" href="admin_dashboard.php">Dashboard</a>
<a class="nav <?= $adminSidebarActive === 'courses' ? 'active' : '' ?>" href="admin-all-courses.php">All Courses</a>
<a class="nav <?= $adminSidebarActive === 'change-requests' ? 'active' : '' ?>" href="admin-change-requests.php">Requests Modification</a>
<a class="nav <?= $adminSidebarActive === 'classroom-requests' ? 'active' : '' ?>" href="admin-classroom-requests.php">Alloc. Classroom Requests</a>
<a class="nav <?= $adminSidebarActive === 'classrooms' ? 'active' : '' ?>" href="admin-all-classrooms.php">All Classrooms</a>
<a class="nav <?= $adminSidebarActive === 'lecturers' ? 'active' : '' ?>" href="admin-lecturers.php">Lecturers List</a>
<a class="nav <?= $adminSidebarActive === 'system-management' ? 'active' : '' ?>" href="admin-system-management.php">System Management</a>
<a class="nav" href="logout.php">Logout</a>
</aside>

<!-- Shared logout confirmation: applies to every page using this sidebar. -->
<div id="adminLogoutModal" class="admin-logout-overlay" aria-hidden="true">
  <div class="admin-logout-dialog" role="dialog" aria-modal="true" aria-labelledby="adminLogoutTitle">
    <h3 id="adminLogoutTitle">Log out?</h3>
    <p>Are you sure you want to log out of the Planner account?</p>
    <div class="admin-logout-actions">
      <button type="button" id="adminLogoutCancel">Cancel</button>
      <a href="logout.php" id="adminLogoutProceed">Proceed</a>
    </div>
  </div>
</div>
<script src="assets/js/admin-sidebar.js"></script>
