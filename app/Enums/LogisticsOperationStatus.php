<?php

namespace App\Enums;

enum LogisticsOperationStatus: string
{
    case Planned = 'planned';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    /**
     * 日本語ラベルを取得
     */
    public function label(): string
    {
        return match ($this) {
            self::Planned => '計画中',
            self::InProgress => '進行中',
            self::Completed => '完了',
            self::Cancelled => '中止',
        };
    }

    /**
     * アイコン文字を取得
     */
    public function icon(): string
    {
        return match ($this) {
            self::Planned => '⚪',
            self::InProgress => '🏃',
            self::Completed => '✅',
            self::Cancelled => '⛔',
        };
    }

    /**
     * バッジのCSSクラスを取得
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Planned => 'bg-slate-100 text-slate-700 border-slate-200',
            self::InProgress => 'bg-amber-100 text-amber-800 border-amber-200',
            self::Completed => 'bg-emerald-100 text-emerald-800 border-emerald-200',
            self::Cancelled => 'bg-red-100 text-red-700 border-red-200',
        };
    }

    /**
     * 1タップ切替時の次ステータスを取得
     */
    public function nextCycleStatus(): self
    {
        return match ($this) {
            self::Planned => self::InProgress,
            self::InProgress => self::Completed,
            self::Completed, self::Cancelled => self::Planned,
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
