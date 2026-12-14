<?php
/**
 * @var string $error
 */
use App\Core\View;

View::partial('layouts/header', ['title' => 'SDU Login', 'styles' => ['assets/css/login.css']]);
?>

<div class="login-container">
    <h1>SDU</h1>
    <h2>Timetable Management System</h2>
    <p>Sign in to your account</p>

    <?php if ($error): ?>
        <p style="color:red;">
            <?= e($error) ?>
        </p>
    <?php endif; ?>

    <form method="POST" action="login.php">
        <label for="username">Username</label>
        <input type="text" id="username" name="username"
               placeholder="Enter your username" required>

        <label for="password">Password</label>
        <input type="password" id="password" name="password"
               placeholder="Enter your password" required>

        <button type="submit">Login</button>
    </form>
</div>

<?php View::partial('layouts/footer'); ?>
