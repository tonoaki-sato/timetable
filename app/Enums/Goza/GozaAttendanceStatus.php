<?php

namespace App\Enums\Goza;

enum GozaAttendanceStatus: string
{
    case Expected = 'expected';
    case CheckedIn = 'checked_in';
    case Cancelled = 'cancelled';
    case NoShow = 'no_show';

    public function label(): string
    {
        return match ($this) {
            self::Expected => '受付待ち（予定）',
            self::CheckedIn => '受付済（出席）',
            self::Cancelled => '当日キャンセル',
            self::NoShow => '無断欠席',
        };
    }

    public function isAbsent(): bool
    {
        return in_array($this, [self::Cancelled, self::NoShow], true);
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Expected => 'bg-slate-100 text-slate-700 border-slate-200',
            self::CheckedIn => 'bg-emerald-50 text-emerald-800 border-emerald-200',
            self::Cancelled => 'bg-amber-50 text-amber-800 border-amber-200',
            self::NoShow => 'bg-red-50 text-red-800 border-red-200',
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
