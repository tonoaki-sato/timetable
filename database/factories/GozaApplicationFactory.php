<?php

namespace Database\Factories;

use App\Enums\Goza\GozaApplicationSource;
use App\Enums\Goza\GozaApplicationStatus;
use App\Enums\Goza\GozaFireUsageType;
use App\Enums\Goza\GozaFoodHygieneType;
use App\Enums\Goza\GozaMemberType;
use App\Enums\Goza\GozaNotificationStatus;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GozaApplication>
 */
class GozaApplicationFactory extends Factory
{
    protected $model = GozaApplication::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'festival_edition_id' => FestivalEdition::factory(),
            'vendor_id' => Vendor::factory(),
            'application_code' => 'GZ-'.fake()->unique()->numerify('######'),
            'source' => GozaApplicationSource::Manual->value,
            'external_csv_id' => null,
            'member_type' => GozaMemberType::General->value,
            'proxy_name' => null,
            'expected_staff_count' => 2,
            'participant_list_submitted' => true,
            'participant_names' => 'テスト参加者',
            'recommender_name' => null,
            'items_summary' => '物販テスト品目',
            'item_details' => null,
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
            'agreed_rules' => true,
            'total_booth_units' => 1.0,
            'booth_fee_subtotal' => 5000,
            'rental_fee_subtotal' => 0,
            'fee_adjustment' => 0,
            'adjustment_reason' => null,
            'total_fee' => 5000,
            'priority_rank' => 3,
            'status' => GozaApplicationStatus::Received->value,
            'is_confirmed' => false,
            'notification_status' => GozaNotificationStatus::Pending->value,
            'notified_at' => null,
            'consultation_memo' => null,
            'applied_at' => now(),
        ];
    }
}
