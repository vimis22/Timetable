<?php
session_name("SDU_LECTURER_SESSION");
session_start();
require_once "db.php";
require_once "building-areas.php";

date_default_timezone_set('Europe/Copenhagen');

/* Only logged-in lecturers can access this page */
if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'Lecturer'
) {
    header("Location: login.php");
    exit;
}

$userId = (int) $_SESSION['user_id'];

$courseId = filter_input(INPUT_GET, 'course_id', FILTER_VALIDATE_INT);
$semester = $_GET['semester'] ?? '';

if (!$courseId || $semester === '') {
    exit("Course information is missing. Please return to My Courses.");
}

/* Confirm that this course belongs to the logged-in lecturer */
$stmt = $pdo->prepare("
    SELECT c.course_id, c.course_code, c.course_name, lc.semester
    FROM lecturer_courses lc
    JOIN courses c ON c.course_id = lc.course_id
    WHERE lc.user_id = ?
      AND lc.course_id = ?
      AND lc.semester = ?
");
$stmt->execute([$userId, $courseId, $semester]);
$course = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$course) {
    exit("You are not assigned to this course.");
}

function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$message = '';
$messageType = 'success';
$openRequestModal = false;

/* Check whether requirements have already been submitted */
$checkSubmitted = $pdo->prepare("
    SELECT requirement_id
    FROM course_requirements
    WHERE user_id = ?
      AND course_id = ?
      AND semester = ?
    LIMIT 1
");
$checkSubmitted->execute([$userId, $courseId, $semester]);
$alreadySubmitted = (bool)$checkSubmitted->fetchColumn();

/* Load the administrator's requirements deadline (shared by all lecturers) */
$deadlineStmt = $pdo->prepare("
    SELECT setting_value
    FROM system_settings
    WHERE setting_key = 'requirements_deadline'
");
$deadlineStmt->execute();
$deadline = $deadlineStmt->fetchColumn();

$deadlineTimestamp = $deadline ? strtotime((string)$deadline) : false;
$deadlinePassed = $deadlineTimestamp !== false && time() > $deadlineTimestamp;

$deadlineText = '';
if ($deadlineTimestamp !== false) {
    $deadlineText = date('d M Y, H:i', $deadlineTimestamp);
}

/* Preferred building / area options for SDU Campus Odense (see building-areas.php) */
$buildingOptions = BUILDING_AREAS;

/* Equipment a lecturer can request. Rooms are matched against the same items. */
$equipmentOptions = [
    'Projector',
    'Smartboard',
    'Whiteboard',
    'Blackboard',
    'Video conferencing',
    'Microphone',
    'Document camera',
    'Lecture recording',
    'Windows (daylight)',
    'Wheelchair access'
];
/* Only these get a quantity field; the others are simply present or not. */
$countableEquipment = ['Projector', 'Smartboard', 'Whiteboard', 'Blackboard', 'Video conferencing', 'Microphone'];

/* Handle form submissions */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';

    /* =========================================
       FIRST-TIME REQUIREMENTS SUBMISSION
       ========================================= */
    if ($action === 'save_requirements') {

        if ($deadlinePassed) {
            $message = "The course requirements deadline has passed. Please contact the administrator.";
            $messageType = 'error';
        } else {

        /*
         * Server-side lock.
         * If requirements already exist, do not update them.
         */
        $lockCheck = $pdo->prepare("
            SELECT requirement_id
            FROM course_requirements
            WHERE user_id = ?
              AND course_id = ?
              AND semester = ?
            LIMIT 1
        ");
        $lockCheck->execute([$userId, $courseId, $semester]);

        if ($lockCheck->fetchColumn()) {

            $alreadySubmitted = true;
            $message = "Your requirements have already been submitted. You cannot make changes directly. Please use Request Changes.";
            $messageType = 'error';

        } else {

            $preferredTimes = json_decode(
                $_POST['preferred_times'] ?? '[]',
                true
            );

            $equipment = $_POST['equipment'] ?? [];
            $equipmentQuantities = $_POST['equipment_quantities'] ?? [];

            if (!is_array($preferredTimes)) {
                $preferredTimes = [];
            }

            if (!is_array($equipment)) {
                $equipment = [];
            }

            if (!is_array($equipmentQuantities)) {
                $equipmentQuantities = [];
            }

            /* Validate preferred times */
            $allowedDays = [
                'Monday',
                'Tuesday',
                'Wednesday',
                'Thursday',
                'Friday'
            ];

            $allowedSlots = [
                'morning',
                'afternoon'
            ];

            $cleanTimes = [];

            foreach ($preferredTimes as $time) {

                if (
                    is_array($time) &&
                    in_array($time['day'] ?? '', $allowedDays, true) &&
                    in_array($time['slot'] ?? '', $allowedSlots, true)
                ) {
                    $cleanTimes[] = [
                        'day' => $time['day'],
                        'slot' => $time['slot']
                    ];
                }
            }

            /* Validate equipment */
            $allowedEquipment = $equipmentOptions;

            $cleanEquipment = array_values(
                array_intersect($equipment, $allowedEquipment)
            );

            $cleanQuantities = [];

            foreach (array_intersect($cleanEquipment, $countableEquipment) as $item) {

                $quantity = filter_var(
                    $equipmentQuantities[$item] ?? 1,
                    FILTER_VALIDATE_INT
                );

                $cleanQuantities[$item] = max(
                    1,
                    min(100, $quantity ?: 1)
                );
            }

            /* Validate classroom type */
            $classroomType = $_POST['classroom_type'] ?? '';

            $allowedTypes = [
                '',
                'Computer Lab',
                'Lecture Room',
                'Seminar Room',
                'Lecture Hall'
            ];

            if (!in_array($classroomType, $allowedTypes, true)) {
                $classroomType = '';
            }

            /* Validate minimum capacity */
            $minimumCapacity = filter_var(
                $_POST['minimum_capacity'] ?? '',
                FILTER_VALIDATE_INT
            );

            if (
                $minimumCapacity === false ||
                $minimumCapacity < 1
            ) {
                $minimumCapacity = null;
            }

            /* Room Features were removed from the lecturer requirements form. */
            $roomFeatures = '';

            /* Preferred building / area: one of the listed options ("No preference" by default) */
            $preferredBuilding = trim(
                $_POST['preferred_building'] ?? NO_BUILDING_PREFERENCE
            );

            if (!in_array($preferredBuilding, $buildingOptions, true)) {
                $preferredBuilding = '';
            }

            /* Validate seat columns */
            $seatColumns = filter_var(
                $_POST['seat_columns'] ?? 2,
                FILTER_VALIDATE_INT
            );

            if (!in_array($seatColumns, [1, 2, 3], true)) {
                $seatColumns = 2;
            }

            /* Special requirements */
            $specialRequirements = mb_substr(
                trim($_POST['special_requirements'] ?? ''),
                0,
                2000
            );

            /* Require building and exactly three time preferences */
            if ($preferredBuilding === '') {

                $message = "Please select a valid preferred building or area.";
                $messageType = 'error';

            } elseif (count($cleanTimes) !== 3) {

                $message = "Please add exactly three preferred teaching times.";
                $messageType = 'error';

            } else {

                try {

                    /*
                     * INSERT only.
                     * ON CONFLICT DO NOTHING prevents overwriting
                     * if two submissions happen at almost the same time.
                     */
                    $save = $pdo->prepare("
                        INSERT INTO course_requirements (
                            user_id,
                            course_id,
                            semester,
                            preferred_times,
                            classroom_type,
                            minimum_capacity,
                            required_equipment,
                            equipment_quantities,
                            room_features,
                            preferred_building,
                            seat_columns,
                            special_requirements,
                            updated_at
                        )
                        VALUES (
                            ?, ?, ?, ?::jsonb, ?, ?, ?::jsonb,
                            ?::jsonb, ?, ?, ?, ?, CURRENT_TIMESTAMP
                        )
                        ON CONFLICT (user_id, course_id, semester)
                        DO NOTHING
                    ");

                    $save->execute([
                        $userId,
                        $courseId,
                        $semester,
                        json_encode($cleanTimes),
                        $classroomType,
                        $minimumCapacity,
                        json_encode($cleanEquipment),
                        json_encode($cleanQuantities),
                        $roomFeatures,
                        $preferredBuilding,
                        $seatColumns,
                        $specialRequirements
                    ]);

                    if ($save->rowCount() === 1) {

                        $alreadySubmitted = true;

                        $message = "Your course requirements have been submitted. They are now locked and cannot be changed directly.";
                        $messageType = 'success';

                    } else {

                        $alreadySubmitted = true;

                        $message = "Requirements were already submitted. You cannot save them again. Please use Request Changes.";
                        $messageType = 'error';
                    }

                } catch (PDOException $ex) {

                    $message = "We could not save your requirements. Please try again or contact the administrator.";
                    $messageType = 'error';
                }
            }
        }
        }
    }

    /* =========================================
       SUBMIT CLASSROOM REQUEST
       ========================================= */
    elseif ($action === 'submit_classroom_request') {

        $requirementStmt = $pdo->prepare("
            SELECT requirement_id, preferred_times
            FROM course_requirements
            WHERE user_id = ?
              AND course_id = ?
              AND semester = ?
            LIMIT 1
        ");
        $requirementStmt->execute([$userId, $courseId, $semester]);
        $savedRequirement = $requirementStmt->fetch(PDO::FETCH_ASSOC);

        if (!$savedRequirement) {
            $message = "Please submit your course requirements before submitting a classroom request.";
            $messageType = 'error';
        } else {
            $savedPreferredTimes = json_decode(
                $savedRequirement['preferred_times'] ?? '[]',
                true
            );

            $allowedDays = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
            $allowedSlots = ['morning', 'afternoon'];
            $validTimes = [];

            if (is_array($savedPreferredTimes)) {
                foreach ($savedPreferredTimes as $time) {
                    if (
                        is_array($time) &&
                        in_array($time['day'] ?? '', $allowedDays, true) &&
                        in_array($time['slot'] ?? '', $allowedSlots, true)
                    ) {
                        $validTimes[$time['day'] . '|' . $time['slot']] = [
                            'day' => $time['day'],
                            'slot' => $time['slot']
                        ];
                    }
                }
            }

            if (count($validTimes) !== 3) {
                $message = "Your saved requirements do not contain exactly three valid preferred times. Please contact the administrator.";
                $messageType = 'error';
            } else {
                try {
                    $existingRequestStmt = $pdo->prepare("
                        SELECT request_id
                        FROM classroom_requests
                        WHERE requirement_id = ?
                        LIMIT 1
                    ");
                    $existingRequestStmt->execute([
                        (int)$savedRequirement['requirement_id']
                    ]);

                    if ($existingRequestStmt->fetchColumn()) {
                        $message = "You have already submitted a classroom request for this course and semester.";
                        $messageType = 'error';
                    } else {
                        $submitRequest = $pdo->prepare("
                            INSERT INTO classroom_requests (
                                requirement_id,
                                user_id,
                                course_id,
                                semester,
                                preferred_times,
                                status
                            )
                            VALUES (?, ?, ?, ?, ?::jsonb, 'Pending')
                        ");

                        $submitRequest->execute([
                            (int)$savedRequirement['requirement_id'],
                            $userId,
                            $courseId,
                            $semester,
                            json_encode(array_values($validTimes))
                        ]);

                        $message = "Your classroom request has been submitted to the administrator.";
                        $messageType = 'success';
                    }
                } catch (PDOException $ex) {
                    if ($ex->getCode() === '23505') {
                        $message = "A classroom request has already been submitted for these requirements.";
                    } else {
                        $message = "We could not submit your classroom request. Please try again or contact the administrator.";
                    }
                    $messageType = 'error';
                }
            }
        }
    }

    /* =========================================
       REQUEST CHANGES
       ========================================= */
    elseif ($action === 'request_change') {

        /* Verify requirements have already been submitted */
        $lockCheck = $pdo->prepare("
            SELECT requirement_id
            FROM course_requirements
            WHERE user_id = ?
              AND course_id = ?
              AND semester = ?
            LIMIT 1
        ");
        $lockCheck->execute([$userId, $courseId, $semester]);
        $alreadySubmitted = (bool)$lockCheck->fetchColumn();

        $requestType = $_POST['request_type'] ?? '';
        $reason = trim($_POST['reason'] ?? '');

        $allowedRequestTypes = [
            'Classroom change',
            'Preferred time change'
        ];

        $submittedTimes = json_decode(
            $_POST['requested_times'] ?? '[]',
            true
        );

        if (!is_array($submittedTimes)) {
            $submittedTimes = [];
        }

        $allowedDays = [
            'Monday',
            'Tuesday',
            'Wednesday',
            'Thursday',
            'Friday'
        ];

        $allowedSlots = [
            'morning',
            'afternoon'
        ];

        $cleanRequestedTimes = [];

        foreach ($submittedTimes as $time) {
            if (
                is_array($time) &&
                in_array($time['day'] ?? '', $allowedDays, true) &&
                in_array($time['slot'] ?? '', $allowedSlots, true)
            ) {
                $cleanRequestedTimes[] = [
                    'day' => $time['day'],
                    'slot' => $time['slot']
                ];
            }
        }

        /* Remove duplicate day/session choices */
        $uniqueTimes = [];
        foreach ($cleanRequestedTimes as $time) {
            $key = $time['day'] . '|' . $time['slot'];
            $uniqueTimes[$key] = $time;
        }
        $cleanRequestedTimes = array_values($uniqueTimes);

        if (!$alreadySubmitted) {

            $message = "You must submit your course requirements before requesting a change.";
            $messageType = 'error';

        } elseif (
            !in_array($requestType, $allowedRequestTypes, true) ||
            mb_strlen($reason) < 5
        ) {

            $message = "Please choose a request type and explain why you need the change.";
            $messageType = 'error';
            $openRequestModal = true;

        } elseif (
            $requestType === 'Preferred time change' &&
            count($cleanRequestedTimes) !== 3
        ) {

            $message = "Please select exactly three new preferred teaching times.";
            $messageType = 'error';
            $openRequestModal = true;

        } else {

            /* Only preferred-time requests should save new time choices */
            if ($requestType === 'Classroom change') {
                $cleanRequestedTimes = [];
            }

            try {

                $requestStmt = $pdo->prepare("
                    INSERT INTO requirement_change_requests (
                        user_id,
                        course_id,
                        semester,
                        request_type,
                        reason,
                        requested_times
                    )
                    VALUES (?, ?, ?, ?, ?, ?::jsonb)
                ");

                $requestStmt->execute([
                    $userId,
                    $courseId,
                    $semester,
                    $requestType,
                    mb_substr($reason, 0, 2000),
                    json_encode($cleanRequestedTimes)
                ]);

                $message = "Your change request has been sent to the administrator. You can follow its status under My Requests.";
                $messageType = 'success';

            } catch (PDOException $ex) {

                if ($ex->getCode() === '23505') {
                    $message = "You already have a pending request of this type for this course and semester.";
                } else {
                    $message = "We could not submit your request. Please try again or contact the administrator.";
                }

                $messageType = 'error';
                $openRequestModal = true;
            }
        }
    }
}

/* Load saved requirements only for internal status checking.
   They are NOT displayed to the lecturer after submission. */
$stmt = $pdo->prepare("
    SELECT *
    FROM course_requirements
    WHERE user_id = ?
      AND course_id = ?
      AND semester = ?
");
$stmt->execute([$userId, $courseId, $semester]);
$requirements = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

/* Load classroom request status and final allocation, if one exists */
$classroomRequest = null;
$classroomAllocation = null;

if (!empty($requirements['requirement_id'])) {
    $classroomRequestStmt = $pdo->prepare("
        SELECT request_id, status, submitted_at
        FROM classroom_requests
        WHERE requirement_id = ?
        LIMIT 1
    ");
    $classroomRequestStmt->execute([
        (int)$requirements['requirement_id']
    ]);
    $classroomRequest = $classroomRequestStmt->fetch(PDO::FETCH_ASSOC) ?: null;

    if ($classroomRequest) {
        $classroomAllocationStmt = $pdo->prepare("
            SELECT
                ca.day,
                ca.slot,
                ca.semester,
                cl.room_number,
                cl.building_name
            FROM classroom_allocations ca
            JOIN classrooms cl ON cl.classroom_id = ca.classroom_id
            WHERE ca.request_id = ?
            LIMIT 1
        ");
        $classroomAllocationStmt->execute([
            (int)$classroomRequest['request_id']
        ]);
        $classroomAllocation = $classroomAllocationStmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }
}

/* Form values are only used when requirements are not submitted */
$savedTimes = json_decode(
    $requirements['preferred_times'] ?? '[]',
    true
);

$savedEquipment = json_decode(
    $requirements['required_equipment'] ?? '[]',
    true
);

$savedQuantities = json_decode(
    $requirements['equipment_quantities'] ?? '{}',
    true
);

if (!is_array($savedTimes)) $savedTimes = [];
if (!is_array($savedEquipment)) $savedEquipment = [];
if (!is_array($savedQuantities)) $savedQuantities = [];

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Course Requirements | SDU</title>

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

        

        

        

        

        

        .topbar {
            background: white;
            padding: 20px 25px;
            border-radius: 10px;
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
        }

        .topbar h1 {
            font-size: 24px;
            margin: 0;
        }

        .panel {
            background: white;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 22px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        }

        .panel h2 {
            margin-top: 0;
            font-size: 19px;
            margin-bottom: 20px;
        }

        label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
        }

        input,
        select,
        textarea {
            width: 100%;
            padding: 11px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 14px;
            background: white;
        }

        textarea {
            min-height: 100px;
            resize: vertical;
        }

        .field {
            margin-bottom: 20px;
        }

        .hint {
            color: #64748b;
            font-size: 13px;
            margin-top: 7px;
        }

        /* Main Set Requirements preferred-time priority picker */
        .main-time-grid {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 8px;
            margin-top: 16px;
        }

        .main-time-day {
            border: 1px solid #d8e4e8;
            border-radius: 9px;
            overflow: hidden;
            min-width: 0;
        }

        .main-time-day h3 {
            background: #eef4f8;
            text-align: center;
            margin: 0;
            padding: 11px 4px;
            font-size: 14px;
        }

        .main-time-slot {
            display: block;
            width: calc(100% - 10px);
            margin: 7px 5px;
            padding: 12px 5px;
            background: #f3f6f7;
            color: #30454b;
            border: 1px solid #d8e1e4;
            border-radius: 7px;
            font-size: 12px;
            line-height: 1.35;
            cursor: pointer;
        }

        .main-time-slot.priority-1 { background: #075b42; color: #fff; border-color: #075b42; }
        .main-time-slot.priority-2 { background: #279b68; color: #fff; border-color: #279b68; }
        .main-time-slot.priority-3 { background: #a9dcc0; color: #173d2d; border-color: #a9dcc0; }
        .main-time-slot small { display: block; font-size: 10px; font-weight: normal; margin-top: 4px; }

        .main-time-status {
            margin-top: 14px;
            padding: 12px;
            background: #edf7f8;
            border-radius: 8px;
            color: #24434b;
            font-size: 14px;
        }

        .main-time-note {
            margin: 10px 0 0;
            padding-top: 10px;
            border-top: 1px solid #cfe3e6;
            font-size: 13px;
            line-height: 1.5;
        }

        .equipment-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }

        .check-item {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: normal;
            padding: 10px;
            background: #f8fafc;
            border-radius: 6px;
            margin: 0;
        }

        .check-item input {
            width: auto;
        }

        .quantity-row {
            display: grid;
            grid-template-columns: 1fr 110px;
            gap: 15px;
            align-items: center;
            margin-top: 12px;
        }

        .quantity-row label {
            margin: 0;
            font-weight: normal;
        }

        .actions {
            display: flex;
            gap: 12px;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }

        .btn {
            display: inline-block;
            padding: 12px 20px;
            border-radius: 6px;
            text-decoration: none;
            border: 0;
            font-size: 14px;
            cursor: pointer;
        }

        .btn-primary {
            background: #087e8b;
            color: white;
        }

        .btn-secondary {
            background: #e2e8f0;
            color: #334155;
        }

        .message {
            padding: 14px 18px;
            background: #dcfce7;
            color: #166534;
            border-radius: 7px;
            margin-bottom: 20px;
        }

        .message.error {
            background: #fee2e2;
            color: #991b1b;
        }

        .deadline-notice {
            background: #e0f2fe;
            border-left: 5px solid #0284c7;
            color: #075985;
            padding: 15px 20px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-size: 15px;
        }

        .locked-box {
            background: #fff7ed;
            border-left: 5px solid #f97316;
            color: #9a3412;
            padding: 22px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .locked-box h2 {
            margin-top: 0;
        }

        .modal-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, .6);
            z-index: 1000;
            align-items: center;
            justify-content: center;
            padding: 20px;
            overflow-y: auto;
            box-sizing: border-box;
        }

        .modal-backdrop.open {
            display: flex;
        }

        .request-modal {
            width: 100%;
            max-width: 760px;
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 15px 40px rgba(0,0,0,.25);
            max-height: calc(100vh - 40px);
            max-height: calc(100dvh - 40px);
            overflow-y: auto;
            overscroll-behavior: contain;
            box-sizing: border-box;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: 18px;
        }

        .modal-header h2 {
            margin: 0;
            font-size: 21px;
        }

        .modal-close {
            border: 0;
            background: #e2e8f0;
            border-radius: 6px;
            padding: 7px 11px;
            cursor: pointer;
            font-size: 18px;
        }


        /* Colour-coded priority grid, matching the original time selector */
        .request-time-grid { display:grid; grid-template-columns:repeat(5,minmax(0,1fr)); gap:8px; margin-top:16px; }
        .request-time-day { border:1px solid #d8e4e8; border-radius:9px; overflow:hidden; min-width:0; }
        .request-time-day h3 { background:#eef4f8; text-align:center; margin:0; padding:11px 4px; font-size:14px; }
        .request-time-slot { display:block; width:calc(100% - 10px); margin:7px 5px; padding:12px 5px; background:#f3f6f7; color:#30454b; border:1px solid #d8e1e4; border-radius:7px; font-size:12px; line-height:1.35; cursor:pointer; }
        .request-time-slot.priority-1 { background:#075b42; color:#fff; border-color:#075b42; }
        .request-time-slot.priority-2 { background:#279b68; color:#fff; border-color:#279b68; }
        .request-time-slot.priority-3 { background:#a9dcc0; color:#173d2d; border-color:#a9dcc0; }
        .request-time-slot small { display:block; font-size:10px; font-weight:normal; margin-top:4px; }
        .request-time-status { margin-top:14px; padding:12px; background:#edf7f8; border-radius:8px; color:#24434b; font-size:14px; }
        .request-time-actions { display:flex; justify-content:flex-end; margin-top:10px; }

        @media (max-width: 800px) {
            .modal-backdrop {
                padding: 10px;
                align-items: center;
            }

            .request-modal {
                max-height: calc(100vh - 20px);
                max-height: calc(100dvh - 20px);
                padding: 18px;
            }

            .request-time-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            

            

            

            .equipment-grid {
                grid-template-columns: 1fr;
            }

            .main-time-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
            .request-time-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .topbar {
                align-items: flex-start;
                flex-direction: column;
            }
        }
    
.deadline-open{color:#176b3a;font-weight:700}
.deadline-closed{color:#b42318;font-weight:700}
</style>
    <link rel="stylesheet" href="lecturer-sidebar.css">
</head>

<body>

<?php include __DIR__ . '/lecturer-sidebar.php'; ?>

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
                      action="course-requirements.php?course_id=<?= e($courseId) ?>&semester=<?= urlencode($semester) ?>"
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
                        (<?= $classroomAllocation['slot'] === 'morning' ? '08:00–12:00' : '12:00–16:00' ?>)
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
              action="course-requirements.php?course_id=<?= e($courseId) ?>&semester=<?= urlencode($semester) ?>">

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
                <div class="main-time-status">
                    <div id="mainTimeStatus" aria-live="polite">0 of 3 preferred times selected</div>
                    <p class="main-time-note">
                        Please select exactly <strong>3</strong> preferred teaching times, in order of priority.
                        Only <strong>one</strong> of them will be allocated to you.
                        If the course also needs exercise sessions, submit them as a separate request;
                        the planner allocates those separately.
                    </p>
                </div>
            </section>

            <section class="panel">
                <h2>Classroom Requirements</h2>

                <div class="field">
                    <label for="classroom_type">Classroom Type</label>

                    <select name="classroom_type" id="classroom_type">
                        <option value="">Select classroom type</option>
                        <option value="Computer Lab">Computer Lab</option>
                        <option value="Lecture Room">Lecture Room</option>
                        <option value="Seminar Room">Seminar Room</option>
                        <option value="Lecture Hall">Lecture Hall</option>
                    </select>
                </div>

                <div class="field">
                    <label for="minimum_capacity">
                        Minimum Classroom Capacity
                    </label>

                    <input type="number"
                           name="minimum_capacity"
                           id="minimum_capacity"
                           min="1"
                           max="1000"
                           placeholder="Enter minimum number of seats">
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
                        Preferred Building / Area
                    </label>

                    <?php $selectedBuilding = $_POST['preferred_building'] ?? NO_BUILDING_PREFERENCE; ?>
                    <select name="preferred_building"
                            id="preferred_building"
                            required>
                        <?php foreach ($buildingOptions as $building): ?>
                            <option value="<?= e($building) ?>" <?= $selectedBuilding === $building ? 'selected' : '' ?>>
                                <?= e($building) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <div class="hint">
                        Choose "No preference" if any location on SDU Campus Odense is fine.
                        The planner tries to find a room in your preferred building or area,
                        but may allocate a room elsewhere if none is suitable or free.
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
                      action="course-requirements.php?course_id=<?= e($courseId) ?>&semester=<?= urlencode($semester) ?>">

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

<script>
    /* Request Changes modal */
    const requestModal = document.getElementById('requestModal');
    const openRequestButton = document.getElementById('openRequestModal');
    const closeRequestButton = document.getElementById('closeRequestModal');
    const cancelRequestButton = document.getElementById('cancelRequestModal');

    function closeRequestModal() {
        if (requestModal) {
            requestModal.classList.remove('open');
        }
    }

    if (openRequestButton && requestModal) {
        openRequestButton.addEventListener('click', () => {
            requestModal.classList.add('open');
        });
    }

    /* Allow My Courses to open this existing modal directly */
    if (requestModal && new URLSearchParams(window.location.search).get('open_request') === '1') {
        requestModal.classList.add('open');
    }

    if (closeRequestButton) {
        closeRequestButton.addEventListener('click', closeRequestModal);
    }

    if (cancelRequestButton) {
        cancelRequestButton.addEventListener('click', closeRequestModal);
    }

    if (requestModal) {
        requestModal.addEventListener('click', event => {
            if (event.target === requestModal) {
                closeRequestModal();
            }
        });
    }

    /* Preferred-time selection inside the Request Changes modal */
    const requestTypeSelect = document.getElementById('request_type');
    const requestTimesSection = document.getElementById('requestTimesSection');
    const requestTimeGrid = document.getElementById('requestTimeGrid');
    const requestTimesHidden = document.getElementById('requested_times');
    const requestTimeCount = document.getElementById('requestTimeCount');
    const requestClearTimesButton = document.getElementById('requestClearTimes');
    const requestChangeForm = document.getElementById('requestChangeForm');

    let requestPreferredTimes = [];
    const requestDays = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
    const requestSlots = [
        { value: 'morning', label: '08:00–12:00' },
        { value: 'afternoon', label: '12:00–16:00' }
    ];

    function updateRequestTimes() {
        if (!requestTimeGrid || !requestTimesHidden) return;
        requestTimeGrid.innerHTML = '';

        requestDays.forEach(day => {
            const dayCard = document.createElement('div');
            dayCard.className = 'request-time-day';
            const heading = document.createElement('h3');
            heading.textContent = day;
            dayCard.appendChild(heading);

            requestSlots.forEach(slot => {
                const index = requestPreferredTimes.findIndex(time => time.day === day && time.slot === slot.value);
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'request-time-slot' + (index >= 0 ? ' priority-' + (index + 1) : '');
                button.setAttribute('aria-pressed', index >= 0 ? 'true' : 'false');
                const rank = ['1st', '2nd', '3rd'][index];
                button.innerHTML = slot.label + (index >= 0 ? '<small>' + rank + ' Priority</small>' : '');
                button.addEventListener('click', () => toggleRequestTime(day, slot.value));
                dayCard.appendChild(button);
            });
            requestTimeGrid.appendChild(dayCard);
        });

        requestTimesHidden.value = JSON.stringify(requestPreferredTimes);
        if (requestTimeCount) {
            if (!requestPreferredTimes.length) {
                requestTimeCount.textContent = '0 of 3 preferred times selected';
            } else {
                requestTimeCount.innerHTML = '<b>' + requestPreferredTimes.length + ' of 3 preferred times selected</b><br>' +
                    requestPreferredTimes.map((time, index) => {
                        const slot = requestSlots.find(item => item.value === time.slot);
                        return ['1st', '2nd', '3rd'][index] + ' priority: ' + time.day + ' · ' + slot.label;
                    }).join('<br>');
            }
        }
    }

    function toggleRequestTime(day, slot) {
        const index = requestPreferredTimes.findIndex(time => time.day === day && time.slot === slot);
        if (index >= 0) {
            requestPreferredTimes.splice(index, 1);
        } else {
            if (requestPreferredTimes.length >= 3) {
                alert('You have selected all three preferred times. Remove one first to choose another.');
                return;
            }
            requestPreferredTimes.push({ day: day, slot: slot });
        }
        updateRequestTimes();
    }

    if (requestClearTimesButton) {
        requestClearTimesButton.addEventListener('click', () => {
            requestPreferredTimes = [];
            updateRequestTimes();
        });
    }

    function updateRequestTimesVisibility() {
        if (!requestTypeSelect || !requestTimesSection) return;

        const showTimes = requestTypeSelect.value === 'Preferred time change';
        requestTimesSection.style.display = showTimes ? 'block' : 'none';

        if (!showTimes) {
            requestPreferredTimes = [];
            updateRequestTimes();
        }
    }

    if (requestTypeSelect) {
        requestTypeSelect.addEventListener('change', updateRequestTimesVisibility);
    }

    if (requestChangeForm) {
        requestChangeForm.addEventListener('submit', event => {
            if (
                requestTypeSelect &&
                requestTypeSelect.value === 'Preferred time change' &&
                requestPreferredTimes.length !== 3
            ) {
                event.preventDefault();
                alert('Please select exactly three new preferred teaching times.');
            }
        });
    }

    updateRequestTimes();
    updateRequestTimesVisibility();

    <?php if (!$alreadySubmitted): ?>

    /* Preferred teaching times: colour-coded priority grid */
    const mainTimeGrid = document.getElementById('mainTimeGrid');
    const mainTimeStatus = document.getElementById('mainTimeStatus');
    const hiddenTimes = document.getElementById('preferred_times');
    const mainTimeDays = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
    const mainTimeSlots = [
        { value: 'morning', label: '08:00–12:00' },
        { value: 'afternoon', label: '12:00–16:00' }
    ];

    let preferredTimes = [];
    try {
        const initiallySavedTimes = JSON.parse(hiddenTimes.value || '[]');
        if (Array.isArray(initiallySavedTimes)) {
            preferredTimes = initiallySavedTimes.filter(time =>
                time && mainTimeDays.includes(time.day) &&
                mainTimeSlots.some(slot => slot.value === time.slot)
            ).slice(0, 3);
        }
    } catch (error) {
        preferredTimes = [];
    }

    function updateMainPreferredTimes() {
        mainTimeGrid.innerHTML = '';

        mainTimeDays.forEach(day => {
            const dayCard = document.createElement('div');
            dayCard.className = 'main-time-day';

            const heading = document.createElement('h3');
            heading.textContent = day;
            dayCard.appendChild(heading);

            mainTimeSlots.forEach(slot => {
                const index = preferredTimes.findIndex(time =>
                    time.day === day && time.slot === slot.value
                );

                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'main-time-slot' +
                    (index >= 0 ? ' priority-' + (index + 1) : '');
                button.setAttribute('aria-pressed', index >= 0 ? 'true' : 'false');
                button.innerHTML = slot.label + (index >= 0
                    ? '<small>' + ['1st', '2nd', '3rd'][index] + ' Priority</small>'
                    : '');
                button.addEventListener('click', () => toggleMainPreferredTime(day, slot.value));
                dayCard.appendChild(button);
            });

            mainTimeGrid.appendChild(dayCard);
        });

        hiddenTimes.value = JSON.stringify(preferredTimes);

        if (preferredTimes.length === 0) {
            mainTimeStatus.textContent = '0 of 3 preferred times selected';
        } else {
            mainTimeStatus.innerHTML = '<b>' + preferredTimes.length +
                ' of 3 preferred times selected</b><br>' +
                preferredTimes.map((time, index) => {
                    const slot = mainTimeSlots.find(item => item.value === time.slot);
                    return ['1st', '2nd', '3rd'][index] + ' priority: ' +
                        time.day + ' · ' + slot.label;
                }).join('<br>');
        }
    }

    function toggleMainPreferredTime(day, slot) {
        const index = preferredTimes.findIndex(time =>
            time.day === day && time.slot === slot
        );

        if (index >= 0) {
            preferredTimes.splice(index, 1);
        } else {
            if (preferredTimes.length >= 3) {
                alert('You have selected all three preferred times. Remove one first to choose another.');
                return;
            }
            preferredTimes.push({ day: day, slot: slot });
        }

        updateMainPreferredTimes();
    }

    updateMainPreferredTimes();

    /* Equipment quantity fields */
    const quantityContainer =
        document.getElementById('equipmentQuantities');

    function updateEquipmentQuantities() {

        quantityContainer.innerHTML = '';

        const countable = <?= json_encode($countableEquipment) ?>;
        document.querySelectorAll(
            'input[name="equipment[]"]:checked'
        ).forEach(input => {
            if (!countable.includes(input.value)) return;

            const row = document.createElement('div');
            row.className = 'quantity-row';

            const label = document.createElement('label');
            label.textContent = input.value + ' quantity';

            const quantity = document.createElement('input');
            quantity.type = 'number';
            quantity.min = '1';
            quantity.max = '100';
            quantity.name =
                'equipment_quantities[' + input.value + ']';
            quantity.value = '1';

            row.appendChild(label);
            row.appendChild(quantity);
            quantityContainer.appendChild(row);
        });
    }

    document.querySelectorAll(
        'input[name="equipment[]"]'
    ).forEach(input => {
        input.addEventListener('change', updateEquipmentQuantities);
    });

    updateEquipmentQuantities();

    <?php endif; ?>
</script>

</body>
</html>