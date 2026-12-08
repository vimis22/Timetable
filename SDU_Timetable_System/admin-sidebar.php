<?php
// Shared navigation for all SDU Timetable System admin pages.
$adminSidebarPage = basename($_SERVER['PHP_SELF'] ?? '');
$adminSidebarActive = 'dashboard';
if (in_array($adminSidebarPage, ['admin-all-courses.php', 'admin-add-courses.php', 'admin-course-classification.php'], true)) {
    $adminSidebarActive = 'courses';
} elseif (in_array($adminSidebarPage, ['admin-change-requests.php'], true)) {
    $adminSidebarActive = 'change-requests';
} elseif ($adminSidebarPage === 'admin-classroom-requests.php') {
    $adminSidebarActive = 'classroom-requests';
} elseif ($adminSidebarPage === 'admin-all-classrooms.php') {
    $adminSidebarActive = 'classrooms';
} elseif (in_array($adminSidebarPage, ['admin-lecturers.php', 'admin-add-lecturer.php'], true)) {
    $adminSidebarActive = 'lecturers';
} elseif ($adminSidebarPage === 'admin-system-management.php') {
    $adminSidebarActive = 'system-management';
}
?>
<style>
/* Shared Admin Dashboard sidebar styling */
.sidebar{width:240px;height:100vh;position:fixed;top:0;left:0;background:#183153;color:white;padding:25px 15px;overflow-y:auto;z-index:1000}
.sidebar h2{font-size:20px;margin:0 0 30px;text-align:center;color:#fff}
.sidebar .nav{display:block;padding:13px 15px;margin-bottom:8px;color:white;text-decoration:none;border-radius:6px;font:inherit}
.sidebar .nav:hover,.sidebar .nav.active{background:#294b75;color:#fff}
.main{margin-left:240px;padding:30px;min-width:0}
@media(max-width:700px){.sidebar{width:100%;height:auto;position:relative;top:auto;left:auto}.sidebar .nav{display:inline-block}.main{margin-left:0;padding:15px}}
</style>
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
<style>
.admin-logout-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:100000;align-items:center;justify-content:center;padding:18px}
.admin-logout-overlay.open{display:flex}
.admin-logout-dialog{width:min(420px,100%);background:#fff;color:#263445;border-radius:12px;padding:26px;box-shadow:0 18px 55px rgba(0,0,0,.25);font-family:Arial,sans-serif}
.admin-logout-dialog h3{margin:0 0 12px;color:#183153;font-size:22px}
.admin-logout-dialog p{margin:0 0 24px;line-height:1.5;color:#5b6572}
.admin-logout-actions{display:flex;justify-content:flex-end;gap:12px}
.admin-logout-actions button,.admin-logout-actions a{border:0;border-radius:6px;padding:10px 18px;font:inherit;font-weight:600;cursor:pointer;text-decoration:none}
#adminLogoutCancel{background:#e9edf2;color:#263445}
#adminLogoutProceed{background:#183153;color:#fff}
</style>
<script>
(function(){
  const modal = document.getElementById('adminLogoutModal');
  const cancel = document.getElementById('adminLogoutCancel');
  if (!modal || !cancel) return;
  function openModal(){ modal.classList.add('open'); modal.setAttribute('aria-hidden','false'); cancel.focus(); }
  function closeModal(){ modal.classList.remove('open'); modal.setAttribute('aria-hidden','true'); }
  document.addEventListener('click', function(event){
    const link = event.target.closest('a[href]');
    if (!link || link.id === 'adminLogoutProceed') return;
    const target = (link.getAttribute('href') || '').split('?')[0].split('#')[0];
    if (target === 'logout.php' || target.endsWith('/logout.php')) { event.preventDefault(); openModal(); }
  });
  cancel.addEventListener('click', closeModal);
  modal.addEventListener('click', function(event){ if(event.target === modal) closeModal(); });
  document.addEventListener('keydown', function(event){ if(event.key === 'Escape' && modal.classList.contains('open')) closeModal(); });
})();
</script>
