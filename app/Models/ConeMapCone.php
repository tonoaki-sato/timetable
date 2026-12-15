<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * カラーコーン配置モデル（ウェイトは1:1セットとして自動連動）
 *
 * @property int $id
 * @property int $site_map_id
 * @property int $equipment_id
 * @property int|null $weight_equipment_id
 * @property numeric-string|float $pos_x
 * @property numeric-string|float $pos_y
 * @property string $color
 * @property string|null $label
 * @property string|null $group_key
 * @property string|null $notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read SiteMap $siteMap
 * @property-read Equipment $equipment
 * @property-read Equipment|null $weightEquipment
 */
#[Fillable([
    'site_map_id',
    'equipment_id',
    'weight_equipment_id',
    'pos_x',
    'pos_y',
    'color',
    'label',
    'group_key',
    'notes',
])]
class ConeMapCone extends Model
{
    /**
     * カラーコーン物理高さ (cm)
     */
    public const float HEIGHT_CM = 70.0;

    /**
     * カラーコーン底面正方形一辺 (cm)
     */
    public const float BASE_SIZE_CM = 38.8;

    /**
     * @var string
     */
    protected $table = 'cone_map_cones';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'site_map_id' => 'integer',
            'equipment_id' => 'integer',
            'weight_equipment_id' => 'integer',
            'pos_x' => 'decimal:2',
            'pos_y' => 'decimal:2',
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
     * カラーコーン機材マスター
     *
     * @return BelongsTo<Equipment, $this>
     */
    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class, 'equipment_id');
    }

    /**
     * 連動コーンウェイト機材マスター
     *
     * @return BelongsTo<Equipment, $this>
     */
    public function weightEquipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class, 'weight_equipment_id');
    }

    /**
     * このコーンを始点とするコーンバー一覧
     *
     * @return HasMany<ConeMapBar, $this>
     */
    public function barsAsStart(): HasMany
    {
        return $this->hasMany(ConeMapBar::class, 'start_cone_id');
    }

    /**
     * このコーンを終点とするコーンバー一覧
     *
     * @return HasMany<ConeMapBar, $this>
     */
    public function barsAsEnd(): HasMany
    {
        return $this->hasMany(ConeMapBar::class, 'end_cone_id');
    }

    /**
     * このコーンに紐づく吹き出し一覧
     *
     * @return HasMany<ConeMapCallout, $this>
     */
    public function callouts(): HasMany
    {
        return $this->hasMany(ConeMapCallout::class, 'target_cone_id');
    }
}
