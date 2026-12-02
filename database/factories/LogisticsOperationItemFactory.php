<?php

namespace Database\Factories;

use App\Models\Equipment;
use App\Models\LogisticsOperation;
use App\Models\LogisticsOperationItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LogisticsOperationItem>
 */
class LogisticsOperationItemFactory extends Factory
{
    protected $model = LogisticsOperationItem::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'logistics_operation_id' => LogisticsOperation::factory(),
            'equipment_id' => Equipment::factory(),
            'item_name' => fake()->randomElement(['カラーコーン', '足踏み式給水設備', 'タープテント', 'ウエイト（ござ市用）', '消火器']),
            'quantity' => fake()->numberBetween(1, 20),
            'unit' => fake()->randomElement(['個', '台', '張', '本']),
            'quantity_note' => null,
            'is_checked' => false,
            'checked_at' => null,
            'display_order' => 10,
        ];
    }

    /**
     * 検品チェック済み状態
     */
    public function checked(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_checked' => true,
            'checked_at' => now(),
        ]);
    }

    /**
     * マスター外の自由入力荷物
     */
    public function freeText(string $name = '台車・養生テープ一式'): static
    {
        return $this->state(fn (array $attributes): array => [
            'equipment_id' => null,
            'item_name' => $name,
            'quantity' => 1,
            'unit' => '式',
        ]);
    }
}
