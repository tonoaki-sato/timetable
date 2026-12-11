<?php

namespace Database\Factories;

use App\Enums\Goza\GozaRentalItemRole;
use App\Models\Equipment;
use App\Models\GozaRentalItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GozaRentalItem>
 */
class GozaRentalItemFactory extends Factory
{
    protected $model = GozaRentalItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'equipment_id' => Equipment::factory(),
            'item_role' => GozaRentalItemRole::Other->value,
            'name' => 'ウエイト',
            'unit_price' => 500,
            'unit_pack_size' => 1,
            'unit_label' => '個',
            'description' => '1個単位で貸出',
            'is_active' => true,
            'display_order' => 10,
            'revised_at' => now()->toDateString(),
            'revision_note' => null,
        ];
    }
}
