<?php

namespace App\Support;

/**
 * Teaching-week vocabulary shared by the whole system.
 *
 * Classes run Monday–Friday in two fixed four-hour sessions:
 * "morning" (08:00–12:00) and "afternoon" (12:00–16:00).
 */
final class Schedule
{
    public const DAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];

    public const SLOTS = ['morning', 'afternoon'];

    public const SLOT_HOURS = [
        'morning' => '08:00–12:00',
        'afternoon' => '12:00–16:00',
    ];

    /**
     * "08:00–12:00" style label for a slot; unknown slots are returned as-is.
     */
    public static function slotHours($slot): string
    {
        return self::SLOT_HOURS[$slot] ?? (string)$slot;
    }

    /**
     * "Morning (08:00–12:00)" style label (case-insensitive slot).
     */
    public static function sessionLabel($slot): string
    {
        $slot = strtolower((string)$slot);

        if ($slot === 'morning') {
            return 'Morning (08:00–12:00)';
        }
        if ($slot === 'afternoon') {
            return 'Afternoon (12:00–16:00)';
        }

        return $slot;
    }

    /**
     * Keep only well-formed {day, slot} entries, preserving order.
     * Duplicates are kept; use unique() to remove them.
     *
     * @return array<int, array{day: string, slot: string}>
     */
    public static function sanitizeTimes($times): array
    {
        if (!is_array($times)) {
            return [];
        }

        $clean = [];
        foreach ($times as $time) {
            if (
                is_array($time) &&
                in_array($time['day'] ?? '', self::DAYS, true) &&
                in_array($time['slot'] ?? '', self::SLOTS, true)
            ) {
                $clean[] = ['day' => $time['day'], 'slot' => $time['slot']];
            }
        }

        return $clean;
    }

    /**
     * Remove duplicate day/slot combinations. A repeated combination keeps the
     * position of its first occurrence.
     *
     * @return array<int, array{day: string, slot: string}>
     */
    public static function unique(array $times): array
    {
        $unique = [];
        foreach ($times as $time) {
            $unique[$time['day'] . '|' . $time['slot']] = $time;
        }

        return array_values($unique);
    }

    /**
     * Parse stored preferred times leniently (slot names are lower-cased).
     * Invalid entries are skipped; with $unique, repeated day/slot pairs are
     * collapsed to their first position.
     *
     * @param mixed $value JSON string or already-decoded array.
     * @return array<int, array{day: string, slot: string}>
     */
    public static function parseStoredTimes($value, bool $unique = false): array
    {
        $times = [];
        foreach (Json::toArray($value) as $time) {
            if (!is_array($time)) {
                continue;
            }
            $day = $time['day'] ?? '';
            $slot = strtolower((string)($time['slot'] ?? ''));
            if (in_array($day, self::DAYS, true) && in_array($slot, self::SLOTS, true)) {
                $times[] = ['day' => $day, 'slot' => $slot];
            }
        }

        return $unique ? self::unique($times) : $times;
    }
}
