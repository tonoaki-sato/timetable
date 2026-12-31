<?php

namespace Database\Factories;

use App\Enums\RentalBreakdownAggregationMode;
use App\Enums\RentalBreakdownDisplayMode;
use App\Models\FestivalEdition;
use App\Models\RentalBreakdownGroup;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RentalBreakdownGroup>
 */
class RentalBreakdownGroupFactory extends Factory
{
    protected $model = RentalBreakdownGroup::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'festival_edition_id' => FestivalEdition::factory(),
            'sub_label' => '◆特設',
            'name' => fake()->words(2, true),
            'display_mode' => RentalBreakdownDisplayMode::Expand->value,
            'aggregation_mode' => RentalBreakdownAggregationMode::Sum->value,
            'show_summary_column' => true,
            'auto_include_goza' => false,
            'display_order' => 10,
            'is_visible' => true,
        ];
    }
}
