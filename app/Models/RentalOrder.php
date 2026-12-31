<?php

namespace App\Models;

use Database\Factories\RentalOrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'festival_edition_id',
    'vendor_name',
    'tax_rate',
    'notes',
    'updated_by',
])]
class RentalOrder extends Model
{
    /** @use HasFactory<RentalOrderFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'festival_edition_id' => 'integer',
            'tax_rate' => 'float',
            'updated_by' => 'integer',
        ];
    }

    public function festivalEdition(): BelongsTo
    {
        return $this->belongsTo(FestivalEdition::class, 'festival_edition_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(RentalOrderLine::class, 'rental_order_id')->ordered();
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
