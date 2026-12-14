<?php
/**
 * @var string   $adminName
 * @var string   $message
 * @var string   $messageType
 * @var string   $csrfToken
 * @var string[] $departmentOptions
 * @var string[] $semesterOptions
 * @var string   $selectedSemester
 * @var string   $courseView        'active' or 'muted'.
 * @var array[]  $courses           Each with prepared 'details' for the popup.
 * @var int      $assignedCount
 * @var int      $unassignedCount
 * @var array[]  $lecturers         Lecturers that can be assigned.
 */
use App\Core\View;

View::partial('layouts/header', [
    'title' => 'All Courses | SDU Admin',
    'styles' => ['assets/css/pages/admin-all-courses.css', 'assets/css/admin-sidebar.css'],
]);
View::partial('partials/admin-sidebar');
?>

<main class="main" data-selected-semester="<?= e($selectedSemester) ?>">
    <header class="topbar">
        <h1>All Courses</h1>
        <p>Welcome, <?= e($adminName) ?>. View courses and manage lecturer assignments.</p>
    </header>

    <?php if ($message !== ''): ?>
        <div class="message <?= e($messageType) ?>" role="status"><?= e($message) ?></div>
    <?php endif; ?>

    <div class="semester-row">
        <form class="semester-field" method="GET" action="admin-all-courses.php">
            <label for="semester">Semester</label>
            <select id="semester" name="semester" onchange="this.form.submit()">
                <?php foreach ($semesterOptions as $semesterOption): ?>
                    <option value="<?= e($semesterOption) ?>" <?= $semesterOption === $selectedSemester ? 'selected' : '' ?>><?= e($semesterOption) ?></option>
                <?php endforeach; ?>
            </select>
        </form>
        <a class="button" href="admin-add-courses.php"><span aria-hidden="true">＋</span> Add Courses</a>
    </div>

    <div class="summary">
        <div class="summary-card"><span>Total Courses</span><strong><?= count($courses) ?></strong></div>
        <div class="summary-card"><span>Assigned Lecturers</span><strong><?= $assignedCount ?></strong></div>
        <div class="summary-card"><span>Unassigned Courses</span><strong><?= $unassignedCount ?></strong></div>
    </div>

    <section class="panel">
        <div class="course-list-heading"><h2><?= $courseView === 'muted' ? 'Muted Courses' : 'Course List' ?> — <?= e($selectedSemester) ?></h2>
            <div class="course-view-tabs"><a class="button <?= $courseView === 'active' ? '' : 'secondary' ?>" href="admin-all-courses.php?semester=<?= urlencode($selectedSemester) ?>&view=active">Offered Courses</a><a class="button <?= $courseView === 'muted' ? '' : 'secondary' ?>" href="admin-all-courses.php?semester=<?= urlencode($selectedSemester) ?>&view=muted">Muted Courses</a></div></div>
        <?php if ($courses): ?>
            <div class="course-filter-search-row">
                <form class="department-filter" method="get" action="admin-all-courses.php" onsubmit="return false;">
                    <label for="departmentFilter">Department</label>
                    <select id="departmentFilter" aria-label="Filter courses by department">
                        <option value="">All departments</option>
                        <?php foreach ($departmentOptions as $departmentOption): ?>
                            <option value="<?= e($departmentOption) ?>"><?= e($departmentOption) ?></option>
                        <?php endforeach; ?>
                    </select>
                </form>
                <div class="course-search" id="courseSearchArea">
                    <label for="courseSearchInput">Search <?= $courseView === 'muted' ? 'muted' : 'offered' ?> courses</label>
                    <input type="search" id="courseSearchInput" class="course-search-input" placeholder="Start typing a course code or name..." autocomplete="off" aria-autocomplete="list" aria-controls="courseSearchSuggestions">
                    <div class="course-suggestions" id="courseSearchSuggestions" role="listbox"></div>
                </div>
            </div>
        <?php endif; ?>
        <?php if (!$courses): ?>
            <div class="empty">No courses have been added yet.</div>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Course Details</th><th>Department / Course Type</th><th>Credits</th><th>Course Capacity</th><th>Assigned Lecturer</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>
                    <?php foreach ($courses as $course): ?>
                        <tr id="course-row-<?= (int)$course['course_id'] ?>" data-course-search="<?= e(strtolower($course['course_code'] . ' ' . $course['course_name'])) ?>" data-course-department="<?= e($course['department'] ?? '') ?>" data-course-id="<?= (int)$course['course_id'] ?>" data-course-details="<?= e(json_encode($course['details'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT)) ?>">
                            <td><button type="button" class="course-detail-button" data-open-course><span class="course-code"><?= e($course['course_code']) ?></span><span class="course-name"><?= e($course['course_name']) ?></span><span class="course-open-hint">View details</span></button></td>
                            <td class="course-classification-info">
                                <strong><?= e($course['department'] ?: 'Department not set') ?></strong>
                                <span><?= e($course['course_type'] ?: 'Course type not set') ?></span>
                            </td>
                            <td><?= e($course['credits'] ?? '—') ?></td>
                            <td><?= !empty($course['student_capacity']) ? e($course['student_capacity']) . ' students' : '<span class="lecturer-detail">Not set</span>' ?></td>
                            <td>
                                <?php if (!empty($course['assigned_user_id'])): ?>
                                    <span class="assigned-name"><?= e($course['lecturer_name'] ?? 'Lecturer') ?></span>
                                    <span class="lecturer-detail"><?= e($course['lecturer_username'] ?? '') ?><?= !empty($course['lecturer_email']) ? ' · ' . e($course['lecturer_email']) : '' ?></span>
                                <?php else: ?>
                                    <span class="lecturer-detail">Not assigned</span>
                                <?php endif; ?>
                            </td>
                            <td><span class="status <?= !empty($course['assigned_user_id']) ? 'assigned' : 'unassigned' ?>"><?= !empty($course['assigned_user_id']) ? 'Assigned' : 'Unassigned' ?></span><?php if (!empty($course['is_muted'])): ?><span class="status muted-status">Muted</span><?php endif; ?></td>
                            <td>
                                <?php if (empty($course['assigned_user_id']) && empty($course['is_muted'])): ?>
                                    <button type="button" class="button assign js-open-lecturer-modal" data-course-id="<?= (int)$course['course_id'] ?>" data-course-name="<?= e($course['course_code'] . ' — ' . $course['course_name']) ?>" data-change="0">Assign Lecturer</button>
                                <?php elseif (!empty($course['assigned_user_id']) && empty($course['is_muted'])): ?>
                                    <button type="button" class="button assign js-open-lecturer-modal" data-course-id="<?= (int)$course['course_id'] ?>" data-course-name="<?= e($course['course_code'] . ' — ' . $course['course_name']) ?>" data-change="1">Change Lecturer</button>
                                <?php elseif (!empty($course['assigned_user_id'])): ?>
                                    <span class="lecturer-detail">Muted offering</span>
                                <?php else: ?>
                                    <span class="lecturer-detail">Muted offering</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</main>

