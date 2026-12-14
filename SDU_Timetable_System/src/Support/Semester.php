<?php

namespace App\Support;

/**
 * Semester codes. The canonical format is "Autumn-F26" / "Winter-E27".
 */
final class Semester
{
    /** Used when no course offering exists yet. */
    public const FALLBACK = 'Autumn-F26';

    /**
     * Normalise common spellings ("autumn f26", "Fall-26", "winter e 27") to
     * the canonical format; anything else is returned unchanged.
     * (Single optional separators only – see canonical() for a looser match.)
     */
    public static function normalizeSpelling(string $term): string
    {
        if (preg_match('/^(autumn|fall)([ -]?f)?[ -]?(\d{2})$/i', $term, $m)) {
            return 'Autumn-F' . $m[3];
        }
        if (preg_match('/^winter([ -]?e)?[ -]?(\d{2})$/i', $term, $m)) {
            return 'Winter-E' . $m[2];
        }

        return $term;
    }

    /**
     * Trim and canonicalise a semester, also accepting extra whitespace
     * ("Autumn - F 26").
     */
    public static function canonical(string $value): string
    {
        $value = trim($value);
        if (preg_match('/^(autumn|fall)(?:\s*[- ]?f)?\s*[- ]?(\d{2})$/i', $value, $m)) {
            return 'Autumn-F' . $m[2];
        }
        if (preg_match('/^winter(?:\s*[- ]?e)?\s*[- ]?(\d{2})$/i', $value, $m)) {
            return 'Winter-E' . $m[1];
        }

        return $value;
    }

    /**
     * Build a code from a term name and a two-digit year:
     * ("Autumn", "26") → "Autumn-F26", ("winter", "27") → "Winter-E27".
     *
     * @return string|null Null for an unknown term or a malformed year.
     */
    public static function fromTermAndYear(string $termInput, string $yearInput): ?string
    {
        $termInput = strtolower(trim($termInput));
        $term = in_array($termInput, ['autumn', 'fall', 'autumn/fall'], true) ? 'Autumn'
            : ($termInput === 'winter' ? 'Winter' : null);

        if ($term === null || !preg_match('/^\d{2}$/', $yearInput)) {
            return null;
        }

        return $term . '-' . ($term === 'Winter' ? 'E' : 'F') . $yearInput;
    }

    /**
     * Chronological ordinal (Winter comes before Autumn of the same year).
     *
     * @return int|null Null when $code is not canonical.
     */
    public static function ordinal(string $code): ?int
    {
        if (!preg_match('/^(Autumn-F|Winter-E)(\d{2})$/', $code, $m)) {
            return null;
        }

        return (2000 + (int)$m[2]) * 2 + ($m[1] === 'Winter-E' ? 0 : 1);
    }

    /**
     * The semester running today (Autumn from August, otherwise Winter).
     */
    public static function current(): string
    {
        $year = sprintf('%02d', (int)date('y'));

        return ((int)date('n') >= 8) ? 'Autumn-F' . $year : 'Winter-E' . $year;
    }

    /**
     * SQL expression that canonicalises a semester column inside a query, so
     * rows stored as e.g. "autumn f26" match "Autumn-F26".
     */
    public static function sql(string $column): string
    {
        return "(CASE WHEN {$column} ~* '^(autumn|fall)([ -]?f)?[ -]?[0-9]{2}$' THEN 'Autumn-F' || right({$column},2)"
            . " WHEN {$column} ~* '^winter([ -]?e)?[ -]?[0-9]{2}$' THEN 'Winter-E' || right({$column},2)"
            . " ELSE {$column} END)";
    }
}
