<?php
/*
 * Regression test for the "Preferred Building / Area" preference.
 *
 *   php tests/building-area-test.php           unit checks + end-to-end checks
 *   php tests/building-area-test.php --unit    unit checks only (no database)
 *
 * The end-to-end part never touches the real database. It copies the database
 * configured in db.php into a throw-away database, copies the app to a temp
 * folder that points at the copy, starts PHP's built-in server and drives the
 * real pages with the classrooms that are registered in the database. All of
 * it is removed again at the end.
 *
 * Needs PostgreSQL client tools (pg_dump, psql). Set PG_BIN if they are not in
 * C:/Program Files/PostgreSQL/17/bin or on PATH.
 */

if (PHP_SAPI !== 'cli') {
    exit("Run from the command line.\n");
}

$appRoot = dirname(__DIR__);
require $appRoot . '/building-areas.php';

$passed = 0;
$failed = 0;
function check(bool $ok, string $label, string $detail = ''): void
{
    global $passed, $failed;
    $ok ? $passed++ : $failed++;
    echo ($ok ? '  ok    ' : '  FAIL  ') . $label . ($ok || $detail === '' ? '' : "\n         " . $detail) . "\n";
}
function finish(): void
{
    global $passed, $failed;
    echo "\n$passed passed, $failed failed\n";
    exit($failed ? 1 : 0);
}

/* ------------------------------------------------------------------ */
echo "Unit: building-areas.php\n";

check(BUILDING_AREAS === ['No preference', 'Main Building – Campusvej', 'TEK Building', 'Mærsk 1', 'Mærsk 2', 'Gydehutten', 'Stenten', 'Agrene', 'SUND – Aksen', 'Pavilion 2', 'Pavilion 3'], 'the 11 options, "No preference" first');
check(!hasBuildingPreference('No preference') && !hasBuildingPreference('') && !hasBuildingPreference(null) && !hasBuildingPreference('Any building'), '"No preference", empty and the old "Any building" mean no preference');
check(hasBuildingPreference('Mærsk 1'), 'a building is a preference');
check(roomInBuildingArea('SUND - Aksen', 'SUND – Aksen') && roomInBuildingArea('sund – aksen', 'SUND – Aksen'), 'registered "SUND - Aksen" rooms match "SUND – Aksen" (dash and case ignored)');
check(roomInBuildingArea('Gydehutten', 'Gydehutten '), 'Gydehutten matches');
check(!roomInBuildingArea('SUND', 'SUND – Aksen'), 'a room registered only as "SUND" is not assumed to be in Aksen');
check(!roomInBuildingArea('Campus Odense - building to confirm', 'Main Building – Campusvej'), 'rooms with an unconfirmed building are never assigned to an area');
check(!roomInBuildingArea('Mærsk 10', 'Mærsk 1'), 'no partial-name matches');
check(!roomInBuildingArea('Gydehutten', 'No preference'), '"No preference" matches no specific room');
check(buildingPreferenceText('') === 'No preference' && buildingPreferenceText('Stenten') === 'Stenten', 'display text');
check(activeRoomsInBuildingArea([['building_name' => 'SUND - Aksen'], ['building_name' => 'SUND'], ['building_name' => 'Gydehutten']], 'SUND – Aksen') === 1, 'counts registered rooms per area');

if (in_array('--unit', $argv, true)) {
    finish();
}

/* ------------------------------------------------------------------ */
echo "\nEnd-to-end (throw-away database copy)\n";

$conf = (function () use ($appRoot) {
    $src = file_get_contents($appRoot . '/db.php');
    $get = fn($name) => preg_match('/\$' . $name . '\s*=\s*"([^"]*)"/', $src, $m) ? $m[1] : null;
    return ['host' => $get('host'), 'port' => $get('port'), 'dbname' => $get('dbname'), 'user' => $get('user'), 'password' => $get('password')];
})();
$testDb = 'sdu_timetable_buildingtest';
$pgBin = getenv('PG_BIN') ?: (is_dir('C:/Program Files/PostgreSQL/17/bin') ? 'C:/Program Files/PostgreSQL/17/bin' : '');
$tool = fn(string $name) => $pgBin !== '' ? '"' . $pgBin . '/' . $name . '"' : $name;
$tmpApp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sdu-buildingtest-' . getmypid();
$server = null;
$root = null;

