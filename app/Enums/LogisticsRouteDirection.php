<?php

namespace App\Enums;

enum LogisticsRouteDirection: string
{
    case CarryIn = 'carry_in';
    case CarryOut = 'carry_out';
    case Transfer = 'transfer';

    /**
     * 日本語ラベルを取得
     */
    public function label(): string
    {
        return match ($this) {
            self::CarryIn => '搬入（設営）',
            self::CarryOut => '搬出（撤収）',
            self::Transfer => '会場内移動・夜間退避',
        };
    }

    /**
     * 短縮ラベルを取得
     */
    public function shortLabel(): string
    {
        return match ($this) {
            self::CarryIn => '搬入',
            self::CarryOut => '搬出',
            self::Transfer => '会場内移動',
        };
    }

    /**
     * 既定の経路HEXカラーを取得
     */
    public function defaultColorHex(): string
    {
        return match ($this) {
            self::CarryIn => '#2563EB',
            self::CarryOut => '#DC2626',
            self::Transfer => '#D97706',
        };
    }

    /**
     * バッジCSSクラスを取得
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::CarryIn => 'bg-blue-50 text-blue-700 border-blue-200',
            self::CarryOut => 'bg-rose-50 text-rose-700 border-rose-200',
            self::Transfer => 'bg-amber-50 text-amber-800 border-amber-200',
        };
    }

    /**
     * セレクトボックス用オプション配列を取得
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
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }
}
