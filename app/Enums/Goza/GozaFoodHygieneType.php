<?php

namespace App\Enums\Goza;

enum GozaFoodHygieneType: string
{
    case None = 'none';
    case Prepackaged = 'prepackaged';
    case OnsiteCooking = 'onsite_cooking';

    public function label(): string
    {
        return match ($this) {
            self::None => '食品取扱なし（物販・展示）',
            self::Prepackaged => '仕入品・調理済品販売（緑枠）',
            self::OnsiteCooking => '現地調理あり・三方幕必須（赤枠）',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::None => '非食品',
            self::Prepackaged => '仕入品（緑）',
            self::OnsiteCooking => '現地調理（赤）',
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
