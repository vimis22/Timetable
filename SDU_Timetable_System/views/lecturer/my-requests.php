<?php
/**
 * @var array[] $classroomRequests Classroom requests with decoded 'preferences'.
 * @var array[] $requests          Requirement-change requests.
 */
use App\Core\View;
use App\Support\Format;
use App\Support\Schedule;

View::partial('layouts/header', [
    'title' => 'My Requests | SDU',
    'styles' => ['assets/css/lecturer-sidebar.css', 'assets/css/pages/my-requests.css'],
]);
View::partial('partials/lecturer-sidebar');
?>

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

                    <?php $prefs = $request['preferences']; ?>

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
                                        <?= e(Schedule::sessionLabel($pref['slot'] ?? '')) ?>
                                    </span>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <span class="muted">
                                    No preferred times saved
                                </span>

                            <?php endif; ?>
                        </td>

                        <td>
                            <span class="status status-<?= e(Format::statusClass($request['status'])) ?>">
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
                                <?= e(Schedule::sessionLabel($request['allocated_slot'])) ?>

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

                        <td><?= e(Format::dateTime($request['submitted_at'])) ?></td>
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
                            <span class="status status-<?= e(Format::statusClass($request['status'])) ?>">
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

                        <td><?= e(Format::dateTime($request['submitted_at'])) ?></td>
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

<?php View::partial('layouts/footer'); ?>
