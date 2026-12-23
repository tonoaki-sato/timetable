<?php

namespace App\Enums;

enum PdfReportCategory: string
{
    case Operations = 'operations';
    case Timetable = 'timetable';
    case Equipment = 'equipment';
    case Goza = 'goza';
    case Maps = 'maps';

    public function label(): string
    {
        return match ($this) {
            self::Operations => '運営・組織・スタッフ',
            self::Timetable => '進行・人員配置',
            self::Equipment => '資機材・レンタル',
            self::Goza => 'ござ市運営・届出',
            self::Maps => '図面・マップ',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::Operations => '運営・組織',
            self::Timetable => '進行・配置',
            self::Equipment => '資機材',
            self::Goza => 'ござ市',
            self::Maps => '図面・マップ',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Operations => '🏛️',
            self::Timetable => '⏱️',
            self::Equipment => '📦',
            self::Goza => '🎪',
            self::Maps => '🗺️',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Operations => 'bg-slate-100 text-slate-700 border-slate-200',
            self::Timetable => 'bg-indigo-50 text-indigo-700 border-indigo-200',
            self::Equipment => 'bg-amber-50 text-amber-800 border-amber-200',
            self::Goza => 'bg-orange-50 text-orange-800 border-orange-200',
            self::Maps => 'bg-emerald-50 text-emerald-800 border-emerald-200',
        };
    }

    /**
     * @return list<string>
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
