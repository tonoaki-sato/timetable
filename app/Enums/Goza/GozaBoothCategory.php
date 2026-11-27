<?php

namespace App\Enums\Goza;

enum GozaBoothCategory: string
{
    case General = 'general';
    case FoodPrepackaged = 'food_prepackaged';
    case FoodOnsiteCooking = 'food_onsite_cooking';

    public function label(): string
    {
        return match ($this) {
            self::General => '一般（物販・展示）',
            self::FoodPrepackaged => '食品（仕入品・調理済品販売）',
            self::FoodOnsiteCooking => '食品（現地調理）',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::General => '一般',
            self::FoodPrepackaged => '食品（仕入品）',
            self::FoodOnsiteCooking => '食品（現地調理）',
        };
    }

    public function externalWebLabel(): string
    {
        return match ($this) {
            self::General => '一般店A（物販・展示）',
            self::FoodPrepackaged => '食品販売店B（仕入品販売）',
            self::FoodOnsiteCooking => '食品販売店C（現地加熱調理）',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::General => 'bg-slate-100 text-slate-700 border-slate-200',
            self::FoodPrepackaged => 'bg-emerald-50 text-emerald-800 border-emerald-200',
            self::FoodOnsiteCooking => 'bg-red-50 text-red-800 border-red-200',
        };
    }

    public function requiresHygieneControl(): bool
    {
        return $this !== self::General;
    }

    public function requiresThreeSideScreen(): bool
    {
        return $this === self::FoodOnsiteCooking;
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
