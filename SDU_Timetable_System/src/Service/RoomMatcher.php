<?php

namespace App\Service;

use App\Support\Json;

/**
 * Scores how well a classroom satisfies a lecturer's recorded requirements.
 *
 * Criteria: capacity (max of minimum capacity and course capacity), each
 * required equipment item / room feature, and the preferred building.
 * The score is the percentage of criteria the room meets (100 when there are
 * no checkable criteria).
 */
class RoomMatcher
{
    /** Suggestions below this score are never offered. */
    public const MINIMUM_PERCENT = 50;

    /** @var bool */
    private $ignoreNoPreference;

    /**
     * @param bool $ignoreNoPreference Skip "No preference" / "Any building"
     *                                 placeholder values instead of treating
     *                                 them as unmet requirements.
     */
    public function __construct(bool $ignoreNoPreference = false)
    {
        $this->ignoreNoPreference = $ignoreNoPreference;
    }

    /**
     * @return array{percent: int, matched: int, total: int, criteria: array, met: string[], missed: string[]}
     */
    public function assess(array $room, array $requirements): array
    {
        $criteria = [];

        $needed = max((int)($requirements['minimum_capacity'] ?? 0), (int)($requirements['student_capacity'] ?? 0));
        if ($needed > 0) {
            $criteria[] = ['label' => 'Capacity at least ' . $needed, 'ok' => (int)($room['capacity'] ?? 0) >= $needed];
        }

        $roomHas = [
            'projector' => (int)($room['projector_count'] ?? 0) > 0,
            'whiteboard' => !empty($room['has_whiteboard']),
            'smartboard' => !empty($room['has_smartboard']),
            'blackboard' => !empty($room['has_blackboard']),
            'videoconferencing' => !empty($room['video_conferencing']),
            'videoconference' => !empty($room['video_conferencing']),
        ];

        foreach ($this->requiredFeatures($requirements) as $name) {
            if ($this->ignoreNoPreference && ($name === 'nopreference' || $name === '')) {
                continue;
            }
            // Unknown free-text features cannot be verified against the room inventory.
            $criteria[] = ['label' => ucfirst($name), 'ok' => $roomHas[$name] ?? false];
        }

        $building = trim((string)($requirements['preferred_building'] ?? ''));
        if ($building !== '' && !($this->ignoreNoPreference && $this->isNoPreference($building))) {
            $criteria[] = [
                'label' => 'Preferred building: ' . $building,
                'ok' => stripos((string)($room['building_name'] ?? ''), $building) !== false,
            ];
        }

        $met = [];
        $missed = [];
        foreach ($criteria as $criterion) {
            if ($criterion['ok']) {
                $met[] = $criterion['label'];
            } else {
                $missed[] = $criterion['label'];
            }
        }

        $total = count($criteria);
        $matched = count($met);

        return [
            'percent' => $total ? (int)round(($matched / $total) * 100) : 100,
            'matched' => $matched,
            'total' => $total,
            'criteria' => $criteria,
            'met' => $met,
            'missed' => $missed,
        ];
    }

    /**
     * Normalised, de-duplicated equipment and feature names.
     *
     * @return string[]
     */
    private function requiredFeatures(array $requirements): array
    {
        $names = [];

        foreach (Json::toArray($requirements['required_equipment'] ?? null) as $item) {
            if (is_string($item)) {
                $names[] = $item;
            } elseif (is_array($item)) {
                $name = $item['name'] ?? $item['equipment'] ?? $item['type'] ?? '';
                if ($name !== '') {
                    $names[] = $name;
                }
            }
        }

        foreach (Json::toArray($requirements['equipment_quantities'] ?? null) as $key => $value) {
            if (is_string($key)) {
                $names[] = $key;
            } elseif (is_array($value)) {
                $name = $value['name'] ?? $value['equipment'] ?? '';
                if ($name !== '') {
                    $names[] = $name;
                }
            }
        }

        $features = $requirements['room_features'] ?? '';
        $featureList = is_array($features) ? $features : Json::toArray($features);
        if (!$featureList && is_string($features)) {
            $featureList = preg_split('/[,;]+/', $features, -1, PREG_SPLIT_NO_EMPTY);
        }

        return array_values(array_unique(array_filter(array_map([self::class, 'normalize'], array_merge($names, $featureList)))));
    }

    private function isNoPreference(string $building): bool
    {
        return strcasecmp($building, 'No preference') === 0 || strcasecmp($building, 'Any building') === 0;
    }

    private static function normalize($value): string
    {
        return strtolower(str_replace([' ', '-', '_'], '', trim((string)$value)));
    }
}
