<?php

namespace App\Presenters;

use App\DTOs\EquipmentRequirementItemDTO;

class EquipmentRequirementItemPresenter
{
    public function __construct(
        protected EquipmentRequirementItemDTO $item,
    ) {}

    public static function make(EquipmentRequirementItemDTO $item): self
    {
        return new self($item);
    }

    /**
     * 過不足の表示文字列を取得
     */
    public function formattedShortageOrSurplus(): string
    {
        $diff = $this->item->shortageOrSurplus;
        if ($diff === null) {
            return '—';
        }

        if ($diff > 0) {
            return '+'.$diff;
        }

        return (string) $diff;
    }

    /**
     * 過不足バッジの Tailwind CSS クラスを取得
     */
    public function shortageBadgeClasses(): string
    {
        $diff = $this->item->shortageOrSurplus;
        if ($diff === null) {
            return 'bg-slate-50 text-slate-400 border-slate-200';
        }

        if ($diff < 0) {
            return 'bg-rose-50 text-rose-700 border-rose-200';
        }

        return 'bg-emerald-50 text-emerald-700 border-emerald-200';
    }

    /**
     * 在庫／持込のラベルを取得
     */
    public function supplyLabel(): string
    {
        return $this->item->equipment->isPersonal() ? '持込数' : '在庫数';
    }

    /**
     * 年次メモが登録済みか判定
     */
    public function hasEditionNotes(): bool
    {
        return $this->item->editionNotes !== null && trim($this->item->editionNotes) !== '';
    }

    /**
     * 閲覧専用詳細モーダル用 JSON ペイロードを取得
     *
     * @return array<string, mixed>
     */
    public function toDetailModalPayload(): array
    {
        $enum = $this->item->equipment->type_enum;
        $supplyQuantity = $this->item->equipment->isPersonal()
            ? $this->item->bringInQuantity
            : $this->item->stockQuantity;
        $formattedSupply = $supplyQuantity !== null
            ? number_format($supplyQuantity).' '.$this->item->unit
            : '—';

        $latestUnitPrice = $this->item->latestRentalUnitPrice;
        $formattedRentalUnitPrice = $latestUnitPrice !== null
            ? '¥'.number_format($latestUnitPrice).' / '.$this->item->unit
            : '';

        return [
            'equipment_id' => $this->item->equipmentId,
            'code' => $this->item->code ?? '',
            'name' => $this->item->name,
            'specification' => $this->item->specification ?? '',
            'unit' => $this->item->unit,
            'type' => $this->item->type,
            'type_label' => $enum->label(),
            'type_short_label' => $enum->shortLabel(),
            'type_icon' => $enum->icon(),
            'type_badge_classes' => $enum->badgeClasses(),
            'storage_location_name' => $this->item->storageLocationName,
            'owner_staff_name' => $this->item->ownerStaffName ?? '',
            'description' => $this->item->equipment->description ?? '',
            'booth_peak_quantity' => $this->item->boothPeakQuantity,
            'cone_map_total_quantity' => $this->item->coneMapTotalQuantity,
            'auto_required_quantity' => $this->item->autoRequiredQuantity,
            'manual_required_quantity' => $this->item->manualRequiredQuantity,
            'total_required_quantity' => $this->item->totalRequiredQuantity,
            'is_manual_override' => $this->item->manualRequiredQuantity !== null,
            'stock_quantity' => $this->item->stockQuantity,
            'bring_in_quantity' => $this->item->bringInQuantity,
            'supply_label' => $this->supplyLabel(),
            'formatted_supply_quantity' => $formattedSupply,
            'shortage_or_surplus' => $this->item->shortageOrSurplus,
            'formatted_shortage_or_surplus' => $this->formattedShortageOrSurplus(),
            'shortage_badge_classes' => $this->shortageBadgeClasses(),
            'edition_notes' => $this->item->editionNotes ?? '',
            'latest_rental_unit_price' => $latestUnitPrice,
            'formatted_rental_unit_price' => $formattedRentalUnitPrice,
            'estimated_rental_subtotal' => $this->item->estimatedRentalSubtotal,
            'formatted_estimated_rental_subtotal' => '¥'.number_format($this->item->estimatedRentalSubtotal),
            'breakdowns' => $this->item->breakdowns,
        ];
    }

    /**
     * 個別編集モーダル用 JSON ペイロードを取得
     *
     * @return array<string, mixed>
     */
    public function toEditModalPayload(): array
    {
        $enum = $this->item->equipment->type_enum;

        return [
            'equipment_id' => $this->item->equipmentId,
            'code' => $this->item->code ?? '',
            'name' => $this->item->name,
            'specification' => $this->item->specification ?? '',
            'unit' => $this->item->unit,
            'type' => $this->item->type,
            'type_label' => $enum->label(),
            'type_icon' => $enum->icon(),
            'type_badge_classes' => $enum->badgeClasses(),
            'auto_required_quantity' => $this->item->autoRequiredQuantity,
            'manual_required_quantity' => $this->item->manualRequiredQuantity,
            'stock_quantity' => $this->item->stockQuantity,
            'bring_in_quantity' => $this->item->bringInQuantity,
            'edition_notes' => $this->item->editionNotes ?? '',
            'update_url' => route('equipments.requirements.items.update', $this->item->equipmentId),
        ];
    }
}
