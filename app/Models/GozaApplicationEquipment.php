<?php

namespace App\Models;

use Database\Factories\GozaApplicationEquipmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'goza_application_id',
    'goza_rental_item_id',
    'requested_qty',
    'bundled_qty',
    'unit_price',
    'unit_pack_size',
    'unit_label',
    'subtotal_fee',
])]
class GozaApplicationEquipment extends Model
{
    /** @use HasFactory<GozaApplicationEquipmentFactory> */
    use HasFactory;

    protected $table = 'goza_application_equipments';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'goza_application_id' => 'integer',
            'goza_rental_item_id' => 'integer',
            'requested_qty' => 'integer',
            'bundled_qty' => 'integer',
            'unit_price' => 'integer',
            'unit_pack_size' => 'integer',
            'subtotal_fee' => 'integer',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(GozaApplication::class, 'goza_application_id');
    }

    public function rentalItem(): BelongsTo
    {
        return $this->belongsTo(GozaRentalItem::class, 'goza_rental_item_id');
    }

    public function dayHandovers(): HasMany
    {
        return $this->hasMany(GozaDayEquipmentHandover::class, 'goza_application_equipment_id');
    }
}
