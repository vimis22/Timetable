<?php
/**
 * @var string $username
 */
use App\Core\View;

View::partial('layouts/header', ['title' => 'Lecturer Dashboard - SDU', 'styles' => ['assets/css/pages/teacher-dashboard.css']]);
?>

<div class="dashboard-container">

    <header class="dashboard-header">
        <h1>SDU Lecturer Dashboard</h1>

        <p>
            Welcome back, <strong><?= e($username) ?></strong>!
        </p>
    </header>

    <main class="dashboard-content">

        <h2>My Teaching Workspace</h2>

        <div class="dashboard-grid">

            <div class="dashboard-card">
                <h3>My Courses</h3>
                <p>
                    View your assigned courses and manage
                    your teaching responsibilities.
                </p>
                <a href="my-courses.php">View My Courses</a>
            </div>

            <div class="dashboard-card">
                <h3>My Requests</h3>
                <p>
                    Submit classroom and other requests
                    and follow their approval status.
                </p>
                <a href="my-requests.php">View My Requests</a>
            </div>

            <div class="dashboard-card">
                <h3>Classrooms</h3>
                <p>
                    Explore available classrooms and
                    view their facilities and information.
                </p>
                <a href="lecturer-classrooms.php">View Classrooms</a>
            </div>

            <div class="dashboard-card">
                <h3>My Timetable</h3>
                <p>
                    View your teaching schedule,
                    class times and classroom allocations.
                </p>
                <a href="timetable.php">View Timetable</a>
            </div>

            <div class="dashboard-card">
                <h3>My Profile</h3>
                <p>
                    View your lecturer account information
                    and manage your personal details.
                </p>
                <a href="lecturer-profile.php">View My Profile</a>
            </div>

        </div>

    </main>

</div>


<?php View::partial('layouts/footer'); ?>
