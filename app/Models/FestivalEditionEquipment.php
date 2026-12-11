<?php

namespace App\Models;

use Database\Factories\FestivalEditionEquipmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'festival_edition_id',
    'equipment_id',
    'required_quantity',
    'stock_quantity',
    'bring_in_quantity',
    'notes',
    'updated_by',
])]
class FestivalEditionEquipment extends Model
{
    /** @use HasFactory<FestivalEditionEquipmentFactory> */
    use HasFactory;

    protected $table = 'festival_edition_equipments';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'festival_edition_id' => 'integer',
            'equipment_id' => 'integer',
            'required_quantity' => 'integer',
            'stock_quantity' => 'integer',
            'bring_in_quantity' => 'integer',
            'updated_by' => 'integer',
        ];
    }

    public function festivalEdition(): BelongsTo
    {
        return $this->belongsTo(FestivalEdition::class, 'festival_edition_id');
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class, 'equipment_id');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
