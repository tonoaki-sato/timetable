<?php

namespace Database\Factories;

use App\Enums\RentalLineType;
use App\Models\Equipment;
use App\Models\RentalOrder;
use App\Models\RentalOrderLine;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RentalOrderLine>
 */
class RentalOrderLineFactory extends Factory
{
    protected $model = RentalOrderLine::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'rental_order_id' => RentalOrder::factory(),
            'line_type' => RentalLineType::Equipment->value,
            'equipment_id' => Equipment::factory()->rental(),
            'name' => fake()->randomElement(['パイプテント', 'ベニヤテーブル', '折りたたみイス', '発電機']),
            'unit' => '台',
            'quantity' => fake()->numberBetween(1, 10),
            'unit_price' => 2000,
            'rate' => null,
            'notes' => null,
            'display_order' => 10,
        ];
    }

    public function equipment(?Equipment $equipment = null): static
    {
        return $this->state(fn (array $attributes) => [
            'line_type' => RentalLineType::Equipment->value,
            'equipment_id' => $equipment?->id ?? Equipment::factory()->rental(),
            'name' => $equipment?->name ?? $attributes['name'],
            'unit' => $equipment?->unit ?? $attributes['unit'],
        ]);
    }

    public function expense(): static
    {
        return $this->state(fn (array $attributes) => [
            'line_type' => RentalLineType::Expense->value,
            'equipment_id' => null,
            'name' => '運搬・搬入出諸経費',
            'unit' => '式',
            'quantity' => 1,
            'unit_price' => 15000,
            'rate' => null,
        ]);
    }

    public function overhead(float $rate = 10.0): static
    {
        return $this->state(fn (array $attributes) => [
            'line_type' => RentalLineType::Overhead->value,
            'equipment_id' => null,
            'name' => '営業経費',
            'unit' => '式',
            'quantity' => 1,
            'unit_price' => 0,
            'rate' => $rate,
        ]);
    }

    public function discount(): static
    {
        return $this->state(fn (array $attributes) => [
            'line_type' => RentalLineType::Discount->value,
            'equipment_id' => null,
            'name' => '協賛・長期取引値引き',
            'unit' => '式',
            'quantity' => 1,
            'unit_price' => -5000,
            'rate' => null,
        ]);
    }
}
