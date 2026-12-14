<?php
/**
 * @var string[]              $semesters
 * @var string                $selectedSemester
 * @var string[]              $days
 * @var array[]               $hours           [start, end] per hourly row.
 * @var int                   $rowspan         Hourly rows covered by one session.
 * @var array<string,array[]> $allocations     Sessions keyed by "Day|startRow".
 * @var array<string,string>  $courseColourMap
 */
use App\Core\View;

View::partial('layouts/header', [
    'title' => 'My Timetable | SDU',
    'styles' => ['assets/css/lecturer-sidebar.css', 'assets/css/pages/timetable.css'],
]);
View::partial('partials/lecturer-sidebar');
?>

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

                                        // Sessions are keyed by the hourly row they start in.
                                        $sessions = $allocations[$day . "|" . $hourIndex] ?? [];
                                        ?>

                                        <?php if (!empty($sessions)): ?>
                                            <?php
                                            // A session covers $rowspan hourly rows (4-hour morning/afternoon slots).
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

<?php View::partial('layouts/footer'); ?>
