<?php

namespace App\Models;

use Database\Factories\EquipmentRentalPriceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'equipment_id',
    'unit_price',
    'revised_at',
    'notes',
    'created_by',
])]
class EquipmentRentalPrice extends Model
{
    /** @use HasFactory<EquipmentRentalPriceFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'equipment_id' => 'integer',
            'unit_price' => 'integer',
            'revised_at' => 'date',
            'created_by' => 'integer',
        ];
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class, 'equipment_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * 改定日降順・ID降順でソートするスコープ
     */
    public function scopeLatestFirst(Builder $query): Builder
    {
        return $query->orderByDesc('revised_at')->orderByDesc('id');
    }
}
