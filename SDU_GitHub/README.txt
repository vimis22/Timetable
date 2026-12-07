SDU Lecturer Sidebar Update

Files:
- lecturer-sidebar.php: reusable navigation component with active-page highlighting and mobile menu.
- lecturer-sidebar.css: shared responsive sidebar styling.
- lecturer-classrooms.php
- my-courses.php
- my-requests.php
- course-requirements.php

Installation:
1. Back up your existing four PHP pages.
2. Extract all six files into the same project folder as db.php and login.php.
3. Allow the four PHP pages to be overwritten.
4. Ensure teacher_dashboard.php, timetable.php, profile.php and logout.php exist in that folder.
   The sidebar links to these page names. If timetable/profile pages do not exist yet, those links
   will need to be updated or the pages created before using them.
5. Test each lecturer page on desktop and a narrow/mobile browser width.

Notes:
- Existing page-specific SQL, forms, and business logic are retained.
- The shared sidebar detects the current PHP filename to highlight the active navigation item.
- The mobile sidebar opens with the Menu button and closes by selecting a link, clicking the backdrop,
  or pressing Escape.
- All pages still use their existing SDU_LECTURER_SESSION checks.
