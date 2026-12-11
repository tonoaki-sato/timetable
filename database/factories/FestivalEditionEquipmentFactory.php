<?php

namespace Database\Factories;

use App\Models\Equipment;
use App\Models\FestivalEdition;
use App\Models\FestivalEditionEquipment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FestivalEditionEquipment>
 */
class FestivalEditionEquipmentFactory extends Factory
{
    protected $model = FestivalEditionEquipment::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'festival_edition_id' => FestivalEdition::factory(),
            'equipment_id' => Equipment::factory(),
            'required_quantity' => null,
            'stock_quantity' => null,
            'bring_in_quantity' => null,
            'notes' => null,
            'updated_by' => User::factory(),
        ];
    }
}
