<?php

namespace Database\Factories;

use App\Enums\Goza\GozaRentalItemRole;
use App\Models\GozaDayItemSale;
use App\Models\GozaRentalItem;
use App\Models\Timetable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GozaDayItemSale>
 */
class GozaDayItemSaleFactory extends Factory
{
    protected $model = GozaDayItemSale::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $quantity = $this->faker->numberBetween(1, 5);
        $unitPrice = 100;

        return [
            'timetable_id' => Timetable::factory(),
            'goza_application_id' => null,
            'goza_rental_item_id' => GozaRentalItem::factory()->state([
                'item_role' => GozaRentalItemRole::Consumable->value,
                'name' => '追加ゴミ袋（45L）',
                'unit_price' => $unitPrice,
                'unit_pack_size' => 1,
                'unit_label' => '枚',
            ]),
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'subtotal_amount' => $quantity * $unitPrice,
            'notes' => null,
        ];
    }
}
