<?php
session_name("SDU_ADMIN_SESSION");
session_start();
require_once "db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
    header("Location: login.php");
    exit;
}

if (empty($_SESSION['csrf_classroom_equipment'])) {
    $_SESSION['csrf_classroom_equipment'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_classroom_equipment'];

/* Yes/no equipment the planner can record per room (column => label). Projector is a count. */
$equipmentFields = [
    'has_whiteboard' => 'Whiteboard',
    'has_smartboard' => 'Smartboard',
    'has_blackboard' => 'Blackboard',
    'video_conferencing' => 'Video conferencing',
    'has_microphone' => 'Microphone',
    'has_document_camera' => 'Document camera',
    'has_lecture_recording' => 'Lecture recording',
    'has_windows' => 'Windows (daylight)',
    'is_wheelchair_accessible' => 'Wheelchair access',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_equipment') {
    $savedRoomId = filter_input(INPUT_POST, 'classroom_id', FILTER_VALIDATE_INT);
    $projectors = filter_input(INPUT_POST, 'projector_count', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 20]]);
    if (!hash_equals($csrfToken, (string)($_POST['csrf_token'] ?? ''))) {
        $_SESSION['classroom_equipment_message'] = ['error', 'The form expired. Please refresh the page and try again.'];
    } elseif (!$savedRoomId || $projectors === false || $projectors === null) {
        $_SESSION['classroom_equipment_message'] = ['error', 'Please enter a projector count between 0 and 20.'];
    } else {
        $sets = ['projector_count = ?'];
        $values = [$projectors];
        foreach ($equipmentFields as $column => $label) {
            $sets[] = $column . ' = ?';
            $values[] = !empty($_POST[$column]) ? 'true' : 'false';
        }
        $values[] = $savedRoomId;
        try {
            $update = $pdo->prepare('UPDATE classrooms SET ' . implode(', ', $sets) . ' WHERE classroom_id = ?');
            $update->execute($values);
            $_SESSION['classroom_equipment_message'] = $update->rowCount() === 1
                ? ['success', 'Classroom equipment saved.']
                : ['error', 'The classroom could not be found.'];
        } catch (PDOException $e) {
            $_SESSION['classroom_equipment_message'] = ['error', 'The equipment could not be saved. Please try again.'];
        }
    }
    header('Location: admin-all-classrooms.php?room=' . (int)$savedRoomId);
    exit;
}
$equipmentMessage = $_SESSION['classroom_equipment_message'] ?? null;
unset($_SESSION['classroom_equipment_message']);

$classrooms = [];
$buildings = [];
$classroomLoadError = false;

