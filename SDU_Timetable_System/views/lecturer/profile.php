<?php
/**
 * @var array  $lecturer
 * @var string $displayName
 * @var string $createdAt
 * @var string $successMessage
 * @var string $errorMessage
 * @var string $csrfToken
 */
use App\Core\View;

View::partial('layouts/header', [
    'title' => 'My Profile - SDU',
    'styles' => ['assets/css/lecturer-sidebar.css', 'assets/css/pages/lecturer-profile.css'],
]);
View::partial('partials/lecturer-sidebar');
?>

<main class="main">
    <div class="profile-wrap">
        <header class="page-heading">
            <h1>My Profile</h1>
            <p>View your lecturer account information and manage your password.</p>
        </header>

        <?php if ($successMessage !== ""): ?>
            <div class="message success" role="status"><?= e($successMessage) ?></div>
        <?php endif; ?>
        <?php if ($errorMessage !== ""): ?>
            <div class="message error" role="alert"><?= e($errorMessage) ?></div>
        <?php endif; ?>

        <section class="profile-card" aria-labelledby="profile-details-heading">
            <h2 id="profile-details-heading">Personal and Account Information</h2>
            <div class="details-grid">
                
                <div class="detail">
                    <span class="detail-label">Full Name</span>
                    <span class="detail-value"><?= e($displayName) ?></span>
                </div>
                <div class="detail">
                    <span class="detail-label">Username</span>
                    <span class="detail-value"><?= e($lecturer["username"]) ?></span>
                </div>
                <div class="detail">
                    <span class="detail-label">Email Address</span>
                    <span class="detail-value"><?= e($lecturer["email"] ?: "Not provided") ?></span>
                </div>
                <div class="detail">
                    <span class="detail-label">Department</span>
                    <span class="detail-value"><?= e($lecturer["department"] ?: "Not provided") ?></span>
                </div>
                
                <div class="detail">
                    <span class="detail-label">Account Status</span>
                    <span class="detail-value">
                        <?php if ($lecturer["is_active"]): ?>
                            <span class="status">Active</span>
                        <?php else: ?>
                            <span class="status inactive">Inactive</span>
                        <?php endif; ?>
                    </span>
                </div>
                <div class="detail">
                    <span class="detail-label">Account Created</span>
                    <span class="detail-value"><?= e($createdAt) ?></span>
                </div>
            </div>
        </section>

        <section class="profile-card" aria-labelledby="change-password-heading">
            <h2 id="change-password-heading">Change Password</h2>
            <form method="POST" action="lecturer-profile.php" class="form-grid">
                <input type="hidden" name="action" value="change_password">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                <div class="form-group">
                    <label for="current_password">Current Password</label>
                    <input type="password" id="current_password" name="current_password"
                           autocomplete="current-password" required>
                </div>
                <div class="form-group">
                    <label for="new_password">New Password</label>
                    <input type="password" id="new_password" name="new_password"
                           minlength="8" autocomplete="new-password" required>
                    <p class="help-text">Use at least 8 characters.</p>
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirm New Password</label>
                    <input type="password" id="confirm_password" name="confirm_password"
                           minlength="8" autocomplete="new-password" required>
                </div>

                <button type="submit" class="submit-button">Update Password</button>
            </form>
        </section>
    </div>
</main>

<?php View::partial('layouts/footer'); ?>
