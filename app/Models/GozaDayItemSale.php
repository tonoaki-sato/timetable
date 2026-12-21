<?php

namespace App\Models;

use Database\Factories\GozaDayItemSaleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'festival_edition_id',
    'sale_day',
    'goza_application_id',
    'goza_rental_item_id',
    'quantity',
    'unit_price',
    'subtotal_amount',
    'notes',
])]
class GozaDayItemSale extends Model
{
    /** @use HasFactory<GozaDayItemSaleFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'festival_edition_id' => 'integer',
            'sale_day' => 'integer',
            'goza_application_id' => 'integer',
            'goza_rental_item_id' => 'integer',
            'quantity' => 'integer',
            'unit_price' => 'integer',
            'subtotal_amount' => 'integer',
        ];
    }

    public function festivalEdition(): BelongsTo
    {
        return $this->belongsTo(FestivalEdition::class, 'festival_edition_id');
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(GozaApplication::class, 'goza_application_id');
    }

    public function rentalItem(): BelongsTo
    {
        return $this->belongsTo(GozaRentalItem::class, 'goza_rental_item_id');
    }
}