try {
    $stmt = $pdo->query("SELECT classroom_id, room_number, building_name, campus, capacity, projector_count,
                                " . implode(', ', array_keys($equipmentFields)) . "
                         FROM classrooms
                         WHERE is_active = TRUE
                         ORDER BY building_name, room_number");
    $classrooms = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($classrooms as $classroom) {
        $building = trim((string)($classroom['building_name'] ?? ''));
        if ($building !== '') {
            $buildings[$building] = $building;
        }
    }
    natcasesort($buildings);
} catch (PDOException $e) {
    $classroomLoadError = true;
}

$semesterOptions = [];
$classroomAllocations = [];
$allocationLoadError = false;
try {
    $semesterStmt = $pdo->query("
        SELECT semester FROM public.classroom_allocations
        WHERE semester IS NOT NULL AND trim(semester) <> ''
        UNION
        SELECT semester FROM public.course_offerings
        WHERE semester IS NOT NULL AND trim(semester) <> ''
        ORDER BY semester DESC
    ");
    $semesterOptions = $semesterStmt->fetchAll(PDO::FETCH_COLUMN);

    $allocationStmt = $pdo->query("
        SELECT ca.classroom_id, ca.semester, ca.day, ca.slot,
               c.course_code, c.course_name,
               COALESCE(request_lecturer.full_name, assigned_lecturer.full_name, '') AS lecturer_name
        FROM public.classroom_allocations ca
        LEFT JOIN public.courses c ON c.course_id = ca.course_id
        LEFT JOIN public.classroom_requests cr ON cr.request_id = ca.request_id
        LEFT JOIN public.users request_lecturer ON request_lecturer.user_id = cr.user_id
        LEFT JOIN LATERAL (
            SELECT u.full_name
            FROM public.lecturer_courses lc
            JOIN public.users u ON u.user_id = lc.user_id
            WHERE lc.course_id = ca.course_id
              AND LOWER(lc.semester) = LOWER(ca.semester)
            ORDER BY u.full_name
            LIMIT 1
        ) assigned_lecturer ON TRUE
        ORDER BY ca.semester, ca.day, ca.slot
    ");
    $classroomAllocations = $allocationStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $allocationLoadError = true;
}

$adminName = $_SESSION['full_name'] ?? 'Administrator';
function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>All Classrooms - SDU Timetable System</title>
<style>
*{box-sizing:border-box}body{margin:0;font-family:Arial,sans-serif;background:#f4f6f9;color:#333}
.sidebar{width:240px;height:100vh;position:fixed;top:0;left:0;background:#183153;color:white;padding:25px 15px;overflow-y:auto}
.sidebar h2{font-size:20px;margin-bottom:30px;text-align:center}.nav{display:block;padding:13px 15px;margin-bottom:8px;color:white;text-decoration:none;border-radius:6px}
.nav:hover,.nav.active{background:#294b75}.main{margin-left:240px;padding:30px}
.topbar{background:white;padding:20px 25px;border-radius:8px;margin-bottom:25px;box-shadow:0 2px 6px rgba(0,0,0,.05)}
.topbar h1{margin:0 0 8px;font-size:26px}.topbar p{margin:0;color:#666}
.classroom-section{background:#fff;padding:25px;border-radius:8px;box-shadow:0 2px 6px rgba(0,0,0,.05)}
.classroom-section h2{margin:0 0 8px;color:#183153;font-size:22px}.section-description{margin:0 0 20px;color:#666;line-height:1.5}
.classroom-filters{display:grid;grid-template-columns:minmax(190px,260px) minmax(220px,1fr);gap:16px;margin-bottom:20px;align-items:end}
.filter-field label{display:block;font-weight:bold;font-size:14px;margin-bottom:7px;color:#34445a}
.filter-field select,.filter-field input{width:100%;padding:11px 12px;border:1px solid #cbd3dd;border-radius:6px;background:#fff;font-size:15px;color:#333}
.filter-field select:focus,.filter-field input:focus{outline:2px solid #9db9dc;border-color:#294b75}
.classroom-results-info{font-size:14px;color:#666;margin:0 0 14px}
.classroom-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:12px}
.classroom-button{display:flex;flex-direction:column;align-items:flex-start;justify-content:center;min-height:76px;padding:14px;background:#f7f9fc;border:1px solid #d7e0eb;border-radius:7px;color:#183153;text-align:left;cursor:pointer;transition:background .15s,border-color .15s,transform .15s}
.classroom-button:hover{background:#eaf1f9;border-color:#7899c1;transform:translateY(-1px)}
/* Ensure filtered classroom buttons are actually hidden; display:flex otherwise overrides the browser's hidden styling. */
.classroom-button[hidden]{display:none!important}
.classroom-button:focus-visible{outline:3px solid #8eb2df;outline-offset:2px}
.classroom-room{font-size:16px;font-weight:bold}.classroom-building{font-size:12px;color:#68788b;margin-top:6px}
.empty-classrooms{padding:18px;background:#f7f9fc;border-radius:6px;color:#666;text-align:center}
.alert-error{padding:14px;background:#fff0f0;color:#8a2626;border-radius:6px;margin-bottom:15px}
.back-link{display:inline-block;margin-bottom:18px;color:#183153;text-decoration:none;font-weight:bold}.back-link:hover{text-decoration:underline}
/* Read-only classroom occupancy timetable popup */
.classroom-modal{position:fixed;inset:0;background:rgba(15,28,45,.62);display:none;align-items:center;justify-content:center;padding:18px;z-index:1000}
.classroom-modal.open{display:flex}
.classroom-modal-panel{width:min(1050px,100%);max-height:92vh;overflow:auto;background:#fff;border-radius:12px;box-shadow:0 18px 60px rgba(0,0,0,.28);padding:24px}
.classroom-modal-header{display:flex;justify-content:space-between;align-items:flex-start;gap:18px;margin-bottom:18px}
.classroom-modal-header h2{margin:0 0 6px;color:#183153;font-size:23px}
.classroom-modal-header p{margin:0;color:#667085;font-size:14px}
.modal-close{border:0;background:#eef2f7;color:#26384f;border-radius:8px;width:38px;height:38px;font-size:24px;cursor:pointer;flex-shrink:0}
.modal-semester-row{display:flex;align-items:center;gap:12px;margin:16px 0 18px;flex-wrap:wrap}
.modal-semester-row label{font-weight:700;color:#34445a}
.modal-semester-row select{min-width:180px;padding:10px 12px;border:1px solid #cbd3dd;border-radius:6px;background:#fff;font-size:14px}
.occupancy-grid{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:8px}
.occupancy-day{border:1px solid #d8e4e8;border-radius:9px;overflow:hidden;min-width:0;background:#fff}
.occupancy-day h3{background:#eef4f8;text-align:center;margin:0;padding:11px 4px;font-size:14px;color:#30445c}
.occupancy-slot{display:flex;flex-direction:column;justify-content:center;min-height:115px;margin:7px;padding:10px 7px;background:#f3f6f7;color:#30454b;border:1px solid #d8e1e4;border-radius:7px;font-size:12px;line-height:1.35;text-align:center;overflow-wrap:anywhere}
.occupancy-slot .slot-time{font-size:11px;font-weight:700;margin-bottom:7px}
.occupancy-slot.occupied{background:#c62828;color:#fff;border-color:#a91f1f}
.occupancy-slot .slot-course{font-weight:700;font-size:13px}
.occupancy-slot .slot-course-name{font-size:11px;margin-top:4px}
.occupancy-slot .slot-lecturer{font-size:10px;margin-top:6px;opacity:.95}
.occupancy-slot.available{background:#f3f6f7;color:#52616e}
.occupancy-summary{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin-top:20px}
.occupancy-stat{background:#f7f9fc;border:1px solid #e1e8f0;border-radius:8px;padding:15px}
.occupancy-stat .stat-label{font-size:12px;color:#64748b;margin-bottom:7px}
.occupancy-stat .stat-value{font-size:23px;font-weight:700;color:#183153}
.occupancy-legend{display:flex;gap:16px;align-items:center;margin-top:14px;font-size:12px;color:#64748b;flex-wrap:wrap}
.legend-item{display:flex;align-items:center;gap:7px}
.legend-swatch{width:14px;height:14px;border-radius:3px;background:#c62828}
.legend-swatch.available{background:#f3f6f7;border:1px solid #d8e1e4}
.occupancy-note{font-size:12px;color:#64748b;margin-top:12px;line-height:1.5}
.equipment-panel{margin-top:22px;padding-top:18px;border-top:1px solid #e1e8f0}
.equipment-panel h3{margin:0 0 6px;color:#183153;font-size:18px}
.equipment-panel p{margin:0 0 14px;color:#64748b;font-size:13px;line-height:1.5}
.equipment-options{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:10px}
.equipment-options label{display:flex;align-items:center;gap:9px;padding:10px 12px;background:#f7f9fc;border:1px solid #e1e8f0;border-radius:7px;font-size:14px;color:#26384f;cursor:pointer}
.equipment-options input[type=number]{width:70px;padding:6px 8px;border:1px solid #cbd3dd;border-radius:6px}
.equipment-actions{display:flex;justify-content:flex-end;margin-top:14px}
.equipment-actions button{background:#183153;color:#fff;border:0;border-radius:7px;padding:11px 18px;font-weight:700;cursor:pointer}
.alert-success{padding:14px;background:#edf8f1;color:#1f6b3c;border-radius:6px;margin-bottom:15px}
@media(max-width:850px){.occupancy-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:520px){.classroom-modal-panel{padding:16px}.occupancy-grid{grid-template-columns:1fr}.occupancy-summary{grid-template-columns:1fr}.occupancy-slot{min-height:85px}}
@media(max-width:700px){.sidebar{width:100%;height:auto;position:relative}.main{margin-left:0;padding:15px}.classroom-filters{grid-template-columns:1fr}}
</style>
</head>
<body>
<?php include __DIR__ . '/admin-sidebar.php'; ?>
<div class="main">
    <a class="back-link" href="admin_dashboard.php">← Back to Dashboard</a>
    <div class="topbar">
        <h1>All Classrooms</h1>
        <p>Welcome, <?php echo e($adminName); ?>. Browse classrooms by building or search for a room.</p>
    </div>
    <section class="classroom-section">
        <h2>Classroom Directory</h2>
        <p class="section-description">Choose a building or type a classroom number/name. Click a classroom to see its occupancy and to record its equipment, which is used to match lecturers' requirements.</p>
        <?php if ($equipmentMessage): ?>
            <div class="alert-<?php echo $equipmentMessage[0] === 'success' ? 'success' : 'error'; ?>"><?php echo e($equipmentMessage[1]); ?></div>
        <?php endif; ?>
        <?php if ($classroomLoadError): ?>
            <div class="alert-error">Classroom list could not be loaded. Please check the classrooms table and database connection.</div>
        <?php else: ?>
            <div class="classroom-filters">
                <div class="filter-field">
                    <label for="buildingFilter">Building</label>
                    <select id="buildingFilter">
                        <option value="">All Buildings</option>
                        <?php foreach ($buildings as $building): ?>
                            <option value="<?php echo e($building); ?>"><?php echo e($building); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-field">
                    <label for="classroomSearch">Search Classroom</label>
                    <input type="search" id="classroomSearch" list="classroomSuggestions" placeholder="Type a room number or building..." autocomplete="off">
                    <datalist id="classroomSuggestions">
                        <?php foreach ($classrooms as $classroom): ?>
                            <option value="<?php echo e($classroom['room_number'] ?? ''); ?>"></option>
                        <?php endforeach; ?>
                    </datalist>
                </div>
            </div>
            <p class="classroom-results-info" id="classroomResultsInfo" aria-live="polite"></p>
            <div class="classroom-grid" id="classroomGrid">
                <?php foreach ($classrooms as $classroom):
                    $room = trim((string)($classroom['room_number'] ?? ''));
                    $building = trim((string)($classroom['building_name'] ?? ''));
                    $campus = trim((string)($classroom['campus'] ?? ''));
                    $searchText = strtolower($room . ' ' . $building . ' ' . $campus);
                ?>
                    <button type="button" class="classroom-button"
                            data-classroom-id="<?php echo (int)$classroom['classroom_id']; ?>"
                            data-room-number="<?php echo e($room); ?>"
                            data-building="<?php echo e($building); ?>"
                            data-search="<?php echo e($searchText); ?>"
                            data-equipment="<?php echo e(json_encode(['projector_count' => (int)($classroom['projector_count'] ?? 0)] + array_map(fn($c) => !empty($classroom[$c]), array_combine(array_keys($equipmentFields), array_keys($equipmentFields))))); ?>"
                            aria-label="Classroom <?php echo e($room); ?> in <?php echo e($building); ?>">
                        <span class="classroom-room"><?php echo e($room !== '' ? $room : 'Unnamed room'); ?></span>
                        <span class="classroom-building"><?php echo e($building !== '' ? $building : 'Building not specified'); ?><?php echo $campus !== '' ? ' · ' . e($campus) : ''; ?></span>
                    </button>
                <?php endforeach; ?>
            </div>
            <div class="empty-classrooms" id="noClassroomsMessage" hidden>No classrooms match your selected building and search.</div>
        <?php endif; ?>
    </section>
</div>

<div class="classroom-modal" id="classroomOccupancyModal" role="dialog" aria-modal="true" aria-labelledby="occupancyModalTitle">
    <div class="classroom-modal-panel">
        <div class="classroom-modal-header">
            <div>
                <h2 id="occupancyModalTitle">Classroom Timetable</h2>
                <p id="occupancyModalSubtitle">Occupied and available time slots</p>
            </div>
            <button type="button" class="modal-close" id="closeOccupancyModal" aria-label="Close timetable">&times;</button>
        </div>
        <div class="modal-semester-row">
            <label for="occupancySemester">Semester</label>
            <select id="occupancySemester">
                <?php foreach ($semesterOptions as $semesterOption): ?>
                    <option value="<?php echo e($semesterOption); ?>"><?php echo e($semesterOption); ?></option>
                <?php endforeach; ?>
                <?php if (!$semesterOptions): ?><option value="">No semesters found</option><?php endif; ?>
            </select>
        </div>
        <?php if ($allocationLoadError): ?>
            <div class="alert-error">Classroom allocation details could not be loaded. Please check the allocation tables.</div>
        <?php endif; ?>
        <div class="occupancy-grid" id="occupancyGrid"></div>
        <div class="occupancy-summary">
            <div class="occupancy-stat"><div class="stat-label">Occupied hours / week</div><div class="stat-value" id="occupiedHoursValue">0 / 40</div></div>
            <div class="occupancy-stat"><div class="stat-label">Available hours / week</div><div class="stat-value" id="availableHoursValue">40</div></div>
            <div class="occupancy-stat"><div class="stat-label">Occupancy</div><div class="stat-value" id="occupancyPercentValue">0%</div></div>
        </div>
        <div class="occupancy-legend">
            <span class="legend-item"><span class="legend-swatch"></span>Occupied</span>
            <span class="legend-item"><span class="legend-swatch available"></span>Available</span>
        </div>
        <p class="occupancy-note">Each slot represents 4 hours (08:00–12:00 or 12:00–16:00), Monday to Friday. Occupancy is calculated from saved classroom allocations for the selected semester.</p>
        <form class="equipment-panel" method="post" action="admin-all-classrooms.php" id="equipmentForm">
            <h3>Classroom equipment</h3>
            <p>Tick what this room has. Lecturers' required equipment is matched against this list when classrooms are suggested and allocated.</p>
            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
            <input type="hidden" name="action" value="save_equipment">
            <input type="hidden" name="classroom_id" id="equipmentClassroomId" value="">
            <div class="equipment-options">
                <label>Projectors <input type="number" name="projector_count" id="equipment-projector_count" min="0" max="20" step="1" value="0" required></label>
                <?php foreach ($equipmentFields as $column => $label): ?>
                    <label><input type="checkbox" name="<?php echo e($column); ?>" id="equipment-<?php echo e($column); ?>" value="1"> <?php echo e($label); ?></label>
                <?php endforeach; ?>
            </div>
            <div class="equipment-actions"><button type="submit">Save equipment</button></div>
        </form>
    </div>
</div>
<script type="application/json" id="classroomAllocationData"><?php
echo json_encode($classroomAllocations, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
?></script>
<script>
(function () {
    const buildingFilter = document.getElementById('buildingFilter');
    const searchInput = document.getElementById('classroomSearch');
    const classroomGrid = document.getElementById('classroomGrid');
    const resultsInfo = document.getElementById('classroomResultsInfo');
    const noResults = document.getElementById('noClassroomsMessage');
    if (!buildingFilter || !searchInput || !classroomGrid) return;

    const classroomButtons = Array.from(classroomGrid.querySelectorAll('.classroom-button'));
    function filterClassrooms() {
        const selectedBuilding = buildingFilter.value.trim().toLowerCase();
        const searchTerm = searchInput.value.trim().toLowerCase();
        let visibleCount = 0;
        classroomButtons.forEach(function (button) {
            const building = (button.dataset.building || '').toLowerCase();
            const searchData = (button.dataset.search || '').toLowerCase();
            // When searching, search across every building and ignore the selected building.
            // The building dropdown filters the list only when the search box is empty.
            const show = searchTerm !== ''
                      ? searchData.includes(searchTerm)
                      : (selectedBuilding === '' || building === selectedBuilding);
            button.hidden = !show;
            if (show) visibleCount++;
        });
        resultsInfo.textContent = visibleCount + (visibleCount === 1 ? ' classroom found' : ' classrooms found');
        noResults.hidden = visibleCount !== 0;
    }
    buildingFilter.addEventListener('change', filterClassrooms);
    searchInput.addEventListener('input', filterClassrooms);
    const occupancyModal = document.getElementById('classroomOccupancyModal');
    const closeOccupancyButton = document.getElementById('closeOccupancyModal');
    const occupancyTitle = document.getElementById('occupancyModalTitle');
    const occupancySubtitle = document.getElementById('occupancyModalSubtitle');
    const occupancySemester = document.getElementById('occupancySemester');
    const occupancyGrid = document.getElementById('occupancyGrid');
    const occupiedHoursValue = document.getElementById('occupiedHoursValue');
    const availableHoursValue = document.getElementById('availableHoursValue');
    const occupancyPercentValue = document.getElementById('occupancyPercentValue');
    let allocationData = [];
    try {
        const allocationDataElement = document.getElementById('classroomAllocationData');
        allocationData = allocationDataElement ? JSON.parse(allocationDataElement.textContent || '[]') : [];
    } catch (error) {
        allocationData = [];
    }

    const days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
    const slots = [
        { value: 'morning', label: '08:00–12:00' },
        { value: 'afternoon', label: '12:00–16:00' }
    ];
    let selectedClassroomId = null;

    function renderOccupancyTimetable() {
        if (!occupancyGrid || selectedClassroomId === null) return;
        const semester = occupancySemester ? occupancySemester.value : '';
        const roomAllocations = allocationData.filter(function (item) {
            return String(item.classroom_id) === String(selectedClassroomId)
                && String(item.semester || '').toLowerCase() === semester.toLowerCase();
        });

        occupancyGrid.innerHTML = '';
        let occupiedSlots = 0;
        days.forEach(function (day) {
            const dayColumn = document.createElement('div');
            dayColumn.className = 'occupancy-day';
            const heading = document.createElement('h3');
            heading.textContent = day;
            dayColumn.appendChild(heading);

            slots.forEach(function (slot) {
                const allocation = roomAllocations.find(function (item) {
                    return item.day === day && item.slot === slot.value;
                });
                const slotBox = document.createElement('div');
                slotBox.className = 'occupancy-slot ' + (allocation ? 'occupied' : 'available');

                const time = document.createElement('div');
                time.className = 'slot-time';
                time.textContent = slot.label;
                slotBox.appendChild(time);

                if (allocation) {
                    occupiedSlots++;
                    const code = document.createElement('div');
                    code.className = 'slot-course';
                    code.textContent = allocation.course_code || 'Course allocated';
                    slotBox.appendChild(code);
                    if (allocation.course_name) {
                        const name = document.createElement('div');
                        name.className = 'slot-course-name';
                        name.textContent = allocation.course_name;
                        slotBox.appendChild(name);
                    }
                    if (allocation.lecturer_name) {
                        const lecturer = document.createElement('div');
                        lecturer.className = 'slot-lecturer';
                        lecturer.textContent = allocation.lecturer_name;
                        slotBox.appendChild(lecturer);
                    }
                } else {
                    const available = document.createElement('div');
                    available.textContent = 'Available';
                    slotBox.appendChild(available);
                }
                dayColumn.appendChild(slotBox);
            });
            occupancyGrid.appendChild(dayColumn);
        });

        const occupiedHours = occupiedSlots * 4;
        const totalHours = 40;
        occupiedHoursValue.textContent = occupiedHours + ' / ' + totalHours;
        availableHoursValue.textContent = String(totalHours - occupiedHours);
        occupancyPercentValue.textContent = Math.round(occupiedHours / totalHours * 100) + '%';
    }

    function openOccupancyModal(button) {
        selectedClassroomId = button.dataset.classroomId;
        const roomNumber = button.dataset.roomNumber || 'Classroom';
        const building = button.dataset.building || '';
        occupancyTitle.textContent = 'Classroom ' + roomNumber;
        occupancySubtitle.textContent = building ? building + ' · Classroom occupancy timetable' : 'Classroom occupancy timetable';
        renderOccupancyTimetable();
        fillEquipmentForm(button);
        occupancyModal.classList.add('open');
        document.body.style.overflow = 'hidden';
        closeOccupancyButton.focus();
    }

    // Show the clicked room's saved equipment in the form.
    function fillEquipmentForm(button) {
        let equipment = {};
        try { equipment = JSON.parse(button.dataset.equipment || '{}'); } catch (error) { equipment = {}; }
        document.getElementById('equipmentClassroomId').value = button.dataset.classroomId;
        Object.keys(equipment).forEach(function (column) {
            const field = document.getElementById('equipment-' + column);
            if (!field) return;
            if (field.type === 'checkbox') field.checked = Boolean(equipment[column]);
            else field.value = equipment[column];
        });
    }

    function closeOccupancyModal() {
        occupancyModal.classList.remove('open');
        document.body.style.overflow = '';
    }

    classroomButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            openOccupancyModal(button);
        });
    });
    // After saving equipment, reopen the same room so the result is visible.
    const reopenRoom = new URLSearchParams(window.location.search).get('room');
    if (reopenRoom) {
        const reopenButton = Array.from(classroomButtons).find(function (b) { return b.dataset.classroomId === reopenRoom; });
        if (reopenButton) openOccupancyModal(reopenButton);
    }
    if (closeOccupancyButton) closeOccupancyButton.addEventListener('click', closeOccupancyModal);
    if (occupancyModal) {
        occupancyModal.addEventListener('click', function (event) {
            if (event.target === occupancyModal) closeOccupancyModal();
        });
    }
    if (occupancySemester) occupancySemester.addEventListener('change', renderOccupancyTimetable);
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && occupancyModal && occupancyModal.classList.contains('open')) closeOccupancyModal();
    });
    filterClassrooms();
})();
</script>
</body>
</html>
