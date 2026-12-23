<?php

namespace App\Models;

use App\Enums\LogisticsDayPhase;
use App\Enums\LogisticsRouteDirection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * 搬入・搬出経路図 移動経路モデル（主: 移動順・タイミング・経路）
 *
 * @property int $id
 * @property int $site_map_id
 * @property int $step_number
 * @property string $day_phase
 * @property string|null $start_time
 * @property string|null $end_time
 * @property string|null $timing_note
 * @property string|null $operator_label
 * @property string $direction
 * @property string $title
 * @property int|null $from_point_id
 * @property int|null $to_point_id
 * @property string $color_hex
 * @property string $stroke_style
 * @property numeric-string|float $stroke_width
 * @property array<int, array{x: float|int, y: float|int}> $waypoints
 * @property float|null $label_pos_x
 * @property float|null $label_pos_y
 * @property string|null $notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'site_map_id',
    'step_number',
    'day_phase',
    'start_time',
    'end_time',
    'timing_note',
    'operator_label',
    'direction',
    'title',
    'from_point_id',
    'to_point_id',
    'color_hex',
    'stroke_style',
    'stroke_width',
    'waypoints',
    'label_pos_x',
    'label_pos_y',
    'notes',
])]
class SiteMapLogisticsRoute extends Model
{
    protected $table = 'site_map_logistics_routes';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'site_map_id' => 'integer',
            'step_number' => 'integer',
            'from_point_id' => 'integer',
            'to_point_id' => 'integer',
            'stroke_width' => 'decimal:2',
            'waypoints' => 'array',
            'label_pos_x' => 'float',
            'label_pos_y' => 'float',
        ];
    }

    public function dayPhaseEnum(): LogisticsDayPhase
    {
        return LogisticsDayPhase::tryFrom((string) $this->day_phase) ?? LogisticsDayPhase::Day1Morning;
    }

    public function directionEnum(): LogisticsRouteDirection
    {
        return LogisticsRouteDirection::tryFrom((string) $this->direction) ?? LogisticsRouteDirection::CarryIn;
    }

    /**
     * @return BelongsTo<SiteMap, $this>
     */
    public function siteMap(): BelongsTo
    {
        return $this->belongsTo(SiteMap::class, 'site_map_id');
    }

    /**
     * @return BelongsTo<SiteMapLogisticsPoint, $this>
     */
    public function fromPoint(): BelongsTo
    {
        return $this->belongsTo(SiteMapLogisticsPoint::class, 'from_point_id');
    }

    /**
     * @return BelongsTo<SiteMapLogisticsPoint, $this>
     */
    public function toPoint(): BelongsTo
    {
        return $this->belongsTo(SiteMapLogisticsPoint::class, 'to_point_id');
    }

    /**
     * @return HasMany<SiteMapLogisticsRouteEquipment, $this>
     */
    public function equipments(): HasMany
    {
        return $this->hasMany(SiteMapLogisticsRouteEquipment::class, 'site_map_logistics_route_id')->orderBy('id');
    }

    /**
     * @return HasMany<SiteMapCallout, $this>
     */
    public function callouts(): HasMany
    {
        return $this->hasMany(SiteMapCallout::class, 'target_route_id');
    }
}
