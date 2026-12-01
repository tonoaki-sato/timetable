<?php

namespace App\Enums\VisitorMap;

enum VisitorMapStatus: string
{
    case Draft = 'draft';
    case Review = 'review';
    case Published = 'published';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Draft => '下書き',
            self::Review => '確認中',
            self::Published => '公開確定',
            self::Archived => 'アーカイブ',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Draft => 'bg-slate-100 text-slate-700 border-slate-300',
            self::Review => 'bg-amber-50 text-amber-800 border-amber-300',
            self::Published => 'bg-emerald-50 text-emerald-800 border-emerald-300 font-bold',
            self::Archived => 'bg-slate-50 text-slate-500 border-slate-200',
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
