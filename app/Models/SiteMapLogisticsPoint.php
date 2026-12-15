<?php

namespace App\Models;

use App\Enums\LogisticsPointType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * 搬入・搬出経路図 拠点ポイントモデル（補助）
 *
 * @property int $id
 * @property int $site_map_id
 * @property int|null $location_id
 * @property string $point_type
 * @property string $label
 * @property numeric-string|float $pos_x
 * @property numeric-string|float $pos_y
 * @property string|null $color_hex
 * @property string|null $notes
 * @property int $display_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'site_map_id',
    'location_id',
    'point_type',
    'label',
    'pos_x',
    'pos_y',
    'color_hex',
    'notes',
    'display_order',
])]
class SiteMapLogisticsPoint extends Model
{
    protected $table = 'site_map_logistics_points';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'site_map_id' => 'integer',
            'location_id' => 'integer',
            'pos_x' => 'decimal:2',
            'pos_y' => 'decimal:2',
            'display_order' => 'integer',
        ];
    }

    public function pointTypeEnum(): LogisticsPointType
    {
        return LogisticsPointType::tryFrom((string) $this->point_type) ?? LogisticsPointType::Staging;
    }

    /**
     * @return BelongsTo<SiteMap, $this>
     */
    public function siteMap(): BelongsTo
    {
        return $this->belongsTo(SiteMap::class, 'site_map_id');
    }

    /**
     * @return BelongsTo<Location, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'location_id');
    }

    /**
     * @return HasMany<SiteMapLogisticsRoute, $this>
     */
    public function routesFrom(): HasMany
    {
        return $this->hasMany(SiteMapLogisticsRoute::class, 'from_point_id');
    }

    /**
     * @return HasMany<SiteMapLogisticsRoute, $this>
     */
    public function routesTo(): HasMany
    {
        return $this->hasMany(SiteMapLogisticsRoute::class, 'to_point_id');
    }

    /**
     * @return HasMany<SiteMapLogisticsCallout, $this>
     */
    public function callouts(): HasMany
    {
        return $this->hasMany(SiteMapLogisticsCallout::class, 'target_point_id');
    }
}
