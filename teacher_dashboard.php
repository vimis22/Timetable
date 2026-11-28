<?php
session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "Lecturer") {
    header("Location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Dashboard - SDU</title>
    <style>
    body {
        margin: 0;
        font-family: Arial, sans-serif;
        background: #f2f5f9;
        color: #333;
    }

    .dashboard-container {
        max-width: 1100px;
        margin: 40px auto;
        padding: 20px;
    }

    .dashboard-header {
        background: #003b5c;
        color: white;
        padding: 30px;
        border-radius: 12px;
        margin-bottom: 30px;
    }

    .dashboard-header h1 {
        margin-top: 0;
    }

    .dashboard-card {
        background: white;
        padding: 25px;
        border-radius: 12px;
        max-width: 350px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
    }

    .dashboard-card h3 {
        color: #003b5c;
    }

    .dashboard-card a {
        display: inline-block;
        background: #003b5c;
        color: white;
        text-decoration: none;
        padding: 12px 20px;
        border-radius: 6px;
    }

    .dashboard-card a:hover {
        background: #005580;
    }
</style>
</head>
<body>

<div class="dashboard-container">
    <header class="dashboard-header">
        <div>
            <h1>SDU Teacher Dashboard</h1>
            <p>
                Welcome,
                <?= htmlspecialchars($_SESSION["username"]) ?>!
            </p>
        </div>
    </header>

    <main class="dashboard-content">
        <h2>My Teaching</h2>

        <div class="dashboard-card">
            <h3>Classrooms</h3>
            <p>View classroom information and available facilities.</p>
            <a href="lecturer-classrooms.php">View Classrooms</a>
        </div>
    </main>
</div>

</body>
</html>