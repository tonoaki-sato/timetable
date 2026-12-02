<?php

namespace App\Presenters;

use App\Models\Equipment;

class EquipmentPresenter
{
    public function __construct(
        protected Equipment $equipment
    ) {}

    /**
     * 区分ラベルを取得
     */
    public function typeLabel(): string
    {
        return $this->equipment->type_enum->label();
    }

    /**
     * 持出ルールラベルを取得
     */
    public function checkoutRuleLabel(): string
    {
        return $this->equipment->checkout_rule_enum->label();
    }

    /**
     * フォーマット済み数量表示を取得（例: "約 60 本" または "5 台"、レンタルなど数量未管理時は null）
     */
    public function formattedQuantity(): ?string
    {
        if ($this->equipment->quantity === null) {
            return null;
        }

        $prefix = $this->equipment->is_approximate_quantity ? '約 ' : '';

        return $prefix.number_format((int) $this->equipment->quantity).' '.$this->equipment->unit;
    }

    /**
     * 定常保管場所の拠点名を取得
     */
    public function storageLocationName(): ?string
    {
        return $this->equipment->storageLocation?->name;
    }

    /**
     * 画面表示用の解決済み保管・調達ラベルを取得
     */
    public function resolvedStorageLocationLabel(): string
    {
        if ($this->equipment->isRental()) {
            return 'イベント会社手配';
        }

        if ($this->equipment->storageLocation !== null) {
            return $this->equipment->storageLocation->name;
        }

        if ($this->equipment->isPersonal()) {
            return '個人保管（持ち込み）';
        }

        return '未指定';
    }

    /**
     * 現行レンタル参考単価（税抜）を取得
     */
    public function latestRentalUnitPrice(): ?int
    {
        if (! $this->equipment->isRental()) {
            return null;
        }

        $latest = $this->equipment->relationLoaded('latestRentalPrice')
            ? $this->equipment->latestRentalPrice
            : $this->equipment->latestRentalPrice()->first();

        return $latest !== null ? (int) $latest->unit_price : null;
    }

    /**
     * フォーマット済みレンタル参考単価（例: "¥8,000 / 張"）を取得
     */
    public function formattedRentalUnitPrice(): ?string
    {
        $price = $this->latestRentalUnitPrice();
        if ($price === null) {
            return null;
        }

        return '¥'.number_format($price).' / '.$this->equipment->unit;
    }

    /**
     * 最新単価改定日（YYYY-MM-DD）を取得
     */
    public function latestRentalPriceRevisedAt(): ?string
    {
        if (! $this->equipment->isRental()) {
            return null;
        }

        $latest = $this->equipment->relationLoaded('latestRentalPrice')
            ? $this->equipment->latestRentalPrice
            : $this->equipment->latestRentalPrice()->first();

        return $latest?->revised_at?->format('Y-m-d');
    }

    /**
     * 最新単価改定メモを取得
     */
    public function latestRentalPriceNote(): ?string
    {
        if (! $this->equipment->isRental()) {
            return null;
        }

        $latest = $this->equipment->relationLoaded('latestRentalPrice')
            ? $this->equipment->latestRentalPrice
            : $this->equipment->latestRentalPrice()->first();

        return $latest?->note;
    }

    /**
     * 単価改定履歴の配列を取得（改定日降順）
     *
     * @return array<int, array{unit_price: int, formatted_price: string, diff: ?int, revised_at: string, note: string, creator_name: string}>
     */
    public function rentalPriceHistoryPayloads(): array
    {
        if (! $this->equipment->isRental()) {
            return [];
        }

        $histories = $this->equipment->relationLoaded('rentalPrices')
            ? $this->equipment->rentalPrices
            : $this->equipment->rentalPrices()->with('creator')->get();

        $values = $histories->values();
        $result = [];

        foreach ($values as $idx => $history) {
            $prev = $values->get($idx + 1);
            $diff = $prev !== null ? (int) $history->unit_price - (int) $prev->unit_price : null;

            $result[] = [
                'unit_price' => (int) $history->unit_price,
                'formatted_price' => '¥'.number_format((int) $history->unit_price),
                'diff' => $diff,
                'revised_at' => $history->revised_at?->format('Y-m-d') ?? '—',
                'note' => (string) ($history->note ?? ''),
                'creator_name' => (string) ($history->creator?->name ?? '—'),
            ];
        }

        return $result;
    }

    /**
     * モーダル表示・編集用のJSONペイロード配列を取得
     *
     * @return array<string, mixed>
     */
    public function toModalPayload(): array
    {
        return [
            'id' => $this->equipment->id,
            'code' => $this->equipment->code ?? '',
            'name' => $this->equipment->name,
            'specification' => $this->equipment->specification ?? '',
            'category' => $this->equipment->category ?? 'other',
            'category_label' => $this->equipment->category_enum->label(),
            'category_short_label' => $this->equipment->category_enum->shortLabel(),
            'category_badge_classes' => $this->equipment->category_enum->badgeClasses(),
            'type' => $this->equipment->type,
            'type_label' => $this->typeLabel(),
            'type_short_label' => $this->equipment->type_enum->shortLabel(),
            'type_icon' => $this->equipment->type_enum->icon(),
            'type_badge_classes' => $this->equipment->type_enum->badgeClasses(),
            'checkout_rule' => $this->equipment->checkout_rule,
            'checkout_rule_label' => $this->checkoutRuleLabel(),
            'checkout_rule_short_label' => $this->equipment->checkout_rule_enum->shortLabel(),
            'checkout_rule_icon' => $this->equipment->checkout_rule_enum->icon() ?? '',
            'checkout_rule_badge_classes' => $this->equipment->checkout_rule_enum->badgeClasses(),
            'quantity' => $this->equipment->quantity !== null ? (int) $this->equipment->quantity : null,
            'is_approximate_quantity' => (bool) $this->equipment->is_approximate_quantity,
            'is_purchasable_on_shortage' => (bool) $this->equipment->is_purchasable_on_shortage,
            'unit' => $this->equipment->unit,
            'formatted_quantity' => $this->formattedQuantity() ?? '',
            'storage_location_id' => $this->equipment->storage_location_id,
            'storage_location_name' => $this->storageLocationName() ?? '',
            'storage_location_is_active' => $this->equipment->storageLocation ? (bool) $this->equipment->storageLocation->is_active : true,
            'resolved_storage_location_label' => $this->resolvedStorageLocationLabel(),
            'description' => $this->equipment->description ?? '',
            'rental_unit_price' => $this->latestRentalUnitPrice(),
            'formatted_rental_unit_price' => $this->formattedRentalUnitPrice() ?? '',
            'rental_price_revised_at' => $this->latestRentalPriceRevisedAt() ?? '',
            'rental_price_revision_note' => $this->latestRentalPriceNote() ?? '',
            'rental_price_histories' => $this->rentalPriceHistoryPayloads(),
            'update_url' => route('equipments.update', $this->equipment),
        ];
    }
}
