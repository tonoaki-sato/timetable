<?php

namespace App\Enums\Goza;

enum GozaFireUsageType: string
{
    case None = 'none';
    case ElectricityOnly = 'electricity_only';
    case Fire = 'fire';

    public function label(): string
    {
        return match ($this) {
            self::None => '火気・加熱機器なし',
            self::ElectricityOnly => '電気調理機器のみ（かき氷等・消火器対象外）',
            self::Fire => '火気使用あり（ガス/炭/発電機等・消火器対象候補）',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::None => '火気なし',
            self::ElectricityOnly => '電気のみ',
            self::Fire => '火気使用',
        };
    }

    public function requiresExtinguisherCheck(): bool
    {
        return $this === self::Fire;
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
