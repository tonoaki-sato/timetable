<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * 搬入・搬出経路 従属移動機材モデル（従: 移動する機材・数量）
 *
 * @property int $id
 * @property int $site_map_logistics_route_id
 * @property int $equipment_id
 * @property int $quantity
 * @property string|null $notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'site_map_logistics_route_id',
    'equipment_id',
    'quantity',
    'notes',
])]
class SiteMapLogisticsRouteEquipment extends Model
{
    protected $table = 'site_map_logistics_route_equipments';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'site_map_logistics_route_id' => 'integer',
            'equipment_id' => 'integer',
            'quantity' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<SiteMapLogisticsRoute, $this>
     */
    public function route(): BelongsTo
    {
        return $this->belongsTo(SiteMapLogisticsRoute::class, 'site_map_logistics_route_id');
    }

    /**
     * @return BelongsTo<Equipment, $this>
     */
    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class, 'equipment_id');
    }
}
