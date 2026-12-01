<?php

namespace App\Models;

use App\Enums\VisitorMap\VisitorCategoryIcon;
use Database\Factories\VisitorMapCategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'visitor_map_id',
    'code',
    'name',
    'color_hex',
    'icon_key',
    'display_order',
    'is_visible_in_legend',
])]
class VisitorMapCategory extends Model
{
    /** @use HasFactory<VisitorMapCategoryFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'visitor_map_id' => 'integer',
            'icon_key' => VisitorCategoryIcon::class,
            'display_order' => 'integer',
            'is_visible_in_legend' => 'boolean',
        ];
    }

    public function visitorMap(): BelongsTo
    {
        return $this->belongsTo(VisitorMap::class, 'visitor_map_id');
    }

    public function spots(): HasMany
    {
        return $this->hasMany(VisitorMapSpot::class, 'visitor_map_category_id')
            ->orderBy('pin_number')
            ->orderBy('id');
    }
}
