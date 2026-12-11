<?php

namespace Database\Factories;

use App\Models\Equipment;
use App\Models\Location;
use App\Models\Staff;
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
            'type' => $isCommittee ? 'committee' : 'rental',
            'unit' => fake()->randomElement(['個', '本', '張', '台', '組', '式']),
            'storage_location_id' => $isCommittee ? Location::factory() : null,
            'owner_staff_id' => null,
            'description' => fake()->optional()->sentence(),
            'created_by' => User::factory(),
        ];
    }

    /**
     * 実行委員会備品
     */
    public function committee(?Location $location = null): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'committee',
            'storage_location_id' => $location !== null ? $location->id : Location::factory(),
            'owner_staff_id' => null,
        ]);
    }

    /**
     * レンタル機材
     */
    public function rental(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'rental',
            'storage_location_id' => null,
            'owner_staff_id' => null,
        ]);
    }

    /**
     * 個人持込機材
     */
    public function personal(?Staff $owner = null): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'personal',
            'storage_location_id' => null,
            'owner_staff_id' => $owner !== null ? $owner->id : Staff::factory(),
        ]);
    }

    /**
     * 保管場所（拠点マスター）を指定
     */
    public function withStorageLocation(?Location $location = null): static
    {
        return $this->state(fn (array $attributes) => [
            'storage_location_id' => $location !== null ? $location->id : Location::factory(),
        ]);
    }

    /**
     * 所有者（スタッフ）を指定
     */
    public function withOwner(?Staff $staff = null): static
    {
        return $this->state(fn (array $attributes) => [
            'owner_staff_id' => $staff !== null ? $staff->id : Staff::factory(),
        ]);
    }
}
