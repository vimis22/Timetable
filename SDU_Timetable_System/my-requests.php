
<?php
session_name("SDU_LECTURER_SESSION");
session_start();
require_once "db.php";
require_once "building-areas.php";

/* Only logged-in lecturers can access this page */
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'Lecturer') {
    header("Location: login.php");
    exit;
}

$userId = (int) $_SESSION['user_id'];

function e($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function showDate($value): string {
    if (empty($value)) return '—';
    $timestamp = strtotime((string)$value);
    return $timestamp ? date('d M Y, H:i', $timestamp) : e($value);
}

function decodePreferences($value): array {
    if (is_array($value)) return $value;
    if (!is_string($value) || trim($value) === '') return [];

    $decoded = json_decode($value, true);
    return is_array($decoded) ? $decoded : [];
}

function sessionLabel($slot): string {
    $slot = strtolower((string)$slot);

    if ($slot === 'morning') return 'Morning (08:00–12:00)';
    if ($slot === 'afternoon') return 'Afternoon (12:00–16:00)';

    return (string)$slot;
}

function statusClass($status): string {
    $status = strtolower((string)$status);

    if ($status === 'approved' || $status === 'allocated') {
        return 'approved';
    }

    if ($status === 'rejected') {
        return 'rejected';
    }

    return 'pending';
}

/* Lecturer's requirement-change requests */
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
    JOIN courses c ON c.course_id = r.course_id
    WHERE r.user_id = ?
    ORDER BY r.submitted_at DESC
");

$stmt->execute([$userId]);
$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* Lecturer's classroom requests and allocations */
$classroomStmt = $pdo->prepare("
    SELECT
        cr.request_id,
        c.course_code,
        c.course_name,
        cr.semester,
        cr.preferred_times,
        cr.status,
        cr.admin_notes,
        cr.submitted_at,
        cr.reviewed_at,
        req.preferred_building,
        ca.day AS allocated_day,
        ca.slot AS allocated_slot,
        cl.room_number,
        cl.building_name,
        cl.campus
    FROM classroom_requests cr
    JOIN courses c ON c.course_id = cr.course_id
    LEFT JOIN classroom_allocations ca ON ca.request_id = cr.request_id
    LEFT JOIN classrooms cl ON cl.classroom_id = ca.classroom_id
    LEFT JOIN course_requirements req ON req.requirement_id = cr.requirement_id
    WHERE cr.user_id = ?
    ORDER BY cr.submitted_at DESC
");

$classroomStmt->execute([$userId]);
$classroomRequests = $classroomStmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Requests | SDU</title>

    <!-- Use the same sidebar stylesheet as the lecturer dashboard.
         Update this filename if your dashboard uses a different CSS file. -->
    <link rel="stylesheet" href="lecturer-sidebar.css">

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

        .main {
            margin-left: 270px;
            padding: 30px;
            min-height: 100vh;
        }

        .topbar {
            background: white;
            padding: 20px 25px;
            border-radius: 10px;
            margin-bottom: 25px;
            box-shadow: 0 2px 8px rgba(0,0,0,.04);
        }

        .topbar h1 {
            margin: 0 0 8px;
            font-size: 25px;
        }

        .hint {
            color: #64748b;
            font-size: 14px;
        }

        .section-title {
            color: #087e8b;
            margin: 28px 0 14px;
            font-size: 21px;
        }

        .panel {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,.04);
            overflow-x: auto;
            margin-bottom: 22px;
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

        th, td {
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
            white-space: nowrap;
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

        .preference {
            display: block;
            margin: 0 0 5px;
        }

        .allocation {
            font-weight: bold;
            color: #166534;
        }

        .back-link {
            display: inline-block;
            margin-top: 5px;
            color: #087e8b;
            text-decoration: none;
            font-weight: bold;
        }

        .back-link:hover {
            text-decoration: underline;
        }

        @media (max-width: 800px) {
            .main {
                margin-left: 0;
                padding: 15px;
                padding-top: 75px;
            }

            .panel {
                padding: 15px;
            }
        }
    </style>
</head>

<body>

<?php require_once "lecturer-sidebar.php"; ?>

<main class="main">

    <header class="topbar">
        <h1>My Requests</h1>
        <div class="hint">
            View your classroom allocation requests and requirement-change requests.
        </div>
    </header>

    <!-- Classroom Requests -->
    <h2 class="section-title">Classroom Requests</h2>

    <section class="panel">

        <?php if (!$classroomRequests): ?>

            <div class="empty-message">
                You have not submitted any classroom requests yet.
                Submit one from Course Requirements after saving your requirements.
            </div>

        <?php else: ?>

            <table>
                <thead>
                    <tr>
                        <th>Course</th>
                        <th>Semester</th>
                        <th>Preferred Times</th>
                        <th>Status</th>
                        <th>Allocation</th>
                        <th>Admin Note</th>
                        <th>Submitted</th>
                    </tr>
                </thead>

                <tbody>
                <?php foreach ($classroomRequests as $request): ?>

                    <?php $prefs = decodePreferences($request['preferred_times']); ?>

                    <tr>
                        <td>
                            <strong><?= e($request['course_code']) ?></strong>
                            <br>
                            <span class="muted">
                                <?= e($request['course_name']) ?>
                            </span>
                        </td>

                        <td><?= e($request['semester']) ?></td>

                        <td>
                            <?php if ($prefs): ?>

                                <?php foreach ($prefs as $index => $pref): ?>
                                    <?php if (!is_array($pref)) continue; ?>

                                    <span class="preference">
                                        <?= (int)$index + 1 ?>.
                                        <?= e($pref['day'] ?? '') ?>
                                        ·
                                        <?= e(sessionLabel($pref['slot'] ?? '')) ?>
                                    </span>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <span class="muted">
                                    No preferred times saved
                                </span>

                            <?php endif; ?>
                            <div class="muted" style="margin-top:6px">
                                Building / area: <?= e(buildingPreferenceText($request['preferred_building'] ?? '')) ?>
                            </div>
                        </td>

                        <td>
                            <span class="status status-<?= e(statusClass($request['status'])) ?>">
                                <?= e($request['status']) ?>
                            </span>
                        </td>

                        <td>
                            <?php if (
                                strtolower((string)$request['status']) === 'allocated'
                                && $request['room_number'] !== null
                            ): ?>

                                <span class="allocation">
                                    <?= e($request['building_name']) ?>,
                                    Room <?= e($request['room_number']) ?>
                                </span>

                                <br>

                                <?= e($request['allocated_day']) ?>
                                ·
                                <?= e(sessionLabel($request['allocated_slot'])) ?>

                                <?php if (!empty($request['campus'])): ?>
                                    <br>
                                    <span class="muted">
                                        Campus: <?= e($request['campus']) ?>
                                    </span>
                                <?php endif; ?>

                            <?php elseif (
                                strtolower((string)$request['status']) === 'rejected'
                            ): ?>

                                <span class="muted">
                                    No classroom allocated
                                </span>

                            <?php else: ?>

                                <span class="muted">
                                    Waiting for administrator review
                                </span>

                            <?php endif; ?>
                        </td>

                        <td>
                            <?php if (!empty($request['admin_notes'])): ?>
                                <?= nl2br(e($request['admin_notes'])) ?>
                            <?php else: ?>
                                <span class="muted">—</span>
                            <?php endif; ?>
                        </td>

                        <td><?= e(showDate($request['submitted_at'])) ?></td>
                    </tr>

                <?php endforeach; ?>
                </tbody>
            </table>

        <?php endif; ?>

    </section>

    <!-- Requirement Change Requests -->
    <h2 class="section-title">Requirement Change Requests</h2>

    <section class="panel">

        <?php if (!$requests): ?>

            <div class="empty-message">
                You have not submitted any requirement-change requests yet.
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

                    <tr>
                        <td>
                            <strong><?= e($request['course_code']) ?></strong>
                            <br>
                            <span class="muted">
                                <?= e($request['course_name']) ?>
                            </span>
                        </td>

                        <td><?= e($request['semester']) ?></td>

                        <td><?= e($request['request_type']) ?></td>

                        <td><?= nl2br(e($request['reason'])) ?></td>

                        <td>
                            <span class="status status-<?= e(statusClass($request['status'])) ?>">
                                <?= e($request['status']) ?>
                            </span>
                        </td>

                        <td>
                            <?php if (!empty($request['admin_response'])): ?>
                                <?= nl2br(e($request['admin_response'])) ?>
                            <?php else: ?>
                                <span class="muted">No response yet</span>
                            <?php endif; ?>
                        </td>

                        <td><?= e(showDate($request['submitted_at'])) ?></td>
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
