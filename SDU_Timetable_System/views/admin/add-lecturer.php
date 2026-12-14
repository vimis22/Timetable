<?php
/**
 * @var string   $adminName
 * @var string   $message
 * @var string   $messageType
 * @var array    $old          Previously submitted form values.
 * @var string[] $departments
 * @var string   $csrfToken
 * @var array[]  $lecturers
 */
use App\Core\View;

View::partial('layouts/header', [
    'title' => 'Add Lecturer - SDU Timetable System',
    'styles' => ['assets/css/pages/admin-add-lecturer.css', 'assets/css/admin-sidebar.css'],
]);
View::partial('partials/admin-sidebar');
?>

<main class="main">
<header class="topbar">
<h1>Add Lecturer</h1>
<p>Welcome, <?= e($adminName) ?>. Create lecturer accounts and manage the lecturer list.</p>
</header>

<?php if ($message !== ''): ?>
<div class="message <?= e($messageType) ?>"><?= e($message) ?></div>
<?php endif; ?>

<section class="panel">
<h2>Create Lecturer Account</h2>
<p class="hint">Lecturer accounts can only be created by an administrator. The password is securely hashed before it is stored.</p>

<form method="post" autocomplete="off">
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
<select id="department" name="department" required>
<option value="">Select department</option>
<?php foreach ($departments as $department): ?>
<option value="<?= e($department) ?>" <?= (($old['department'] ?? '') === $department) ? 'selected' : '' ?>><?= e($department) ?></option>
<?php endforeach; ?>
</select>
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
<a class="button secondary" href="admin_dashboard.php">Back to Dashboard</a>
</div>
</form>
</section>

<section class="panel">
<h2>Lecturers List (<?= count($lecturers) ?>)</h2>
<p class="hint">Lecturer accounts currently registered in the system.</p>
<div class="table-wrap">
<table>
<thead><tr><th>Full Name</th><th>Username</th><th>Email</th><th>Department</th></tr></thead>
<tbody>
<?php if (!$lecturers): ?>
<tr><td colspan="4" class="empty">No lecturer accounts found.</td></tr>
<?php else: ?>
<?php foreach ($lecturers as $lecturer): ?>
<tr>
<td><?= e($lecturer['full_name'] ?? '') ?></td>
<td><?= e($lecturer['username'] ?? '') ?></td>
<td><?= e($lecturer['email'] ?? '') ?></td>
<td><?= e($lecturer['department'] ?? 'Not assigned') ?></td>
</tr>
<?php endforeach; ?>
<?php endif; ?>
</tbody>
</table>
</div>
</section>
</main>
<?php View::partial('layouts/footer'); ?>
