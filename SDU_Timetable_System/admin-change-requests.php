<?php
session_name("SDU_ADMIN_SESSION");
session_start();
require_once "db.php";
require_once "building-areas.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
if (($_SESSION['role'] ?? '') !== 'Admin') {
    header("Location: login.php");
    exit;
}

$adminName = $_SESSION['full_name'] ?? 'Administrator';
if (empty($_SESSION['csrf_change_requests'])) {
    $_SESSION['csrf_change_requests'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_change_requests'];

function h($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
function jsonArray($value): array {
    if (is_array($value)) return $value;
    if (!is_string($value) || trim($value) === '') return [];
    $decoded = json_decode($value, true);
    return is_array($decoded) ? $decoded : [];
}
function validRequestedTimes($value): array {
    $days = ['Monday','Tuesday','Wednesday','Thursday','Friday'];
    $slots = ['morning','afternoon'];
    $result = [];
    foreach (jsonArray($value) as $time) {
        if (!is_array($time)) continue;
        $day = $time['day'] ?? '';
        $slot = strtolower((string)($time['slot'] ?? ''));
        if (in_array($day, $days, true) && in_array($slot, $slots, true)) {
            $key = $day . '|' . $slot;
            $result[$key] = ['day'=>$day, 'slot'=>$slot];
        }
    }
    return array_values($result);
}
function slotText($slot): string {
    return $slot === 'morning' ? 'Morning (08:00–12:00)' : 'Afternoon (12:00–16:00)';
}
function norm($value): string {
    return strtolower(str_replace([' ','-','_'], '', trim((string)$value)));
}
function roomAssessment(array $room, array $req): array {
    $criteria = [];
    $needed = max((int)($req['minimum_capacity'] ?? 0), (int)($req['student_capacity'] ?? 0));
    if ($needed > 0) {
        $criteria[] = ['label'=>'Capacity at least '.$needed, 'ok'=>(int)($room['capacity'] ?? 0) >= $needed];
    }

    $equipment = [];
    foreach (jsonArray($req['required_equipment'] ?? null) as $item) {
        if (is_string($item)) $equipment[] = $item;
        elseif (is_array($item)) {
            $name = $item['name'] ?? $item['equipment'] ?? $item['type'] ?? '';
            if ($name !== '') $equipment[] = $name;
        }
    }
    foreach (jsonArray($req['equipment_quantities'] ?? null) as $key=>$value) {
        if (is_string($key)) $equipment[] = $key;
        elseif (is_array($value)) {
            $name = $value['name'] ?? $value['equipment'] ?? '';
            if ($name !== '') $equipment[] = $name;
        }
    }

    $features = $req['room_features'] ?? '';
    $featureList = is_array($features) ? $features : jsonArray($features);
    if (!$featureList && is_string($features)) {
        $featureList = preg_split('/[,;]+/', $features, -1, PREG_SPLIT_NO_EMPTY);
    }
    $required = array_values(array_unique(array_filter(array_map('norm', array_merge($equipment, $featureList)))));
    $roomHas = [
        'projector'=>(int)($room['projector_count'] ?? 0) > 0,
        'whiteboard'=>!empty($room['has_whiteboard']),
        'smartboard'=>!empty($room['has_smartboard']),
        'blackboard'=>!empty($room['has_blackboard']),
        'videoconferencing'=>!empty($room['video_conferencing']),
        'videoconference'=>!empty($room['video_conferencing']),
        'microphone'=>!empty($room['has_microphone']),
        'documentcamera'=>!empty($room['has_document_camera']),
        'lecturerecording'=>!empty($room['has_lecture_recording']),
        'windows(daylight)'=>!empty($room['has_windows']),
        'wheelchairaccess'=>!empty($room['is_wheelchair_accessible'])
    ];
    // Readable names for the requirement checklist.
    $labels = ['videoconferencing'=>'Video conferencing', 'documentcamera'=>'Document camera', 'lecturerecording'=>'Lecture recording',
               'windows(daylight)'=>'Windows (daylight)', 'wheelchairaccess'=>'Wheelchair access'];
    foreach ($required as $name) {
        if ($name === 'nopreference' || $name === '') continue;
        $criteria[] = ['label'=>$labels[$name] ?? ucfirst($name), 'ok'=>($roomHas[$name] ?? false)];
    }

    // Capacity and equipment decide whether a room may be allocated (at least 50%).
    $requiredTotal = count($criteria);
    $requiredMatched = count(array_filter($criteria, fn($c) => $c['ok']));
    $eligiblePercent = $requiredTotal ? (int)round(($requiredMatched / $requiredTotal) * 100) : 100;

    // The building / area preference only ranks rooms (and is needed for a 100% match);
    // it never stops the planner from allocating a room in another building.
    $building = (string)($req['preferred_building'] ?? '');
    if (hasBuildingPreference($building)) {
        $criteria[] = ['label'=>'Preferred building / area: '.trim($building), 'ok'=>roomInBuildingArea($room['building_name'] ?? '', $building)];
    }

    $total = count($criteria);
    $matched = count(array_filter($criteria, fn($criterion) => $criterion['ok']));
    $percent = $total ? (int)round(($matched / $total) * 100) : 100;
    return [
        'percent'=>$percent,
        'eligible_percent'=>$eligiblePercent,
        'met'=>array_values(array_map(fn($c)=>$c['label'],array_filter($criteria,fn($c)=>$c['ok']))),
        'missed'=>array_values(array_map(fn($c)=>$c['label'],array_filter($criteria,fn($c)=>!$c['ok'])))
    ];
}

/* A room/time must be free, excluding the allocation being changed. */
function changeSlotFree(PDO $pdo, int $roomId, int $courseId, string $semester, string $day, string $slot, int $allocationId): bool {
    $q = $pdo->prepare("
        SELECT 1 FROM public.classroom_allocations
        WHERE classroom_id = ? AND LOWER(semester) = LOWER(?)
          AND day = ? AND slot = ? AND allocation_id <> ?
        LIMIT 1
    ");
    $q->execute([$roomId, $semester, $day, $slot, $allocationId]);
    if ($q->fetchColumn()) return false;

    $q = $pdo->prepare("
        SELECT 1 FROM public.classroom_allocations
        WHERE course_id = ? AND LOWER(semester) = LOWER(?)
          AND day = ? AND slot = ? AND allocation_id <> ?
        LIMIT 1
    ");
    $q->execute([$courseId, $semester, $day, $slot, $allocationId]);
    if ($q->fetchColumn()) return false;

    // Mandatory courses in the same department and exact term cannot overlap.
    $q = $pdo->prepare("
        SELECT 1
        FROM public.courses target_course
        JOIN public.courses other_course
          ON LOWER(COALESCE(other_course.department,'')) = LOWER(COALESCE(target_course.department,''))
         AND other_course.term_number = target_course.term_number
         AND LOWER(other_course.course_type) = 'mandatory'
        JOIN public.classroom_allocations ca ON ca.course_id = other_course.course_id
        WHERE target_course.course_id = ?
          AND LOWER(target_course.course_type) = 'mandatory'
          AND target_course.term_number IS NOT NULL
          AND LOWER(COALESCE(target_course.department,'')) <> ''
          AND other_course.course_id <> target_course.course_id
          AND LOWER(ca.semester) = LOWER(?) AND ca.day = ? AND ca.slot = ?
        LIMIT 1
    ");
    $q->execute([$courseId, $semester, $day, $slot]);
    return !$q->fetchColumn();
}

$message = '';
$messageType = 'success';
$postStatus = '';

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!hash_equals($csrfToken, (string)($_POST['csrf_token'] ?? ''))) {
            throw new RuntimeException('Security check failed. Refresh the page and try again.');
        }

        $requestId = filter_input(INPUT_POST, 'request_id', FILTER_VALIDATE_INT);
        $action = (string)($_POST['action'] ?? '');
        $adminResponse = trim((string)($_POST['admin_response'] ?? ''));
        if (!$requestId) throw new RuntimeException('Invalid change request.');

        if ($action === 'reject_change') {
            $q = $pdo->prepare("
                UPDATE public.requirement_change_requests
                SET status='Rejected', admin_response=?, reviewed_at=CURRENT_TIMESTAMP
                WHERE request_id=? AND status='Pending'
            ");
            $q->execute([$adminResponse !== '' ? $adminResponse : null, $requestId]);
            if (!$q->rowCount()) throw new RuntimeException('This request is no longer pending.');
            $message = 'Change request rejected.';
            $postStatus = 'Rejected';
        } elseif ($action === 'approve_classroom_change' || $action === 'approve_time_change') {
            $roomId = filter_input(INPUT_POST, 'classroom_id', FILTER_VALIDATE_INT);
            $timeIndex = filter_input(INPUT_POST, 'time_index', FILTER_VALIDATE_INT);
            if (!$roomId) throw new RuntimeException('Please select a classroom.');
            if ($timeIndex === false || $timeIndex === null) throw new RuntimeException('Please select a preferred time.');

            $pdo->beginTransaction();

            $q = $pdo->prepare("
                SELECT r.*, req.requirement_id, req.classroom_type, req.minimum_capacity,
                       req.required_equipment, req.equipment_quantities, req.room_features,
                       req.preferred_building, req.seat_columns, req.special_requirements,
                       COALESCE(co.student_capacity,0) AS student_capacity
                FROM public.requirement_change_requests r
                LEFT JOIN public.course_requirements req
                  ON req.user_id=r.user_id AND req.course_id=r.course_id AND req.semester=r.semester
                LEFT JOIN public.course_offerings co
                  ON co.course_id=r.course_id AND LOWER(co.semester)=LOWER(r.semester)
                WHERE r.request_id=? AND r.status='Pending'
                FOR UPDATE OF r
            ");
            $q->execute([$requestId]);
            $request = $q->fetch(PDO::FETCH_ASSOC);
            if (!$request) throw new RuntimeException('This request is no longer pending.');

            $requestType = (string)$request['request_type'];
            $isClassroomChange = $requestType === 'Classroom change';
            $isTimeChange = $requestType === 'Preferred time change';
            if (($action === 'approve_classroom_change' && !$isClassroomChange) ||
                ($action === 'approve_time_change' && !$isTimeChange)) {
                throw new RuntimeException('The selected action does not match this request type.');
            }

            $q = $pdo->prepare("
                SELECT ca.allocation_id, ca.classroom_id, ca.day, ca.slot, ca.semester,
                       ca.course_id, cl.room_number, cl.building_name
                FROM public.classroom_allocations ca
                LEFT JOIN public.classrooms cl ON cl.classroom_id=ca.classroom_id
                WHERE ca.course_id=? AND LOWER(ca.semester)=LOWER(?)
                ORDER BY ca.allocated_at DESC, ca.allocation_id DESC
                LIMIT 1 FOR UPDATE OF ca
            ");
            $q->execute([(int)$request['course_id'], (string)$request['semester']]);
            $currentAllocation = $q->fetch(PDO::FETCH_ASSOC);
            if (!$currentAllocation) {
                throw new RuntimeException('This course has no classroom allocation yet. Allocate a classroom through Classroom Requests first.');
            }
            $allocationId = (int)$currentAllocation['allocation_id'];

            if ($isClassroomChange) {
                $chosenDay = (string)$currentAllocation['day'];
                $chosenSlot = (string)$currentAllocation['slot'];
            } else {
                $requestedTimes = validRequestedTimes($request['requested_times'] ?? null);
                if (!isset($requestedTimes[$timeIndex])) {
                    throw new RuntimeException('Choose one of the lecturer’s submitted preferred times.');
                }
                $chosenDay = $requestedTimes[$timeIndex]['day'];
                $chosenSlot = $requestedTimes[$timeIndex]['slot'];
            }

            $q = $pdo->prepare("SELECT * FROM public.classrooms WHERE classroom_id=? AND is_active=TRUE");
            $q->execute([$roomId]);
            $room = $q->fetch(PDO::FETCH_ASSOC);
            if (!$room) throw new RuntimeException('The selected classroom is inactive or does not exist.');

            $assessment = roomAssessment($room, $request);
            if ($assessment['eligible_percent'] < 50) {
                throw new RuntimeException('The selected classroom matches less than 50% of the recorded capacity and equipment requirements. Choose a better match or update the requirements first.');
            }
            if (!$isClassroomChange && !changeSlotFree($pdo, $roomId, (int)$request['course_id'], (string)$request['semester'], $chosenDay, $chosenSlot, $allocationId)) {
                throw new RuntimeException('That room/time is no longer available or conflicts with another course. Select another preferred time or classroom.');
            }
            if ($isClassroomChange && !changeSlotFree($pdo, $roomId, (int)$request['course_id'], (string)$request['semester'], $chosenDay, $chosenSlot, $allocationId)) {
                throw new RuntimeException('The selected classroom is occupied at the course’s current day and time. Choose another classroom.');
            }

            $q = $pdo->prepare("
                UPDATE public.classroom_allocations
                SET classroom_id=?, day=?, slot=?
                WHERE allocation_id=?
            ");
            $q->execute([$roomId, $chosenDay, $chosenSlot, $allocationId]);

            $q = $pdo->prepare("
                UPDATE public.requirement_change_requests
                SET status='Approved', admin_response=?, reviewed_at=CURRENT_TIMESTAMP
                WHERE request_id=? AND status='Pending'
            ");
            $q->execute([$adminResponse !== '' ? $adminResponse : null, $requestId]);
            if (!$q->rowCount()) throw new RuntimeException('The request status changed before approval completed.');

            $pdo->commit();
            $message = $isClassroomChange
                ? 'Classroom change approved. The classroom allocation has been updated.'
                : 'Preferred time change approved. The course timetable allocation has been updated.';
            $postStatus = 'Approved';
        } else {
            throw new RuntimeException('Unknown change request action.');
        }
    }
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    $message = $e->getMessage();
    $messageType = 'error';
}

/* Load pending and reviewed requests, including submitted time choices and current allocation. */
$q = $pdo->query("
    SELECT r.request_id, r.user_id, r.course_id, r.semester, r.request_type,
           r.reason, r.requested_times, r.status, r.admin_response,
           r.submitted_at, r.reviewed_at,
           u.full_name, u.username, c.course_code, c.course_name,
           req.classroom_type, req.minimum_capacity, req.required_equipment,
           req.equipment_quantities, req.room_features, req.preferred_building,
           req.seat_columns, req.special_requirements,
           COALESCE(co.student_capacity,0) AS student_capacity,
           ca.allocation_id, ca.classroom_id AS current_classroom_id,
           ca.day AS current_day, ca.slot AS current_slot,
           cl.room_number AS current_room_number, cl.building_name AS current_building
    FROM public.requirement_change_requests r
    JOIN public.users u ON u.user_id=r.user_id
    JOIN public.courses c ON c.course_id=r.course_id
    LEFT JOIN public.course_requirements req
      ON req.user_id=r.user_id AND req.course_id=r.course_id AND req.semester=r.semester
    LEFT JOIN public.course_offerings co
      ON co.course_id=r.course_id AND LOWER(co.semester)=LOWER(r.semester)
    LEFT JOIN LATERAL (
        SELECT allocation_id, classroom_id, day, slot
        FROM public.classroom_allocations
        WHERE course_id=r.course_id AND LOWER(semester)=LOWER(r.semester)
        ORDER BY allocated_at DESC, allocation_id DESC
        LIMIT 1
    ) ca ON TRUE
    LEFT JOIN public.classrooms cl ON cl.classroom_id=ca.classroom_id
    ORDER BY CASE WHEN r.status='Pending' THEN 0 ELSE 1 END, r.submitted_at DESC
");
$requests = $q->fetchAll(PDO::FETCH_ASSOC);

$activeRooms = $pdo->query("SELECT * FROM public.classrooms WHERE is_active=TRUE ORDER BY building_name,room_number")->fetchAll(PDO::FETCH_ASSOC);
$roomOptions = [];
foreach ($requests as $request) {
    $id = (int)$request['request_id'];
    $roomOptions[$id] = [];
    if ($request['status'] !== 'Pending' || empty($request['allocation_id'])) continue;

    $isClassroomChange = $request['request_type'] === 'Classroom change';
    $times = $isClassroomChange
        ? [['day'=>$request['current_day'], 'slot'=>$request['current_slot']]]
        : validRequestedTimes($request['requested_times'] ?? null);

    foreach ($activeRooms as $room) {
        if ($isClassroomChange && (int)$room['classroom_id'] === (int)$request['current_classroom_id']) {
            continue;
        }
        $assessment = roomAssessment($room, $request);
        if ($assessment['eligible_percent'] < 50) continue;
        $freeIndexes = [];
        foreach ($times as $index=>$time) {
            if (changeSlotFree($pdo, (int)$room['classroom_id'], (int)$request['course_id'], (string)$request['semester'], (string)$time['day'], (string)$time['slot'], (int)$request['allocation_id'])) {
                $freeIndexes[] = $index;
            }
        }
        if (!$freeIndexes) continue;
        $room['_match_percent'] = $assessment['percent'];
        $room['_missed'] = $assessment['missed'];
        $room['_free_indexes'] = $freeIndexes;
        $roomOptions[$id][] = $room;
    }
    usort($roomOptions[$id], fn($a,$b) => $b['_match_percent'] <=> $a['_match_percent']);
}
$pendingCount = count(array_filter($requests, fn($r)=>$r['status']==='Pending'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Change Requests - SDU Timetable System</title>
<style>
*{box-sizing:border-box}body{margin:0;font-family:Arial,sans-serif;background:#f4f6f9;color:#333}
.sidebar{width:240px;height:100vh;position:fixed;top:0;left:0;background:#183153;color:white;padding:25px 15px;overflow-y:auto}
.sidebar h2{font-size:20px;margin:0 0 30px;text-align:center}.nav{display:block;padding:13px 15px;margin-bottom:8px;color:white;text-decoration:none;border-radius:6px}
.nav:hover,.nav.active{background:#294b75}.main{margin-left:240px;padding:30px}.topbar,.summary,.request-card{background:white;padding:22px 25px;border-radius:8px;margin-bottom:22px;box-shadow:0 2px 6px rgba(0,0,0,.05)}
.topbar h1{margin:0 0 8px;font-size:26px}.topbar p{margin:0;color:#666}
.summary strong{font-size:24px;color:#183153}.message{padding:14px 18px;border-radius:6px;margin-bottom:20px}.success{background:#e7f6ec;color:#216e39}.error{background:#fdeaea;color:#a12626}
.request-header{display:flex;justify-content:space-between;align-items:flex-start;gap:15px;margin-bottom:20px}.request-header h3{margin:0 0 8px;color:#183153}
.status{display:inline-block;padding:7px 12px;border-radius:5px;font-size:13px;font-weight:bold;background:#e8eef5;color:#183153}
.status.pending{background:#fff2d6;color:#8a5a00}.status.approved{background:#e7f6ec;color:#216e39}.status.rejected{background:#fdeaea;color:#a12626}
.details{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:12px;margin-bottom:18px}.detail{background:#f8f9fb;padding:14px;border-radius:6px;font-size:14px;line-height:1.5}.detail strong{display:block;font-size:13px;color:#183153;margin-bottom:6px}
.reason{margin:16px 0 20px;line-height:1.6;white-space:pre-wrap}.current-allocation{padding:13px 15px;background:#fff8e6;border:1px solid #f1dfb2;border-radius:7px;margin:12px 0 18px;line-height:1.5}
.requirement-check{margin:12px 0;padding:13px;background:#f5f8fc;border-radius:7px;font-size:13px;line-height:1.55}.requirement-check strong{color:#183153}
.preferences{display:flex;gap:8px;flex-wrap:wrap;margin:10px 0 18px}.preference{padding:8px 10px;background:#eef3f8;border-radius:5px;font-size:13px}
form.approval{border-top:1px solid #e5e9ef;padding-top:18px;margin-top:15px}.form-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:12px;align-items:end}
label{display:block;font-size:13px;font-weight:bold;margin-bottom:6px}select,textarea{width:100%;font:inherit;padding:10px;border:1px solid #ccd3dc;border-radius:5px;background:white}
textarea{min-height:70px;resize:vertical}.actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:12px}
button{padding:11px 20px;border:0;border-radius:6px;color:white;font-size:14px;cursor:pointer;background:#247a45}button.reject{background:#b83232}button:hover{opacity:.92}
.small{font-size:13px;color:#667085;line-height:1.55}.empty{background:white;padding:30px;border-radius:8px;text-align:center;color:#666}
@media(max-width:700px){.sidebar{width:100%;height:auto;position:relative}.main{margin-left:0;padding:15px}.request-header{flex-direction:column}}
</style>
</head>
<body>
<?php include __DIR__ . '/admin-sidebar.php'; ?>
<main class="main">
<div class="topbar"><h1>Lecturer Change Requests</h1><p>Welcome, <?=h($adminName)?>. Review requests and apply approved classroom or timetable changes.</p></div>
<?php if($message!==''): ?><div class="message <?=h($messageType)?>"><?=h($message)?></div><?php endif; ?>
<div class="summary">Pending requests: <strong><?=$pendingCount?></strong></div>
<?php if(!$requests): ?><div class="empty"><h3>No change requests found</h3><p>Lecturers' submitted requests will appear here.</p></div><?php endif; ?>

<?php foreach($requests as $request): ?>
<section class="request-card">
<div class="request-header"><div>
<h3><?=h($request['course_code'])?> — <?=h($request['course_name'])?></h3>
<div>Lecturer: <?=h($request['full_name'])?> (<?=h($request['username'])?>)</div>
</div><span class="status <?=strtolower(h($request['status']))?>"><?=h($request['status'])?></span></div>

<div class="details">
<div class="detail"><strong>Semester</strong><?=h($request['semester'])?></div>
<div class="detail"><strong>Request type</strong><?=h($request['request_type'])?></div>
<div class="detail"><strong>Submitted</strong><?=h($request['submitted_at'])?></div>
</div>
<div class="reason"><strong>Lecturer's reason:</strong><br><?=nl2br(h($request['reason']))?></div>

<?php if(!empty($request['allocation_id'])): ?>
<div class="current-allocation"><strong>Current allocation:</strong>
<?=h($request['current_building']?:'Building not set')?> · Room <?=h($request['current_room_number']?:'Unknown')?> —
<?=h($request['current_day'])?> · <?=h(slotText($request['current_slot']))?>
</div>
<?php else: ?>
<div class="message error">This course does not currently have a classroom allocation. Use Classroom Requests to allocate it first.</div>
<?php endif; ?>

<div class="requirement-check">
<strong>Requirements to re-check:</strong><br>
Course capacity: <?= (int)$request['student_capacity']>0 ? (int)$request['student_capacity'].' students' : 'Not set' ?><?php if((int)($request['minimum_capacity']??0)>(int)$request['student_capacity']): ?> · Earlier lecturer minimum: <?= (int)$request['minimum_capacity'] ?> seats<?php endif; ?><br>
Classroom type: <?=h($request['classroom_type']?:'Not specified (not stored in room inventory)')?><br>
Preferred building / area: <?=h(buildingPreferenceText($request['preferred_building']))?><?php if (hasBuildingPreference($request['preferred_building']) && !activeRoomsInBuildingArea($activeRooms, $request['preferred_building'])): ?> <span class="small">(no classroom registered there yet)</span><?php endif; ?><br>
Required equipment: <?=h(implode(', ',array_map(function($x){return is_string($x)?$x:(is_array($x)?($x['name']??$x['equipment']??''):'');},jsonArray($request['required_equipment'])))?:'None specified')?><br>
Room features: <?=h(is_array($request['room_features'])?implode(', ',$request['room_features']):($request['room_features']?:'None specified'))?><br>
Seat columns: <?= (int)($request['seat_columns']??0) ?: 'Not specified' ?><br>
Special requirements: <?=h($request['special_requirements']?:'None specified')?>
</div>

<?php if($request['request_type']==='Preferred time change'): ?>
<strong>Lecturer's new preferred schedule</strong>
<div class="preferences">
<?php $requestedTimes=validRequestedTimes($request['requested_times']??null); foreach($requestedTimes as $index=>$time): ?>
<span class="preference"><?=($index+1)?>. <?=h($time['day'])?> · <?=h(slotText($time['slot']))?></span>
<?php endforeach; ?>
<?php if(!$requestedTimes): ?><span class="small">No valid preferred times were submitted.</span><?php endif; ?>
</div>
<?php endif; ?>

<?php if($request['status']==='Pending'): ?>
<?php if(!empty($request['allocation_id']) && in_array($request['request_type'],['Classroom change','Preferred time change'],true)): ?>
<?php $options=$roomOptions[(int)$request['request_id']]??[]; ?>
<?php if(!$options): ?>
<div class="message error">No active classroom with at least a 50% match is available for the required time(s). Please review the requirements and current room availability.</div>
<?php else: ?>
<form class="approval" method="post">
<input type="hidden" name="csrf_token" value="<?=h($csrfToken)?>">
<input type="hidden" name="request_id" value="<?=(int)$request['request_id']?>">
<input type="hidden" name="action" value="<?=$request['request_type']==='Classroom change'?'approve_classroom_change':'approve_time_change'?>">
<?php if($request['request_type']==='Classroom change'): ?>
<input type="hidden" name="time_index" value="-1">
<div class="form-grid">
<div><label>New classroom (same allocated day/time)</label>
<select required name="classroom_id">
<?php foreach($options as $room): ?>
<option value="<?=(int)$room['classroom_id']?>"><?=h($room['building_name'])?> — Room <?=h($room['room_number'])?> · <?=$room['_match_percent']?>% match · capacity <?=(int)$room['capacity']?><?php if($room['_missed']): ?> · misses <?=h(implode(', ',$room['_missed']))?><?php endif; ?></option>
<?php endforeach; ?>
</select></div>
</div>
<p class="small">The course day and time will stay unchanged. Only the classroom will be replaced.</p>
<?php else: ?>
<div class="form-grid">
<div><label for="time-<?=$request['request_id']?>">Choose lecturer's preferred time</label>
<select required name="time_index" id="time-<?=$request['request_id']?>">
<?php foreach($requestedTimes as $index=>$time): ?><option value="<?=$index?>"><?=h($time['day'])?> · <?=h(slotText($time['slot']))?></option><?php endforeach; ?>
</select></div>
<div><label for="room-<?=$request['request_id']?>">Choose classroom</label>
<select required name="classroom_id" id="room-<?=$request['request_id']?>" onchange="filterChangeTimes(<?=$request['request_id']?>)">
<?php foreach($options as $room): ?><option value="<?=(int)$room['classroom_id']?>" data-free-times="<?=h(implode(',',$room['_free_indexes']))?>"><?=h($room['building_name'])?> — Room <?=h($room['room_number'])?> · <?=$room['_match_percent']?>% match<?php if($room['_missed']): ?> · misses <?=h(implode(', ',$room['_missed']))?><?php endif; ?></option><?php endforeach; ?>
</select></div>
</div>
<p class="small">Select one of the lecturer's submitted preferred times and an available classroom. The room can stay the same if it is available at the selected time.</p>
<?php endif; ?>
<div style="margin-top:14px"><label for="response-<?=$request['request_id']?>">Admin response / note to lecturer (optional)</label>
<textarea name="admin_response" id="response-<?=$request['request_id']?>" placeholder="Explain the approved classroom or time change..."></textarea></div>
<div class="actions"><button type="submit" onclick="return confirm('Approve and apply this change to the timetable?')">Approve &amp; Apply Change</button></div>
<p class="small">The server checks the current request, room availability, course time conflicts, and mandatory-course conflicts again before saving.</p>
</form>
<?php endif; ?>
<?php endif; ?>
<?php endif; ?>

<?php if($request['status']==='Pending'): ?>
<form method="post" class="approval">
<input type="hidden" name="csrf_token" value="<?=h($csrfToken)?>">
<input type="hidden" name="request_id" value="<?=(int)$request['request_id']?>">
<input type="hidden" name="action" value="reject_change">
<label for="reject-response-<?=$request['request_id']?>">Admin response (optional)</label>
<textarea name="admin_response" id="reject-response-<?=$request['request_id']?>" placeholder="Explain why the request is rejected..."></textarea>
<div class="actions"><button class="reject" type="submit" onclick="return confirm('Reject this change request?')">Reject Request</button></div>
</form>
<?php else: ?>
<div class="message <?=strtolower(h($request['status']))==='approved'?'success':'error'?>">
<strong>Admin response:</strong><br><?=h($request['admin_response']?:'No response provided.')?>
<?php if($request['reviewed_at']): ?><br><span class="small">Reviewed: <?=h($request['reviewed_at'])?></span><?php endif; ?>
</div>
<?php endif; ?>
</section>
<?php endforeach; ?>
</main>
<script>
function filterChangeTimes(requestId) {
    const roomSelect = document.getElementById('room-' + requestId);
    const timeSelect = document.getElementById('time-' + requestId);
    if (!roomSelect || !timeSelect || !roomSelect.selectedOptions.length) return;
    const free = roomSelect.selectedOptions[0].dataset.freeTimes.split(',').filter(v => v !== '');
    Array.from(timeSelect.options).forEach(option => {
        const allowed = free.includes(option.value);
        option.disabled = !allowed;
        option.hidden = !allowed;
    });
    const selected = timeSelect.selectedOptions[0];
    if (selected && selected.disabled) {
        const firstAvailable = Array.from(timeSelect.options).find(option => !option.disabled);
        if (firstAvailable) timeSelect.value = firstAvailable.value;
    }
}
document.querySelectorAll('select[id^="room-"]').forEach(select => {
    filterChangeTimes(select.id.replace('room-', ''));
});
</script>
</body>
</html>
