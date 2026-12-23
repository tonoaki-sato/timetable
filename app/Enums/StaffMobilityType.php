<?php

namespace App\Enums;

enum StaffMobilityType: string
{
    case Flexible = 'flexible';
    case Fixed = 'fixed';

    /**
     * 日本語表示ラベルを取得
     */
    public function label(): string
    {
        return match ($this) {
            self::Flexible => '流動可',
            self::Fixed => '専任固定',
        };
    }

    /**
     * 短縮バッジラベルを取得
     */
    public function shortLabel(): string
    {
        return match ($this) {
            self::Flexible => '流動',
            self::Fixed => '固定',
        };
    }

    /**
     * バッジ用 Tailwind CSS クラスを取得
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Flexible => 'bg-sky-50 text-sky-700 border-sky-200',
            self::Fixed => 'bg-amber-50 text-amber-800 border-amber-200',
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
