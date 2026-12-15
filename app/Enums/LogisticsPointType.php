<?php

namespace App\Enums;

enum LogisticsPointType: string
{
    case Storage = 'storage';
    case Unloading = 'unloading';
    case Staging = 'staging';
    case Destination = 'destination';

    /**
     * 日本語ラベルを取得
     */
    public function label(): string
    {
        return match ($this) {
            self::Storage => '倉庫・保管拠点',
            self::Unloading => '車両停車・荷下ろし',
            self::Staging => '仮置き場',
            self::Destination => '設置先',
        };
    }

    /**
     * 短縮ラベルを取得
     */
    public function shortLabel(): string
    {
        return match ($this) {
            self::Storage => '保管拠点',
            self::Unloading => '荷下ろし',
            self::Staging => '仮置き場',
            self::Destination => '設置先',
        };
    }

    /**
     * 絵文字アイコンを取得
     */
    public function icon(): string
    {
        return match ($this) {
            self::Storage => '🏭',
            self::Unloading => '🅿️',
            self::Staging => '📦',
            self::Destination => '📍',
        };
    }

    /**
     * 既定HEXカラーを取得
     */
    public function defaultColorHex(): string
    {
        return match ($this) {
            self::Storage => '#0F766E',
            self::Unloading => '#1D4ED8',
            self::Staging => '#B45309',
            self::Destination => '#7C3AED',
        };
    }

    /**
     * バッジCSSクラスを取得
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Storage => 'bg-teal-50 text-teal-800 border-teal-200',
            self::Unloading => 'bg-blue-50 text-blue-800 border-blue-200',
            self::Staging => 'bg-amber-50 text-amber-800 border-amber-200',
            self::Destination => 'bg-purple-50 text-purple-800 border-purple-200',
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
