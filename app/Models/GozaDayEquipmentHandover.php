<?php

namespace App\Models;

use Database\Factories\GozaDayEquipmentHandoverFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'goza_application_equipment_id',
    'timetable_id',
    'delivered_qty',
    'delivered_at',
    'returned_qty',
    'returned_at',
    'condition_notes',
])]
class GozaDayEquipmentHandover extends Model
{
    /** @use HasFactory<GozaDayEquipmentHandoverFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'goza_application_equipment_id' => 'integer',
            'timetable_id' => 'integer',
            'delivered_qty' => 'integer',
            'delivered_at' => 'datetime',
            'returned_qty' => 'integer',
            'returned_at' => 'datetime',
        ];
    }

    public function applicationEquipment(): BelongsTo
    {
        return $this->belongsTo(GozaApplicationEquipment::class, 'goza_application_equipment_id');
    }

    public function timetable(): BelongsTo
    {
        return $this->belongsTo(Timetable::class, 'timetable_id');
    }
}
