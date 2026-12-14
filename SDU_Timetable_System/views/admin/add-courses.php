<?php
/**
 * @var string   $adminName
 * @var string   $csrfToken
 * @var string   $message
 * @var string   $messageType
 * @var array    $form              Course form values (re-displayed after errors).
 * @var string[] $departmentOptions
 * @var array[]  $bulkCourses       Catalog for the "Add All Courses" modal.
 */
use App\Core\View;

View::partial('layouts/header', [
    'title' => 'Add Courses | SDU Admin',
    'styles' => ['assets/css/pages/admin-add-courses.css', 'assets/css/admin-sidebar.css'],
]);
View::partial('partials/admin-sidebar');
?>
<main class="main">
    <header class="topbar">
        <div class="topbar-copy"><h1>Add Courses</h1><p>Welcome, <?= e($adminName) ?>. Add a course to the course catalog and select the semester it will be offered.</p></div>
        <div class="topbar-actions"><button type="button" class="button" onclick="openBulkModal()">＋ Add All Courses</button></div>
    </header>

    <?php if ($message !== ''): ?><div class="message <?= e($messageType) ?>" role="alert"><?= e($message) ?></div><?php endif; ?>

    <section class="panel">
        <h2>Course Information</h2>
        <p class="intro">Enter the course details, academic classification, and the semester offering. Academic term parity is calculated automatically.</p>
        <form method="POST" action="admin-add-courses.php" autocomplete="off">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <div class="form-grid">
                <div class="field">
                    <label for="course_code">Course Code</label>
                    <input id="course_code" name="course_code" type="text" maxlength="20" required value="<?= e($form['course_code']) ?>" placeholder="e.g. DM803">
                </div>
                <div class="field">
                    <label for="course_name">Course Name</label>
                    <input id="course_name" name="course_name" type="text" maxlength="200" required value="<?= e($form['course_name']) ?>" placeholder="Enter course name">
                </div>
                <div class="field">
                    <label for="department">Department</label>
                    <input id="department" name="department" type="text" list="departmentSuggestions" maxlength="150" required value="<?= e($form['department']) ?>" placeholder="Enter or select a department">
                    <datalist id="departmentSuggestions">
                        <?php foreach ($departmentOptions as $departmentOption): ?>
                            <option value="<?= e($departmentOption) ?>">
                        <?php endforeach; ?>
                    </datalist>
                    <div class="hint">Start typing to see department suggestions, or enter another department.</div>
                </div>
                <div class="field">
                    <label for="term_number">Academic Term</label>
                    <select id="term_number" name="term_number" required>
                        <option value="">Select term</option>
                        <?php for ($academicTerm = 1; $academicTerm <= 6; $academicTerm++): ?>
                            <option value="<?= $academicTerm ?>" <?= (string)$form['term_number'] === (string)$academicTerm ? 'selected' : '' ?>>Term <?= $academicTerm ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="course_type">Course Type</label>
                    <select id="course_type" name="course_type" required>
                        <option value="">Select type</option>
                        <option value="Mandatory" <?= $form['course_type'] === 'Mandatory' ? 'selected' : '' ?>>Mandatory</option>
                        <option value="Elective" <?= $form['course_type'] === 'Elective' ? 'selected' : '' ?>>Elective</option>
                    </select>
                </div>
                <div class="field">
                    <label for="credits">Credits</label>
                    <input id="credits" name="credits" type="number" min="1" max="60" step="1" required value="<?= e($form['credits']) ?>" placeholder="e.g. 5">
                </div>
                <div class="field">
                    <label for="student_capacity">Course Capacity (Students)</label>
                    <input id="student_capacity" name="student_capacity" type="number" min="1" max="10000" step="1" required value="<?= e($form['student_capacity']) ?>" placeholder="e.g. 80">
                    <div class="hint">Expected number of students for this course offering.</div>
                </div>
                <div class="field">
                    <label for="term">Term</label>
                    <select id="term" name="term" required>
                        <option value="Autumn" <?= in_array(strtolower($form['term']), ['autumn','fall','autumn/fall'], true) ? 'selected' : '' ?>>Autumn / Fall</option>
                        <option value="Winter" <?= strtolower($form['term']) === 'winter' ? 'selected' : '' ?>>Winter</option>
                    </select>
                </div>
                <div class="field">
                    <label for="year">Year</label>
                    <select id="year" name="year" required>
                        <?php for ($year = 2024; $year <= 2035; $year++): $yy = substr((string)$year, -2); ?>
                            <option value="<?= e($yy) ?>" <?= $form['year'] === $yy ? 'selected' : '' ?>><?= $year ?></option>
                        <?php endfor; ?>
                    </select>
                    <div class="hint">Saved as Autumn-F26 or Winter-E27.</div>
                </div>
                <div class="field full"><span class="semester-preview" id="semesterPreview">Autumn-F<?= e($form['year']) ?></span></div>
            </div>
            <div class="actions">
                <a class="button secondary" href="admin-all-courses.php">Cancel</a>
                <button class="button" type="submit"><span aria-hidden="true">＋</span> Save Course</button>
            </div>
        </form>
    </section>
