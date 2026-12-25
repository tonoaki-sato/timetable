<?php

namespace Database\Factories;

use App\Enums\Goza\GozaFireUsageType;
use App\Enums\Goza\GozaFoodHygieneType;
use App\Models\GozaApplication;
use App\Models\GozaApplicationHygieneProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GozaApplicationHygieneProfile>
 */
class GozaApplicationHygieneProfileFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'goza_application_id' => GozaApplication::factory(),
            'food_hygiene_type' => GozaFoodHygieneType::None->value,
            'food_manager_name' => null,
            'food_manager_phone' => null,
            'cooking_process_notes' => null,
            'has_in_store_handwash' => false,
            'food_labeling_confirmed' => false,
            'ng_food_checked' => false,
            'fire_usage_type' => GozaFireUsageType::None->value,
            'is_own_storefront' => false,
            'heating_equipment_details' => null,
            'needs_three_side_screen' => false,
            'brings_own_screen' => false,
        ];
    }
}
