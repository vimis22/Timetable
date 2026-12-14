<?php

namespace App\Support;

/**
 * Text summaries of stored course requirements, for admin review pages.
 */
final class RequirementFormat
{
    /**
     * Comma-separated equipment names, or $fallback when there are none.
     *
     * @param mixed $requiredEquipment JSON list of names or {name|equipment} objects.
     */
    public static function equipment($requiredEquipment, string $fallback = 'None specified'): string
    {
        $names = array_map(static function ($item) {
            return is_string($item) ? $item : (is_array($item) ? ($item['name'] ?? $item['equipment'] ?? '') : '');
        }, Json::toArray($requiredEquipment));

        return implode(', ', $names) ?: $fallback;
    }

    /**
     * Room features as text, or $fallback when empty.
     */
    public static function roomFeatures($roomFeatures, string $fallback): string
    {
        return is_array($roomFeatures) ? implode(', ', $roomFeatures) : ($roomFeatures ?: $fallback);
    }
}