<div class="modal-backdrop" id="courseDetailsModal" role="dialog" aria-modal="true" aria-labelledby="courseDetailsTitle">
    <div class="modal course-details-modal">
        <div class="modal-head"><div><h2 id="courseDetailsTitle">Course Details</h2><p class="lecturer-detail">Full course information and offering controls</p></div><div class="course-modal-head-actions"><div id="courseEditButtonWrap"><button type="button" class="button" id="editCourseButton">Edit</button></div><button type="button" class="close" onclick="closeCourseDetails()" aria-label="Close">×</button></div></div>
        <form method="POST" action="admin-all-courses.php?semester=<?= urlencode($selectedSemester) ?>&view=<?= e($courseView) ?>" id="courseDetailsEditForm">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="action" value="update_course_details">
            <input type="hidden" name="course_id" id="courseEditId" value="">
            <input type="hidden" name="semester" value="<?= e($selectedSemester) ?>">
            <input type="hidden" name="return_view" value="<?= e($courseView) ?>">
            <datalist id="courseDepartmentSuggestions">
                <?php foreach ($departmentOptions as $departmentOption): ?>
                    <option value="<?= e($departmentOption) ?>"></option>
                <?php endforeach; ?>
            </datalist>
            <div class="course-details-grid" id="courseDetailsGrid"></div>
            <div class="course-edit-actions" id="courseEditActions">
                <button type="submit" class="button assign">Save Changes</button>
                <button type="button" class="button cancel" id="cancelCourseEdit">Cancel</button>
            </div>
        </form>
        <form method="POST" action="admin-all-courses.php?semester=<?= urlencode($selectedSemester) ?>&view=<?= e($courseView) ?>" class="capacity-editor" onsubmit="return confirm('Save this course capacity for the selected semester?')" style="margin-top:18px;padding:15px;border:1px solid #dce4ec;border-radius:8px;background:#f8fafc;display:flex;align-items:end;gap:12px;flex-wrap:wrap">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="action" value="update_course_capacity"><input type="hidden" name="course_id" id="courseCapacityId" value=""><input type="hidden" name="semester" value="<?= e($selectedSemester) ?>"><input type="hidden" name="return_view" value="<?= e($courseView) ?>">
            <div style="flex:1;min-width:180px"><label for="courseCapacityInput" style="display:block;font-weight:bold;margin-bottom:7px">Course Capacity (Students)</label><input type="number" id="courseCapacityInput" name="student_capacity" min="1" max="10000" step="1" required style="width:100%;padding:11px;border:1px solid #cbd5df;border-radius:7px;font:inherit" placeholder="e.g. 80"><small class="lecturer-detail">Admin sets the expected enrollment for this semester offering.</small></div>
            <button type="submit" class="button assign">Save Capacity</button>
        </form>
        <div class="modal-footer course-detail-actions">
            <form method="POST" action="admin-all-courses.php?semester=<?= urlencode($selectedSemester) ?>&view=<?= e($courseView) ?>" id="courseMuteForm" onsubmit="return confirmCourseMute()">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="action" id="courseMuteAction" value="mute_course"><input type="hidden" name="course_id" id="courseActionId" value=""><input type="hidden" name="semester" value="<?= e($selectedSemester) ?>"><input type="hidden" name="return_view" value="<?= e($courseView) ?>"><button type="submit" class="button secondary" id="courseMuteButton">Mute</button>
            </form>
            <form method="POST" action="admin-all-courses.php?semester=<?= urlencode($selectedSemester) ?>&view=<?= e($courseView) ?>" id="courseDeleteForm" onsubmit="return confirmCourseDelete()">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="action" value="delete_course"><input type="hidden" name="course_id" id="courseDeleteId" value=""><input type="hidden" name="semester" value="<?= e($selectedSemester) ?>"><button type="submit" class="button delete">Delete</button>
            </form>
            <button type="button" class="button secondary" onclick="closeCourseDetails()">Close</button>
        </div>
    </div>
