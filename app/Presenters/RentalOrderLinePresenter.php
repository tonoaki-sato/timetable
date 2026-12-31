<?php

namespace App\Presenters;

use App\Models\RentalOrderLine;

class RentalOrderLinePresenter
{
    public function __construct(
        protected RentalOrderLine $line
    ) {}

    /**
     * 資機材明細の詳細モーダル用JSONペイロード
     *
     * @return array{
     *   name: string,
     *   specification: string,
     *   unit: string,
     *   quantity: int,
     *   unit_price: int,
     *   subtotal: int,
     *   notes: string,
     *   is_spot: bool,
     *   required_quantity: ?int,
     *   requirement_diff: ?int,
     *   master_unit_price: ?int,
     *   master_revised_at: ?string,
     *   histories: array<int, array{unit_price: int, formatted_price: string, diff: ?int, revised_at: string, notes: string, creator_name: string}>
     * }
     */
    public function toEquipmentDetailPayload(?int $requiredQty = null): array
    {
        $eq = $this->line->equipment;
        $latestPrice = $eq?->latestRentalPrice;
        $quantity = (int) $this->line->quantity;

        return [
            'name' => (string) $this->line->name,
            'specification' => (string) ($eq?->specification ?? ''),
            'unit' => (string) $this->line->unit,
            'quantity' => $quantity,
            'unit_price' => (int) $this->line->unit_price,
            'subtotal' => $this->line->subtotal,
            'notes' => (string) ($this->line->notes ?? ''),
            'is_spot' => $this->line->equipment_id === null,
            'required_quantity' => $requiredQty,
            'requirement_diff' => $requiredQty !== null ? $quantity - $requiredQty : null,
            'master_unit_price' => $latestPrice !== null ? (int) $latestPrice->unit_price : null,
            'master_revised_at' => $latestPrice?->revised_at?->format('Y-m-d'),
            'histories' => $eq !== null ? $eq->presenter()->rentalPriceHistoryPayloads() : [],
        ];
    }

    /**
     * 資機材明細の編集モーダル用JSONペイロード
     *
     * @return array{
     *   id: int,
     *   name: string,
     *   unit: string,
     *   quantity: int,
     *   unit_price: int,
     *   notes: string,
     *   is_spot: bool,
     *   master_name: string,
     *   specification: string,
     *   update_url: string
     * }
     */
    public function toEquipmentEditPayload(): array
    {
        $eq = $this->line->equipment;

        return [
            'id' => (int) $this->line->id,
            'name' => (string) $this->line->name,
            'unit' => (string) $this->line->unit,
            'quantity' => (int) $this->line->quantity,
            'unit_price' => (int) $this->line->unit_price,
            'notes' => (string) ($this->line->notes ?? ''),
            'is_spot' => $this->line->equipment_id === null,
            'master_name' => (string) ($eq?->name ?? ''),
            'specification' => (string) ($eq?->specification ?? ''),
            'update_url' => route('equipments.rentals.lines.update', $this->line),
        ];
    }

    /**
     * 料率（%）の末尾不要ゼロを除去した表示文字列を返す
     */
    public function formattedRate(): string
    {
        if ($this->line->rate === null) {
            return '0';
        }

        $formatted = rtrim(rtrim(number_format((float) $this->line->rate, 2, '.', ''), '0'), '.');

        return $formatted === '' ? '0' : $formatted;
    }

    /**
     * 労務費等・定率経費・値引き行の編集モーダル用JSONペイロード
     *
     * @return array{
     *   id: int,
     *   line_type: string,
     *   name: string,
     *   unit: string,
     *   quantity: int,
     *   unit_price: int,
     *   rate: ?float,
     *   formatted_rate: string,
     *   notes: string,
     *   update_url: string
     * }
     */
    public function toExpenseEditPayload(): array
    {
        return [
            'id' => (int) $this->line->id,
            'line_type' => (string) $this->line->line_type,
            'name' => (string) $this->line->name,
            'unit' => (string) $this->line->unit,
            'quantity' => (int) $this->line->quantity,
            'unit_price' => abs((int) $this->line->unit_price),
            'rate' => $this->line->rate !== null ? (float) $this->line->rate : null,
            'formatted_rate' => $this->formattedRate(),
            'notes' => (string) ($this->line->notes ?? ''),
            'update_url' => route('equipments.rentals.lines.update', $this->line),
        ];
    }

    /**
     * 年次必要数に対する過不足バッジ情報（label / classes）を返す
     *
     * @return array{label: string, classes: string}|null
     */
    public function requirementDiffBadge(?int $requiredQty): ?array
    {
        if ($requiredQty === null) {
            return null;
        }

        $diff = (int) $this->line->quantity - $requiredQty;

        if ($diff === 0) {
            return [
                'label' => '一致',
                'classes' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            ];
        }

        if ($diff < 0) {
            return [
                'label' => '不足 '.$diff,
                'classes' => 'bg-rose-50 text-rose-700 border-rose-200',
            ];
        }

        return [
            'label' => '余剰 +'.$diff,
            'classes' => 'bg-sky-50 text-sky-700 border-sky-200',
        ];
    }
}
