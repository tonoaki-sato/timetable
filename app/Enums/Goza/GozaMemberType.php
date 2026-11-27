<?php

namespace App\Enums\Goza;

enum GozaMemberType: string
{
    case Member = 'member';
    case General = 'general';

    public function label(): string
    {
        return match ($this) {
            self::Member => '商店街加盟店',
            self::General => '一般（商店会外）',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::Member => '加盟店',
            self::General => '一般',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Member => 'bg-indigo-50 text-indigo-800 border-indigo-200',
            self::General => 'bg-slate-100 text-slate-700 border-slate-200',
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
