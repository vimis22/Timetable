<?php
/**
 * @var string   $adminName
 * @var string   $csrfToken
 * @var string   $message
 * @var string   $messageType
 * @var string[] $semesters
 * @var string   $semesterFilter
 * @var string[] $statuses
 * @var string   $statusFilter
 * @var int[]    $statusCounts
 * @var array[]  $requests     Each with parsed preferred 'times'.
 * @var array    $suggestions  request_id => ['full' => rooms, 'alternatives' => rooms]
 */
use App\Core\View;
use App\Support\RequirementFormat;
use App\Support\Schedule;

View::partial('layouts/header', [
    'title' => 'Classroom Requests - SDU Timetable System',
    'styles' => ['assets/css/pages/admin-classroom-requests.css', 'assets/css/admin-sidebar.css'],
]);
View::partial('partials/admin-sidebar');
?>
<main class="main">
<div class="topbar"><h1>Classroom Requests</h1><p>Welcome, <?=e($adminName)?>. Review lecturer requests and allocate a suitable classroom.</p></div>
<?php if ($message !== ''): ?><div class="message <?=e($messageType)?>"><?=e($message)?></div><?php endif; ?>
<div class="panel"><form method="get" class="filters" id="semesterFilterForm">
<div><label for="semester">Semester</label><select name="semester" id="semester" onchange="this.form.submit()"><option value="">All semesters</option>
<?php foreach($semesters as $s): ?><option value="<?=e($s)?>" <?=$semesterFilter===$s?'selected':''?>><?=e($s)?></option><?php endforeach; ?></select></div>
<input type="hidden" name="status" value="<?=e($statusFilter)?>">
</form>
<div class="status-tabs">
<?php foreach($statuses as $tabStatus): $tabUrl='?status='.urlencode($tabStatus); if($semesterFilter!=='') $tabUrl.='&semester='.urlencode($semesterFilter); ?>
<a class="status-tab <?=$statusFilter===$tabStatus?'active':''?>" href="<?=e($tabUrl)?>"><?=e($tabStatus)?> <span class="count"><?= (int)$statusCounts[$tabStatus] ?></span></a>
<?php endforeach; ?>
</div></div>
<?php if(!$requests): ?><div class="panel empty">No classroom requests match these filters.</div><?php endif; ?>
<?php foreach($requests as $r): ?>
<section class="panel">
<div class="head"><div><h2><?=e($r['course_code'])?> — <?=e($r['course_name'])?></h2><div class="meta">Lecturer: <?=e($r['full_name'])?> · Semester: <?=e($r['semester'])?><br>Request #<?= (int)$r['request_id']?> · Submitted: <?=e($r['submitted_at'])?></div></div><span class="status <?=e($r['status'])?>"><?=e($r['status'])?></span></div>
<div class="details">
<div class="detail"><strong>Classroom type</strong><?=e($r['classroom_type']?:'Not specified')?></div>
<div class="detail"><strong>Capacity</strong>Minimum: <?= (int)$r['minimum_capacity']?><?php if((int)$r['student_capacity']>0): ?><br>Course capacity: <?= (int)$r['student_capacity']?><?php endif; ?></div>
<div class="detail"><strong>Preferred building</strong><?=e($r['preferred_building']?:'Any building')?></div>
<div class="detail"><strong>Room features</strong><?=e(RequirementFormat::roomFeatures($r['room_features'], 'No additional features'))?></div>
<div class="detail"><strong>Equipment</strong><?=e(RequirementFormat::equipment($r['required_equipment']))?></div>
</div>
<strong>Lecturer’s preferred time slots</strong><div class="preferences">
<?php $times=$r['times']; foreach($times as $i=>$t): ?><span class="preference"><?=($i+1)?>. <?=e($t['day'])?> · <?=e(Schedule::sessionLabel($t['slot']))?></span><?php endforeach; ?>
<?php if(!$times): ?><span class="small">No valid preferred times saved.</span><?php endif; ?></div>
<?php if($r['status']==='Allocated'): ?>
<div class="message success">Allocated: <?=e($r['allocated_building'])?>, Room <?=e($r['allocated_room_number'])?> — <?=e($r['allocated_day'])?>, <?=e(Schedule::sessionLabel($r['allocated_slot']))?>.</div>
<p class="small"><strong>Admin note sent to lecturer:</strong> <?=e($r['admin_notes']?:'No note saved.')?></p>
<?php elseif($r['status']==='Rejected'): ?><p class="small">Admin note: <?=e($r['admin_notes']?:'No note provided.')?></p>
<?php else: $roomGroups=$suggestions[$r['request_id']]??['full'=>[],'alternatives'=>[]]; $roomList=array_merge($roomGroups['full'],$roomGroups['alternatives']); ?>
<div class="allocate"><h3 style="margin-top:0;color:#183153">Classroom matching and alternatives</h3>
<?php if(!$roomGroups['full']): ?><div class="message error"><strong>Disclaimer: No classroom fully matches all recorded requirements.</strong><br>The system will not allocate a classroom automatically. Review the alternatives below; each suggestion matches at least 50% of the requirements that can be checked against the room inventory. Please select a room manually and provide a note to the lecturer.</div>
<?php else: ?><div class="message success">One or more classrooms fully match the recorded requirements and are available during a preferred time. Admin must still choose the room and time manually.</div><?php endif; ?>
<?php if(!$roomList): ?><p class="small">No active classroom with a 50% or higher match is currently free during the lecturer’s preferred times. Review the requirements or room availability.</p>
<?php else: ?>
<form method="post"><input type="hidden" name="csrf_token" value="<?=e($csrfToken)?>"><input type="hidden" name="request_id" value="<?=(int)$r['request_id']?>"><input type="hidden" name="action" value="allocate_request">
<div class="allocate-grid"><div><label for="time-<?=(int)$r['request_id']?>">Preferred time</label><select required name="preferred_index" id="time-<?=(int)$r['request_id']?>"><?php foreach($times as $i=>$t): ?><option value="<?=$i?>"><?=e($t['day'])?> · <?=e(Schedule::sessionLabel($t['slot']))?></option><?php endforeach; ?></select></div>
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
        data-free-preferences="<?=e(implode(',',$room['_free_preferences']))?>"
        data-search="<?=e($room['building_name'].' '.$room['room_number'].' '.($room['campus'] ?? ''))?>"
        data-building="<?=e($room['building_name'])?>"
        data-room="<?=e($room['room_number'])?>"
        data-capacity="<?=(int)$room['capacity']?>"
        data-match="<?=(int)$room['_match_percent']?>"
        data-free-label="<?=e(implode(', ',array_map(fn($x)=>$x+1,$room['_free_preferences'])))?>"
        data-misses="<?=e(implode('; ',$room['_missed_requirements']))?>">
        <?=e($room['building_name'])?> — Room <?=e($room['room_number'])?> · <?= (int)$room['_match_percent']?>% match
    </option>
    <?php endforeach; ?>
