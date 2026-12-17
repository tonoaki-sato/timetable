<?php

namespace App\Presenters;

use App\Enums\Goza\GozaFireUsageType;
use App\Enums\SiteMapShape;
use App\Models\BoothFacilityMaster;
use App\Models\BoothFacilityMasterEquipment;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
use App\Models\GozaApplicationEquipment;

class BoothFacilityMasterPresenter
{
    public function __construct(
        protected BoothFacilityMaster $master
    ) {}

    /**
     * 表示用の名称（直接の名称または出店者名）を取得
     */
    public function displayName(): string
    {
        if (! empty($this->master->name)) {
            return (string) $this->master->name;
        }

        if ($this->master->isBooth() && $this->master->vendor !== null && ! empty($this->master->vendor->name)) {
            return (string) $this->master->vendor->name;
        }

        return $this->master->isBooth() ? '(未割当)' : '現場設備';
    }

    /**
     * 区分のアイコンを取得
     */
    public function categoryIcon(): string
    {
        return $this->master->categoryEnum()?->icon() ?? '🎪';
    }

    /**
     * 区分の日本語ラベルを取得
     */
    public function categoryLabel(): string
    {
        return $this->master->categoryEnum()?->label() ?? '区分未設定';
    }

    /**
     * 区分バッジのCSSクラスを取得
     */
    public function categoryBadgeClasses(): string
    {
        return $this->master->categoryEnum()?->badgeClasses() ?? 'bg-indigo-50 text-indigo-700 border-indigo-200';
    }

    /**
     * 参加日程の日本語ラベルを取得
     */
    public function participationDayLabel(): string
    {
        return $this->master->participationDayEnum()->label();
    }

    /**
     * 参加日程のアイコンを取得
     */
    public function participationDayIcon(): string
    {
        return $this->master->participationDayEnum()->icon();
    }

    /**
     * 参加日程バッジのCSSクラスを取得
     */
    public function participationDayBadgeClasses(): string
    {
        return $this->master->participationDayEnum()->badgeClasses();
    }

    /**
     * 紐づくござ市申込（委譲参照）を取得
     */
    public function gozaApplication(): ?GozaApplication
    {
        return $this->master->gozaBoothAssignment?->gozaApplication;
    }

    /**
     * 資機材一覧の画面表示用サマリー（ござ市申込貸出備品または直接指定資機材）を取得
     *
     * @return list<array{
     *   equipment_id: int,
     *   name: string,
     *   quantity: int,
     *   unit: string,
     *   notes: ?string,
     *   is_goza_rental: bool
     * }>
     */
    public function resolvedEquipmentSummaries(): array
    {
        $app = $this->gozaApplication();
        if ($app !== null) {
            return $app->equipments
                ->filter(static fn (GozaApplicationEquipment $eq): bool => (int) $eq->requested_qty > 0 && $eq->rentalItem !== null)
                ->map(static fn (GozaApplicationEquipment $eq): array => [
                    'equipment_id' => (int) ($eq->rentalItem->equipment_id ?? 0),
                    'name' => (string) ($eq->rentalItem->name ?: ($eq->rentalItem->equipment?->name ?? '資機材')),
                    'quantity' => (int) $eq->requested_qty,
                    'unit' => (string) ($eq->unit_label ?: ($eq->rentalItem->equipment?->unit ?? '個')),
                    'notes' => null,
                    'is_goza_rental' => true,
                ])
                ->values()
                ->all();
        }

        return $this->master->equipments
            ->map(static fn (BoothFacilityMasterEquipment $eq): array => [
                'equipment_id' => (int) $eq->equipment_id,
                'name' => (string) ($eq->equipment?->name ?? '資機材'),
                'quantity' => (int) $eq->quantity,
                'unit' => (string) ($eq->equipment?->unit ?? '個'),
                'notes' => $eq->notes,
                'is_goza_rental' => false,
            ])
            ->values()
            ->all();
    }

    /**
     * 編集フォームモーダル用の資機材JSON配列を取得
     *
     * @return list<array{equipment_id: int, quantity: int, notes: string}>
     */
    public function editableEquipmentsPayload(): array
    {
        return $this->master->equipments
            ->map(static fn (BoothFacilityMasterEquipment $eq): array => [
                'equipment_id' => (int) $eq->equipment_id,
                'quantity' => (int) $eq->quantity,
                'notes' => (string) ($eq->notes ?? ''),
            ])
            ->values()
            ->all();
    }

