<?php

namespace App\Models;

use App\Enums\BarricadeType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * バリケード配置モデル（A型バリケード / 樹脂製単管バリケード）
 *
 * @property int $id
 * @property int $site_map_id
 * @property int $equipment_id
 * @property string $barricade_type
 * @property numeric-string|float $pos_x
 * @property numeric-string|float $pos_y
 * @property int $rotation
 * @property string|null $label
 * @property string|null $notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read SiteMap $siteMap
 * @property-read Equipment $equipment
 */
#[Fillable([
    'site_map_id',
    'equipment_id',
    'barricade_type',
    'pos_x',
    'pos_y',
    'rotation',
    'label',
    'notes',
])]
class SiteMapBarricade extends Model
{
    /**
     * @var string
     */
    protected $table = 'site_map_barricades';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'site_map_id' => 'integer',
            'equipment_id' => 'integer',
            'pos_x' => 'decimal:2',
            'pos_y' => 'decimal:2',
            'rotation' => 'integer',
            'barricade_type' => BarricadeType::class,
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
     * バリケード機材マスター
     *
     * @return BelongsTo<Equipment, $this>
     */
    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class, 'equipment_id');
    }

    /**
     * このバリケードに紐づく吹き出し一覧
     *
     * @return HasMany<SiteMapCallout, $this>
     */
    public function callouts(): HasMany
    {
        return $this->hasMany(SiteMapCallout::class, 'target_barricade_id');
    }
}
