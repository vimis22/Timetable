<?php
session_name("SDU_LECTURER_SESSION");
session_start();

if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["role"] ?? '') !== "Lecturer"
) {
    header("Location: login.php");
    exit;
}

$username = htmlspecialchars(
    $_SESSION["username"] ?? "Lecturer",
    ENT_QUOTES,
    'UTF-8'
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Lecturer Dashboard - SDU</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f2f5f9;
            color: #333;
        }

        .dashboard-container {
            max-width: 1150px;
            margin: 20px auto;
            padding: 20px;
        }

        .dashboard-header {
            background: #003b5c;
            color: white;
            padding: 35px;
            border-radius: 12px;
            margin-bottom: 15px;
        }

        .dashboard-header h1 {
            margin: 0 0 10px;
            font-size: 30px;
        }

        .dashboard-header p {
            margin: 0;
            font-size: 16px;
        }

        .dashboard-content h2 {
            color: #003b5c;
            margin-bottom: 20px;
        }

        /* 3 cards on the first row and 2 centered cards on the second row */
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(6, minmax(0, 1fr));
            gap: 22px;
        }

        .dashboard-card {
            grid-column: span 2;
            background: white;
            padding: 28px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.07);
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .dashboard-card:nth-child(4) {
            grid-column: 2 / span 2;
        }

        .dashboard-card:nth-child(5) {
            grid-column: 4 / span 2;
        }

        .dashboard-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 7px 20px rgba(0,0,0,0.12);
        }

        .dashboard-card h3 {
            color: #003b5c;
            margin-top: 0;
            font-size: 21px;
        }

        .dashboard-card p {
            color: #666;
            line-height: 1.6;
            min-height: 45px;
        }

        .dashboard-card a {
            display: inline-block;
            background: #003b5c;
            color: white;
            text-decoration: none;
            padding: 11px 20px;
            border-radius: 6px;
            margin-top: 10px;
        }

        .dashboard-card a:hover {
            background: #005580;
        }

        @media (max-width: 850px) {
            .dashboard-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .dashboard-card,
            .dashboard-card:nth-child(4),
            .dashboard-card:nth-child(5) {
                grid-column: auto;
            }
        }

        @media (max-width: 650px) {
            .dashboard-container {
                margin: 15px auto;
                padding: 15px;
            }

            .dashboard-grid {
                grid-template-columns: 1fr;
            }

            .dashboard-header {
                padding: 25px;
            }
        }
    </style>
</head>

<body>

<div class="dashboard-container">

    <header class="dashboard-header">
        <h1>SDU Lecturer Dashboard</h1>

        <p>
            Welcome back, <strong><?= $username ?></strong>!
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

</body>
</html>
