<?php

namespace App\Enums;

enum AssignmentPhase: string
{
    case Planned = 'planned';
    case DayOf = 'day_of';

    /**
     * 日本語表示ラベルを取得
     */
    public function label(): string
    {
        return match ($this) {
            self::Planned => '計画配置',
            self::DayOf => '当日配置',
        };
    }

    /**
     * 短縮バッジラベルを取得
     */
    public function shortLabel(): string
    {
        return match ($this) {
            self::Planned => '計画',
            self::DayOf => '当日',
        };
    }

    /**
     * バッジ用 Tailwind CSS クラスを取得
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Planned => 'bg-slate-100 text-slate-700 border-slate-200',
            self::DayOf => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        };
    }

    /**
     * 選択肢配列（value => label）を取得
     *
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
     * 全値配列を取得
     *
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