</select>
</div></div>
<div style="margin-top:14px"><label for="allocate-note-<?=(int)$r['request_id']?>">Admin note to lecturer (required)</label><textarea required name="admin_notes" id="allocate-note-<?=(int)$r['request_id']?>" placeholder="Explain the selected room and any requirements it cannot meet."></textarea></div>
<div class="actions"><button type="submit">Confirm Room Allocation &amp; Send Note</button></div>
<p class="small">Match score is based on capacity, recorded equipment/features, and preferred building where specified. The current room inventory does not store a classroom-type field, so classroom type cannot be verified by this score. Room and course availability are checked again when you submit.</p></form><?php endif; ?>
<form method="post" style="margin-top:18px"><input type="hidden" name="csrf_token" value="<?=e($csrfToken)?>"><input type="hidden" name="request_id" value="<?=(int)$r['request_id']?>"><input type="hidden" name="action" value="reject_request">
<label for="note-<?=(int)$r['request_id']?>">Admin note for rejection (optional)</label><textarea name="admin_notes" id="note-<?=(int)$r['request_id']?>" placeholder="Reason for rejecting this request, if needed."></textarea>
<div class="actions"><button class="danger" type="submit" onclick="return confirm('Reject this classroom request?')">Reject Request</button></div></form></div>
<?php endif; ?></section><?php endforeach; ?>
</main>
<?php View::partial('layouts/footer', ['scripts' => ['assets/js/pages/admin-classroom-requests.js']]); ?>
