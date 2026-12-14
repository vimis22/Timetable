<?php

namespace App\Support;

/**
 * Helpers for JSON / JSONB columns.
 */
final class Json
{
    /**
     * Decode a JSON column into an array.
     *
     * Arrays are returned unchanged; empty values, invalid JSON and JSON that
     * does not decode to an array return $fallback.
     */
    public static function toArray($value, array $fallback = []): array
    {
        if (is_array($value)) {
            return $value;
        }
        if ($value === null || $value === '') {
            return $fallback;
        }

        $decoded = json_decode((string)$value, true);

        return is_array($decoded) ? $decoded : $fallback;
    }
}
