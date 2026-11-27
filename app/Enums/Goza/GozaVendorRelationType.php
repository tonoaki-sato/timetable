<?php

namespace App\Enums\Goza;

enum GozaVendorRelationType: string
{
    case Avoid = 'avoid';
    case PreferAdjacent = 'prefer_adjacent';

    public function label(): string
    {
        return match ($this) {
            self::Avoid => '相性NG（離して配置）',
            self::PreferAdjacent => '隣接希望（横並び優先）',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Avoid => 'bg-red-50 text-red-800 border-red-200',
            self::PreferAdjacent => 'bg-emerald-50 text-emerald-800 border-emerald-200',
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
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }
}
