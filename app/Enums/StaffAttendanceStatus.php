<?php

namespace App\Enums;

enum StaffAttendanceStatus: string
{
    case Unconfirmed = 'unconfirmed';
    case Present = 'present';
    case Late = 'late';
    case Absent = 'absent';

    /**
     * 日本語表示ラベルを取得
     */
    public function label(): string
    {
        return match ($this) {
            self::Unconfirmed => '未受付',
            self::Present => '受付済',
            self::Late => '遅刻到着',
            self::Absent => '欠席',
        };
    }

    /**
     * 短縮バッジラベルを取得
     */
    public function shortLabel(): string
    {
        return match ($this) {
            self::Unconfirmed => '未受付',
            self::Present => '受付済',
            self::Late => '遅刻',
            self::Absent => '欠席',
        };
    }

    /**
     * アイコン絵文字を取得
     */
    public function icon(): string
    {
        return match ($this) {
            self::Unconfirmed => '⏳',
            self::Present => '✅',
            self::Late => '🕒',
            self::Absent => '❌',
        };
    }

    /**
     * バッジ用 Tailwind CSS クラスを取得
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Unconfirmed => 'bg-slate-100 text-slate-600 border-slate-200',
            self::Present => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            self::Late => 'bg-amber-50 text-amber-800 border-amber-200',
            self::Absent => 'bg-rose-50 text-rose-700 border-rose-200',
        };
    }

    /**
     * 受付完了済み（到着済み）かどうか
     */
    public function isCheckedIn(): bool
    {
        return $this === self::Present || $this === self::Late;
    }

    /**
     * 欠席かどうか
     */
    public function isAbsent(): bool
    {
        return $this === self::Absent;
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
