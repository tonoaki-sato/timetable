<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * ござ市コマ割当モデル（従: ブース枠とござ市申込の紐づけ・占有区画数）
 *
 * 火気区分・自店舗前・店内手洗い対応可等の属性は正本である GozaApplication へ委譲する。
 *
 * @property int $id
 * @property int $booth_facility_master_id
 * @property int $goza_application_id
 * @property numeric-string|float $booth_units
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'booth_facility_master_id',
    'goza_application_id',
    'booth_units',
])]
class GozaBoothAssignment extends Model
{
    /**
     * @var string
     */
    protected $table = 'goza_booth_assignments';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'booth_facility_master_id' => 'integer',
            'goza_application_id' => 'integer',
            'booth_units' => 'decimal:1',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * 割当先のブース・設備マスター
     *
     * @return BelongsTo<BoothFacilityMaster, $this>
     */
    public function boothFacilityMaster(): BelongsTo
    {
        return $this->belongsTo(BoothFacilityMaster::class, 'booth_facility_master_id');
    }

    /**
     * 割当元のござ市申込
     *
     * @return BelongsTo<GozaApplication, $this>
     */
    public function gozaApplication(): BelongsTo
    {
        return $this->belongsTo(GozaApplication::class, 'goza_application_id');
    }
}
