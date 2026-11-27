<?php

namespace App\Enums\Goza;

enum GozaExtinguisherAllocationType: string
{
    case Single = 'single';
    case SharedPair = 'shared_pair';

    public function label(): string
    {
        return match ($this) {
            self::Single => '単独配置（1ブース1本）',
            self::SharedPair => '隣接共用（2店舗で1本）',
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
