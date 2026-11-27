<?php

namespace App\Enums\Goza;

enum GozaIncidentSeverity: string
{
    case Info = 'info';
    case Warning = 'warning';
    case Critical = 'critical';

    public function label(): string
    {
        return match ($this) {
            self::Info => '軽微・メモ',
            self::Warning => '注意指導',
            self::Critical => '重大違反',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Info => 'bg-slate-100 text-slate-700 border-slate-200',
            self::Warning => 'bg-amber-50 text-amber-800 border-amber-200',
            self::Critical => 'bg-red-50 text-red-800 border-red-200',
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
