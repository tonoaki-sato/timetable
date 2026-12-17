<?php

namespace App\Presenters;

use App\Enums\SiteMapShape;
use App\Models\GozaApplication;
use App\Models\SiteMapPlacement;

class SiteMapPlacementPresenter
{
    public function __construct(
        protected SiteMapPlacement $placement
    ) {}

    /**
     * 実効CADシンボル形状（ピクトグラム設備は主テーブル区分から強制導出）を取得
     */
    public function effectiveShape(): SiteMapShape
    {
        $master = $this->placement->boothFacilityMaster;
        $category = $master?->categoryEnum();

        if ($category !== null && $category->isPictogramSymbol()) {
            return $category->defaultShape($master->boothTypeEnum());
        }

        return $this->placement->shapeEnum();
    }

    /**
     * 主テーブルの区分・設置形態から枠・文字カラーテーマを動的導出
     */
    public function colorTheme(): string
    {
        $master = $this->placement->boothFacilityMaster;
        $category = $master?->categoryEnum();

        if ($category === null) {
            return 'black';
        }

        return $category->mapColorTheme($master->boothTypeEnum());
    }

    /**
     * 通りブースの識別コード（A01, B01, B09-2 等）か判定
     */
    public static function isStreetBoothCode(?string $code): bool
    {
        $trimmed = trim((string) ($code ?? ''));

        return $trimmed !== '' && preg_match('/^[AB]\d+(?:-\d+)?$/i', $trimmed) === 1;
    }

    /**
     * 図面上の表示テキストが図面コード固定（上書き不可）か判定
     */
    public function isDisplayTextLocked(): bool
    {
        $master = $this->placement->boothFacilityMaster;
        if ($master === null) {
            return false;
        }

        $category = $master->categoryEnum();
        if ($category?->isPictogramSymbol()) {
            return true;
        }

        return $master->isBooth() && self::isStreetBoothCode($this->placement->code);
    }

    /**
     * 会場図面・A3 PDFに表示する最終テキストを動的導出
     */
    public function displayText(): string
    {
        $master = $this->placement->boothFacilityMaster;
        if ($master === null) {
            return '';
        }

        $normalizedCode = strtoupper(trim((string) ($this->placement->code ?? '')));
        if ($this->isDisplayTextLocked()) {
            return $normalizedCode !== '' ? $normalizedCode : $master->presenter()->displayName();
        }

        $override = trim((string) ($this->placement->label_override ?? ''));
        if ($override !== '') {
            return (string) $this->placement->label_override;
        }

        return $master->presenter()->displayName();
    }

    /**
     * 描画レイヤーZ順を動的導出
     */
    public function zIndex(): int
    {
        return $this->effectiveShape()->zIndex();
    }

    /**
     * 20m衛生チェック対象（屋外調理販売ブース）か判定
     */
    public function isHygieneTarget(): bool
    {
        return $this->placement->boothFacilityMaster?->categoryEnum()?->isHygieneTarget() ?? false;
    }

    /**
     * 給水20m衛生円の展開対象設備か判定
     */
    public function hasHygieneCircle(): bool
    {
        return $this->effectiveShape()->hasHygieneCircle();
    }

    /**
     * 紐づくござ市申込を委譲取得
     */
    public function gozaApplication(): ?GozaApplication
    {
        return $this->placement->boothFacilityMaster?->gozaBoothAssignment?->gozaApplication;
    }

    /**
     * 自店舗内手洗い設備による20m圏外例外対象か（GozaApplication正本から委譲判定）
     */
    public function hasInStoreHandwash(): bool
    {
        return (bool) ($this->gozaApplication()?->has_in_store_handwash ?? false);
    }

    /**
     * エディタフロントエンド・APIレスポンス用のシリアライズ配列を生成
     *
     * @return array<string, mixed>
     */
    public function toApiArray(): array
    {
        $master = $this->placement->boothFacilityMaster;
        $shape = $this->effectiveShape();
        $app = $this->gozaApplication();

        $equipments = [];
        if ($app !== null && $app->relationLoaded('equipments')) {
            foreach ($app->equipments as $eq) {
                $equipments[] = [
                    'requested_qty' => (int) $eq->requested_qty,
                    'rental_item' => $eq->rentalItem ? [
                        'id' => (int) $eq->rentalItem->id,
                        'name' => $eq->rentalItem->name,
                        'item_role' => $eq->rentalItem->item_role,
                        'equipment' => $eq->rentalItem->equipment ? [
                            'id' => (int) $eq->rentalItem->equipment->id,
                            'category' => $eq->rentalItem->equipment->category,
                        ] : null,
                    ] : null,
                ];
            }
        }

        return [
            'id' => (int) $this->placement->id,
            'site_map_id' => (int) $this->placement->site_map_id,
            'booth_facility_master_id' => (int) $this->placement->booth_facility_master_id,
            'code' => $this->placement->code,
            'shape' => $shape->value,
            'label_override' => $this->placement->label_override,
            'display_text' => $this->displayText(),
            'is_display_text_locked' => $this->isDisplayTextLocked(),
            'color_theme' => $this->colorTheme(),
            'z_index' => $shape->zIndex(),
            'is_hygiene_target' => $this->isHygieneTarget(),
            'has_hygiene_circle' => $shape->hasHygieneCircle(),
            'font_size' => $this->placement->font_size !== null ? (float) $this->placement->font_size : null,
            'pos_x' => (float) $this->placement->pos_x,
            'pos_y' => (float) $this->placement->pos_y,
            'width' => (float) $this->placement->width,
            'height' => (float) $this->placement->height,
            'rotation' => (int) $this->placement->rotation,
            'is_rotation_locked' => (bool) $this->placement->is_rotation_locked,
            'show_hygiene_circle' => (bool) $this->placement->show_hygiene_circle,
            'arc_start_angle' => (int) $this->placement->arc_start_angle,
            'arc_end_angle' => (int) $this->placement->arc_end_angle,
            'booth_facility_master' => $master ? [
                'id' => (int) $master->id,
                'festival_edition_id' => (int) $master->festival_edition_id,
                'participation_days' => $master->participationDayEnum()->value,
                'participation_day_label' => $master->participationDayEnum()->label(),
                'name' => $master->name,
                'category' => $master->categoryEnum()?->value,
                'booth_type' => $master->booth_type,
                'notes' => $master->notes,
                'goza_application' => $app ? [
                    'id' => (int) $app->id,
                    'application_code' => $app->application_code,
                    'fire_usage_type' => $app->fire_usage_type,
                    'is_own_storefront' => (bool) $app->is_own_storefront,
                    'has_in_store_handwash' => (bool) $app->has_in_store_handwash,
                    'needs_three_side_screen' => (bool) $app->needs_three_side_screen,
                    'brings_own_screen' => (bool) $app->brings_own_screen,
                    'consultation_memo' => $app->consultation_memo,
                    'equipments' => $equipments,
                ] : null,
            ] : null,
        ];
    }
}
