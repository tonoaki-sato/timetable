<?php

namespace App\Enums\VisitorMap;

enum VisitorCategoryIcon: string
{
    case Cooking = 'cooking';
    case Food = 'food';
    case Goods = 'goods';
    case KitchenCar = 'kitchen_car';
    case Event = 'event';
    case Store = 'store';
    case Info = 'info';

    public function label(): string
    {
        return match ($this) {
            self::Cooking => '屋外調理',
            self::Food => '食品・飲料',
            self::Goods => '雑貨・物販',
            self::KitchenCar => 'キッチンカー・企業',
            self::Event => '特設展示・体験',
            self::Store => '一般店舗',
            self::Info => '案内・本部',
        };
    }

    public function emoji(): string
    {
        return match ($this) {
            self::Cooking => '🍢',
            self::Food => '🍱',
            self::Goods => '🛍️',
            self::KitchenCar => '🚚',
            self::Event => '🎪',
            self::Store => '🏪',
            self::Info => 'ℹ️',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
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
}
