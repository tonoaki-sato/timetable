<?php

namespace Database\Factories;

use App\Models\Equipment;
use App\Models\EquipmentRentalPrice;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EquipmentRentalPrice>
 */
class EquipmentRentalPriceFactory extends Factory
{
    protected $model = EquipmentRentalPrice::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'equipment_id' => Equipment::factory()->rental(),
            'unit_price' => fake()->randomElement([500, 1000, 2000, 5000, 8000, 12000]),
            'revised_at' => now()->toDateString(),
            'notes' => fake()->optional()->sentence(),
            'created_by' => User::factory(),
        ];
    }
}
