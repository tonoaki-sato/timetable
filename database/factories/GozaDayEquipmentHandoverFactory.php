<?php

namespace Database\Factories;

use App\Models\GozaApplicationEquipment;
use App\Models\GozaDayEquipmentHandover;
use App\Models\Timetable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GozaDayEquipmentHandover>
 */
class GozaDayEquipmentHandoverFactory extends Factory
{
    protected $model = GozaDayEquipmentHandover::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'goza_application_equipment_id' => GozaApplicationEquipment::factory(),
            'timetable_id' => Timetable::factory(),
            'delivered_qty' => 0,
            'delivered_at' => null,
            'returned_qty' => 0,
            'returned_at' => null,
            'condition_notes' => null,
        ];
    }
}