    /**
     * 編集・詳細モーダル用の完全ペイロードを取得
     *
     * @return array<string, mixed>
     */
    public function toModalPayload(FestivalEdition $edition): array
    {
        $assignment = $this->master->gozaBoothAssignment;
        $app = $assignment?->gozaApplication;
        $fireEnum = $app?->fire_usage_type_enum ?? GozaFireUsageType::None;
        $participationDay = $this->master->participationDayEnum();

        return [
            'id' => (int) $this->master->id,
            'festival_edition_id' => (int) $edition->id,
            'festival_edition_name' => (string) $edition->name,
            'code' => (string) $this->master->code,
            'name' => (string) ($this->master->name ?? ''),
            'display_name' => $this->displayName(),
            'record_group' => $this->master->isFacility() ? 'facility' : 'booth',
            'area_id' => $this->master->area_id !== null ? (string) $this->master->area_id : '',
            'area_name' => $this->master->area?->name ?? 'エリア未設定',
            'category' => (string) ($this->master->categoryEnum()?->value ?? ''),
            'category_label' => $this->categoryLabel(),
            'category_icon' => $this->categoryIcon(),
            'category_badge' => $this->categoryBadgeClasses(),
            'participation_days' => $participationDay->value,
            'participation_day_label' => $participationDay->label(),
            'participation_day_icon' => $participationDay->icon(),
            'participation_day_badge' => $participationDay->badgeClasses(),
            'booth_type' => (string) ($this->master->booth_type ?? ''),
            'booth_type_label' => $this->master->boothTypeEnum()?->label() ?? '—',
            'vendor_id' => $this->master->vendor_id !== null ? (string) $this->master->vendor_id : '',
            'vendor_name' => $this->master->vendor?->name ?? '',
            'goza_application_id' => $assignment !== null ? (string) $assignment->goza_application_id : '',
            'goza_application_code' => $app?->application_code ?? '',
            'booth_units' => $assignment !== null ? (string) $assignment->booth_units : '1.0',
            'fire_usage_type' => $fireEnum->value,
            'fire_usage_label' => $fireEnum->label(),
            'is_own_storefront' => (bool) ($app?->is_own_storefront ?? false),
            'has_in_store_handwash' => (bool) ($app?->has_in_store_handwash ?? false),
            'location_description' => (string) ($this->master->location_description ?? ''),
            'notes' => (string) ($this->master->notes ?? ''),
            'equipments' => $this->editableEquipmentsPayload(),
            'resolved_equipments' => $this->resolvedEquipmentSummaries(),
            'update_url' => route('booth-facility-masters.update', $this->master),
            'destroy_url' => route('booth-facility-masters.destroy', $this->master),
        ];
    }

    /**
     * 会場図面エディタ用のメタデータ配列を取得
     *
     * @return array<string, mixed>
     */
    public function toEditorMeta(): array
    {
        $categoryEnum = $this->master->categoryEnum();
        $boothTypeEnum = $this->master->boothTypeEnum();
        $participationDay = $this->master->participationDayEnum();
        $defaultShape = $categoryEnum?->defaultShape($boothTypeEnum) ?? SiteMapShape::BoothWithTent;
        $colorTheme = $categoryEnum?->mapColorTheme($boothTypeEnum) ?? 'black';
        $assignment = $this->master->gozaBoothAssignment;
        $app = $assignment?->gozaApplication;
        $isStreetCode = self::isStreetBoothCode((string) $this->master->code);
        $isPictogram = $categoryEnum?->isPictogramSymbol() ?? false;
        $isTextLocked = $isPictogram || ($this->master->isBooth() && $isStreetCode);
        $normalizedCode = strtoupper(trim((string) $this->master->code));

        return [
            'id' => (int) $this->master->id,
            'festival_edition_id' => (int) $this->master->festival_edition_id,
            'code' => (string) $this->master->code,
            'display_name' => $this->displayName(),
            'record_group' => $this->master->isFacility() ? 'facility' : 'booth',
            'area_id' => $this->master->area_id,
            'area_name' => $this->master->area?->name ?? '通り',
            'category' => (string) ($categoryEnum?->value ?? ''),
            'category_label' => $this->categoryLabel(),
            'category_icon' => $this->categoryIcon(),
            'category_badge' => $this->categoryBadgeClasses(),
            'participation_days' => $participationDay->value,
            'participation_day_label' => $participationDay->label(),
            'participation_day_icon' => $participationDay->icon(),
            'participation_day_badge' => $participationDay->badgeClasses(),
            'booth_type' => $this->master->booth_type,
            'booth_type_label' => $boothTypeEnum?->label() ?? '—',
            'vendor_name' => $this->master->vendor?->name,
            'location_description' => $this->master->location_description,
            'notes' => $this->master->notes,
            'booth_units' => $assignment !== null ? (float) $assignment->booth_units : 1.0,
            'fire_usage_type' => (string) ($app?->fire_usage_type ?? 'none'),
            'is_own_storefront' => (bool) ($app?->is_own_storefront ?? false),
            'has_in_store_handwash' => (bool) ($app?->has_in_store_handwash ?? false),
            'consultation_memo' => $app?->consultation_memo,
            'default_shape' => $defaultShape->value,
            'default_color_theme' => $colorTheme,
            'default_display_text' => $isTextLocked ? $normalizedCode : $this->displayName(),
            'default_width' => $defaultShape->defaultWidthPt(),
            'default_height' => $defaultShape->defaultHeightPt(),
            'is_display_text_locked' => $isTextLocked,
            'is_hygiene_target' => $categoryEnum?->isHygieneTarget() ?? false,
            'is_pictogram' => $isPictogram,
            'edit_url' => route('booth-facility-masters.index', [
                'festival_edition_id' => $this->master->festival_edition_id,
                'search' => $this->master->code,
            ]),
        ];
    }

    /**
     * 通りブースの識別コード（A01, B01, B09-2 等）か判定
     */
    public static function isStreetBoothCode(string $code): bool
    {
        return preg_match('/^[AB]\d+(?:-\d+)?$/i', trim($code)) === 1;
    }
}