try {
    $root = new PDO("pgsql:host={$conf['host']};port={$conf['port']};dbname=postgres", $conf['user'], $conf['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $root->exec("DROP DATABASE IF EXISTS $testDb WITH (FORCE)");
    $root->exec("CREATE DATABASE $testDb");
    putenv('PGPASSWORD=' . $conf['password']);
    exec(sprintf('%s -h %s -p %s -U %s -d %s --no-owner --no-privileges | %s -q -v ON_ERROR_STOP=1 -h %s -p %s -U %s -d %s 2>&1',
        $tool('pg_dump'), $conf['host'], $conf['port'], $conf['user'], $conf['dbname'],
        $tool('psql'), $conf['host'], $conf['port'], $conf['user'], $testDb), $out, $rc);
    putenv('PGPASSWORD');
    if ($rc !== 0) {
        throw new RuntimeException("Could not copy the database:\n" . implode("\n", $out));
    }
    $db = new PDO("pgsql:host={$conf['host']};port={$conf['port']};dbname=$testDb", $conf['user'], $conf['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

    // Information: which options have registered classrooms in this database.
    $rooms = $db->query("SELECT classroom_id, room_number, building_name, capacity FROM classrooms WHERE is_active = TRUE")->fetchAll(PDO::FETCH_ASSOC);
    $coverage = [];
    foreach (BUILDING_AREAS as $area) {
        if (hasBuildingPreference($area)) {
            $coverage[] = $area . ' = ' . activeRoomsInBuildingArea($rooms, $area);
        }
    }
    echo "  info  registered active rooms per area: " . implode(', ', $coverage) . "\n";
    $roomId = [];
    foreach ($rooms as $r) {
        $roomId[$r['room_number']] = (int)$r['classroom_id'];
    }
    $aksenRoom = null; $otherRoom = null;
    foreach ($rooms as $r) {
        if (roomInBuildingArea($r['building_name'], 'SUND – Aksen') && $r['capacity'] >= 150) $aksenRoom = $aksenRoom ?? $r;
        if (!roomInBuildingArea($r['building_name'], 'SUND – Aksen') && $r['capacity'] >= 150) $otherRoom = $otherRoom ?? $r;
    }
    if (!$aksenRoom || !$otherRoom) {
        throw new RuntimeException('Needs at least one registered "SUND - Aksen" room and one other room with capacity >= 150.');
    }

    // Fixture (copy only): test users, four courses, offerings and assignments.
    $db->exec("DELETE FROM requirement_change_requests; DELETE FROM classroom_allocations; DELETE FROM classroom_requests;
               DELETE FROM course_requirements; DELETE FROM lecturer_courses; DELETE FROM course_offerings; DELETE FROM courses;
               DELETE FROM system_settings WHERE setting_key = 'requirements_deadline'");
    $hash = password_hash('bt-pass', PASSWORD_DEFAULT);
    $addUser = $db->prepare("INSERT INTO users (username, password_hash, full_name, email, role_id, department, is_active) VALUES (?, ?, ?, ?, ?, 'SDU-TEK', TRUE) RETURNING user_id");
    $uid = [];
    foreach (['bt_admin' => 1, 'bt_l1' => 2, 'bt_l2' => 2, 'bt_l3' => 2, 'bt_l4' => 2] as $name => $role) {
        $addUser->execute([$name, $hash, 'BT ' . $name, $name . '@buildingtest.invalid', $role]);
        $uid[$name] = (int)$addUser->fetchColumn();
    }
    $sem = 'Autumn-E30';
    $cid = [];
    $courses = ['A' => ['bt_l1', 100], 'B' => ['bt_l2', 150], 'C' => ['bt_l3', 200], 'D' => ['bt_l4', null]];
    foreach ($courses as $key => [$lecturer, $capacity]) {
        $q = $db->prepare("INSERT INTO courses (course_code, course_name, department, credits, term_number, course_type) VALUES (?, ?, 'SDU-TEK', 5, ?, 'Elective') RETURNING course_id");
        $q->execute(['BT-' . $key, 'Building test ' . $key, 1]);
        $cid[$key] = (int)$q->fetchColumn();
        $db->prepare("INSERT INTO course_offerings (course_id, semester, student_capacity) VALUES (?, ?, ?)")->execute([$cid[$key], $sem, $capacity]);
        $db->prepare("INSERT INTO lecturer_courses (user_id, course_id, semester) VALUES (?, ?, ?)")->execute([$uid[$lecturer], $cid[$key], $sem]);
    }

    // App copy + server.
    mkdir($tmpApp);
    foreach (glob($appRoot . '/*.{php,css,html}', GLOB_BRACE) as $file) {
        $content = file_get_contents($file);
        if (in_array(basename($file), ['db.php', 'login.php'], true)) {
            $content = preg_replace('/\$dbname\s*=\s*"[^"]*"/', '$dbname = "' . $testDb . '"', $content);
        }
        file_put_contents($tmpApp . '/' . basename($file), $content);
    }
    $sock = stream_socket_server('tcp://127.0.0.1:0');
    $port = (int)substr(strrchr(stream_socket_get_name($sock, false), ':'), 1);
    fclose($sock);
    $server = proc_open([PHP_BINARY, '-S', "127.0.0.1:$port", '-t', $tmpApp], [1 => ['file', $tmpApp . '/server.log', 'w'], 2 => ['file', $tmpApp . '/server.log', 'a']], $pipes);
    $base = "http://127.0.0.1:$port";
    for ($i = 0; $i < 50 && @file_get_contents($base . '/login.html') === false; $i++) {
        usleep(100000);
    }

    $http = function (string $method, string $path, array $data, array &$jar) use ($base) {
        $headers = ['Content-Type: application/x-www-form-urlencoded'];
        if ($jar) {
            $headers[] = 'Cookie: ' . implode('; ', array_map(fn($k, $v) => "$k=$v", array_keys($jar), $jar));
        }
        $ctx = stream_context_create(['http' => ['method' => $method, 'header' => implode("\r\n", $headers), 'content' => http_build_query($data), 'ignore_errors' => true, 'follow_location' => 0, 'timeout' => 30]]);
        $body = file_get_contents($base . $path, false, $ctx);
        $responseHeaders = function_exists('http_get_last_response_headers') ? http_get_last_response_headers() : $http_response_header;
        foreach ($responseHeaders as $h) {
            if (preg_match('/^Set-Cookie:\s*([^=]+)=([^;]*)/i', $h, $m)) {
                $jar[$m[1]] = $m[2];
            }
        }
        preg_match('/\s(\d{3})\s/', $responseHeaders[0] ?? '', $m);
        return [(int)($m[1] ?? 0), (string)$body];
    };
    $login = function (string $user) use ($http) {
        $jar = [];
        [$code] = $http('POST', '/login.php', ['username' => $user, 'password' => 'bt-pass'], $jar);
        if ($code !== 302) {
            throw new RuntimeException("Login failed for $user (HTTP $code)");
        }
        return $jar;
    };
    $clean = fn(string $body) => !preg_match('/(Fatal error|Warning:|Notice:|Deprecated:|Uncaught)/', $body);
    $csrf = fn(string $body) => preg_match('/name="csrf_token" value="([^"]+)"/', $body, $m) ? html_entity_decode($m[1]) : '';
    $cfp = fn(string $key) => '/course-requirements.php?course_id=' . $cid[$key] . '&semester=' . urlencode($sem);
    $times = json_encode([['day' => 'Monday', 'slot' => 'morning'], ['day' => 'Tuesday', 'slot' => 'afternoon'], ['day' => 'Thursday', 'slot' => 'morning']]);
    $saved = fn(string $key) => $db->query("SELECT preferred_building FROM course_requirements WHERE course_id = {$cid[$key]}")->fetchColumn();
    $roomOption = function (string $body, int $requestId, string $roomNumber) {
        // The room <option> inside the allocation form of one request.
        if (!preg_match('/name="request_id" value="' . $requestId . '".*?<\/form>/s', $body, $form)) return '';
        return preg_match('/<option[^>]*data-room="' . preg_quote($roomNumber, '/') . '"[^>]*>([^<]*)/', $form[0], $m) ? trim(preg_replace('/\s+/', ' ', $m[1])) : '';
    };

    $l = ['A' => $login('bt_l1'), 'B' => $login('bt_l2'), 'C' => $login('bt_l3'), 'D' => $login('bt_l4')];
    $ad = $login('bt_admin');

    // The form.
    [$code, $body] = $http('GET', $cfp('A'), [], $l['A']);
    preg_match('/<select name="preferred_building".*?<\/select>/s', $body, $select);
    preg_match_all('/<option value="([^"]*)"\s*(selected)?/', $select[0] ?? '', $options);
    check($code === 200 && $clean($body) && strpos($body, 'Preferred Building / Area') !== false, 'field is called "Preferred Building / Area"');
    check(array_map('html_entity_decode', $options[1]) === BUILDING_AREAS, 'dropdown offers exactly the 11 options in order', implode(' | ', $options[1]));
    check(($options[2][0] ?? '') === 'selected' && count(array_filter($options[2])) === 1, '"No preference" is the default');
    check(strpos($body, 'name="minimum_capacity"') === false && stripos($body, 'Minimum Classroom Capacity') === false, 'Minimum Classroom Capacity is no longer on the lecturer form');

    // Saving.
    $base = ['action' => 'save_requirements', 'seat_columns' => '2', 'preferred_times' => $times];
    [, $body] = $http('POST', $cfp('A'), $base + ['preferred_building' => 'Mars Base'], $l['A']);
    check(strpos($body, 'Please select a valid preferred building or area.') !== false && $saved('A') === false, 'unknown building rejected, nothing saved');
    [, $body] = $http('POST', $cfp('A'), $base + ['minimum_capacity' => '500'], $l['A']);
    check($saved('A') === 'No preference', 'nothing chosen: saved as "No preference"');
    check($db->query("SELECT minimum_capacity FROM course_requirements WHERE course_id = {$cid['A']}")->fetchColumn() === null, 'a forged minimum_capacity value is ignored (stored as NULL)');
    $http('POST', $cfp('B'), $base + ['preferred_building' => 'SUND – Aksen'], $l['B']);
    check($saved('B') === 'SUND – Aksen', '"SUND – Aksen" saved exactly');
    $http('POST', $cfp('C'), $base + ['preferred_building' => 'Mærsk 1'], $l['C']);
    check($saved('C') === 'Mærsk 1', '"Mærsk 1" saved exactly');
    $http('POST', $cfp('D'), $base + ['preferred_building' => 'Gydehutten'], $l['D']);
    check($saved('D') === 'Gydehutten', '"Gydehutten" saved (course with no capacity or equipment requirements)');
    foreach (['A', 'B', 'C', 'D'] as $key) {
        $http('POST', $cfp($key), ['action' => 'submit_classroom_request'], $l[$key]);
    }
    $rid = [];
    foreach ($db->query("SELECT course_id, request_id FROM classroom_requests") as $row) {
        $rid[array_search((int)$row['course_id'], $cid, true)] = (int)$row['request_id'];
    }
    check(count($rid) === 4, 'four classroom requests submitted');

    // Lecturer views.
    [$code, $body] = $http('GET', '/my-requests.php', [], $l['B']);
    check($code === 200 && $clean($body) && strpos($body, 'Building / area: SUND – Aksen') !== false, 'My Requests shows the chosen building / area');
    [$code, $body] = $http('GET', '/my-courses.php?semester=' . urlencode($sem), [], $l['C']);
    check($code === 200 && $clean($body) && preg_match('/Preferred Building \/ Area<\/div><div class="req-value">Mærsk 1</', $body), 'My Courses shows "Preferred Building / Area: Mærsk 1"');
    check(preg_match('/Course Capacity<\/div><div class="req-value">200 students</', $body) && strpos($body, 'Minimum Capacity') === false, 'My Courses shows "Course Capacity: 200 students" instead of Minimum Capacity');

    // Planner view and matching.
    [$code, $body] = $http('GET', '/admin-classroom-requests.php', [], $ad);
    check($code === 200 && $clean($body), 'planner classroom requests page loads');
    check(strpos($body, '<strong>Preferred building / area</strong>SUND – Aksen') !== false, 'planner sees "Preferred building / area: SUND – Aksen"');
    check(preg_match('/<strong>Preferred building \/ area<\/strong>Mærsk 1<br><span class="small">No classroom is registered in this building or area yet/u', $body) === 1, 'planner is told no classroom is registered in "Mærsk 1"');
    check(strpos($body, '<strong>Preferred building / area</strong>No preference') !== false, '"No preference" shown for course A');
    check(strpos($body, '<strong>Course capacity</strong>150 students') !== false && strpos($body, 'Minimum: ') === false, 'planner sees the course capacity, no "Minimum: 0"');
    $inArea = $roomOption($body, $rid['B'], $aksenRoom['room_number']);
    $outside = $roomOption($body, $rid['B'], $otherRoom['room_number']);
    check(strpos($inArea, '100% match') !== false, "room in SUND – Aksen ranks as full match: $inArea");
    check($outside !== '' && strpos($outside, '50% match') !== false, "room elsewhere is still offered as an alternative: $outside");
    $noPref = $roomOption($body, $rid['A'], $otherRoom['room_number']);
    check(strpos($noPref, '100% match') !== false, "\"No preference\" does not lower any room's match: $noPref");
    $dOption = $roomOption($body, $rid['D'], $aksenRoom['room_number']);
    check($dOption !== '', 'course with only a building preference still gets rooms outside that building: ' . ($dOption ?: 'none offered'));

    // Allocation outside the preferred area is allowed.
    $post = ['csrf_token' => $csrf($body), 'action' => 'allocate_request', 'admin_notes' => 'test', 'preferred_index' => 0];
    $alloc = fn(string $key) => $db->query("SELECT classroom_id FROM classroom_allocations WHERE course_id = {$cid[$key]}")->fetchColumn();
    $http('POST', '/admin-classroom-requests.php', $post + ['request_id' => $rid['D'], 'classroom_id' => $aksenRoom['classroom_id']], $ad);
    check((int)$alloc('D') === (int)$aksenRoom['classroom_id'], 'Gydehutten preference, allocated in SUND – Aksen (0% building match no longer blocks)');
    $http('POST', '/admin-classroom-requests.php', ['request_id' => $rid['B'], 'classroom_id' => $otherRoom['classroom_id'], 'preferred_index' => 1] + $post, $ad);
    check((int)$alloc('B') === (int)$otherRoom['classroom_id'], 'SUND – Aksen preference, alternative room allocated');
    $small = $db->query("SELECT classroom_id FROM classrooms WHERE is_active AND capacity < 200 ORDER BY capacity LIMIT 1")->fetchColumn();
    if ($small) {
        [, $body] = $http('POST', '/admin-classroom-requests.php', $post + ['request_id' => $rid['C'], 'classroom_id' => $small], $ad);
        check(strpos($body, 'at least 50% of the capacity and equipment requirements') !== false && $alloc('C') === false, 'capacity rule still applies: too small a room is refused');
    }

    // Change request page shows the preference too.
    $http('POST', $cfp('B'), ['action' => 'request_change', 'request_type' => 'Classroom change', 'reason' => 'Prefer a room in Aksen'], $l['B']);
    [$code, $body] = $http('GET', '/admin-change-requests.php', [], $ad);
    check($code === 200 && $clean($body) && strpos($body, 'Preferred building / area: SUND – Aksen') !== false, 'change request page shows the building / area');
    $changeId = (int)$db->query("SELECT request_id FROM requirement_change_requests WHERE course_id = {$cid['B']}")->fetchColumn();
    [, $body] = $http('POST', '/admin-change-requests.php', ['csrf_token' => $csrf($body), 'action' => 'approve_classroom_change', 'request_id' => $changeId, 'classroom_id' => $aksenRoom['classroom_id'], 'time_index' => 0, 'admin_response' => 'ok'], $ad);
    preg_match('/class="[^"]*(?:alert|message)[^"]*"[^>]*>(.*?)<\/div>/s', $body, $flash);
    check((int)$alloc('B') === (int)$aksenRoom['classroom_id'], 'classroom change into the preferred area approved', trim(strip_tags($flash[1] ?? substr(strip_tags($body), 0, 300))));

    $log = (string)@file_get_contents($tmpApp . '/server.log');
    check(!preg_match('/PHP (Fatal|Warning|Notice|Deprecated)/', $log), 'no PHP errors in the server log', substr($log, 0, 400));
} catch (Throwable $e) {
    check(false, 'end-to-end run', get_class($e) . ': ' . $e->getMessage());
} finally {
    if (is_resource($server)) {
        $status = proc_get_status($server);
        strncasecmp(PHP_OS, 'WIN', 3) === 0 ? exec('taskkill /F /T /PID ' . (int)$status['pid'] . ' 2>NUL') : proc_terminate($server);
        proc_close($server);
    }
    if (is_dir($tmpApp)) {
        array_map('unlink', glob($tmpApp . '/*'));
        rmdir($tmpApp);
    }
    $db = null;
    if ($root) {
        $root->exec("DROP DATABASE IF EXISTS $testDb WITH (FORCE)");
    }
}

finish();
