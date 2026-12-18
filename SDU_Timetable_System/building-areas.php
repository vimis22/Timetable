<?php
/*
 * Preferred building / area options for SDU Campus Odense, shared by the
 * lecturer's course requirements form and the planner's allocation pages.
 *
 * The preference is used to rank classrooms. It never blocks a planner from
 * allocating a room in another building. A room only counts as being in an
 * area when its registered building name (classrooms.building_name) is that
 * area; rooms are never assigned to an area by guessing.
 */

const NO_BUILDING_PREFERENCE = 'No preference';

const BUILDING_AREAS = [
    NO_BUILDING_PREFERENCE,
    'Main Building – Campusvej',
    'TEK Building',
    'Mærsk 1',
    'Mærsk 2',
    'Gydehutten',
    'Stenten',
    'Agrene',
    'SUND – Aksen',
    'Pavilion 2',
    'Pavilion 3',
];

/* Compare names regardless of case, dash style (- – —) and spacing: "SUND - Aksen" equals "SUND – Aksen". */
function normalizeBuildingName(?string $name): string
{
    $name = mb_strtolower(trim((string)$name), 'UTF-8');
    $name = str_replace(['–', '—', '‐', '‒', '−'], '-', $name);
    $name = preg_replace('/\s*-\s*/u', '-', $name);
    return preg_replace('/\s+/u', ' ', $name);
}

/* True when a real building/area was chosen (not empty, "No preference" or the older "Any building"). */
function hasBuildingPreference(?string $preference): bool
{
    $normalized = normalizeBuildingName($preference);
    return $normalized !== '' && !in_array($normalized, ['no preference', 'any building'], true);
}

/* True when the room's registered building is the preferred building/area. */
function roomInBuildingArea(?string $roomBuilding, ?string $preference): bool
{
    return hasBuildingPreference($preference)
        && normalizeBuildingName($roomBuilding) === normalizeBuildingName($preference);
}

/* Text shown to lecturers and planners. */
function buildingPreferenceText(?string $preference): string
{
    return hasBuildingPreference($preference) ? trim((string)$preference) : NO_BUILDING_PREFERENCE;
}

/* Number of active classrooms registered in the preferred area (0 = none registered yet). */
function activeRoomsInBuildingArea(array $activeRooms, ?string $preference): int
{
    $count = 0;
    foreach ($activeRooms as $room) {
        if (roomInBuildingArea($room['building_name'] ?? '', $preference)) {
            $count++;
        }
    }
    return $count;
}
