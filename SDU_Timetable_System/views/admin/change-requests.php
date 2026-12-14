<?php
/**
 * @var string  $adminName
 * @var string  $csrfToken
 * @var string  $message
 * @var string  $messageType
 * @var array[] $requests     Each with parsed 'requested_time_list'.
 * @var array   $roomOptions  request_id => rooms that can be offered.
 * @var int     $pendingCount
 */
use App\Core\View;
use App\Support\RequirementFormat;
use App\Support\Schedule;

View::partial('layouts/header', [
    'title' => 'Change Requests - SDU Timetable System',
    'styles' => ['assets/css/pages/admin-change-requests.css', 'assets/css/admin-sidebar.css'],
]);
View::partial('partials/admin-sidebar');
?>
<main class="main">
<div class="topbar"><h1>Lecturer Change Requests</h1><p>Welcome, <?=e($adminName)?>. Review requests and apply approved classroom or timetable changes.</p></div>
<?php if($message!==''): ?><div class="message <?=e($messageType)?>"><?=e($message)?></div><?php endif; ?>
<div class="summary">Pending requests: <strong><?=$pendingCount?></strong></div>
<?php if(!$requests): ?><div class="empty"><h3>No change requests found</h3><p>Lecturers' submitted requests will appear here.</p></div><?php endif; ?>

<?php foreach($requests as $request): ?>
<section class="request-card">
<div class="request-header"><div>
<h3><?=e($request['course_code'])?> — <?=e($request['course_name'])?></h3>
<div>Lecturer: <?=e($request['full_name'])?> (<?=e($request['username'])?>)</div>
</div><span class="status <?=strtolower(e($request['status']))?>"><?=e($request['status'])?></span></div>

<div class="details">
<div class="detail"><strong>Semester</strong><?=e($request['semester'])?></div>
<div class="detail"><strong>Request type</strong><?=e($request['request_type'])?></div>
<div class="detail"><strong>Submitted</strong><?=e($request['submitted_at'])?></div>
</div>
<div class="reason"><strong>Lecturer's reason:</strong><br><?=nl2br(e($request['reason']))?></div>

<?php if(!empty($request['allocation_id'])): ?>
<div class="current-allocation"><strong>Current allocation:</strong>
<?=e($request['current_building']?:'Building not set')?> · Room <?=e($request['current_room_number']?:'Unknown')?> —
<?=e($request['current_day'])?> · <?=e(Schedule::sessionLabel($request['current_slot']))?>
</div>
<?php else: ?>
<div class="message error">This course does not currently have a classroom allocation. Use Classroom Requests to allocate it first.</div>
<?php endif; ?>

<div class="requirement-check">
<strong>Requirements to re-check:</strong><br>
Minimum capacity: <?= (int)($request['minimum_capacity']??0) ?> · Course capacity: <?= (int)$request['student_capacity'] ?><br>
Classroom type: <?=e($request['classroom_type']?:'Not specified (not stored in room inventory)')?><br>
Preferred building: <?=e($request['preferred_building']?:'Any building')?><br>
Required equipment: <?=e(RequirementFormat::equipment($request['required_equipment']))?><br>
Room features: <?=e(RequirementFormat::roomFeatures($request['room_features'], 'None specified'))?><br>
Seat columns: <?= (int)($request['seat_columns']??0) ?: 'Not specified' ?><br>
Special requirements: <?=e($request['special_requirements']?:'None specified')?>
</div>

<?php if($request['request_type']==='Preferred time change'): ?>
<strong>Lecturer's new preferred schedule</strong>
<div class="preferences">
<?php $requestedTimes=$request['requested_time_list']; foreach($requestedTimes as $index=>$time): ?>
<span class="preference"><?=($index+1)?>. <?=e($time['day'])?> · <?=e(Schedule::sessionLabel($time['slot']))?></span>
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
<input type="hidden" name="csrf_token" value="<?=e($csrfToken)?>">
<input type="hidden" name="request_id" value="<?=(int)$request['request_id']?>">
<input type="hidden" name="action" value="<?=$request['request_type']==='Classroom change'?'approve_classroom_change':'approve_time_change'?>">
<?php if($request['request_type']==='Classroom change'): ?>
<input type="hidden" name="time_index" value="-1">
<div class="form-grid">
<div><label>New classroom (same allocated day/time)</label>
<select required name="classroom_id">
<?php foreach($options as $room): ?>
<option value="<?=(int)$room['classroom_id']?>"><?=e($room['building_name'])?> — Room <?=e($room['room_number'])?> · <?=$room['_match_percent']?>% match · capacity <?=(int)$room['capacity']?><?php if($room['_missed']): ?> · misses <?=e(implode(', ',$room['_missed']))?><?php endif; ?></option>
<?php endforeach; ?>
</select></div>
</div>
<p class="small">The course day and time will stay unchanged. Only the classroom will be replaced.</p>
<?php else: ?>
<div class="form-grid">
<div><label for="time-<?=$request['request_id']?>">Choose lecturer's preferred time</label>
<select required name="time_index" id="time-<?=$request['request_id']?>">
<?php foreach($requestedTimes as $index=>$time): ?><option value="<?=$index?>"><?=e($time['day'])?> · <?=e(Schedule::sessionLabel($time['slot']))?></option><?php endforeach; ?>
</select></div>
<div><label for="room-<?=$request['request_id']?>">Choose classroom</label>
<select required name="classroom_id" id="room-<?=$request['request_id']?>" onchange="filterChangeTimes(<?=$request['request_id']?>)">
<?php foreach($options as $room): ?><option value="<?=(int)$room['classroom_id']?>" data-free-times="<?=e(implode(',',$room['_free_indexes']))?>"><?=e($room['building_name'])?> — Room <?=e($room['room_number'])?> · <?=$room['_match_percent']?>% match<?php if($room['_missed']): ?> · misses <?=e(implode(', ',$room['_missed']))?><?php endif; ?></option><?php endforeach; ?>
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
<input type="hidden" name="csrf_token" value="<?=e($csrfToken)?>">
<input type="hidden" name="request_id" value="<?=(int)$request['request_id']?>">
<input type="hidden" name="action" value="reject_change">
<label for="reject-response-<?=$request['request_id']?>">Admin response (optional)</label>
<textarea name="admin_response" id="reject-response-<?=$request['request_id']?>" placeholder="Explain why the request is rejected..."></textarea>
<div class="actions"><button class="reject" type="submit" onclick="return confirm('Reject this change request?')">Reject Request</button></div>
</form>
<?php else: ?>
<div class="message <?=strtolower(e($request['status']))==='approved'?'success':'error'?>">
<strong>Admin response:</strong><br><?=e($request['admin_response']?:'No response provided.')?>
<?php if($request['reviewed_at']): ?><br><span class="small">Reviewed: <?=e($request['reviewed_at'])?></span><?php endif; ?>
</div>
<?php endif; ?>
</section>
<?php endforeach; ?>
</main>
<?php View::partial('layouts/footer', ['scripts' => ['assets/js/pages/admin-change-requests.js']]); ?>
