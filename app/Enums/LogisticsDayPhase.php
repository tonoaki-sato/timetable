<?php

namespace App\Enums;

enum LogisticsDayPhase: string
{
    case Other = 'other';
    case PreDay = 'pre_day';
    case Day1Morning = 'day1_morning';
    case Day1Evening = 'day1_evening';
    case Day2Morning = 'day2_morning';
    case Day2Evening = 'day2_evening';
    case PostDay = 'post_day';

    /**
     * 日本語ラベルを取得
     */
    public function label(): string
    {
        return match ($this) {
            self::Other => '事前準備・その他',
            self::PreDay => '前日（準備日）',
            self::Day1Morning => '1日目 朝（設営・展開）',
            self::Day1Evening => '1日目 夜（撤去・夜間保管）',
            self::Day2Morning => '2日目 朝（再設営・展開）',
            self::Day2Evening => '2日目 夜（撤収・格納）',
            self::PostDay => '翌日（業者回収）',
        };
    }

    /**
     * 略称ラベルを取得
     */
    public function shortLabel(): string
    {
        return match ($this) {
            self::Other => '事前準備',
            self::PreDay => '前日準備',
            self::Day1Morning => '1日目朝',
            self::Day1Evening => '1日目夜',
            self::Day2Morning => '2日目朝',
            self::Day2Evening => '2日目夜',
            self::PostDay => '翌日回収',
        };
    }

    /**
     * 表示順序番号を取得
     */
    public function order(): int
    {
        return match ($this) {
            self::Other => 1,
            self::PreDay => 2,
            self::Day1Morning => 3,
            self::Day1Evening => 4,
            self::Day2Morning => 5,
            self::Day2Evening => 6,
            self::PostDay => 7,
        };
    }

    /**
     * バッジのCSSクラスを取得
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Other => 'bg-slate-100 text-slate-700 border-slate-200',
            self::PreDay => 'bg-amber-50 text-amber-800 border-amber-200',
            self::Day1Morning => 'bg-sky-50 text-sky-800 border-sky-200',
            self::Day1Evening => 'bg-indigo-50 text-indigo-800 border-indigo-200',
            self::Day2Morning => 'bg-teal-50 text-teal-800 border-teal-200',
            self::Day2Evening => 'bg-purple-50 text-purple-800 border-purple-200',
            self::PostDay => 'bg-emerald-50 text-emerald-800 border-emerald-200',
        };
    }

    /**
     * セレクトボックス等の選択肢一覧を取得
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
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }
}
