<?php

namespace App\Enums;

enum StaffRegistrationSource: string
{
    case Admin = 'admin';
    case Self = 'self';

    public function label(): string
    {
        return match ($this) {
            self::Admin => '本部登録',
            self::Self => 'セルフ登録',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
