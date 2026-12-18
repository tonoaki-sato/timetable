<?php

namespace App\Enums;

enum BoothFacilityCategory: string
{
    // ブース区分 (6種)
    case GozaOutdoorCooking = 'goza_outdoor_cooking';
    case GozaCookedFood = 'goza_cooked_food';
    case GozaGeneralGoods = 'goza_general_goods';
    case CorporateBooth = 'corporate_booth';
    case SpecialEvent = 'special_event';
    case SpecialDirect = 'special_direct';

    // 設備区分 (8種)
    case WaterSupply = 'water_supply';
    case ToiletPaid = 'toilet_paid';
    case ToiletFree = 'toilet_free';
    case NursingRoom = 'nursing_room';
    case FirstAid = 'first_aid';
    case Headquarters = 'headquarters';
    case StaffRoom = 'staff_room';
    case GarbageStation = 'garbage_station';

    /**
     * 出店ブース区分一覧
     *
     * @return list<self>
     */
    public static function boothCases(): array
    {
        return [
            self::GozaOutdoorCooking,
            self::GozaCookedFood,
            self::GozaGeneralGoods,
            self::CorporateBooth,
            self::SpecialEvent,
            self::SpecialDirect,
        ];
    }

    /**
     * 現場設備区分一覧
     *
     * @return list<self>
     */
    public static function facilityCases(): array
    {
        return [
            self::WaterSupply,
            self::ToiletPaid,
            self::ToiletFree,
            self::NursingRoom,
            self::FirstAid,
            self::Headquarters,
            self::StaffRoom,
            self::GarbageStation,
        ];
    }

    /**
     * ござ市出店ブース区分一覧
     *
     * @return list<self>
     */
    public static function gozaCases(): array
    {
        return [
            self::GozaOutdoorCooking,
            self::GozaCookedFood,
            self::GozaGeneralGoods,
        ];
    }

    /**
     * ござ市出店ブース区分の文字列値一覧
     *
     * @return list<string>
     */
    public static function gozaValues(): array
    {
        return array_map(static fn (self $c): string => $c->value, self::gozaCases());
    }

    /**
     * 出店ブース区分の文字列表値一覧
     *
     * @return list<string>
     */
    public static function boothValues(): array
    {
        return array_map(static fn (self $c): string => $c->value, self::boothCases());
    }

    /**
     * 全区分の文字列値一覧
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $c): string => $c->value, self::cases());
    }

    /**
     * 現場設備区分の文字列表値一覧
     *
     * @return list<string>
     */
    public static function facilityValues(): array
    {
        return array_map(static fn (self $c): string => $c->value, self::facilityCases());
    }

    /**
     * セレクトボックス用オプション配列
     *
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
     * 出店ブースか判定
     */
    public function isBooth(): bool
    {
        return in_array($this, self::boothCases(), true);
    }

    /**
     * 現場設備か判定
     */
    public function isFacility(): bool
    {
        return in_array($this, self::facilityCases(), true);
    }

    /**
     * ござ市カテゴリか判定
     */
    public function isGozaCategory(): bool
    {
        return match ($this) {
            self::GozaOutdoorCooking, self::GozaCookedFood, self::GozaGeneralGoods => true,
            default => false,
        };
    }

    /**
     * UI表示用日本語ラベル
     */
    public function label(): string
    {
        return match ($this) {
            self::GozaOutdoorCooking => 'ござ市（屋外調理販売）',
            self::GozaCookedFood => 'ござ市（調理済品販売）',
            self::GozaGeneralGoods => 'ござ市（一般雑貨販売）',
            self::CorporateBooth => '企業ブース',
            self::SpecialEvent => '特設',
            self::SpecialDirect => '特設（直営）',
            self::WaterSupply => '給水設備',
            self::ToiletPaid => 'トイレ（有料）',
            self::ToiletFree => 'トイレ（無料）',
            self::NursingRoom => '授乳室',
            self::FirstAid => '救護所',
            self::Headquarters => '本陣',
            self::StaffRoom => 'スタッフ控室',
            self::GarbageStation => 'ごみ集積場',
        };
    }

    /**
     * 絵文字アイコン
     */
    public function icon(): string
    {
        return match ($this) {
            self::GozaOutdoorCooking => '🔴',
            self::GozaCookedFood => '🟢',
            self::GozaGeneralGoods => '🛍️',
            self::CorporateBooth => '🏢',
            self::SpecialEvent => '🎪',
            self::SpecialDirect => '🏛️',
            self::WaterSupply => '🚰',
            self::ToiletPaid, self::ToiletFree => '🚻',
            self::NursingRoom => '🍼',
            self::FirstAid => '🏥',
            self::Headquarters => '🏛️',
            self::StaffRoom => '👥',
            self::GarbageStation => '🗑️',
        };
    }

