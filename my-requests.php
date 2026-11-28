<?php
session_start();
require_once "db.php";

/* Only logged-in lecturers can access this page */
if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'Lecturer'
) {
    header("Location: login.php");
    exit;
}

$userId = (int) $_SESSION['user_id'];

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/* Load the lecturer's own change requests */
$stmt = $pdo->prepare("
    SELECT
        r.request_id,
        c.course_code,
        c.course_name,
        r.semester,
        r.request_type,
        r.reason,
        r.status,
        r.admin_response,
        r.submitted_at,
        r.reviewed_at
    FROM requirement_change_requests r
    JOIN courses c
        ON c.course_id = r.course_id
    WHERE r.user_id = ?
    ORDER BY r.submitted_at DESC
");

$stmt->execute([$userId]);
$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Requests | SDU</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f1f5f9;
            color: #263746;
        }

        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            width: 210px;
            height: 100vh;
            background: #087e8b;
            color: white;
            padding: 25px 15px;
        }

        .logo {
            font-size: 25px;
            font-weight: bold;
            margin-bottom: 35px;
            padding-left: 10px;
        }

        .sidebar a {
            display: block;
            color: white;
            text-decoration: none;
            padding: 13px 12px;
            border-radius: 6px;
            margin-bottom: 7px;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: rgba(255, 255, 255, 0.18);
        }

        .main {
            margin-left: 210px;
            padding: 30px;
        }

        .topbar {
            background: white;
            padding: 20px 25px;
            border-radius: 10px;
            margin-bottom: 25px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
        }

        .topbar h1 {
            margin: 0 0 8px;
            font-size: 25px;
        }

        .hint {
            color: #64748b;
            font-size: 14px;
        }

        .panel {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
            overflow-x: auto;
        }

        .empty-message {
            padding: 25px;
            background: #f8fafc;
            border-radius: 8px;
            color: #64748b;
            text-align: center;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 850px;
        }

        th,
        td {
            padding: 14px 12px;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: top;
        }

        th {
            background: #f8fafc;
            color: #475569;
            font-size: 13px;
        }

        td {
            font-size: 14px;
            line-height: 1.5;
        }

        .status {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }

        .status-pending {
            background: #fef3c7;
            color: #92400e;
        }

        .status-approved {
            background: #dcfce7;
            color: #166534;
        }

        .status-rejected {
            background: #fee2e2;
            color: #991b1b;
        }

        .muted {
            color: #64748b;
        }

        .back-link {
            display: inline-block;
            margin-top: 20px;
            color: #087e8b;
            text-decoration: none;
            font-weight: bold;
        }

        .back-link:hover {
            text-decoration: underline;
        }

        @media (max-width: 800px) {
            .sidebar {
                position: relative;
                width: 100%;
                height: auto;
            }

            .sidebar a {
                display: inline-block;
            }

            .main {
                margin-left: 0;
                padding: 15px;
            }
        }
    </style>
</head>

<body>

<aside class="sidebar">
    <div class="logo">SDU</div>

    <a href="my-courses.php">My Courses</a>
    <a href="course-requirements.php">Course Requirements</a>
    <a href="lecturer-classrooms.php">Classrooms</a>
    <a href="my-requests.php" class="active">My Requests</a>
    <a href="teacher_dashboard.php">Dashboard</a>
    <a href="logout.php">Logout</a>
</aside>

<main class="main">

    <header class="topbar">
        <h1>My Requests</h1>
        <div class="hint">
            View the change requests you have submitted to the administrator.
        </div>
    </header>

    <section class="panel">

        <?php if (count($requests) === 0): ?>

            <div class="empty-message">
                You have not submitted any change requests yet.
            </div>

        <?php else: ?>

            <table>
                <thead>
                    <tr>
                        <th>Course</th>
                        <th>Semester</th>
                        <th>Request Type</th>
                        <th>Reason</th>
                        <th>Status</th>
                        <th>Admin Response</th>
                        <th>Submitted</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($requests as $request): ?>

                        <?php
                        $statusClass = strtolower(
                            preg_replace(
                                '/[^a-zA-Z0-9]+/',
                                '-',
                                $request['status']
                            )
                        );
                        ?>

                        <tr>
                            <td>
                                <strong>
                                    <?= e($request['course_code']) ?>
                                </strong>
                                <br>
                                <span class="muted">
                                    <?= e($request['course_name']) ?>
                                </span>
                            </td>

                            <td>
                                <?= e($request['semester']) ?>
                            </td>

                            <td>
                                <?= e($request['request_type']) ?>
                            </td>

                            <td>
                                <?= nl2br(e($request['reason'])) ?>
                            </td>

                            <td>
                                <span class="status status-<?= e($statusClass) ?>">
                                    <?= e($request['status']) ?>
                                </span>
                            </td>

                            <td>
                                <?php if (!empty($request['admin_response'])): ?>
                                    <?= nl2br(e($request['admin_response'])) ?>
                                <?php else: ?>
                                    <span class="muted">
                                        No response yet
                                    </span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <?= e(date(
                                    'd M Y, H:i',
                                    strtotime($request['submitted_at'])
                                )) ?>
                            </td>
                        </tr>

                    <?php endforeach; ?>
                </tbody>
            </table>

        <?php endif; ?>

    </section>

    <a href="my-courses.php" class="back-link">
        ← Back to My Courses
    </a>

</main>

</body>
</html>