</main>
<div class="modal-backdrop" id="bulkSemesterModal" role="dialog" aria-modal="true" aria-labelledby="bulkModalTitle">
 <section class="bulk-modal">
  <div class="bulk-modal-head"><div><h2 id="bulkModalTitle">Set Up Upcoming Semester</h2><p class="intro">Choose the upcoming semester, then check the courses that will be offered. All courses start selected.</p></div><button type="button" class="button secondary" onclick="closeBulkModal()">✕</button></div>
  <form method="POST" action="admin-add-courses.php" id="bulkSemesterForm">
   <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="action" value="bulk_semester_setup">
   <div class="bulk-grid">
    <div class="field"><label for="bulkTerm">Term</label><select id="bulkTerm" name="bulk_term" required><option value="Winter">Winter</option><option value="Autumn">Autumn / Fall</option></select></div>
    <div class="field"><label for="bulkYear">Year</label><select id="bulkYear" name="bulk_year" required><?php for ($y=(int)date('Y'); $y<=((int)date('Y')+8); $y++): ?><option value="<?= e(substr((string)$y,-2)) ?>"><?= $y ?></option><?php endfor; ?></select><div class="hint">Only upcoming semesters can be saved. Format: Winter-E27 / Autumn-F27.</div></div>
   </div>
   <div class="semester-preview" id="bulkSemesterPreview">Winter-E<?= e(date('y')) ?></div>
   <div class="bulk-list-tools"><strong><span id="bulkSelectedCount"><?= count($bulkCourses) ?></span> of <?= count($bulkCourses) ?> selected</strong><label style="display:flex;align-items:center;gap:8px;font-weight:normal;margin:0"><input type="checkbox" id="bulkSelectAll" checked style="width:auto"> Select all</label></div>
   <div class="bulk-course-list" id="bulkCourseList">
   <?php foreach ($bulkCourses as $bc): ?><div class="bulk-course"><label style="display:flex;gap:10px;align-items:flex-start;margin:0;flex:1"><input type="checkbox" name="offered_course_ids[]" value="<?= (int)$bc['course_id'] ?>" checked><span><strong><?= e($bc['course_code']) ?> — <?= e($bc['course_name']) ?></strong><small><?= e($bc['department'] ?? '') ?> · <?= e($bc['credits'] ?? '') ?> credits</small></span></label><div style="width:115px;flex-shrink:0"><label class="hint" for="bulk-capacity-<?= (int)$bc['course_id'] ?>">Capacity</label><input id="bulk-capacity-<?= (int)$bc['course_id'] ?>" type="number" name="offering_capacity[<?= (int)$bc['course_id'] ?>]" min="1" max="10000" step="1" value="<?= e($bc['default_capacity'] ?? '') ?>" placeholder="Students" style="width:100%;padding:8px;border:1px solid #cbd5df;border-radius:6px"></div></div><?php endforeach; ?>
   </div>
   <p class="hint">Any unchecked course will be saved as muted for this new semester. Existing semesters are not changed.</p>
   <div class="actions"><button type="button" class="button secondary" onclick="closeBulkModal()">Cancel</button><button type="submit" class="button" id="bulkSubmit">Create Semester Offering</button></div>
  </form>
 </section>
</div>
<?php View::partial('layouts/footer', ['scripts' => ['assets/js/pages/admin-add-courses.js']]); ?>
