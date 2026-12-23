<?php

namespace Database\Factories;

use App\Models\EditionLane;
use App\Models\FestivalEdition;
use App\Models\Lane;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EditionLane>
 */
class EditionLaneFactory extends Factory
{
    protected $model = EditionLane::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'festival_edition_id' => FestivalEdition::factory(),
            'lane_id' => Lane::factory(),
            'lead_staff_id' => null,
            'notes' => null,
        ];
    }
}
