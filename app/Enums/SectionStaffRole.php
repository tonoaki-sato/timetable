<?php

namespace App\Enums;

enum SectionStaffRole: string
{
    case Leader = 'leader';
    case Member = 'member';

    /**
     * 日本語表示ラベルを取得
     */
    public function label(): string
    {
        return match ($this) {
            self::Leader => '班長/主担当',
            self::Member => 'メンバー',
        };
    }

    /**
     * 短縮バッジラベルを取得
     */
    public function shortLabel(): string
    {
        return match ($this) {
            self::Leader => '班長',
            self::Member => 'メンバー',
        };
    }

    /**
     * バッジ用 Tailwind CSS クラスを取得
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Leader => 'bg-amber-50 text-amber-800 border-amber-300',
            self::Member => 'bg-slate-100 text-slate-700 border-slate-200',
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
