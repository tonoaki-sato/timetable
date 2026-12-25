<?php

namespace App\Enums;

enum BoothType: string
{
    case Tent = 'tent';
    case PipeTent = 'pipe_tent';
    case OpenStall = 'open_stall';
    case KitchenCar = 'kitchen_car';
    case PartnerBuilding = 'partner_building';
    case FreeArea = 'free_area';

    /**
     * UI表示用日本語ラベル
     */
    public function label(): string
    {
        return match ($this) {
            self::Tent => 'テント',
            self::PipeTent => 'パイプテント',
            self::OpenStall => '露店・露出',
            self::KitchenCar => 'キッチンカー',
            self::PartnerBuilding => '提携建屋内',
            self::FreeArea => 'フリーエリア（区画枠）',
        };
    }

    /**
     * UI表示用絵文字アイコン
     */
    public function icon(): string
    {
        return match ($this) {
            self::Tent => '⛺',
            self::PipeTent => '🏕️',
            self::OpenStall => '⛱️',
            self::KitchenCar => '🚚',
            self::PartnerBuilding => '🏢',
            self::FreeArea => '📐',
        };
    }

    /**
     * アイコンバッジのCSSクラスを取得
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Tent => 'bg-amber-50 text-amber-800 border-amber-200',
            self::PipeTent => 'bg-orange-50 text-orange-800 border-orange-200',
            self::OpenStall => 'bg-sky-50 text-sky-800 border-sky-200',
            self::KitchenCar => 'bg-rose-50 text-rose-700 border-rose-200',
            self::PartnerBuilding => 'bg-indigo-50 text-indigo-700 border-indigo-200',
            self::FreeArea => 'bg-slate-100 text-slate-700 border-slate-200',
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
