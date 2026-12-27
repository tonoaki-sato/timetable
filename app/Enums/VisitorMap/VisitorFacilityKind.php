<?php

namespace App\Enums\VisitorMap;

enum VisitorFacilityKind: string
{
    case Headquarters = 'headquarters';
    case Toilet = 'toilet';
    case ToiletPaid = 'toilet_paid';
    case Nursing = 'nursing';
    case FirstAid = 'first_aid';
    case Parking = 'parking';
    case Trash = 'trash';
    case Bicycle = 'bicycle';
    case Stage = 'stage';
    case LandmarkLabel = 'landmark_label';
    case DirectionSign = 'direction_sign';

    public function label(): string
    {
        return match ($this) {
            self::Headquarters => '本陣・運営本部',
            self::Toilet => '無料トイレ',
            self::ToiletPaid => '100円トイレ',
            self::Nursing => '授乳室',
            self::FirstAid => '救護所',
            self::Parking => '駐車場・広場',
            self::Trash => 'ごみ集積所',
            self::Bicycle => '駐輪場',
            self::Stage => 'ステージ・演芸',
            self::LandmarkLabel => 'ランドマーク表記',
            self::DirectionSign => '方面案内表示',
        };
    }

    public function shortBadge(): string
    {
        return match ($this) {
            self::Headquarters => '本陣',
            self::Toilet => 'WC',
            self::ToiletPaid => 'WC¥',
            self::Nursing => '授乳',
            self::FirstAid => '＋',
            self::Parking => 'P',
            self::Trash => 'ごみ',
            self::Bicycle => '駐輪',
            self::Stage => '演芸',
            self::LandmarkLabel => '目印',
            self::DirectionSign => '案内',
        };
    }

    public function cardIconText(): string
    {
        return match ($this) {
            self::Toilet => 'WC',
            self::ToiletPaid => 'WC',
            self::Nursing => '授乳',
            default => $this->shortBadge(),
        };
    }

    public function defaultColor(): string
    {
        return match ($this) {
            self::Headquarters => '#7C2D12',
            self::Toilet => '#0F766E',
            self::ToiletPaid => '#B45309',
            self::Nursing => '#BE185D',
            self::FirstAid => '#DC2626',
            self::Parking => '#1D4ED8',
            self::Trash => '#475569',
            self::Bicycle => '#0369A1',
            self::Stage => '#7C3AED',
            self::LandmarkLabel => '#5C2217',
            self::DirectionSign => '#92400E',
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
