<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'booth_facility_master_id',
    'equipment_id',
    'quantity',
    'notes',
])]
class BoothFacilityMasterEquipment extends Model
{
    /**
     * @var string
     */
    protected $table = 'booth_facility_master_equipments';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'booth_facility_master_id' => 'integer',
            'equipment_id' => 'integer',
            'quantity' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * ブース・設備マスターとのリレーション
     *
     * @return BelongsTo<BoothFacilityMaster, $this>
     */
    public function boothFacilityMaster(): BelongsTo
    {
        return $this->belongsTo(BoothFacilityMaster::class, 'booth_facility_master_id');
    }

    /**
     * 資機材マスターとのリレーション
     *
     * @return BelongsTo<Equipment, $this>
     */
    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class, 'equipment_id');
    }
}
