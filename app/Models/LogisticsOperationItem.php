<?php

namespace App\Models;

use Database\Factories\LogisticsOperationItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'logistics_operation_id',
    'equipment_id',
    'item_name',
    'quantity',
    'unit',
    'quantity_note',
    'is_checked',
    'checked_at',
    'display_order',
])]
class LogisticsOperationItem extends Model
{
    /** @use HasFactory<LogisticsOperationItemFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'logistics_operation_id' => 'integer',
            'equipment_id' => 'integer',
            'quantity' => 'integer',
            'is_checked' => 'boolean',
            'checked_at' => 'datetime',
            'display_order' => 'integer',
        ];
    }

    /**
     * 親搬入出作業（便）とのリレーション
     */
    public function operation(): BelongsTo
    {
        return $this->belongsTo(LogisticsOperation::class, 'logistics_operation_id');
    }

    /**
     * 資機材マスターとのリレーション（自由入力時は NULL）
     */
    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class, 'equipment_id');
    }

    /**
     * 表示順ソートスコープ
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('display_order', 'asc')->orderBy('id', 'asc');
    }

    /**
     * 数量・単位・補足の整形文字列を取得
     */
    public function formattedQuantity(): string
    {
        $prefix = $this->equipment?->is_approximate_quantity ? '約' : '';
        $unit = $this->unit ?? $this->equipment?->unit ?? '';

        if ($this->quantity !== null && filled($this->quantity_note)) {
            return "{$prefix}{$this->quantity}{$unit}（{$this->quantity_note}）";
        }

        if ($this->quantity !== null) {
            return "{$prefix}{$this->quantity}{$unit}";
        }

        if (filled($this->quantity_note)) {
            return (string) $this->quantity_note;
        }

        return '';
    }
}
