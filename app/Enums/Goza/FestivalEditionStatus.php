<?php

namespace App\Enums\Goza;

enum FestivalEditionStatus: string
{
    case Planning = 'planning';
    case Recruiting = 'recruiting';
    case Preparing = 'preparing';
    case Active = 'active';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Planning => '企画・準備中',
            self::Recruiting => '出店募集中',
            self::Preparing => '配置・手配中',
            self::Active => '開催期間中',
            self::Completed => '開催終了・精算済',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Planning => 'bg-slate-100 text-slate-700 border-slate-200',
            self::Recruiting => 'bg-indigo-50 text-indigo-800 border-indigo-200',
            self::Preparing => 'bg-amber-50 text-amber-800 border-amber-200',
            self::Active => 'bg-emerald-50 text-emerald-800 border-emerald-200',
            self::Completed => 'bg-sky-50 text-sky-800 border-sky-200',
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
