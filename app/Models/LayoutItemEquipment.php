<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'layout_item_id',
    'equipment_id',
    'quantity',
    'notes',
])]
class LayoutItemEquipment extends Model
{
    /**
     * テーブル名明示
     *
     * @var string
     */
    protected $table = 'layout_item_equipments';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'layout_item_id' => 'integer',
            'equipment_id' => 'integer',
            'quantity' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * 配置アイテム（ブース・現場設備）とのリレーション
     */
    public function layoutItem(): BelongsTo
    {
        return $this->belongsTo(LayoutItem::class, 'layout_item_id');
    }

    /**
     * 資機材マスターとのリレーション
     */
    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class, 'equipment_id');
    }
}
