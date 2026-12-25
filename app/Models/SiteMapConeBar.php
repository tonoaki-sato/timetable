<?php

namespace App\Models;

use App\Enums\ConeBarStyle;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * コーン間連結コーンバーモデル（単独配置不可・必ず2本のコーン間を連結）
 *
 * @property int $id
 * @property int $site_map_id
 * @property int $equipment_id
 * @property int $start_cone_id
 * @property int $end_cone_id
 * @property string $bar_style
 * @property string|null $group_key
 * @property string|null $notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read SiteMap $siteMap
 * @property-read Equipment $equipment
 * @property-read SiteMapCone $startCone
 * @property-read SiteMapCone $endCone
 */
#[Fillable([
    'site_map_id',
    'equipment_id',
    'start_cone_id',
    'end_cone_id',
    'bar_style',
    'group_key',
    'notes',
])]
class SiteMapConeBar extends Model
{
    /**
     * コーンバー物理太さ (cm)
     */
    public const float DEFAULT_DIAMETER_CM = 3.4;

    /**
     * @var string
     */
    protected $table = 'site_map_cone_bars';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'site_map_id' => 'integer',
            'equipment_id' => 'integer',
            'start_cone_id' => 'integer',
            'end_cone_id' => 'integer',
            'bar_style' => ConeBarStyle::class,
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
     * コーンバー機材マスター
     *
     * @return BelongsTo<Equipment, $this>
     */
    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class, 'equipment_id');
    }

    /**
     * 始点カラーコーン
     *
     * @return BelongsTo<SiteMapCone, $this>
     */
    public function startCone(): BelongsTo
    {
        return $this->belongsTo(SiteMapCone::class, 'start_cone_id');
    }

    /**
     * 終点カラーコーン
     *
     * @return BelongsTo<SiteMapCone, $this>
     */
    public function endCone(): BelongsTo
    {
        return $this->belongsTo(SiteMapCone::class, 'end_cone_id');
    }
}
