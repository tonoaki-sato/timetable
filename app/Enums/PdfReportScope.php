<?php

namespace App\Enums;

enum PdfReportScope: string
{
    case EditionSingle = 'edition_single';
    case EditionMulti = 'edition_multi';
    case CalendarYear = 'calendar_year';
    case StaffSwitchable = 'staff_switchable';
    case GlobalMaster = 'global_master';

    public function label(): string
    {
        return match ($this) {
            self::EditionSingle => '回次連動',
            self::EditionMulti => '回次連動・個別展開',
            self::CalendarYear => '西暦年連動',
            self::StaffSwitchable => '回次配置 / 全員切替',
            self::GlobalMaster => '共通マスター',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::EditionSingle => 'bg-indigo-50 text-indigo-700 border-indigo-200',
            self::EditionMulti => 'bg-violet-50 text-violet-700 border-violet-200',
            self::CalendarYear => 'bg-sky-50 text-sky-700 border-sky-200',
            self::StaffSwitchable => 'bg-teal-50 text-teal-700 border-teal-200',
            self::GlobalMaster => 'bg-slate-100 text-slate-600 border-slate-200',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
