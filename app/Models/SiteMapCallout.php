<?php

namespace App\Models;

use App\Enums\SiteMapCalloutColor;
use App\Presenters\SiteMapCalloutPresenter;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * 統合図面 吹き出し・独立メモモデル（ブース・設備／カラーコーン／搬入・搬出経路共通）
 *
 * @property int $id
 * @property int $site_map_id
 * @property int|null $target_placement_id
 * @property int|null $target_cone_id
 * @property int|null $target_barricade_id
 * @property int|null $target_route_id
 * @property int|null $target_point_id
 * @property bool $show_leader
 * @property float $anchor_x
 * @property float $anchor_y
 * @property float $box_x
 * @property float $box_y
 * @property float $box_width
 * @property float $box_height
 * @property string|null $title
 * @property string $body
 * @property SiteMapCalloutColor|string $color_theme
 * @property float|null $font_size
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read SiteMap $siteMap
 * @property-read SiteMapPlacement|null $targetPlacement
 * @property-read ConeMapCone|null $targetCone
 * @property-read ConeMapBarricade|null $targetBarricade
 * @property-read SiteMapLogisticsRoute|null $targetRoute
 * @property-read SiteMapLogisticsPoint|null $targetPoint
 */
#[Fillable([
    'site_map_id',
    'target_placement_id',
    'target_cone_id',
    'target_barricade_id',
    'target_route_id',
    'target_point_id',
    'show_leader',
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
class SiteMapCallout extends Model
{
    protected $table = 'site_map_callouts';

    protected ?SiteMapCalloutPresenter $presenterInstance = null;

    /**
     * 表示用 Presenter インスタンスを取得
     */
    public function presenter(): SiteMapCalloutPresenter
    {
        return $this->presenterInstance ??= new SiteMapCalloutPresenter($this);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'site_map_id' => 'integer',
            'target_placement_id' => 'integer',
            'target_cone_id' => 'integer',
            'target_barricade_id' => 'integer',
            'target_route_id' => 'integer',
            'target_point_id' => 'integer',
            'show_leader' => 'boolean',
            'anchor_x' => 'float',
            'anchor_y' => 'float',
            'box_x' => 'float',
            'box_y' => 'float',
            'box_width' => 'float',
            'box_height' => 'float',
            'color_theme' => SiteMapCalloutColor::class,
            'font_size' => 'float',
        ];
    }

    /**
     * 配色テーマ Enum を取得
     */
    public function colorEnum(): SiteMapCalloutColor
    {
        if ($this->color_theme instanceof SiteMapCalloutColor) {
            return $this->color_theme;
        }

        return SiteMapCalloutColor::tryFrom((string) $this->color_theme) ?? SiteMapCalloutColor::Amber;
    }

    /**
     * 所属する図面
     *
     * @return BelongsTo<SiteMap, $this>
     */
    public function siteMap(): BelongsTo
    {
        return $this->belongsTo(SiteMap::class, 'site_map_id');
    }

    /**
     * 紐づくブース・設備配置
     *
     * @return BelongsTo<SiteMapPlacement, $this>
     */
    public function targetPlacement(): BelongsTo
    {
        return $this->belongsTo(SiteMapPlacement::class, 'target_placement_id');
    }

    /**
     * 紐づくカラーコーン
     *
     * @return BelongsTo<ConeMapCone, $this>
     */
    public function targetCone(): BelongsTo
    {
        return $this->belongsTo(ConeMapCone::class, 'target_cone_id');
    }

    /**
     * 紐づくバリケード
     *
     * @return BelongsTo<ConeMapBarricade, $this>
     */
    public function targetBarricade(): BelongsTo
    {
        return $this->belongsTo(ConeMapBarricade::class, 'target_barricade_id');
    }

    /**
     * 紐づく搬入・搬出経路
     *
     * @return BelongsTo<SiteMapLogisticsRoute, $this>
     */
    public function targetRoute(): BelongsTo
    {
        return $this->belongsTo(SiteMapLogisticsRoute::class, 'target_route_id');
    }

    /**
     * 紐づく搬入・搬出拠点ポイント
     *
     * @return BelongsTo<SiteMapLogisticsPoint, $this>
     */
    public function targetPoint(): BelongsTo
    {
        return $this->belongsTo(SiteMapLogisticsPoint::class, 'target_point_id');
    }
}
