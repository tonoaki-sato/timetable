<?php

namespace Database\Factories;

use App\Enums\VisitorMap\VisitorMapSection;
use App\Models\VisitorMap;
use App\Models\VisitorMapSpot;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VisitorMapSpot>
 */
class VisitorMapSpotFactory extends Factory
{
    protected $model = VisitorMapSpot::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'visitor_map_id' => VisitorMap::factory(),
            'visitor_map_category_id' => null,
            'map_section' => VisitorMapSection::North,
            'booth_facility_master_id' => null,
            'site_map_placement_id' => null,
            'pin_number' => $this->faker->numberBetween(1, 80),
            'booth_code' => 'A'.$this->faker->numberBetween(1, 51),
            'name' => $this->faker->company(),
            'sub_category' => 'メイン通り',
            'description' => $this->faker->words(4, true),
            'is_cancelled' => false,
            'show_on_map' => true,
            'show_in_card_list' => true,
            'toilet_type' => null,
            'has_nursing_room' => false,
            'pin_x' => $this->faker->randomFloat(2, 108, 820),
            'pin_y' => 114.00,
            'label_text' => null,
            'label_x' => null,
            'label_y' => null,
            'show_leader_line' => false,
            'display_order' => 10,
            'notes' => null,
        ];
    }
}
