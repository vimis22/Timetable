<?php
// The separate classification page has been integrated into Add Courses and All Courses.
// Keep this legacy URL as a redirect so old bookmarks continue to work.
session_name("SDU_ADMIN_SESSION");
session_start();
header('Location: admin-all-courses.php');
exit;
