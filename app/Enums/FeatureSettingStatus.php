<?php

namespace App\Enums;

enum FeatureSettingStatus: string
{
    case Open = 'open';
    case Upcoming = 'upcoming';
    case Closed = 'closed';
    case Disabled = 'disabled';

    public function label(): string
    {
        return match ($this) {
            self::Open => '受付中',
            self::Upcoming => '開始前',
            self::Closed => '受付終了',
            self::Disabled => '停止中（手動）',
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
