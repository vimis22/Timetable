<?php
session_name("SDU_LECTURER_SESSION");
session_start();

if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "Lecturer") {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . "/db.php";

function e($value): string {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

$userId = (int) $_SESSION["user_id"];

// Get semesters assigned to this lecturer.
$semesterStmt = $pdo->prepare(
    "SELECT DISTINCT semester
     FROM lecturer_courses
     WHERE user_id = :user_id
     ORDER BY semester"
);
$semesterStmt->execute(["user_id" => $userId]);
$semesters = $semesterStmt->fetchAll(PDO::FETCH_COLUMN);

$selectedSemester = $_GET["semester"] ?? ($semesters[0] ?? "");
if (!in_array($selectedSemester, $semesters, true)) {
    $selectedSemester = $semesters[0] ?? "";
}

$days = ["Monday", "Tuesday", "Wednesday", "Thursday", "Friday"];
$hours = [
    ["08:00", "09:00"],
    ["09:00", "10:00"],
    ["10:00", "11:00"],
    ["11:00", "12:00"],
    ["12:00", "13:00"],
    ["13:00", "14:00"],
    ["14:00", "15:00"],
    ["15:00", "16:00"]
];

// Fetch only allocated sessions belonging to the logged-in lecturer.
$allocations = [];
if ($selectedSemester !== "") {
    $allocationStmt = $pdo->prepare(
        "SELECT DISTINCT
            ca.day,
            ca.slot,
            c.course_code,
            c.course_name,
            cl.room_number,
            cl.building_name,
            lc.semester,
            CASE ca.day
                WHEN 'Monday' THEN 1
                WHEN 'Tuesday' THEN 2
                WHEN 'Wednesday' THEN 3
                WHEN 'Thursday' THEN 4
                WHEN 'Friday' THEN 5
                ELSE 6
            END AS day_order,
            CASE ca.slot WHEN 'morning' THEN 1 ELSE 2 END AS slot_order
         FROM lecturer_courses lc
         JOIN courses c
           ON c.course_id = lc.course_id
         JOIN classroom_allocations ca
           ON ca.course_id = lc.course_id
          AND LOWER(ca.semester) = LOWER(lc.semester)
         JOIN classroom_requests cra
           ON cra.request_id = ca.request_id
          AND cra.user_id = lc.user_id
          AND cra.status = 'Allocated'
         JOIN classrooms cl
           ON cl.classroom_id = ca.classroom_id
         WHERE lc.user_id = :user_id
           AND LOWER(lc.semester) = LOWER(:semester)
         ORDER BY day_order, slot_order, c.course_code"
    );
    $allocationStmt->execute([
        "user_id" => $userId,
        "semester" => $selectedSemester
    ]);
    $rows = $allocationStmt->fetchAll(PDO::FETCH_ASSOC);

    // One session occupies four hourly rows: morning 08:00–12:00,
    // afternoon 12:00–16:00. Keep multiple allocations in a cell
    // visible rather than silently dropping them.
    foreach ($rows as $row) {
        $day = $row["day"];
        $slot = strtolower((string)$row["slot"]);

        if (!in_array($day, $days, true)) {
            continue;
        }

        if ($slot === "morning") {
            $startIndex = 0;
            $startTime = "08:00";
            $endTime = "12:00";
        } elseif ($slot === "afternoon") {
            $startIndex = 4;
            $startTime = "12:00";
            $endTime = "16:00";
        } else {
            continue;
        }

        $key = $day . "|" . $startIndex;
        $allocations[$key][] = [
            "course_code" => $row["course_code"],
            "course_name" => $row["course_name"],
            "room_number" => $row["room_number"],
            "building_name" => $row["building_name"],
            "start_time" => $startTime,
            "end_time" => $endTime
        ];
    }
}

// Stable colours assigned by course code for this page view.
$courseColours = [
    "#d9f0b4", "#cfe8f7", "#f8dfb8", "#e7d8f5",
    "#f6d5dc", "#ccece6", "#f2e7ad", "#d9e0fa"
];
$courseColourMap = [];
$colourIndex = 0;
foreach ($allocations as $sessions) {
    foreach ($sessions as $session) {
        $code = (string)$session["course_code"];
        if (!isset($courseColourMap[$code])) {
            $courseColourMap[$code] = $courseColours[$colourIndex % count($courseColours)];
            $colourIndex++;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Timetable | SDU</title>
    <link rel="stylesheet" href="lecturer-sidebar.css">
    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #eef4f8;
            color: #172a33;
        }

        .main {
            min-height: 100vh;
            padding: 28px;
        }

        .page-wrap {
            max-width: 1450px;
            margin: 0 auto;
        }

        .page-header {
            background: #fff;
            padding: 23px 26px;
            border-radius: 12px;
            margin-bottom: 20px;
            box-shadow: 0 3px 12px rgba(24,56,68,.06);
        }

        .page-header h1 {
            margin: 0 0 7px;
            color: #003b5c;
            font-size: 27px;
        }

        .page-header p {
            margin: 0;
            color: #60727c;
            font-size: 14px;
        }

        .toolbar {
            display: flex;
            align-items: end;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
            background: #fff;
            padding: 17px 20px;
            border-radius: 12px;
            margin-bottom: 18px;
            box-shadow: 0 3px 12px rgba(24,56,68,.06);
        }

        .semester-field {
            width: min(320px, 100%);
        }

        .semester-field label {
            display: block;
            margin-bottom: 7px;
            font-size: 13px;
            font-weight: 700;
            color: #344b55;
        }

        .semester-field select {
            width: 100%;
            padding: 11px 12px;
            border: 1px solid #cbd8de;
            border-radius: 7px;
            background: #fff;
            font-size: 14px;
        }

        .legend {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
            color: #60727c;
            font-size: 12px;
        }

        .legend-dot {
            width: 13px;
            height: 13px;
            border-radius: 3px;
            display: inline-block;
            border: 1px solid rgba(0,0,0,.08);
        }

        .timetable-card {
            background: #fff;
            border-radius: 12px;
            padding: 18px;
            box-shadow: 0 3px 12px rgba(24,56,68,.06);
        }

        .table-scroll {
            overflow-x: auto;
            width: 100%;
        }

        table.timetable {
            width: 100%;
            min-width: 850px;
            table-layout: fixed;
            border-collapse: separate;
            border-spacing: 3px;
        }

        .timetable th {
            background: #005d68;
            color: #fff;
            padding: 14px 8px;
            font-size: 14px;
            text-align: center;
            border-radius: 5px;
        }

        .timetable th.time-heading {
            width: 105px;
        }

        .timetable td {
            border: 1px solid #dce6eb;
            background: #fbfdfe;
            padding: 7px;
            height: 66px;
            vertical-align: middle;
            text-align: center;
            border-radius: 5px;
        }

        .timetable td.time-cell {
            background: #f0f5f7;
            color: #405761;
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
            width: 105px;
        }

        .timetable td.session-cell {
            vertical-align: middle;
            padding: 12px 9px;
            border: 1px solid rgba(0,0,0,.10);
        }

        .session-details {
            display: flex;
            flex-direction: column;
            gap: 6px;
            align-items: center;
            overflow-wrap: anywhere;
        }

        .session-code {
            font-size: 15px;
            font-weight: 800;
            color: #18313b;
        }

        .session-name {
            font-size: 13px;
            font-weight: 600;
            color: #263f49;
            line-height: 1.35;
        }

        .session-meta {
            font-size: 12px;
            color: #344b55;
            line-height: 1.4;
        }

        .session-time {
            display: inline-block;
            margin-top: 2px;
            padding: 4px 8px;
            border-radius: 20px;
            background: rgba(255,255,255,.62);
            color: #263f49;
            font-size: 11px;
            font-weight: 700;
        }

        .empty-cell {
            color: #c1ccd1;
            font-size: 12px;
        }

        .empty-state {
            padding: 35px 20px;
            text-align: center;
            background: #f3f8fa;
            color: #526a74;
            border-radius: 9px;
            line-height: 1.6;
        }

        .note {
            margin: 13px 3px 0;
            color: #6b7d85;
            font-size: 12px;
            line-height: 1.5;
        }

        @media (max-width: 760px) {
            .main { padding: 20px 12px; }
            .page-header { padding: 19px; }
            .timetable-card { padding: 9px; }
        }
    </style>
</head>
<body>

<?php include __DIR__ . "/lecturer-sidebar.php"; ?>

<main class="main">
    <div class="page-wrap">
        <header class="page-header">
            <h1>My Timetable</h1>
            <p>View your allocated teaching sessions for the selected semester.</p>
        </header>

        <section class="toolbar">
            <form class="semester-field" method="GET" action="timetable.php">
                <label for="semester">Current Term / Semester</label>
                <select name="semester" id="semester" onchange="this.form.submit()" <?= empty($semesters) ? "disabled" : "" ?>>
                    <?php if (empty($semesters)): ?>
                        <option value="">No assigned semesters</option>
                    <?php else: ?>
                        <?php foreach ($semesters as $semester): ?>
                            <option value="<?= e($semester) ?>" <?= $semester === $selectedSemester ? "selected" : "" ?>>
                                <?= e($semester) ?>
                            </option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </form>

            <div class="legend">
                <span>Each coloured block represents one class session.</span>
            </div>
        </section>

        <section class="timetable-card">
            <?php if ($selectedSemester === ""): ?>
                <div class="empty-state">
                    No semester has been assigned to your account yet.
                </div>
            <?php elseif (empty($allocations)): ?>
                <div class="empty-state">
                    No classroom allocations were found for <?= e($selectedSemester) ?>.
                    Your timetable will appear here after Admin allocates your classes.
                </div>
            <?php else: ?>
                <div class="table-scroll">
                    <table class="timetable">
                        <thead>
                            <tr>
                                <th class="time-heading">Time</th>
                                <?php foreach ($days as $day): ?>
                                    <th><?= e($day) ?></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $covered = [];
                            foreach ($hours as $hourIndex => $hour):
                            ?>
                                <tr>
                                    <td class="time-cell">
                                        <?= e($hour[0]) ?><br>–<br><?= e($hour[1]) ?>
                                    </td>

                                    <?php foreach ($days as $day): ?>
                                        <?php
                                        if (!empty($covered[$day][$hourIndex])) {
                                            continue;
                                        }

                                        $sessionKey = null;
                                        if ($hourIndex === 0) {
                                            $sessionKey = $day . "|0";
                                        } elseif ($hourIndex === 4) {
                                            $sessionKey = $day . "|4";
                                        }

                                        $sessions = $sessionKey !== null
                                            ? ($allocations[$sessionKey] ?? [])
                                            : [];
                                        ?>

                                        <?php if (!empty($sessions)): ?>
                                            <?php
                                            // Current database allocations use 4-hour morning/afternoon slots.
                                            $rowspan = 4;
                                            for ($offset = 0; $offset < $rowspan; $offset++) {
                                                $covered[$day][$hourIndex + $offset] = true;
                                            }
                                            ?>
                                            <td class="session-cell" rowspan="<?= $rowspan ?>"
                                                style="background: <?= e($courseColourMap[$sessions[0]["course_code"]] ?? "#d9f0b4") ?>;">
                                                <?php foreach ($sessions as $sessionIndex => $session): ?>
                                                    <?php if ($sessionIndex > 0): ?>
                                                        <hr style="width:80%;border:0;border-top:1px solid rgba(0,0,0,.18);margin:12px auto;">
                                                    <?php endif; ?>
                                                    <div class="session-details">
                                                        <div class="session-code"><?= e($session["course_code"]) ?></div>
                                                        <div class="session-name"><?= e($session["course_name"]) ?></div>
                                                        <div class="session-meta">
                                                            Classroom: <?= e($session["room_number"] ?: "Not specified") ?><br>
                                                            Building: <?= e($session["building_name"] ?: "Not specified") ?>
                                                        </div>
                                                        <span class="session-time">
                                                            <?= e($session["start_time"]) ?> – <?= e($session["end_time"]) ?>
                                                        </span>
                                                    </div>
                                                <?php endforeach; ?>
                                            </td>
                                        <?php else: ?>
                                            <td class="empty-cell">&nbsp;</td>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <p class="note">
                    Hourly rows are shown separately. Each allocated class is displayed once in a single coloured block spanning its four-hour session.
                </p>
            <?php endif; ?>
        </section>
    </div>
</main>

</body>
</html>
