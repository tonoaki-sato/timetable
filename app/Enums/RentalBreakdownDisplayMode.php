<?php

namespace App\Enums;

enum RentalBreakdownDisplayMode: string
{
    case Expand = 'expand';
    case Aggregate = 'aggregate';

    public function label(): string
    {
        return match ($this) {
            self::Expand => '個別展開（グループ計＋各ブース列）',
            self::Aggregate => '1列合算（所属レコードを1列に集約）',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::Expand => '個別展開',
            self::Aggregate => '1列合算',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Expand => 'bg-indigo-50 text-indigo-700 border-indigo-200',
            self::Aggregate => 'bg-sky-50 text-sky-800 border-sky-200',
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
