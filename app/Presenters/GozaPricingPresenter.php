<?php

namespace App\Presenters;

use App\Models\GozaFeeMaster;
use App\Models\GozaPricingSetting;
use App\Models\GozaRentalItem;

class GozaPricingPresenter
{
    /**
     * 出店料マスターの編集モーダル用ペイロード
     *
     * @return array<string, mixed>
     */
    public static function feeMasterPayload(GozaFeeMaster $feeMaster): array
    {
        return [
            'id' => $feeMaster->id,
            'booth_category' => $feeMaster->booth_category,
            'booth_category_label' => $feeMaster->booth_category_enum?->label() ?? $feeMaster->booth_category,
            'display_label' => $feeMaster->display_label,
            'member_first_unit_fee' => $feeMaster->member_first_unit_fee,
            'member_extra_unit_fee' => $feeMaster->member_extra_unit_fee,
            'general_unit_fee' => $feeMaster->general_unit_fee,
            'revised_at' => $feeMaster->revised_at?->format('Y-m-d') ?? '',
            'revision_note' => $feeMaster->revision_note ?? '',
            'update_url' => route('goza.pricing.fees.update', $feeMaster),
        ];
    }

    /**
     * 貸出品マスターの編集モーダル用ペイロード
     *
     * @return array<string, mixed>
     */
    public static function rentalItemPayload(GozaRentalItem $rentalItem): array
    {
        $equipment = $rentalItem->equipment;

        return [
            'id' => $rentalItem->id,
            'equipment_id' => $rentalItem->equipment_id,
            'bundled_rental_item_id' => $rentalItem->bundled_rental_item_id,
            'bundled_rental_item_name' => $rentalItem->bundledRentalItem?->name,
            'equipment_name' => $equipment?->name ?? '—',
            'equipment_type' => $equipment?->type ?? '',
            'equipment_type_label' => $equipment?->type_enum->shortLabel() ?? '—',
            'equipment_type_badge_classes' => $equipment?->type_enum->badgeClasses() ?? 'bg-slate-100 text-slate-700 border-slate-200',
            'equipment_category_label' => $equipment?->category_enum->shortLabel() ?? '—',
            'equipment_stock_quantity' => $equipment?->quantity,
            'equipment_stock_unit' => $equipment?->unit ?? '',
            'equipment_storage_name' => $equipment?->storageLocation?->name ?? ($equipment?->isRental() ? 'イベント会社発注' : '未指定'),
            'name' => $rentalItem->name,
            'unit_price' => $rentalItem->unit_price,
            'unit_pack_size' => $rentalItem->unit_pack_size,
            'unit_label' => $rentalItem->unit_label,
            'description' => $rentalItem->description ?? '',
            'is_active' => (bool) $rentalItem->is_active,
            'display_order' => $rentalItem->display_order,
            'revised_at' => $rentalItem->revised_at?->format('Y-m-d') ?? '',
            'revision_note' => $rentalItem->revision_note ?? '',
            'update_url' => route('goza.pricing.rentals.update', $rentalItem),
        ];
    }

    /**
     * その他設定の編集モーダル用ペイロード
     *
     * @return array<string, mixed>
     */
    public static function settingPayload(GozaPricingSetting $setting): array
    {
        return [
            'id' => $setting->id,
            'setting_key' => $setting->setting_key,
            'label' => $setting->label,
            'amount' => $setting->amount,
            'revised_at' => $setting->revised_at?->format('Y-m-d') ?? '',
            'revision_note' => $setting->revision_note ?? '',
            'update_url' => route('goza.pricing.settings.update', $setting),
        ];
    }
}
