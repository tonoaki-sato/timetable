<?php

namespace App\Enums\VisitorMap;

enum VisitorBaseMapSource: string
{
    case Builtin = 'builtin';
    case CustomUpload = 'custom_upload';

    public function label(): string
    {
        return match ($this) {
            self::Builtin => '内蔵デフォルメSVG',
            self::CustomUpload => '独自アップロード地図',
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