    /**
     * バッジのCSSクラスを取得
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::GozaOutdoorCooking => 'bg-rose-50 text-rose-700 border-rose-300 font-bold',
            self::GozaCookedFood => 'bg-emerald-50 text-emerald-700 border-emerald-300 font-bold',
            self::GozaGeneralGoods => 'bg-sky-50 text-sky-700 border-sky-300',
            self::CorporateBooth => 'bg-indigo-50 text-indigo-700 border-indigo-300 font-bold',
            self::SpecialEvent => 'bg-amber-50 text-amber-700 border-amber-300 font-bold',
            self::SpecialDirect => 'bg-purple-50 text-purple-700 border-purple-300 font-bold',
            self::WaterSupply => 'bg-sky-50 text-sky-800 border-sky-300 font-bold',
            self::ToiletPaid => 'bg-amber-50 text-amber-800 border-amber-300',
            self::ToiletFree => 'bg-emerald-50 text-emerald-800 border-emerald-300',
            self::NursingRoom => 'bg-pink-50 text-pink-800 border-pink-300',
            self::FirstAid => 'bg-red-50 text-red-800 border-red-300 font-bold',
            self::Headquarters => 'bg-indigo-50 text-indigo-800 border-indigo-300 font-bold',
            self::StaffRoom => 'bg-slate-100 text-slate-800 border-slate-300',
            self::GarbageStation => 'bg-stone-100 text-stone-800 border-stone-300',
        };
    }

    /**
     * 会場図面上の枠・文字カラーテーマを取得
     */
    public function mapColorTheme(?BoothType $boothType = null): string
    {
        if ($this->isBooth() && $boothType === BoothType::KitchenCar && $this !== self::GozaOutdoorCooking) {
            return 'orange';
        }

        return match ($this) {
            self::GozaOutdoorCooking => 'red',
            self::GozaCookedFood => 'green',
            self::GozaGeneralGoods, self::SpecialEvent, self::NursingRoom, self::FirstAid, self::StaffRoom, self::GarbageStation => 'black',
            self::CorporateBooth => 'orange',
            self::SpecialDirect, self::Headquarters => 'cyan',
            self::WaterSupply, self::ToiletPaid, self::ToiletFree => 'blue',
        };
    }

    /**
     * 会場図面上の標準CADシンボル形状を取得
     */
    public function defaultShape(?BoothType $boothType = null): SiteMapShape
    {
        if ($this->isFacility()) {
            if (! $this->isPictogramSymbol()) {
                $shapedByType = match ($boothType) {
                    BoothType::KitchenCar => SiteMapShape::KitchenCar,
                    BoothType::PipeTent => SiteMapShape::Tent2x15Horiz,
                    BoothType::OpenStall => SiteMapShape::BoothStandard,
                    BoothType::FreeArea => SiteMapShape::FreeArea,
                    default => null,
                };

                if ($shapedByType !== null) {
                    return $shapedByType;
                }
            }

            return match ($this) {
                self::WaterSupply => SiteMapShape::WaterSupply,
                self::ToiletPaid => SiteMapShape::ToiletPaid,
                self::ToiletFree => SiteMapShape::ToiletFree,
                self::NursingRoom => SiteMapShape::NursingRoom,
                self::Headquarters => SiteMapShape::Tent1x15Vert,
                self::GarbageStation => SiteMapShape::FreeArea,
                self::FirstAid, self::StaffRoom => SiteMapShape::Tent2x15Horiz,
            };
        }

        return match ($boothType) {
            BoothType::KitchenCar => SiteMapShape::KitchenCar,
            BoothType::PipeTent => SiteMapShape::Tent2x15Horiz,
            BoothType::OpenStall => SiteMapShape::BoothStandard,
            BoothType::FreeArea => SiteMapShape::FreeArea,
            default => SiteMapShape::BoothWithTent,
        };
    }

    /**
     * 図面上で専用ピクトグラム描画（ラベル文字非表示・コード強制）となる区分か判定
     */
    public function isPictogramSymbol(): bool
    {
        return match ($this) {
            self::WaterSupply, self::ToiletPaid, self::ToiletFree, self::NursingRoom => true,
            default => false,
        };
    }

    /**
     * 食品衛生（給水設備20m圏）チェック対象区分か判定
     */
    public function isHygieneTarget(): bool
    {
        return $this === self::GozaOutdoorCooking;
    }
}
