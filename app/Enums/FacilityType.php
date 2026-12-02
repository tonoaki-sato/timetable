<?php

namespace App\Enums;

enum FacilityType: string
{
    case WaterSupply = 'water_supply';
    case ToiletPaid = 'toilet_paid';
    case ToiletFree = 'toilet_free';
    case NursingRoom = 'nursing_room';
    case FirstAid = 'first_aid';
    case Headquarters = 'headquarters';
    case StaffRoom = 'staff_room';

    /**
     * 日本語ラベルを取得
     */
    public function label(): string
    {
        return match ($this) {
            self::WaterSupply => '給水設備',
            self::ToiletPaid => 'トイレ（有料）',
            self::ToiletFree => 'トイレ（無料）',
            self::NursingRoom => '授乳室',
            self::FirstAid => '救護所',
            self::Headquarters => '本陣',
            self::StaffRoom => 'スタッフ控室',
        };
    }

    /**
     * 絵文字アイコンを取得
     */
    public function icon(): string
    {
        return match ($this) {
            self::WaterSupply => '🚰',
            self::ToiletPaid, self::ToiletFree => '🚻',
            self::NursingRoom => '🍼',
            self::FirstAid => '🏥',
            self::Headquarters => '🏛️',
            self::StaffRoom => '👥',
        };
    }

    /**
     * 表示大分類（インフラ設備カテゴリ）を取得
     */
    public function category(): FacilityCategory
    {
        return match ($this) {
            self::WaterSupply => FacilityCategory::WaterSupply,
            self::ToiletPaid, self::ToiletFree, self::NursingRoom => FacilityCategory::ToiletAndNursing,
            self::FirstAid, self::Headquarters, self::StaffRoom => FacilityCategory::Other,
        };
    }

    /**
     * バッジのCSSクラスを取得
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::WaterSupply => 'bg-sky-50 text-sky-800 border-sky-300 font-bold',
            self::ToiletPaid => 'bg-amber-50 text-amber-800 border-amber-300',
            self::ToiletFree => 'bg-emerald-50 text-emerald-800 border-emerald-300',
            self::NursingRoom => 'bg-pink-50 text-pink-800 border-pink-300',
            self::FirstAid => 'bg-red-50 text-red-800 border-red-300 font-bold',
            self::Headquarters => 'bg-indigo-50 text-indigo-800 border-indigo-300 font-bold',
            self::StaffRoom => 'bg-slate-100 text-slate-800 border-slate-300',
        };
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
     * 白地図エディタ上の標準シンボルキーを取得
     */
    public function defaultShapeType(): string
    {
        return match ($this) {
            self::WaterSupply => 'water_supply',
            self::ToiletPaid => 'toilet_paid',
            self::ToiletFree => 'toilet_free',
            self::NursingRoom => 'nursing_room',
            self::Headquarters => 'tent_1x15_vert',
            self::FirstAid, self::StaffRoom => 'tent_2x15_horiz',
        };
    }

    /**
     * 白地図エディタ上の標準カラーテーマを取得
     */
    public function defaultMapColorTheme(): string
    {
        return match ($this) {
            self::WaterSupply, self::ToiletPaid, self::ToiletFree => 'blue',
            self::Headquarters => 'cyan',
            self::NursingRoom, self::FirstAid, self::StaffRoom => 'black',
        };
    }

    /**
     * 図面上で専用ピクトグラム描画（ラベル文字非表示）となる設備か判定
     */
    public function isPictogramSymbol(): bool
    {
        return match ($this) {
            self::WaterSupply, self::ToiletPaid, self::ToiletFree, self::NursingRoom => true,
            self::FirstAid, self::Headquarters, self::StaffRoom => false,
        };
    }

    /**
     * 識別コード自動採番用プレフィックスを取得
     */
    public function codePrefix(): string
    {
        return match ($this) {
            self::WaterSupply => 'W-',
            self::ToiletPaid, self::ToiletFree => 'TOILET-',
            self::NursingRoom => 'NURSE-',
            self::FirstAid => 'FA-',
            self::Headquarters => 'HQ-',
            self::StaffRoom => 'STBY-',
        };
    }
}
