<?php

namespace App\Enums;

enum SiteMapShape: string
{
    case BoothStandard = 'booth_standard';
    case BoothWithTent = 'booth_with_tent';
    case Tent2x15Horiz = 'tent_2x15_horiz';
    case Tent2x15Vert = 'tent_2x15_vert';
    case Tent3m = 'tent_3m';
    case Tent1x15Vert = 'tent_1x15_vert';
    case KitchenCar = 'kitchen_car';
    case FreeArea = 'free_area';
    case WaterSupply = 'water_supply';
    case ToiletPaid = 'toilet_paid';
    case ToiletFree = 'toilet_free';
    case NursingRoom = 'nursing_room';

    /**
     * 日本語表示ラベルを取得
     */
    public function label(): string
    {
        return match ($this) {
            self::BoothStandard => '通り標準ブース',
            self::BoothWithTent => '通りテントブース',
            self::Tent2x15Horiz => 'パイプテント横 (2間×1.5間)',
            self::Tent2x15Vert => 'パイプテント縦 (1.5間×2間)',
            self::Tent3m => '持参テント (3m×3m)',
            self::Tent1x15Vert => 'スリムテント縦 (1間×1.5間)',
            self::KitchenCar => 'キッチンカー / 車両',
            self::FreeArea => 'フリーエリア (可変)',
            self::WaterSupply => '洗浄・手洗い設備 (20m圏)',
            self::ToiletPaid => '100円トイレ',
            self::ToiletFree => 'トイレ',
            self::NursingRoom => '授乳室',
        };
    }

    /**
     * 既定描画幅 (PDF pt: A3 1/400準拠)
     */
    public function defaultWidthPt(): float
    {
        return match ($this) {
            self::BoothStandard, self::WaterSupply => 6.24,
            self::BoothWithTent => 13.86,
            self::Tent2x15Horiz => 25.02,
            self::Tent2x15Vert => 19.14,
            self::Tent3m => 21.24,
            self::Tent1x15Vert => 12.96,
            self::KitchenCar => 25.00,
            self::FreeArea => 45.00,
            self::ToiletPaid, self::ToiletFree, self::NursingRoom => 14.17,
        };
    }

    /**
     * 既定描画高さ (PDF pt: A3 1/400準拠)
     */
    public function defaultHeightPt(): float
    {
        return match ($this) {
            self::BoothStandard => 12.48,
            self::BoothWithTent => 13.86,
            self::Tent2x15Horiz => 19.14,
            self::Tent2x15Vert => 25.02,
            self::Tent3m => 20.88,
            self::Tent1x15Vert => 18.84,
            self::KitchenCar => 13.00,
            self::FreeArea => 30.00,
            self::WaterSupply => 6.24,
            self::ToiletPaid, self::ToiletFree, self::NursingRoom => 14.17,
        };
    }

    /**
     * リサイズ可変かどうか
     */
    public function isResizable(): bool
    {
        return match ($this) {
            self::KitchenCar, self::FreeArea, self::ToiletPaid, self::ToiletFree, self::NursingRoom => true,
            default => false,
        };
    }

    /**
     * 回転可能かどうか
     */
    public function isRotatable(): bool
    {
        return ! $this->isPictogram();
    }

    /**
     * 回転刻み角度
     */
    public function rotationStep(): int
    {
        return $this->isRotatable() ? 45 : 0;
    }

    /**
     * 20m衛生円展開対象か
     */
    public function hasHygieneCircle(): bool
    {
        return $this === self::WaterSupply;
    }

    /**
     * 専用ピクトグラム形状か
     */
    public function isPictogram(): bool
    {
        return match ($this) {
            self::WaterSupply, self::ToiletPaid, self::ToiletFree, self::NursingRoom => true,
            default => false,
        };
    }

    /**
     * 描画レイヤーZ順
     */
    public function zIndex(): int
    {
        return match ($this) {
            self::FreeArea => 5,
            self::WaterSupply, self::ToiletPaid, self::ToiletFree, self::NursingRoom => 30,
            default => 10,
        };
    }

    /**
     * インスペクタの形状切替セレクト用（非ピクトグラム形状）
     *
     * @return list<self>
     */
    public static function selectableCases(): array
    {
        return [
            self::BoothWithTent,
            self::BoothStandard,
            self::Tent2x15Horiz,
            self::Tent2x15Vert,
            self::Tent3m,
            self::Tent1x15Vert,
            self::KitchenCar,
            self::FreeArea,
        ];
    }

    /**
     * フロントエンドJS向けメタデータ配列
     *
     * @return array{
     *   key: string,
     *   name: string,
     *   default_width: float,
     *   default_height: float,
     *   is_resizable: bool,
     *   is_rotatable: bool,
     *   rotation_step: int,
     *   has_hygiene_circle: bool,
     *   is_pictogram: bool,
     *   z_index: int
     * }
     */
    public function toMetadataArray(): array
    {
        return [
            'key' => $this->value,
            'name' => $this->label(),
            'default_width' => $this->defaultWidthPt(),
            'default_height' => $this->defaultHeightPt(),
            'is_resizable' => $this->isResizable(),
            'is_rotatable' => $this->isRotatable(),
            'rotation_step' => $this->rotationStep(),
            'has_hygiene_circle' => $this->hasHygieneCircle(),
            'is_pictogram' => $this->isPictogram(),
            'z_index' => $this->zIndex(),
        ];
    }

    /**
     * 全形状メタデータをキー連想配列で返却
     *
     * @return array<string, array<string, mixed>>
     */
    public static function allMetadataByKey(): array
    {
        $map = [];
        foreach (self::cases() as $case) {
            $map[$case->value] = $case->toMetadataArray();
        }

        return $map;
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
