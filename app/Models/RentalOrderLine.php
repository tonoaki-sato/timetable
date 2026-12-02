<?php

namespace App\Models;

use App\Enums\RentalLineType;
use Database\Factories\RentalOrderLineFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'rental_order_id',
    'line_type',
    'equipment_id',
    'name',
    'unit',
    'quantity',
    'goza_quantity',
    'unit_price',
    'notes',
    'display_order',
])]
class RentalOrderLine extends Model
{
    /** @use HasFactory<RentalOrderLineFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rental_order_id' => 'integer',
            'equipment_id' => 'integer',
            'quantity' => 'integer',
            'goza_quantity' => 'integer',
            'unit_price' => 'integer',
            'display_order' => 'integer',
        ];
    }

    public function getLineTypeEnumAttribute(): RentalLineType
    {
        return RentalLineType::tryFrom((string) $this->line_type) ?? RentalLineType::Equipment;
    }

    /**
     * 確定合計数量（運営分 + ござ市分）
     */
    public function getTotalQuantityAttribute(): int
    {
        return (int) $this->quantity + (int) $this->goza_quantity;
    }

    /**
     * 行税抜小計（確定合計数量 × 適用単価）
     */
    public function getSubtotalAttribute(): int
    {
        return $this->total_quantity * (int) $this->unit_price;
    }

    public function isEquipment(): bool
    {
        return $this->line_type_enum === RentalLineType::Equipment;
    }

    /**
     * 現行マスター参考単価との乖離有無を判定
     */
    public function hasMasterPriceDrift(): bool
    {
        if (! $this->isEquipment() || $this->equipment_id === null) {
            return false;
        }

        $latestPrice = $this->equipment?->latestRentalPrice;
        if ($latestPrice === null) {
            return false;
        }

        return (int) $latestPrice->unit_price !== (int) $this->unit_price;
    }

    public function rentalOrder(): BelongsTo
    {
        return $this->belongsTo(RentalOrder::class, 'rental_order_id');
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class, 'equipment_id');
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('display_order')->orderBy('id');
    }
}
