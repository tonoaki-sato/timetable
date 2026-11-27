<?php

namespace Database\Factories;

use App\Models\GozaApplication;
use App\Models\GozaApplicationEquipment;
use App\Models\GozaRentalItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GozaApplicationEquipment>
 */
class GozaApplicationEquipmentFactory extends Factory
{
    protected $model = GozaApplicationEquipment::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'goza_application_id' => GozaApplication::factory(),
            'goza_rental_item_id' => GozaRentalItem::factory(),
            'requested_qty' => 1,
            'unit_price' => 500,
            'unit_pack_size' => 1,
            'unit_label' => '個',
            'subtotal_fee' => 500,
        ];
    }
}
