<?php

namespace App\Models;

use App\Enums\Goza\GozaBoothCategory;
use Database\Factories\GozaApplicationLineFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'goza_application_id',
    'booth_category',
    'booth_units',
    'unit_fee',
    'subtotal_fee',
])]
class GozaApplicationLine extends Model
{
    /** @use HasFactory<GozaApplicationLineFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'goza_application_id' => 'integer',
            'booth_units' => 'decimal:1',
            'unit_fee' => 'integer',
            'subtotal_fee' => 'integer',
        ];
    }

    public function getBoothCategoryEnumAttribute(): GozaBoothCategory
    {
        return GozaBoothCategory::tryFrom((string) $this->booth_category) ?? GozaBoothCategory::General;
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(GozaApplication::class, 'goza_application_id');
    }
}
