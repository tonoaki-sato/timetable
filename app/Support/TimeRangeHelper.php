<?php

namespace App\Support;

class TimeRangeHelper
{
    /**
     * @param  array<int, array{0: int, 1: int}>  $ranges
     * @return array<int, array{0: int, 1: int}>
     */
    public static function mergeRanges(array $ranges, int $min = 0, int $max = 1440): array
    {
        $clamped = [];
        foreach ($ranges as [$s, $e]) {
            $cs = max($min, $s);
            $ce = min($max, $e);
            if ($ce > $cs) {
                $clamped[] = [$cs, $ce];
            }
        }
        usort($clamped, static fn (array $a, array $b): int => $a[0] <=> $b[0]);

        $merged = [];
        foreach ($clamped as [$s, $e]) {
            if ($merged === [] || $s > $merged[count($merged) - 1][1]) {
                $merged[] = [$s, $e];
            } else {
                $merged[count($merged) - 1][1] = max($merged[count($merged) - 1][1], $e);
            }
        }

        return $merged;
    }

    /**
     * @param  array<int, array{0: int, 1: int}>  $ranges
     */
    public static function totalMergedMinutes(array $ranges): int
    {
        $total = 0;
        foreach (self::mergeRanges($ranges) as [$s, $e]) {
            $total += ($e - $s);
        }

        return $total;
    }

    public static function normalizeHi(?string $value, string $default): string
    {
        if ($value === null || trim($value) === '') {
            return $default;
        }

        return substr(trim($value), 0, 5);
    }

    public static function normalizeOptionalHi(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);
        if (preg_match('/^\d{1,2}:\d{2}/', $trimmed) !== 1) {
            return null;
        }

        $colon = strpos($trimmed, ':');

        return sprintf('%02d:%02d', (int) substr($trimmed, 0, $colon), (int) substr($trimmed, $colon + 1, 2));
    }

    public static function hiToMinutes(string $hi): int
    {
        [$h, $m] = explode(':', $hi);

        return ((int) $h) * 60 + ((int) $m);
    }

    public static function minutesToHi(int $minutes): string
    {
        $clamped = max(0, min(1440, $minutes));

        return sprintf('%02d:%02d', intdiv($clamped, 60), $clamped % 60);
    }
}
