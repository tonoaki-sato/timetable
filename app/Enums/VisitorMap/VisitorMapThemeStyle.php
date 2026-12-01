<?php

namespace App\Enums\VisitorMap;

enum VisitorMapThemeStyle: string
{
    case ShukubaEdo = 'shukuba_edo';
    case SimpleClean = 'simple_clean';

    public function label(): string
    {
        return match ($this) {
            self::ShukubaEdo => '宿場町・和モダン（標準）',
            self::SimpleClean => 'シンプル',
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
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
