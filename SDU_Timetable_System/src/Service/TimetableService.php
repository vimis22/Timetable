<?php

namespace App\Service;

use App\Support\Schedule;

/**
 * Turns allocated sessions into the weekly grid used by the lecturer timetable.
 */
class TimetableService
{
    /** Hourly rows shown in the grid. */
    public const HOURS = [
        ['08:00', '09:00'],
        ['09:00', '10:00'],
        ['10:00', '11:00'],
        ['11:00', '12:00'],
        ['12:00', '13:00'],
        ['13:00', '14:00'],
        ['14:00', '15:00'],
        ['15:00', '16:00'],
    ];

    /** Number of hourly rows one session spans. */
    public const SESSION_ROWS = 4;

    /** First hourly row and start/end time of each slot. */
    private const SLOT_ROWS = [
        'morning' => [0, '08:00', '12:00'],
        'afternoon' => [4, '12:00', '16:00'],
    ];

    private const COURSE_COLOURS = [
        '#d9f0b4', '#cfe8f7', '#f8dfb8', '#e7d8f5',
        '#f6d5dc', '#ccece6', '#f2e7ad', '#d9e0fa',
    ];

    /**
     * Group sessions by "Day|startRow". Several allocations in the same cell
     * are kept rather than silently dropped.
     *
     * @return array<string, array[]>
     */
    public function groupSessions(array $rows): array
    {
        $sessions = [];

        foreach ($rows as $row) {
            $day = $row['day'];
            $slot = strtolower((string)$row['slot']);

            if (!in_array($day, Schedule::DAYS, true) || !isset(self::SLOT_ROWS[$slot])) {
                continue;
            }

            [$startIndex, $startTime, $endTime] = self::SLOT_ROWS[$slot];

            $sessions[$day . '|' . $startIndex][] = [
                'course_code' => $row['course_code'],
                'course_name' => $row['course_name'],
                'room_number' => $row['room_number'],
                'building_name' => $row['building_name'],
                'start_time' => $startTime,
                'end_time' => $endTime,
            ];
        }

        return $sessions;
    }

    /**
     * Stable colour per course code for this page view.
     *
     * @return array<string, string>
     */
    public function courseColours(array $groupedSessions): array
    {
        $map = [];
        $index = 0;

        foreach ($groupedSessions as $sessions) {
            foreach ($sessions as $session) {
                $code = (string)$session['course_code'];
                if (!isset($map[$code])) {
                    $map[$code] = self::COURSE_COLOURS[$index % count(self::COURSE_COLOURS)];
                    $index++;
                }
            }
        }

        return $map;
    }
}
