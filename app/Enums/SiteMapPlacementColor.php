<?php

namespace App\Enums;

enum SiteMapPlacementColor: string
{
    case Red = 'red';
    case Green = 'green';
    case Black = 'black';
    case Cyan = 'cyan';
    case Orange = 'orange';
    case Blue = 'blue';

    /**
     * 日本語表示ラベルを取得
     */
    public function label(): string
    {
        return match ($this) {
            self::Red => '赤',
            self::Green => '緑',
            self::Black => '黒',
            self::Cyan => '水色',
            self::Orange => 'オレンジ',
            self::Blue => '青',
        };
    }

    /**
     * 枠線用HEXカラーを取得
     */
    public function strokeHex(): string
    {
        return match ($this) {
            self::Red => '#dc2626',
            self::Green => '#16a34a',
            self::Black => '#0f172a',
            self::Cyan => '#06b6d4',
            self::Orange => '#f97316',
            self::Blue => '#2563eb',
        };
    }

    /**
     * 文字用HEXカラーを取得
     */
    public function textHex(): string
    {
        return match ($this) {
            self::Red => '#dc2626',
            self::Green => '#16a34a',
            self::Black => '#0f172a',
            self::Cyan => '#0891b2',
            self::Orange => '#ea580c',
            self::Blue => '#2563eb',
        };
    }

    /**
     * インスペクタのスウォッチボタン用Tailwind背景クラスを取得
     */
    public function swatchBgClass(): string
    {
        return match ($this) {
            self::Red => 'bg-red-600',
            self::Green => 'bg-green-600',
            self::Black => 'bg-slate-900',
            self::Cyan => 'bg-cyan-500',
            self::Orange => 'bg-orange-500',
            self::Blue => 'bg-blue-600',
        };
    }

    /**
     * 定義済みカラーテーマ文字列一覧を取得
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * 色上書き値を正規化（空文字は null）
     */
    public static function normalizeOverride(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $normalized = strtolower(trim($value));

        return $normalized === '' ? null : $normalized;
    }

    /**
     * 許可された色上書き値（null・プリセット・#RRGGBB）か判定
     */
    public static function isValidOverride(?string $value): bool
    {
        $normalized = self::normalizeOverride($value);
        if ($normalized === null) {
            return true;
        }

        return self::tryFrom($normalized) !== null
            || preg_match('/^#[0-9a-f]{6}$/', $normalized) === 1;
    }
}
