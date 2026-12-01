<?php

namespace App\Enums\VisitorMap;

enum VisitorMapSection: string
{
    case North = 'north';
    case South = 'south';

    public function label(): string
    {
        return match ($this) {
            self::North => '表面：北側（天王町・S&S・長島側）',
            self::South => '裏面：南側（保土ケ谷駅・郵便局・国道1号側）',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::North => '表面：北側',
            self::South => '裏面：南側',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->shortLabel();
        }

        return $options;
    }
}
