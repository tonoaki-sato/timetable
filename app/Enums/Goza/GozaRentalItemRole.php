<?php

namespace App\Enums\Goza;

enum GozaRentalItemRole: string
{
    case TarpTent = 'tarp_tent';
    case Screen = 'screen';
    case Weight = 'weight';
    case Table = 'table';
    case Chair = 'chair';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::TarpTent => 'タープテント（CSV・三方幕自動連動）',
            self::Screen => '三方幕（現地調理チェック対象）',
            self::Weight => 'ウエイト（CSV・単品/セット自動判定）',
            self::Table => '机（CSV連動）',
            self::Chair => '椅子（CSV連動）',
            self::Other => 'その他（一般貸出品）',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::TarpTent => 'タープテント',
            self::Screen => '三方幕',
            self::Weight => 'ウエイト',
            self::Table => '机',
            self::Chair => '椅子',
            self::Other => 'その他',
        };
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

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }
}
