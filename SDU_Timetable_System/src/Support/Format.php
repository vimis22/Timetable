<?php

namespace App\Support;

/**
 * Display formatting helpers for view templates.
 */
final class Format
{
    /**
     * "14 Dec 2026, 09:30" for a timestamp, '—' when empty, the raw value when
     * it cannot be parsed.
     */
    public static function dateTime($value): string
    {
        if (empty($value)) {
            return '—';
        }

        $timestamp = strtotime((string)$value);

        return $timestamp ? date('d M Y, H:i', $timestamp) : (string)$value;
    }

    /**
     * CSS modifier for a request status badge: approved, rejected or pending.
     */
    public static function statusClass($status): string
    {
        $status = strtolower((string)$status);

        if ($status === 'approved' || $status === 'allocated') {
            return 'approved';
        }
        if ($status === 'rejected') {
            return 'rejected';
        }

        return 'pending';
    }
}
