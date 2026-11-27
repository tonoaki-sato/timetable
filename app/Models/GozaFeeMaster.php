<?php

namespace App\Models;

use App\Enums\Goza\GozaBoothCategory;
use Database\Factories\GozaFeeMasterFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'booth_category',
    'display_label',
    'member_first_unit_fee',
    'member_extra_unit_fee',
    'general_unit_fee',
    'revised_at',
    'revision_note',
])]
class GozaFeeMaster extends Model
{
    /** @use HasFactory<GozaFeeMasterFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'member_first_unit_fee' => 'integer',
            'member_extra_unit_fee' => 'integer',
            'general_unit_fee' => 'integer',
            'revised_at' => 'date',
        ];
    }

    public function getBoothCategoryEnumAttribute(): ?GozaBoothCategory
    {
        return GozaBoothCategory::tryFrom((string) $this->booth_category);
    }
}
