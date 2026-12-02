<?php

namespace App\Enums;

enum RentalOrderStatus: string
{
    case Draft = 'draft';
    case Quoted = 'quoted';
    case Ordered = 'ordered';
    case Confirmed = 'confirmed';

    public function label(): string
    {
        return match ($this) {
            self::Draft => '試算中',
            self::Quoted => '見積取得済',
            self::Ordered => '発注済',
            self::Confirmed => '実績確定',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Draft => '📝',
            self::Quoted => '📄',
            self::Ordered => '📦',
            self::Confirmed => '✅',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Draft => 'bg-slate-100 text-slate-700 border-slate-200',
            self::Quoted => 'bg-amber-50 text-amber-800 border-amber-200',
            self::Ordered => 'bg-sky-50 text-sky-800 border-sky-200',
            self::Confirmed => 'bg-emerald-50 text-emerald-800 border-emerald-200',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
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
