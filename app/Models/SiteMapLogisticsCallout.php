<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * 搬入・搬出経路図 吹き出し（注意事項）モデル
 *
 * @property int $id
 * @property int $site_map_id
 * @property int|null $target_route_id
 * @property int|null $target_point_id
 * @property numeric-string|float $anchor_x
 * @property numeric-string|float $anchor_y
 * @property numeric-string|float $box_x
 * @property numeric-string|float $box_y
 * @property numeric-string|float $box_width
 * @property numeric-string|float $box_height
 * @property string|null $title
 * @property string $body
 * @property string $color_theme
 * @property numeric-string|float|null $font_size
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'site_map_id',
    'target_route_id',
    'target_point_id',
    'anchor_x',
    'anchor_y',
    'box_x',
    'box_y',
    'box_width',
    'box_height',
    'title',
    'body',
    'color_theme',
    'font_size',
])]
class SiteMapLogisticsCallout extends Model
{
    protected $table = 'site_map_logistics_callouts';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'site_map_id' => 'integer',
            'target_route_id' => 'integer',
            'target_point_id' => 'integer',
            'anchor_x' => 'decimal:2',
            'anchor_y' => 'decimal:2',
            'box_x' => 'decimal:2',
            'box_y' => 'decimal:2',
            'box_width' => 'decimal:2',
            'box_height' => 'decimal:2',
            'font_size' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<SiteMap, $this>
     */
    public function siteMap(): BelongsTo
    {
        return $this->belongsTo(SiteMap::class, 'site_map_id');
    }

    /**
     * @return BelongsTo<SiteMapLogisticsRoute, $this>
     */
    public function targetRoute(): BelongsTo
    {
        return $this->belongsTo(SiteMapLogisticsRoute::class, 'target_route_id');
    }

    /**
     * @return BelongsTo<SiteMapLogisticsPoint, $this>
     */
    public function targetPoint(): BelongsTo
    {
        return $this->belongsTo(SiteMapLogisticsPoint::class, 'target_point_id');
    }
}
