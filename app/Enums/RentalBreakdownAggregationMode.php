<?php

namespace App\Enums;

enum RentalBreakdownAggregationMode: string
{
    case Sum = 'sum';
    case PeakDay = 'peak_day';

    public function label(): string
    {
        return match ($this) {
            self::Sum => '単純合算',
            self::PeakDay => '開催日ピーク最大値（ござ市等）',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::Sum => '単純合算',
            self::PeakDay => '日別ピーク',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }
}
