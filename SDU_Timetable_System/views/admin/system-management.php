<?php
/**
 * @var string $adminName
 * @var string $message
 * @var string $messageType
 * @var bool   $hasDeadline
 * @var string $deadlineInput  datetime-local value, '' when no deadline.
 * @var string $deadlineText
 * @var bool   $deadlinePassed
 * @var string $csrfToken
 */
use App\Core\View;

View::partial('layouts/header', [
    'title' => 'System Management - SDU Timetable System',
    'styles' => ['assets/css/pages/admin-system-management.css', 'assets/css/admin-sidebar.css'],
]);
View::partial('partials/admin-sidebar');
?>
<main class="main">
<header class="topbar">
<h1>System Management</h1>
<p>Welcome, <?= e($adminName) ?>. Manage shared system settings.</p>
</header>

<?php if ($message !== ''): ?>
<div class="message <?= e($messageType) ?>"><?= e($message) ?></div>
<?php endif; ?>

<section class="panel">
<h2>Course Requirements Submission Deadline</h2>
<p class="hint">
Set the date and time by which lecturers must submit their course requirements.
The same deadline is shown to all lecturers when they open a course requirement form.
After the deadline, lecturers cannot submit a new form. Admin can still manage requirements.
</p>

<div class="deadline-current">
<strong>Current deadline</strong>
<?= e($deadlineText) ?>
<?php if ($hasDeadline): ?>
<div class="status <?= $deadlinePassed ? 'passed' : 'open' ?>">
<?= $deadlinePassed ? 'Deadline has passed' : 'Submission is currently open' ?>
</div>
<?php endif; ?>
</div>

<form method="post">
<input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
<input type="hidden" name="action" value="save_deadline">
<label for="requirements_deadline">New deadline (date and time)</label>
<input type="datetime-local" id="requirements_deadline" name="requirements_deadline"
       value="<?= e($deadlineInput) ?>" required>
<div class="actions">
<button type="submit" class="primary">Save Deadline</button>
</div>
</form>

<form method="post" onsubmit="return confirm('Clear the current deadline? Lecturers will be allowed to submit until a new deadline is set.');">
<input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
<input type="hidden" name="action" value="clear_deadline">
<div class="actions">
<button type="submit" class="secondary">Clear Deadline</button>
<a class="button secondary" href="admin_dashboard.php">Back to Dashboard</a>
</div>
</form>
</section>
</main>
<?php View::partial('layouts/footer'); ?>
