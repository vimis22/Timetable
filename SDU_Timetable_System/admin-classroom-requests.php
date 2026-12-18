<?php
session_name("SDU_ADMIN_SESSION");
session_start();
require_once "db.php";
require_once "building-areas.php";

if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }
if (($_SESSION['role'] ?? '') !== 'Admin') { header("Location: login.php"); exit; }

$adminName = $_SESSION['full_name'] ?? 'Administrator';
if (empty($_SESSION['csrf_classroom_requests'])) {
    $_SESSION['csrf_classroom_requests'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_classroom_requests'];

function h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function jsonArray($v): array {
    if (is_array($v)) return $v;
    if (!is_string($v) || trim($v) === '') return [];
    $a = json_decode($v, true);
    return is_array($a) ? $a : [];
}
function getPreferredTimes($v): array {
    $days = ['Monday','Tuesday','Wednesday','Thursday','Friday'];
    $slots = ['morning','afternoon'];
    $out = [];
    foreach (jsonArray($v) as $x) {
        if (!is_array($x)) continue;
        $day = $x['day'] ?? '';
        $slot = strtolower((string)($x['slot'] ?? ''));
        if (in_array($day, $days, true) && in_array($slot, $slots, true)) $out[] = ['day'=>$day,'slot'=>$slot];
    }
    return $out;
}
function slotText($slot): string {
    return $slot === 'morning' ? 'Morning (08:00–12:00)' : 'Afternoon (12:00–16:00)';
}
function norm($s): string { return strtolower(str_replace([' ','-','_'], '', trim((string)$s))); }
function roomAssessment(array $room, array $req): array {
    $criteria = [];
    $needed = max((int)($req['minimum_capacity'] ?? 0), (int)($req['student_capacity'] ?? 0));
    if ($needed > 0) {
        $capacity = (int)($room['capacity'] ?? 0);
        $criteria[] = ['label'=>'Capacity at least '.$needed, 'ok'=>$capacity >= $needed];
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
    if (!$featureList && is_string($features)) $featureList = preg_split('/[,;]+/', $features, -1, PREG_SPLIT_NO_EMPTY);
    $all = array_values(array_unique(array_filter(array_map('norm', array_merge($equipment, $featureList)))));
    $roomHas = [
        'projector' => (int)($room['projector_count'] ?? 0) > 0,
        'whiteboard' => !empty($room['has_whiteboard']),
        'smartboard' => !empty($room['has_smartboard']),
        'blackboard' => !empty($room['has_blackboard']),
        'videoconferencing' => !empty($room['video_conferencing']),
        'videoconference' => !empty($room['video_conferencing']),
        'microphone' => !empty($room['has_microphone']),
        'documentcamera' => !empty($room['has_document_camera']),
        'lecturerecording' => !empty($room['has_lecture_recording']),
        'windows(daylight)' => !empty($room['has_windows']),
        'wheelchairaccess' => !empty($room['is_wheelchair_accessible'])
    ];
    // Readable names for the requirement checklist.
    $labels = ['videoconferencing' => 'Video conferencing', 'documentcamera' => 'Document camera', 'lecturerecording' => 'Lecture recording',
               'windows(daylight)' => 'Windows (daylight)', 'wheelchairaccess' => 'Wheelchair access'];
    foreach ($all as $name) {
        if (array_key_exists($name, $roomHas)) {
            $criteria[] = ['label'=>$labels[$name] ?? ucfirst($name), 'ok'=>$roomHas[$name]];
        } else {
            // Unknown free-text feature cannot be verified from the current room inventory schema.
            $criteria[] = ['label'=>ucfirst($name), 'ok'=>false];
        }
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
    $matched = count(array_filter($criteria, fn($c)=>$c['ok']));
    $percent = $total ? (int)round(($matched / $total) * 100) : 100;
    return ['percent'=>$percent,'eligible_percent'=>$eligiblePercent,'matched'=>$matched,'total'=>$total,'criteria'=>$criteria,
        'met'=>array_values(array_map(fn($c)=>$c['label'],array_filter($criteria,fn($c)=>$c['ok']))),
        'missed'=>array_values(array_map(fn($c)=>$c['label'],array_filter($criteria,fn($c)=>!$c['ok'])))];
}
function roomMatches(array $room, array $req): bool {
    return roomAssessment($room,$req)['percent'] === 100;
}
function roomFree(PDO $pdo, int $roomId, int $courseId, string $semester, array $time): bool {
    $q = $pdo->prepare("SELECT 1 FROM public.classroom_allocations
        WHERE classroom_id = ? AND LOWER(semester) = LOWER(?) AND day = ? AND slot = ? LIMIT 1");
    $q->execute([$roomId,$semester,$time['day'],$time['slot']]);
    if ($q->fetchColumn()) return false;
    $q = $pdo->prepare("SELECT 1 FROM public.classroom_allocations
        WHERE course_id = ? AND LOWER(semester) = LOWER(?) AND day = ? AND slot = ? LIMIT 1");
    $q->execute([$courseId,$semester,$time['day'],$time['slot']]);
    if ($q->fetchColumn()) return false;

    // Mandatory courses in the same department and exact student term may not overlap.
    $q = $pdo->prepare("SELECT 1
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
        LIMIT 1");
    $q->execute([$courseId,$semester,$time['day'],$time['slot']]);
    return !$q->fetchColumn();
}

$message = ''; $messageType = 'success'; $postResultStatus = '';
try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!hash_equals($csrfToken, (string)($_POST['csrf_token'] ?? ''))) {
            throw new RuntimeException('Security check failed. Refresh the page and try again.');
        }
        $requestId = filter_input(INPUT_POST, 'request_id', FILTER_VALIDATE_INT);
        if (!$requestId) throw new RuntimeException('Invalid request.');
        $action = $_POST['action'] ?? '';

        if ($action === 'reject_request') {
            $notes = trim((string)($_POST['admin_notes'] ?? ''));
            $q = $pdo->prepare("UPDATE public.classroom_requests
                SET status='Rejected', admin_notes=?, reviewed_at=CURRENT_TIMESTAMP, reviewed_by=?
                WHERE request_id=? AND status='Pending'");
            $q->execute([$notes !== '' ? $notes : null, (int)$_SESSION['user_id'], $requestId]);
            if (!$q->rowCount()) throw new RuntimeException('This request is no longer pending.');
            $message = 'Classroom request rejected. It is now shown under Rejected and All.';
            $postResultStatus = 'Rejected';
        } elseif ($action === 'allocate_request') {
            $roomId = filter_input(INPUT_POST, 'classroom_id', FILTER_VALIDATE_INT);
            $index = filter_input(INPUT_POST, 'preferred_index', FILTER_VALIDATE_INT);
            $adminNote = trim((string)($_POST['admin_notes'] ?? ''));
            if (!$roomId || $index === false || $index === null || $index < 0) throw new RuntimeException('Choose a room and preferred time.');
            if ($adminNote === '') throw new RuntimeException('Please enter an Admin note to send to the lecturer.');

            $pdo->beginTransaction();
            $q = $pdo->prepare("SELECT cr.*, req.classroom_type, req.minimum_capacity,
                    req.required_equipment, req.room_features, req.preferred_building,
                    req.seat_columns, req.equipment_quantities,
                    COALESCE(co.student_capacity,0) AS student_capacity
                FROM public.classroom_requests cr
                JOIN public.course_requirements req ON req.requirement_id=cr.requirement_id
                LEFT JOIN public.course_offerings co ON co.course_id=cr.course_id AND LOWER(co.semester)=LOWER(cr.semester)
                WHERE cr.request_id=? AND cr.status='Pending' FOR UPDATE OF cr");
            $q->execute([$requestId]); $req = $q->fetch(PDO::FETCH_ASSOC);
            if (!$req) throw new RuntimeException('This request is no longer pending.');
            $times = getPreferredTimes($req['preferred_times']);
            if (!isset($times[$index])) throw new RuntimeException('Selected time is not one of the lecturer’s preferences.');

            $q = $pdo->prepare("SELECT * FROM public.classrooms WHERE classroom_id=? AND is_active=TRUE");
            $q->execute([$roomId]); $room = $q->fetch(PDO::FETCH_ASSOC);
            if (!$room) throw new RuntimeException('Selected room is inactive or unavailable.');
            $assessment = roomAssessment($room,$req);
            if ($assessment['eligible_percent'] < 50) throw new RuntimeException('Choose an alternative classroom matching at least 50% of the capacity and equipment requirements.');
            $chosenTime = $times[$index];
            $roomCheck = $pdo->prepare("SELECT 1 FROM public.classroom_allocations
                WHERE classroom_id=? AND LOWER(semester)=LOWER(?) AND day=? AND slot=? LIMIT 1");
            $roomCheck->execute([$roomId,$req['semester'],$chosenTime['day'],$chosenTime['slot']]);
            if ($roomCheck->fetchColumn()) {
                throw new RuntimeException('Classroom conflict: this room is already allocated on '.$chosenTime['day'].' during '.slotText($chosenTime['slot']).'. Choose another room or time.');
            }
            $courseCheck = $pdo->prepare("SELECT 1 FROM public.classroom_allocations
                WHERE course_id=? AND LOWER(semester)=LOWER(?) AND day=? AND slot=? LIMIT 1");
            $courseCheck->execute([$req['course_id'],$req['semester'],$chosenTime['day'],$chosenTime['slot']]);
            if ($courseCheck->fetchColumn()) {
                throw new RuntimeException('This course already has a classroom allocation at that day and time.');
            }
            if (!roomFree($pdo,$roomId,(int)$req['course_id'],(string)$req['semester'],$chosenTime)) {
                throw new RuntimeException('Mandatory-course conflict: another mandatory course in the same department and term is already scheduled on '.$chosenTime['day'].' during '.slotText($chosenTime['slot']).'. Select a different day or time.');
            }

            $q = $pdo->prepare("INSERT INTO public.classroom_allocations
                (request_id,classroom_id,course_id,semester,day,slot,allocated_by)
                VALUES (?,?,?,?,?,?,?)");
            $q->execute([$requestId,$roomId,$req['course_id'],$req['semester'],$times[$index]['day'],$times[$index]['slot'],(int)$_SESSION['user_id']]);
            $q = $pdo->prepare("UPDATE public.classroom_requests
                SET status='Allocated', reviewed_at=CURRENT_TIMESTAMP, reviewed_by=?, admin_notes=?
                WHERE request_id=? AND status='Pending'");
            $q->execute([(int)$_SESSION['user_id'],$adminNote,$requestId]);
            if (!$q->rowCount()) throw new RuntimeException('Request status changed before allocation completed.');
            $pdo->commit();
            $message = 'Classroom allocated successfully. It is now shown under Allocated and All.';
            $postResultStatus = 'Allocated';
        } else {
            throw new RuntimeException('Unknown request action.');
        }
    }
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    $message = $e->getMessage(); $messageType = 'error';
}

$semesterFilter = trim((string)($_GET['semester'] ?? ''));
$statusFilter = $postResultStatus !== '' ? $postResultStatus : (string)($_GET['status'] ?? 'Pending');
$statuses = ['Pending','Allocated','Rejected','All'];
if (!in_array($statusFilter,$statuses,true)) $statusFilter = 'Pending';

$semesters = $pdo->query("SELECT DISTINCT semester FROM public.classroom_requests ORDER BY semester DESC")->fetchAll(PDO::FETCH_COLUMN);
$countSql = "SELECT status, COUNT(*) AS total FROM public.classroom_requests WHERE (? = '' OR semester = ?) GROUP BY status";
$countQuery = $pdo->prepare($countSql);
$countQuery->execute([$semesterFilter, $semesterFilter]);
$statusCounts = ['Pending'=>0, 'Allocated'=>0, 'Rejected'=>0];
foreach ($countQuery->fetchAll(PDO::FETCH_ASSOC) as $countRow) {
    if (isset($statusCounts[$countRow['status']])) $statusCounts[$countRow['status']] = (int)$countRow['total'];
}
$statusCounts['All'] = array_sum($statusCounts);
$sql = "SELECT cr.request_id,cr.requirement_id,cr.user_id,cr.course_id,cr.semester,cr.preferred_times,
        cr.status,cr.admin_notes,cr.submitted_at,u.full_name,c.course_code,c.course_name,
        req.classroom_type,req.minimum_capacity,req.required_equipment,req.room_features,
        req.preferred_building,req.seat_columns,req.equipment_quantities,
        COALESCE(co.student_capacity,0) AS student_capacity,
        ca.day AS allocated_day,ca.slot AS allocated_slot,
        cl.room_number AS allocated_room_number,cl.building_name AS allocated_building
    FROM public.classroom_requests cr
    JOIN public.users u ON u.user_id=cr.user_id
    JOIN public.courses c ON c.course_id=cr.course_id
    JOIN public.course_requirements req ON req.requirement_id=cr.requirement_id
    LEFT JOIN public.course_offerings co ON co.course_id=cr.course_id AND LOWER(co.semester)=LOWER(cr.semester)
    LEFT JOIN public.classroom_allocations ca ON ca.request_id=cr.request_id
    LEFT JOIN public.classrooms cl ON cl.classroom_id=ca.classroom_id
    WHERE (?='' OR cr.semester=?) AND (?='All' OR cr.status=?)
    ORDER BY CASE cr.status WHEN 'Pending' THEN 0 WHEN 'Allocated' THEN 1 ELSE 2 END,cr.submitted_at DESC";
$q = $pdo->prepare($sql); $q->execute([$semesterFilter,$semesterFilter,$statusFilter,$statusFilter]);
$requests = $q->fetchAll(PDO::FETCH_ASSOC);

$activeRooms = $pdo->query("SELECT * FROM public.classrooms WHERE is_active=TRUE ORDER BY building_name,room_number")->fetchAll(PDO::FETCH_ASSOC);
$suggestions = [];
foreach ($requests as $r) {
    if ($r['status'] !== 'Pending') continue;
    $suggestions[$r['request_id']] = ['full'=>[],'alternatives'=>[]];
    foreach ($activeRooms as $room) {
        $assessment = roomAssessment($room,$r);
        if ($assessment['eligible_percent'] < 50) continue;
        $freePreferences = [];
        foreach (getPreferredTimes($r['preferred_times']) as $timeIndex => $time) {
            if (roomFree($pdo,(int)$room['classroom_id'],(int)$r['course_id'],(string)$r['semester'],$time)) {
                $freePreferences[] = $timeIndex;
            }
        }
        if (!$freePreferences) continue;
        $room['_match_percent'] = $assessment['percent'];
        $room['_matched_requirements'] = $assessment['met'];
        $room['_missed_requirements'] = $assessment['missed'];
        $room['_free_preferences'] = $freePreferences;
        if ($assessment['percent'] === 100) $suggestions[$r['request_id']]['full'][] = $room;
        else $suggestions[$r['request_id']]['alternatives'][] = $room;
    }
    usort($suggestions[$r['request_id']]['alternatives'],fn($a,$b)=>$b['_match_percent'] <=> $a['_match_percent']);
}
?>
<!DOCTYPE html>
<html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Classroom Requests - SDU Timetable System</title>
<style>
*{box-sizing:border-box}body{margin:0;font-family:Arial,sans-serif;background:#f4f6f9;color:#333}
.sidebar{width:240px;height:100vh;position:fixed;top:0;left:0;background:#183153;color:white;padding:25px 15px;overflow-y:auto}
.sidebar h2{font-size:20px;margin:0 0 30px;text-align:center}.nav{display:block;padding:13px 15px;margin-bottom:8px;color:white;text-decoration:none;border-radius:6px}
.nav:hover,.nav.active{background:#294b75}.main{margin-left:240px;padding:30px}.topbar,.panel{background:white;padding:22px 25px;border-radius:8px;margin-bottom:22px;box-shadow:0 2px 6px rgba(0,0,0,.05)}
.topbar h1{margin:0 0 8px;font-size:26px}.topbar p{margin:0;color:#666}.filters{display:flex;gap:12px;flex-wrap:wrap;align-items:end}
label{display:block;font-size:13px;font-weight:bold;margin-bottom:6px}select,textarea{font:inherit;padding:10px;border:1px solid #ccd3dc;border-radius:5px;background:white;max-width:100%}
button{border:0;border-radius:6px;padding:10px 15px;background:#183153;color:white;font-size:14px;cursor:pointer}button:hover{background:#294b75}button.danger{background:#9d3030}
.message{padding:13px 16px;border-radius:6px;margin-bottom:18px}.message.success{background:#e6f4ea;color:#205b35}.message.error{background:#fde8e7;color:#8b2520}
.head{display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap}.head h2{margin:0 0 8px;color:#183153;font-size:20px}.meta,.small{color:#666;font-size:14px;line-height:1.6}
.status{display:inline-block;padding:6px 10px;border-radius:5px;font-size:12px;font-weight:bold;background:#e8eef5;color:#183153}.status.Allocated{background:#e6f4ea;color:#205b35}.status.Rejected{background:#fde8e7;color:#8b2520}
.details{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin:18px 0}.detail{background:#f7f9fb;border-radius:6px;padding:12px;font-size:14px;line-height:1.5}.detail strong{display:block;color:#183153;margin-bottom:4px}
.preferences{display:flex;gap:8px;flex-wrap:wrap;margin:10px 0 18px}.preference{padding:8px 10px;background:#eef3f8;border-radius:5px;font-size:13px}
.allocate{border-top:1px solid #e5e9ef;padding-top:18px;margin-top:15px}.allocate-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px;align-items:end}.allocate-grid select{width:100%}
.room-search-wrap{position:relative;width:100%}
.room-search{width:100%;padding:10px;border:1px solid #ccd3dc;border-radius:5px;font:inherit}
.room-suggestions{position:absolute;z-index:20;top:calc(100% + 4px);left:0;right:0;max-height:280px;overflow-y:auto;background:#fff;border:1px solid #ccd3dc;border-radius:6px;box-shadow:0 8px 20px rgba(0,0,0,.12);display:none}
.room-suggestions.open{display:block}
.room-suggestion{display:block;width:100%;text-align:left;background:#fff;color:#263746;border-radius:0;padding:11px 12px;border-bottom:1px solid #edf0f4;line-height:1.45}
.room-suggestion:hover,.room-suggestion:focus{background:#eef4fa;color:#183153}
.room-suggestion strong{display:block}
.room-suggestion small{display:block;color:#667085;font-size:12px;margin-top:3px}
.room-suggestion .match{font-weight:bold;color:#176b3a}
.room-no-results{padding:12px;color:#667085;font-size:13px}
.selected-room-help{margin-top:6px;color:#667085;font-size:12px}
textarea{width:100%;min-height:65px;resize:vertical}.actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:12px}.empty{text-align:center;color:#666;padding:28px}
.status-tabs{display:flex;gap:10px;flex-wrap:wrap;margin-top:18px}
.status-tab{display:inline-flex;gap:9px;align-items:center;padding:10px 14px;border:1px solid #d6dee8;border-radius:7px;text-decoration:none;color:#183153;background:#fff;font-weight:bold}
.status-tab:hover,.status-tab.active{background:#183153;color:#fff;border-color:#183153}
.status-tab .count{display:inline-block;min-width:24px;text-align:center;padding:2px 6px;border-radius:12px;background:#e8eef5;color:#183153;font-size:12px}
.status-tab.active .count{background:#fff;color:#183153}
@media(max-width:700px){.sidebar{width:100%;height:auto;position:relative}.main{margin-left:0;padding:15px}}
</style></head><body>
<?php include __DIR__ . '/admin-sidebar.php'; ?>
<main class="main">
<div class="topbar"><h1>Classroom Requests</h1><p>Welcome, <?=h($adminName)?>. Review lecturer requests and allocate a suitable classroom.</p></div>
<?php if ($message !== ''): ?><div class="message <?=h($messageType)?>"><?=h($message)?></div><?php endif; ?>
<div class="panel"><form method="get" class="filters" id="semesterFilterForm">
<div><label for="semester">Semester</label><select name="semester" id="semester" onchange="this.form.submit()"><option value="">All semesters</option>
<?php foreach($semesters as $s): ?><option value="<?=h($s)?>" <?=$semesterFilter===$s?'selected':''?>><?=h($s)?></option><?php endforeach; ?></select></div>
<input type="hidden" name="status" value="<?=h($statusFilter)?>">
</form>
<div class="status-tabs">
<?php foreach($statuses as $tabStatus): $tabUrl='?status='.urlencode($tabStatus); if($semesterFilter!=='') $tabUrl.='&semester='.urlencode($semesterFilter); ?>
<a class="status-tab <?=$statusFilter===$tabStatus?'active':''?>" href="<?=h($tabUrl)?>"><?=h($tabStatus)?> <span class="count"><?= (int)$statusCounts[$tabStatus] ?></span></a>
<?php endforeach; ?>
</div></div>
<?php if(!$requests): ?><div class="panel empty">No classroom requests match these filters.</div><?php endif; ?>
<?php foreach($requests as $r): ?>
<section class="panel">
<div class="head"><div><h2><?=h($r['course_code'])?> — <?=h($r['course_name'])?></h2><div class="meta">Lecturer: <?=h($r['full_name'])?> · Semester: <?=h($r['semester'])?><br>Request #<?= (int)$r['request_id']?> · Submitted: <?=h($r['submitted_at'])?></div></div><span class="status <?=h($r['status'])?>"><?=h($r['status'])?></span></div>
<div class="details">
<div class="detail"><strong>Classroom type</strong><?=h($r['classroom_type']?:'Not specified')?></div>
<div class="detail"><strong>Course capacity</strong><?= (int)$r['student_capacity']>0 ? (int)$r['student_capacity'].' students' : 'Not set' ?><?php if((int)$r['minimum_capacity']>(int)$r['student_capacity']): ?><br><span class="small">Earlier lecturer minimum: <?= (int)$r['minimum_capacity']?> seats</span><?php endif; ?></div>
<div class="detail"><strong>Preferred building / area</strong><?=h(buildingPreferenceText($r['preferred_building']))?><?php if (hasBuildingPreference($r['preferred_building']) && !activeRoomsInBuildingArea($activeRooms, $r['preferred_building'])): ?><br><span class="small">No classroom is registered in this building or area yet; choose the best alternative.</span><?php endif; ?></div>
<div class="detail"><strong>Room features</strong><?=h(is_array($r['room_features'])?implode(', ',$r['room_features']):($r['room_features']?:'No additional features'))?></div>
<div class="detail"><strong>Equipment</strong><?=h(implode(', ',array_map(function($x){return is_string($x)?$x:(is_array($x)?($x['name']??$x['equipment']??''):'');},jsonArray($r['required_equipment'])))?:'None specified')?></div>
</div>
<strong>Lecturer’s preferred time slots</strong><div class="preferences">
<?php $times=getPreferredTimes($r['preferred_times']); foreach($times as $i=>$t): ?><span class="preference"><?=($i+1)?>. <?=h($t['day'])?> · <?=h(slotText($t['slot']))?></span><?php endforeach; ?>
<?php if(!$times): ?><span class="small">No valid preferred times saved.</span><?php endif; ?></div>
<?php if($r['status']==='Allocated'): ?>
<div class="message success">Allocated: <?=h($r['allocated_building'])?>, Room <?=h($r['allocated_room_number'])?> — <?=h($r['allocated_day'])?>, <?=h(slotText($r['allocated_slot']))?>.</div>
<p class="small"><strong>Admin note sent to lecturer:</strong> <?=h($r['admin_notes']?:'No note saved.')?></p>
<?php elseif($r['status']==='Rejected'): ?><p class="small">Admin note: <?=h($r['admin_notes']?:'No note provided.')?></p>
<?php else: $roomGroups=$suggestions[$r['request_id']]??['full'=>[],'alternatives'=>[]]; $roomList=array_merge($roomGroups['full'],$roomGroups['alternatives']); ?>
<div class="allocate"><h3 style="margin-top:0;color:#183153">Classroom matching and alternatives</h3>
<?php if(!$roomGroups['full']): ?><div class="message error"><strong>Disclaimer: No classroom fully matches all recorded requirements.</strong><br>The system will not allocate a classroom automatically. Review the alternatives below; each suggestion matches at least 50% of the requirements that can be checked against the room inventory. Please select a room manually and provide a note to the lecturer.</div>
<?php else: ?><div class="message success">One or more classrooms fully match the recorded requirements and are available during a preferred time. Admin must still choose the room and time manually.</div><?php endif; ?>
<?php if(!$roomList): ?><p class="small">No active classroom with a 50% or higher match is currently free during the lecturer’s preferred times. Review the requirements or room availability.</p>
<?php else: ?>
<form method="post"><input type="hidden" name="csrf_token" value="<?=h($csrfToken)?>"><input type="hidden" name="request_id" value="<?=(int)$r['request_id']?>"><input type="hidden" name="action" value="allocate_request">
<div class="allocate-grid"><div><label for="time-<?=(int)$r['request_id']?>">Preferred time</label><select required name="preferred_index" id="time-<?=(int)$r['request_id']?>"><?php foreach($times as $i=>$t): ?><option value="<?=$i?>"><?=h($t['day'])?> · <?=h(slotText($t['slot']))?></option><?php endforeach; ?></select></div>
<div>
<label for="room-search-<?=(int)$r['request_id']?>">Search and choose classroom</label>
<div class="room-search-wrap">
    <input type="search" class="room-search"
           id="room-search-<?=(int)$r['request_id']?>"
           placeholder="Search room number, building or campus..."
           autocomplete="off" aria-label="Search available classrooms"
           aria-controls="room-suggestions-<?=(int)$r['request_id']?>"
           aria-expanded="false">
    <div class="room-suggestions" id="room-suggestions-<?=(int)$r['request_id']?>" role="listbox"></div>
</div>
<select name="classroom_id" id="room-<?=(int)$r['request_id']?>"
        onchange="filterAvailableTimes(<?=(int)$r['request_id']?>)" style="display:none">
    <option value="">Choose a classroom</option>
    <?php foreach($roomList as $room): ?>
    <option value="<?=(int)$room['classroom_id']?>"
        data-free-preferences="<?=h(implode(',',$room['_free_preferences']))?>"
        data-search="<?=h($room['building_name'].' '.$room['room_number'].' '.($room['campus'] ?? ''))?>"
        data-building="<?=h($room['building_name'])?>"
        data-room="<?=h($room['room_number'])?>"
        data-capacity="<?=(int)$room['capacity']?>"
        data-match="<?=(int)$room['_match_percent']?>"
        data-free-label="<?=h(implode(', ',array_map(fn($x)=>$x+1,$room['_free_preferences'])))?>"
        data-misses="<?=h(implode('; ',$room['_missed_requirements']))?>">
        <?=h($room['building_name'])?> — Room <?=h($room['room_number'])?> · <?= (int)$room['_match_percent']?>% match
    </option>
    <?php endforeach; ?>
</select>
</div></div>
<div style="margin-top:14px"><label for="allocate-note-<?=(int)$r['request_id']?>">Admin note to lecturer (required)</label><textarea required name="admin_notes" id="allocate-note-<?=(int)$r['request_id']?>" placeholder="Explain the selected room and any requirements it cannot meet."></textarea></div>
<div class="actions"><button type="submit">Confirm Room Allocation &amp; Send Note</button></div>
<p class="small">Match score is based on capacity, recorded equipment/features, and preferred building where specified. The current room inventory does not store a classroom-type field, so classroom type cannot be verified by this score. Room and course availability are checked again when you submit.</p></form><?php endif; ?>
<form method="post" style="margin-top:18px"><input type="hidden" name="csrf_token" value="<?=h($csrfToken)?>"><input type="hidden" name="request_id" value="<?=(int)$r['request_id']?>"><input type="hidden" name="action" value="reject_request">
<label for="note-<?=(int)$r['request_id']?>">Admin note for rejection (optional)</label><textarea name="admin_notes" id="note-<?=(int)$r['request_id']?>" placeholder="Reason for rejecting this request, if needed."></textarea>
<div class="actions"><button class="danger" type="submit" onclick="return confirm('Reject this classroom request?')">Reject Request</button></div></form></div>
<?php endif; ?></section><?php endforeach; ?>
</main>
<script>
function filterAvailableTimes(requestId) {
    const roomSelect = document.getElementById('room-' + requestId);
    const timeSelect = document.getElementById('time-' + requestId);
    if (!roomSelect || !timeSelect || !roomSelect.selectedOptions.length) return;
    const allowed = roomSelect.selectedOptions[0].dataset.freePreferences.split(',').filter(Boolean);
    Array.from(timeSelect.options).forEach(option => {
        option.disabled = !allowed.includes(option.value);
        option.hidden = option.disabled;
    });
    if (timeSelect.selectedOptions.length && timeSelect.selectedOptions[0].disabled) {
        const firstAvailable = Array.from(timeSelect.options).find(option => !option.disabled);
        if (firstAvailable) timeSelect.value = firstAvailable.value;
    }
}
function setupRoomSearch(requestId) {
    const select = document.getElementById('room-' + requestId);
    const input = document.getElementById('room-search-' + requestId);
    const list = document.getElementById('room-suggestions-' + requestId);
    const help = document.getElementById('room-selected-' + requestId);
    if (!select || !input || !list) return;

    const options = Array.from(select.options).filter(option => option.value !== '');

    function closeSuggestions() {
        list.classList.remove('open');
        input.setAttribute('aria-expanded', 'false');
    }

    function chooseRoom(option) {
        select.value = option.value;
        input.value = option.dataset.building + ' — Room ' + option.dataset.room;
        const misses = option.dataset.misses;
        help.textContent = option.dataset.match + '% match · Capacity ' +
            option.dataset.capacity + ' · Free preference(s): ' +
            option.dataset.freeLabel +
            (misses ? ' · Does not meet: ' + misses : ' · All recorded requirements match');
        select.dispatchEvent(new Event('change', { bubbles: true }));
        closeSuggestions();
    }

    function renderSuggestions() {
        const query = input.value.trim().toLowerCase();
        const matches = options.filter(option =>
            (option.dataset.search || option.textContent).toLowerCase().includes(query)
        ).slice(0, 30);

        list.innerHTML = '';
        if (!matches.length) {
            const empty = document.createElement('div');
            empty.className = 'room-no-results';
            empty.textContent = 'No matching available classrooms found.';
            list.appendChild(empty);
        } else {
            matches.forEach(option => {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'room-suggestion';
                button.setAttribute('role', 'option');

                const title = document.createElement('strong');
                title.textContent = option.dataset.building + ' — Room ' + option.dataset.room;

                const detail = document.createElement('small');
                detail.textContent = 'Capacity: ' + option.dataset.capacity +
                    ' · Free preference(s): ' + option.dataset.freeLabel;

                const match = document.createElement('small');
                match.className = 'match';
                match.textContent = option.dataset.match + '% match' +
                    (option.dataset.misses ? ' · Misses: ' + option.dataset.misses : '');

                button.append(title, detail, match);
                button.addEventListener('click', () => chooseRoom(option));
                list.appendChild(button);
            });
        }
        list.classList.add('open');
        input.setAttribute('aria-expanded', 'true');
    }

    input.addEventListener('input', renderSuggestions);
    input.addEventListener('focus', renderSuggestions);
    input.addEventListener('keydown', event => {
        if (event.key === 'Escape') closeSuggestions();
    });
    document.addEventListener('click', event => {
        if (!list.contains(event.target) && event.target !== input) closeSuggestions();
    });
}

document.querySelectorAll('select[id^="room-"]').forEach(select => {
    const requestId = select.id.replace('room-', '');
    setupRoomSearch(requestId);
    filterAvailableTimes(requestId);
    const roomSelect = document.getElementById('room-' + requestId);
    const roomSearch = document.getElementById('room-search-' + requestId);
    if (roomSelect && roomSearch && roomSelect.form) {
        roomSelect.form.addEventListener('submit', event => {
            if (!roomSelect.value) {
                event.preventDefault();
                alert('Please search for and select a classroom before confirming allocation.');
                roomSearch.focus();
            }
        });
    }
});
</script>
</body></html>
