<?php
session_start();
require_once "db.php";

$view = $_GET['view'] ?? 'all';

if ($view === 'my') {
    $sql = "SELECT
                c.room_number,
                c.building_name,
                c.capacity,
                c.projector_count,
                c.seat_distribution,
                c.video_conferencing,
                c.has_whiteboard,
                c.has_smartboard,
                c.has_blackboard
            FROM classrooms c
            JOIN lecturer_classrooms lc
                ON c.classroom_id = lc.classroom_id
            WHERE lc.user_id = :user_id
            ORDER BY c.room_number";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'user_id' => $_SESSION['user_id']
    ]);
} else {
    $sql = "SELECT
                room_number,
                building_name,
                capacity,
                projector_count,
                seat_distribution,
                video_conferencing,
                has_whiteboard,
                has_smartboard,
                has_blackboard
            FROM classrooms
            ORDER BY room_number";

    $stmt = $pdo->query($sql);
}

$classrooms = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Classrooms | SDU Timetable</title>

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: Arial, sans-serif;
        }

        body {
            display: flex;
            min-height: 100vh;
            background: #f4f6f9;
            color: #263238;
        }

        /* Sidebar */
        .sidebar {
            width: 240px;
            background: #102a43;
            color: white;
            padding: 25px 15px;
        }

        .logo {
            font-size: 22px;
            font-weight: bold;
            margin-bottom: 35px;
            padding-left: 10px;
        }

        .sidebar a {
            display: block;
            color: #d9e2ec;
            text-decoration: none;
            padding: 14px 15px;
            margin-bottom: 8px;
            border-radius: 8px;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #243f5b;
            color: white;
        }

        /* Main content */
        .main-content {
            flex: 1;
            padding: 35px;
        }

        .page-header {
            margin-bottom: 30px;
        }

        .page-header h1 {
            font-size: 28px;
            margin-bottom: 8px;
        }

        .page-header p {
            color: #627d98;
        }

        .classroom-filter {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .classroom-filter label {
            display: block;
            font-weight: bold;
            margin-bottom: 10px;
        }

        .classroom-filter select {
            width: 260px;
            max-width: 100%;
            padding: 12px;
            border: 1px solid #cbd2d9;
            border-radius: 6px;
            background: white;
            font-size: 15px;
        }

        .classroom-list {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .classroom-list h2 {
            font-size: 20px;
            margin-bottom: 15px;
        }

        .empty-message {
            color: #627d98;
            padding: 20px 0;
        }

        @media (max-width: 700px) {
            body {
                flex-direction: column;
            }

            .sidebar {
                width: 100%;
            }

            .main-content {
                padding: 20px;
            }
        }

        .table-container {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
}

th,
td {
    padding: 14px;
    text-align: left;
    border-bottom: 1px solid #e1e8ed;
    white-space: nowrap;
}

th {
    background: #f0f4f8;
    color: #334e68;
    font-size: 14px;
}

td {
    font-size: 14px;
}

.empty-message {
    color: #627d98;
    padding: 20px;
}

    </style>
</head>

<body>

    <!-- Lecturer Sidebar -->
    <!-- Lecturer Sidebar -->
<aside class="sidebar">
    <div class="logo">SDU Timetable</div>

    <nav>
        <a href="my-courses.php">
            My Courses
        </a>

        <a href="lecturer-classrooms.php" class="active">
            Classrooms
        </a>

        <a href="lecturer-timetable.php">
            Timetable
        </a>

        <a href="my-requests.php">
            My Request
        </a>

        <a href="lecturer-profile.php">
            Profile
        </a>
    </nav>
</aside>

    <!-- Main Page -->
    <main class="main-content">

        <header class="page-header">
            <h1>Classrooms</h1>
            <p>View classroom information and facilities.</p>
        </header>

        <!-- Classroom Dropdown -->
        <section class="classroom-filter">
            <label for="classroomType">Select Classroom</label>

            <select id="classroomType" onchange="changeClassroomView()">
    <option value="all" <?= $view === 'all' ? 'selected' : '' ?>>
        All Classrooms
    </option>
    <option value="my" <?= $view === 'my' ? 'selected' : '' ?>>
        My Classroom
    </option>
</select>
        </section>

        <!-- Classroom Information -->
        <section class="classroom-list">
    <h2 id="listTitle">All Classrooms</h2>

    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Room</th>
                    <th>Building</th>
                    <th>Capacity</th>
                    <th>Projectors</th>
                    <th>Seat Layout</th>
                    <th>Video Conferencing</th>
                    <th>Board Equipment</th>
                </tr>
            </thead>

            <tbody id="classroomTableBody">
                <?php foreach ($classrooms as $room): ?>
    <tr>
        <td>
            <?= htmlspecialchars($room['room_number']) ?>
        </td>

        <td>
            <?= htmlspecialchars($room['building_name']) ?>
        </td>

        <td>
            <?= htmlspecialchars($room['capacity']) ?>
        </td>

        <td>
            <?= htmlspecialchars($room['projector_count'] ?? 'Not set') ?>
        </td>

        <td>
    <?= $room['seat_distribution'] === null
        ? 'Not set'
        : $room['seat_distribution'] . ' column(s)' ?>
</td>

        <td>
            <?= $room['video_conferencing'] === null
                ? 'Not set'
                : ($room['video_conferencing'] ? 'Yes' : 'No') ?>
        </td>
        <td>
    <?php
    $boards = [];

    if ($room['has_whiteboard']) {
        $boards[] = 'Whiteboard';
    }

    if ($room['has_smartboard']) {
        $boards[] = 'Smartboard';
    }

    if ($room['has_blackboard']) {
        $boards[] = 'Blackboard';
    }

    echo $boards ? htmlspecialchars(implode(', ', $boards)) : 'Not set';
    ?>
</td>
    </tr>
<?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

    </main>

    <script>
function changeClassroomView() {
    const selectedView = document.getElementById("classroomType").value;
    window.location.href = "lecturer-classrooms.php?view=" + selectedView;
}
</script>

</body>
</html>