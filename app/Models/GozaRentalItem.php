<?php

namespace App\Models;

use App\Enums\Goza\GozaRentalItemRole;
use Database\Factories\GozaRentalItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'bundled_rental_item_id',
    'item_role',
    'name',
    'unit_price',
    'unit_pack_size',
    'unit_label',
    'description',
    'is_active',
    'display_order',
    'revised_at',
    'revision_note',
])]
class GozaRentalItem extends Model
{
    /** @use HasFactory<GozaRentalItemFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'bundled_rental_item_id' => 'integer',
            'unit_price' => 'integer',
            'unit_pack_size' => 'integer',
            'is_active' => 'boolean',
            'display_order' => 'integer',
            'revised_at' => 'date',
        ];
    }

    public function getItemRoleEnumAttribute(): GozaRentalItemRole
    {
        return GozaRentalItemRole::tryFrom((string) $this->item_role) ?? GozaRentalItemRole::Other;
    }

    public function isConsumable(): bool
    {
        return $this->item_role_enum->isConsumable();
    }

    public function bundledRentalItem(): BelongsTo
    {
        return $this->belongsTo(self::class, 'bundled_rental_item_id');
    }

    public function applicationEquipments(): HasMany
    {
        return $this->hasMany(GozaApplicationEquipment::class, 'goza_rental_item_id');
    }

    public function dayItemSales(): HasMany
    {
        return $this->hasMany(GozaDayItemSale::class, 'goza_rental_item_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeRentalOnly(Builder $query): Builder
    {
        return $query->where('item_role', '!=', GozaRentalItemRole::Consumable->value);
    }

    public function scopeConsumable(Builder $query): Builder
    {
        return $query->where('item_role', GozaRentalItemRole::Consumable->value);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('display_order')->orderBy('id');
    }
}
