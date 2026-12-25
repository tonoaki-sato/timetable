<?php

namespace App\Models;

use App\Enums\Goza\GozaFireUsageType;
use App\Enums\Goza\GozaFoodHygieneType;
use Database\Factories\GozaApplicationHygieneProfileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'goza_application_id',
    'food_hygiene_type',
    'food_manager_name',
    'food_manager_phone',
    'cooking_process_notes',
    'has_in_store_handwash',
    'food_labeling_confirmed',
    'ng_food_checked',
    'fire_usage_type',
    'is_own_storefront',
    'heating_equipment_details',
    'needs_three_side_screen',
    'brings_own_screen',
])]
class GozaApplicationHygieneProfile extends Model
{
    /** @use HasFactory<GozaApplicationHygieneProfileFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'goza_application_id' => 'integer',
            'has_in_store_handwash' => 'boolean',
            'food_labeling_confirmed' => 'boolean',
            'ng_food_checked' => 'boolean',
            'is_own_storefront' => 'boolean',
            'needs_three_side_screen' => 'boolean',
            'brings_own_screen' => 'boolean',
        ];
    }

    public function getFoodHygieneTypeEnumAttribute(): GozaFoodHygieneType
    {
        return GozaFoodHygieneType::tryFrom((string) $this->food_hygiene_type) ?? GozaFoodHygieneType::None;
    }

    public function getFireUsageTypeEnumAttribute(): GozaFireUsageType
    {
        return GozaFireUsageType::tryFrom((string) $this->fire_usage_type) ?? GozaFireUsageType::None;
    }

    /**
     * @return BelongsTo<GozaApplication, $this>
     */
    public function application(): BelongsTo
    {
        return $this->belongsTo(GozaApplication::class, 'goza_application_id');
    }
}