</div>

<div class="modal-backdrop" id="assignModal" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
    <div class="modal">
        <div class="modal-head">
            <div><h2 id="modalTitle">Assign Lecturer</h2><p id="modalCourseName" class="lecturer-detail"></p></div>
            <button type="button" class="close" onclick="closeAssignModal()" aria-label="Close">×</button>
        </div>
        <p class="lecturer-detail" id="lecturerModalHelp" style="font-size:14px;margin:0 0 12px">Lecturers from this course’s department are listed below. Search by name, username, or email, then select <strong>Assign</strong>.</p>
        <input type="search" class="search" id="lecturerSearch" placeholder="Search by name, username, or email..." autocomplete="off">
        <div class="lecturer-list" id="lecturerList">
            <?php if (!$lecturers): ?>
                <div class="no-results">No lecturer accounts with a department are registered yet.</div>
            <?php else: ?>
                <?php foreach ($lecturers as $lecturer): ?>
                    <div class="lecturer-option" data-department="<?= e($lecturer['department']) ?>" data-search="<?= e(strtolower($lecturer['full_name'] . ' ' . $lecturer['username'] . ' ' . ($lecturer['email'] ?? '') . ' ' . $lecturer['department'])) ?>">
                        <div class="lecturer-info">
                            <strong><?= e($lecturer['full_name']) ?></strong>
                            <span>Department: <?= e($lecturer['department']) ?></span>
                            <span>Username: <?= e($lecturer['username']) ?></span>
                            <span>Email: <?= e($lecturer['email'] ?? 'Not provided') ?></span>
                        </div>
                        <form method="POST" action="admin-all-courses.php?semester=<?= urlencode($selectedSemester) ?>">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="action" value="assign_lecturer">
                            <input type="hidden" name="course_id" class="modal-course-id" value="">
                            <input type="hidden" name="lecturer_id" value="<?= (int)$lecturer['user_id'] ?>">
                            <input type="hidden" name="semester" value="<?= e($selectedSemester) ?>">
                            <button type="submit" class="button assign" onclick="return confirmLecturerSelection(this)">Assign</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <div class="modal-footer"><button type="button" class="button secondary" onclick="closeAssignModal()">Cancel</button></div>
    </div>
</div>

<?php View::partial('layouts/footer', ['scripts' => ['assets/js/pages/admin-all-courses.js']]); ?>
