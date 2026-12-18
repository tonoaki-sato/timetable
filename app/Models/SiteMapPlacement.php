<?php

namespace App\Models;

use App\Enums\SiteMapShape;
use App\Presenters\SiteMapPlacementPresenter;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * 会場図面配置モデル（従: 主テーブル BoothFacilityMaster の白地図上2D幾何配置）
 *
 * 枠色・表示テキスト・z順・衛生チェック対象等の業務属性は主テーブルと SiteMapShape から動的導出する。
 *
 * @property int $id
 * @property int $site_map_id
 * @property int $booth_facility_master_id
 * @property string|null $code
 * @property SiteMapShape|string $shape
 * @property string|null $color_override
 * @property string|null $label_override
 * @property numeric-string|float|null $font_size
 * @property numeric-string|float $pos_x
 * @property numeric-string|float $pos_y
 * @property numeric-string|float $width
 * @property numeric-string|float $height
 * @property int $rotation
 * @property bool $is_rotation_locked
 * @property bool $show_hygiene_circle
 * @property int $arc_start_angle
 * @property int $arc_end_angle
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read SiteMap $siteMap
 * @property-read BoothFacilityMaster $boothFacilityMaster
 */
#[Fillable([
    'site_map_id',
    'booth_facility_master_id',
    'code',
    'shape',
    'color_override',
    'label_override',
    'font_size',
    'pos_x',
    'pos_y',
    'width',
    'height',
    'rotation',
    'is_rotation_locked',
    'show_hygiene_circle',
    'arc_start_angle',
    'arc_end_angle',
])]
class SiteMapPlacement extends Model
{
    use HasFactory;

    /**
     * @var string
     */
    protected $table = 'site_map_placements';

    protected ?SiteMapPlacementPresenter $presenterInstance = null;

    /**
     * 表示用 Presenter インスタンスを取得
     */
    public function presenter(): SiteMapPlacementPresenter
    {
        return $this->presenterInstance ??= new SiteMapPlacementPresenter($this);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'site_map_id' => 'integer',
            'booth_facility_master_id' => 'integer',
            'shape' => SiteMapShape::class,
            'font_size' => 'decimal:2',
            'pos_x' => 'decimal:2',
            'pos_y' => 'decimal:2',
            'width' => 'decimal:2',
            'height' => 'decimal:2',
            'rotation' => 'integer',
            'is_rotation_locked' => 'boolean',
            'show_hygiene_circle' => 'boolean',
            'arc_start_angle' => 'integer',
            'arc_end_angle' => 'integer',
        ];
    }

    /**
     * 所属する統合白地図図面
     *
     * @return BelongsTo<SiteMap, $this>
     */
    public function siteMap(): BelongsTo
    {
        return $this->belongsTo(SiteMap::class, 'site_map_id');
    }

    /**
     * 紐づくブース・設備マスターレコード（主テーブル: 必須）
     *
     * @return BelongsTo<BoothFacilityMaster, $this>
     */
    public function boothFacilityMaster(): BelongsTo
    {
        return $this->belongsTo(BoothFacilityMaster::class, 'booth_facility_master_id');
    }

    /**
     * この配置に紐づく吹き出し一覧
     *
     * @return HasMany<SiteMapCallout, $this>
     */
    public function callouts(): HasMany
    {
        return $this->hasMany(SiteMapCallout::class, 'target_placement_id');
    }

    /**
     * CADシンボル形状 Enum を取得
     */
    public function shapeEnum(): SiteMapShape
    {
        if ($this->shape instanceof SiteMapShape) {
            return $this->shape;
        }

        return SiteMapShape::tryFrom((string) $this->shape) ?? SiteMapShape::BoothWithTent;
    }
}
