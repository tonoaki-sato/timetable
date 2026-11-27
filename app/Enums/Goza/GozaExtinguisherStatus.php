<?php

namespace App\Enums\Goza;

enum GozaExtinguisherStatus: string
{
    case Planned = 'planned';
    case Distributed = 'distributed';
    case Collected = 'collected';

    public function label(): string
    {
        return match ($this) {
            self::Planned => '配布予定（設営巡回待ち）',
            self::Distributed => 'ブース配布済（10:00〜11:00）',
            self::Collected => '回収完了（17:00〜）',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Planned => 'bg-slate-100 text-slate-700 border-slate-200',
            self::Distributed => 'bg-amber-50 text-amber-800 border-amber-200',
            self::Collected => 'bg-emerald-50 text-emerald-800 border-emerald-200',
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
