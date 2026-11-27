<?php

namespace Database\Factories;

use App\Enums\EquipmentCategory;
use App\Models\Equipment;
use App\Models\Location;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Equipment>
 */
class EquipmentFactory extends Factory
{
    protected $model = Equipment::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $isCommittee = fake()->boolean(60);

        return [
            'code' => null,
            'name' => fake()->randomElement(['カラーコーン', '足踏み式給水設備', 'パイプテント 2K×3K', 'ござ市用テント', '折りたたみ大型台車', '放送設備一式']),
            'specification' => null,
            'category' => EquipmentCategory::Other->value,
            'type' => $isCommittee ? 'committee' : 'rental',
            'checkout_rule' => 'free',
            'quantity' => $isCommittee ? fake()->numberBetween(2, 60) : null,
            'is_approximate_quantity' => false,
            'unit' => fake()->randomElement(['個', '本', '張', '台', '組', '式']),
            'is_purchasable_on_shortage' => false,
            'storage_location_id' => null,
            'description' => fake()->optional()->sentence(),
            'display_order' => fake()->numberBetween(1, 100),
            'created_by' => User::factory(),
        ];
    }

    /**
     * 委員会管理機材
     */
    public function committee(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'committee',
            'quantity' => fake()->numberBetween(2, 60),
            'storage_location_id' => null,
        ]);
    }

    /**
     * レンタル機材
     */
    public function rental(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'rental',
            'quantity' => null,
            'is_approximate_quantity' => false,
            'storage_location_id' => null,
        ]);
    }

    /**
     * 私物（個人持ち込み）資材
     */
    public function personal(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'personal',
            'quantity' => fake()->numberBetween(1, 20),
            'storage_location_id' => null,
            'checkout_rule' => 'leader_only',
        ]);
    }

    /**
     * 定常保管場所（拠点マスター）を指定
     */
    public function withStorageLocation(?Location $location = null): static
    {
        return $this->state(fn (array $attributes) => [
            'storage_location_id' => $location !== null ? $location->id : Location::factory(),
        ]);
    }

    /**
     * 概数管理資材
     */
    public function approximate(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_approximate_quantity' => true,
        ]);
    }
}
