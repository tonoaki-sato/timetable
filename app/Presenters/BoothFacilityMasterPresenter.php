<?php

namespace App\Presenters;

use App\Enums\SiteMapShape;
use App\Models\BoothFacilityMaster;
use App\Models\BoothFacilityMasterEquipment;
use App\Models\FestivalEdition;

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
     * 形態のアイコンを取得
     */
    public function boothTypeIcon(): ?string
    {
        return $this->master->boothTypeEnum()?->icon();
    }

    /**
     * 形態バッジのCSSクラスを取得
     */
    public function boothTypeBadgeClasses(): string
    {
        return $this->master->boothTypeEnum()?->badgeClasses() ?? 'bg-slate-100 text-slate-600 border-slate-200';
    }

    /**
     * 資機材一覧の画面表示用サマリー（直接登録資機材）を取得
     *
     * @return list<array{
     *   equipment_id: int,
     *   name: string,
     *   quantity: int,
     *   unit: string,
     *   notes: ?string
     * }>
     */
    public function resolvedEquipmentSummaries(): array
    {
        return $this->master->equipments
            ->map(static fn (BoothFacilityMasterEquipment $eq): array => [
                'equipment_id' => (int) $eq->equipment_id,
                'name' => (string) ($eq->equipment?->name ?? '資機材'),
                'quantity' => (int) $eq->quantity,
                'unit' => (string) ($eq->equipment?->unit ?? '個'),
                'notes' => $eq->notes,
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
        $participationDay = $this->master->participationDayEnum();

        return [
            'id' => (int) $this->master->id,
            'festival_edition_id' => (int) $edition->id,
            'festival_edition_name' => (string) $edition->name,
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
            'booth_type_icon' => $this->boothTypeIcon() ?? '',
            'vendor_id' => $this->master->vendor_id !== null ? (string) $this->master->vendor_id : '',
            'vendor_name' => $this->master->vendor?->name ?? '',
            'location_description' => (string) ($this->master->location_description ?? ''),
            'notes' => (string) ($this->master->notes ?? ''),
            'equipments' => $this->editableEquipmentsPayload(),
            'resolved_equipments' => $this->resolvedEquipmentSummaries(),
            'update_url' => route('booth-facility-masters.update', $this->master),
            'destroy_url' => route('booth-facility-masters.destroy', $this->master),
        ];
    }

    /**
     * 白地図配置上の代表識別コードを取得（未配置・未設定時は null）
     */
    public function primaryPlacementCode(?int $siteMapId = null): ?string
    {
        $placements = $this->master->relationLoaded('siteMapPlacements')
            ? $this->master->siteMapPlacements
            : $this->master->siteMapPlacements()->orderBy('site_map_id')->orderBy('id')->get();

        if ($siteMapId !== null) {
            $matched = $placements->first(
                static fn ($placement): bool => (int) $placement->site_map_id === $siteMapId
                    && trim((string) ($placement->code ?? '')) !== ''
            );
            if ($matched !== null) {
                return strtoupper(trim((string) $matched->code));
            }
        }

        $first = $placements->first(
            static fn ($placement): bool => trim((string) ($placement->code ?? '')) !== ''
        );

        return $first !== null ? strtoupper(trim((string) $first->code)) : null;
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
        $isPictogram = $categoryEnum?->isPictogramSymbol() ?? false;
        $displayName = $this->displayName();

        return [
            'id' => (int) $this->master->id,
            'festival_edition_id' => (int) $this->master->festival_edition_id,
            'display_name' => $displayName,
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
            'default_shape' => $defaultShape->value,
            'default_color_theme' => $colorTheme,
            'default_display_text' => $displayName,
            'default_width' => $defaultShape->defaultWidthPt(),
            'default_height' => $defaultShape->defaultHeightPt(),
            'is_display_text_locked' => $isPictogram,
            'is_hygiene_target' => $categoryEnum?->isHygieneTarget() ?? false,
            'is_pictogram' => $isPictogram,
            'edit_url' => route('booth-facility-masters.index', [
                'festival_edition_id' => $this->master->festival_edition_id,
                'search' => $displayName,
            ]),
        ];
    }
}
