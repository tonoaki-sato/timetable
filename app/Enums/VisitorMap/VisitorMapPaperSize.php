<?php

namespace App\Enums\VisitorMap;

enum VisitorMapPaperSize: string
{
    case A3 = 'A3';
    case B4 = 'B4';
    case A4 = 'A4';

    public function label(): string
    {
        return match ($this) {
            self::A3 => 'A3横 (420×297mm)',
            self::B4 => 'B4横 (364×257mm)',
            self::A4 => 'A4横 (297×210mm)',
        };
    }

    /**
     * 横向き用紙サイズ（pt）
     *
     * @return array{width: float, height: float}
     */
    public function dimensionsPt(): array
    {
        return match ($this) {
            self::A3 => ['width' => 1190.55, 'height' => 841.89],
            self::B4 => ['width' => 1031.81, 'height' => 728.50],
            self::A4 => ['width' => 841.89, 'height' => 595.28],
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
