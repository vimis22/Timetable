<?php
/**
 * @var string   $adminName
 * @var array[]  $classrooms
 * @var string[] $buildings
 * @var bool     $classroomLoadError
 * @var string[] $semesterOptions
 * @var array[]  $classroomAllocations  Embedded as JSON for the occupancy modal.
 * @var bool     $allocationLoadError
 */
use App\Core\View;

View::partial('layouts/header', [
    'title' => 'All Classrooms - SDU Timetable System',
    'styles' => ['assets/css/pages/admin-all-classrooms.css', 'assets/css/admin-sidebar.css'],
]);
View::partial('partials/admin-sidebar');
?>
<div class="main">
    <a class="back-link" href="admin_dashboard.php">← Back to Dashboard</a>
    <div class="topbar">
        <h1>All Classrooms</h1>
        <p>Welcome, <?= e($adminName) ?>. Browse classrooms by building or search for a room.</p>
    </div>
    <section class="classroom-section">
        <h2>Classroom Directory</h2>
        <p class="section-description">Choose a building or type a classroom number/name. Clickable classroom buttons are ready; their action will be added later.</p>
        <?php if ($classroomLoadError): ?>
            <div class="alert-error">Classroom list could not be loaded. Please check the classrooms table and database connection.</div>
        <?php else: ?>
            <div class="classroom-filters">
                <div class="filter-field">
                    <label for="buildingFilter">Building</label>
                    <select id="buildingFilter">
                        <option value="">All Buildings</option>
                        <?php foreach ($buildings as $building): ?>
                            <option value="<?= e($building) ?>"><?= e($building) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-field">
                    <label for="classroomSearch">Search Classroom</label>
                    <input type="search" id="classroomSearch" list="classroomSuggestions" placeholder="Type a room number or building..." autocomplete="off">
                    <datalist id="classroomSuggestions">
                        <?php foreach ($classrooms as $classroom): ?>
                            <option value="<?= e($classroom['room_number'] ?? '') ?>"></option>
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
                            data-classroom-id="<?= (int)$classroom['classroom_id'] ?>"
                            data-room-number="<?= e($room) ?>"
                            data-building="<?= e($building) ?>"
                            data-search="<?= e($searchText) ?>"
                            aria-label="Classroom <?= e($room) ?> in <?= e($building) ?>">
                        <span class="classroom-room"><?= e($room !== '' ? $room : 'Unnamed room') ?></span>
                        <span class="classroom-building"><?= e($building !== '' ? $building : 'Building not specified') ?><?= $campus !== '' ? ' · ' . e($campus) : '' ?></span>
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
                    <option value="<?= e($semesterOption) ?>"><?= e($semesterOption) ?></option>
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
    </div>
</div>
<script type="application/json" id="classroomAllocationData"><?= json_encode($classroomAllocations, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?></script>
<?php View::partial('layouts/footer', ['scripts' => ['assets/js/pages/admin-all-classrooms.js']]); ?>
