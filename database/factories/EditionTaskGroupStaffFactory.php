<?php

namespace Database\Factories;

use App\Enums\TaskGroupStaffRole;
use App\Models\EditionTaskGroupStaff;
use App\Models\FestivalEdition;
use App\Models\Staff;
use App\Models\TaskGroup;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EditionTaskGroupStaff>
 */
class EditionTaskGroupStaffFactory extends Factory
{
    protected $model = EditionTaskGroupStaff::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'festival_edition_id' => FestivalEdition::factory(),
            'task_group_id' => TaskGroup::factory(),
            'staff_id' => Staff::factory(),
            'role' => TaskGroupStaffRole::Member->value,
            'target_date' => null,
            'notes' => null,
        ];
    }

    /**
     * 主担当ロール状態
     */
    public function lead(): static
    {
        return $this->state(fn (): array => [
            'role' => TaskGroupStaffRole::Lead->value,
        ]);
    }
}
