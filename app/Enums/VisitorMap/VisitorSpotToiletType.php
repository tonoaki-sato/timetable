<?php

namespace App\Enums\VisitorMap;

enum VisitorSpotToiletType: string
{
    case Free = 'free';
    case Paid = 'paid';

    public function label(): string
    {
        return match ($this) {
            self::Free => '無料トイレ',
            self::Paid => '100円トイレ',
        };
    }

    public function colorHex(): string
    {
        return match ($this) {
            self::Free => VisitorFacilityKind::Toilet->defaultColor(),
            self::Paid => VisitorFacilityKind::ToiletPaid->defaultColor(),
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
