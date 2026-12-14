<?php
/**
 * @var array       $course
 * @var int         $courseId
 * @var string      $semester
 * @var string      $formAction          URL every form on this page posts to.
 * @var string      $deadlineText        '' when no deadline is set.
 * @var bool        $deadlinePassed
 * @var string      $message
 * @var string      $messageType         'success' or 'error'.
 * @var bool        $openRequestModal
 * @var bool        $alreadySubmitted
 * @var array|null  $classroomRequest
 * @var array|null  $classroomAllocation
 * @var array       $savedTimes
 * @var string[]    $equipmentOptions
 * @var string[]    $classroomTypes
 * @var string[]    $buildingOptions
 */
use App\Core\View;
use App\Support\Schedule;

View::partial('layouts/header', [
    'title' => 'Course Requirements | SDU',
    'styles' => ['assets/css/pages/course-requirements.css', 'assets/css/lecturer-sidebar.css'],
]);
View::partial('partials/lecturer-sidebar');
?>

<main class="main">

    <header class="topbar">
        <div>
            <h1>Course Requirements</h1>
            <div class="hint">
                <?= e($course['course_code']) ?> —
                <?= e($course['course_name']) ?>
            </div>
        </div>

        <div><?= e($course['semester']) ?></div>
    </header>

    <div class="deadline-notice">
        <strong>Requirements submission deadline:</strong>

        <?php if ($deadlineText !== ''): ?>
            <?= e($deadlineText) ?>
            <?php if ($deadlinePassed): ?>
                <span class="deadline-closed"> — Deadline passed</span>
            <?php else: ?>
                <span class="deadline-open"> — Submission is open</span>
            <?php endif; ?>
        <?php else: ?>
            The administrator has not set the deadline yet.
        <?php endif; ?>
    </div>

    <?php if ($message): ?>
        <div class="message <?= e($messageType) ?>">
            <?= e($message) ?>
        </div>
    <?php endif; ?>

    <?php if ($alreadySubmitted): ?>

        <!-- Submitted requirements are hidden -->
        <section class="locked-box">
            <hr style="margin:22px 0;border:0;border-top:1px solid #fed7aa;">

            <h2>Classroom Allocation Request</h2>

            <?php if (!$classroomRequest): ?>
                <p>
                    Your saved classroom requirements and three preferred teaching times
                    are ready to be sent to the administrator for classroom allocation.
                </p>

                <form method="POST"
                      action="<?= e($formAction) ?>"
                      onsubmit="return confirm('Submit your saved classroom requirements and preferred times to the administrator?');">
                    <input type="hidden" name="action" value="submit_classroom_request">
                    <button type="submit" class="btn btn-primary">
                        Submit Classroom Allocation Request
                    </button>
                </form>
            <?php else: ?>
                <p>
                    <strong>Request status:</strong>
                    <?= e($classroomRequest['status']) ?>
                </p>

                <?php if ($classroomAllocation): ?>
                    <p>
                        <strong>Allocated classroom:</strong>
                        <?= e($classroomAllocation['building_name']) ?> —
                        <?= e($classroomAllocation['room_number']) ?>
                    </p>
                    <p>
                        <strong>Allocated time:</strong>
                        <?= e($classroomAllocation['day']) ?>,
                        <?= e(ucfirst($classroomAllocation['slot'])) ?>
                        (<?= e(Schedule::slotHours($classroomAllocation['slot'])) ?>)
                    </p>
                <?php elseif (($classroomRequest['status'] ?? '') === 'Rejected'): ?>
                    <p>The administrator has rejected this classroom request. Please contact the administrator for next steps.</p>
                <?php else: ?>
                    <p>Your request is waiting for the administrator to review and allocate a classroom.</p>
                <?php endif; ?>
            <?php endif; ?>
        </section>

    <?php elseif ($deadlinePassed): ?>

        <section class="locked-box">
            <h2>Submission Deadline Passed</h2>
            <p>The deadline for submitting course requirements was <strong><?= e($deadlineText) ?></strong>.</p>
            <p>You can no longer submit or change requirements for this course. Please contact the administrator.</p>
        </section>

    <?php else: ?>

        <!-- Requirements form is shown only before first submission -->
        <form method="POST"
              action="<?= e($formAction) ?>">

            <input type="hidden" name="action" value="save_requirements">

            <input type="hidden"
                   name="preferred_times"
                   id="preferred_times"
                   value="<?= e(json_encode($savedTimes)) ?>">

            <section class="panel">
                <h2>Preferred Teaching Times</h2>

                <p class="hint">
                    Choose exactly three preferred weekday and session combinations.
                    Classes run in fixed four-hour sessions.
                </p>

                <div class="main-time-grid" id="mainTimeGrid" aria-label="Choose preferred teaching times"></div>
                <div class="main-time-status" id="mainTimeStatus" aria-live="polite">
                    0 of 3 preferred times selected
                </div>
            </section>

            <section class="panel">
                <h2>Classroom Requirements</h2>

                <div class="field">
                    <label for="classroom_type">Classroom Type</label>

                    <select name="classroom_type" id="classroom_type">
                        <option value="">Select classroom type</option>
                        <?php foreach ($classroomTypes as $type): ?>
                            <option value="<?= e($type) ?>"><?= e($type) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label>Required Equipment</label>

                    <div class="equipment-grid">
                        <?php foreach ($equipmentOptions as $item): ?>
                            <label class="check-item">
                                <input type="checkbox"
                                       name="equipment[]"
                                       value="<?= e($item) ?>">
                                <?= e($item) ?>
                            </label>
                        <?php endforeach; ?>
                    </div>

                    <div id="equipmentQuantities"></div>
                </div>

                <div class="field">
                    <label for="preferred_building">
                        Preferred Building <span style="color:#b91c1c;">*</span>
                    </label>

                    <select name="preferred_building"
                            id="preferred_building"
                            required>
                        <option value="">Choose your preferred building</option>

                        <?php foreach ($buildingOptions as $building): ?>
                            <option value="<?= e($building) ?>">
                                <?= e($building) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <div class="hint">
                        You must select a building before submitting.
                    </div>
                </div>

                <div class="field">
                    <label for="seat_columns">Seat Distribution</label>

                    <select name="seat_columns" id="seat_columns">
                        <option value="1">1 column</option>
                        <option value="2" selected>2 columns</option>
                        <option value="3">3 columns</option>
                    </select>
                </div>

                <div class="field">
                    <label for="special_requirements">
                        Special Requirements
                    </label>

                    <textarea name="special_requirements"
                              id="special_requirements"
                              maxlength="2000"
                              placeholder="Enter any additional classroom or teaching requirements"></textarea>
                </div>
            </section>

            <div class="actions">
                <button type="submit" class="btn btn-primary">
                    Submit Requirements
                </button>

                <a href="my-courses.php?semester=<?= urlencode($semester) ?>"
                   class="btn btn-secondary">
                    Cancel
                </a>
            </div>

        </form>

    <?php endif; ?>

    <!-- Request Changes pop-up -->
    <?php if ($alreadySubmitted): ?>

        <div class="modal-backdrop <?= $openRequestModal ? 'open' : '' ?>"
             id="requestModal"
             role="dialog"
             aria-modal="true"
             aria-labelledby="requestModalTitle">

            <div class="request-modal">

                <div class="modal-header">
                    <h2 id="requestModalTitle">Request Changes</h2>

                    <button type="button"
                            class="modal-close"
                            id="closeRequestModal"
                            aria-label="Close">
                        &times;
                    </button>
                </div>

                <p class="hint">
                    Your request will be sent to the administrator for review.
                    Please choose a request type and provide a reason. Preferred time changes require exactly three new times.
                </p>

                <form method="POST"
                      id="requestChangeForm"
                      action="<?= e($formAction) ?>">

                    <input type="hidden"
                           name="action"
                           value="request_change">

                    <div class="field">
                        <label for="request_type">
                            What would you like to change? *
                        </label>

                        <select name="request_type"
                                id="request_type"
                                required>
                            <option value="">Select request type</option>

                            <option value="Classroom change">
                                Classroom change
                            </option>

                            <option value="Preferred time change">
                                Preferred time change
                            </option>
                        </select>
                    </div>

                    <div class="field" id="requestTimesSection" style="display:none;">
                        <label>New Preferred Teaching Times *</label>
                        <p class="hint">Select exactly three weekday and session combinations, just like your original preferred times.</p>

                        <input type="hidden"
                               name="requested_times"
                               id="requested_times"
                               value="[]">

                        <p class="hint">
                            Click a time slot to select it. The first selection is 1st priority,
                            the second is 2nd priority, and the third is 3rd priority.
                            Click a selected slot again to remove it.
                        </p>

                        <div class="request-time-grid" id="requestTimeGrid"></div>
                        <div class="request-time-status" id="requestTimeCount" aria-live="polite">
                            0 of 3 preferred times selected
                        </div>
                        <div class="request-time-actions">
                            <button type="button" class="btn btn-secondary" id="requestClearTimes">Clear selections</button>
                        </div>
                    </div>

                    <div class="field">
                        <label for="reason">
                            Why do you need this change? *
                        </label>

                        <textarea name="reason"
                                  id="reason"
                                  required
                                  minlength="5"
                                  maxlength="2000"
                                  placeholder="Explain why this change is needed..."></textarea>
                    </div>

                    <div class="actions">
                        <button type="submit" class="btn btn-primary">
                            Submit Request
                        </button>

                        <button type="button"
                                class="btn btn-secondary"
                                id="cancelRequestModal">
                            Cancel
                        </button>
                    </div>

                </form>
            </div>
        </div>

    <?php endif; ?>

</main>

<?php View::partial('layouts/footer', ['scripts' => ['assets/js/pages/course-requirements.js']]); ?>
