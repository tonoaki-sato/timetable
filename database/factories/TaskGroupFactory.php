<?php

namespace Database\Factories;

use App\Models\Section;
use App\Models\TaskGroup;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaskGroup>
 */
class TaskGroupFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'section_id' => null,
            'name' => $this->faker->unique()->words(2, true),
            'color' => $this->faker->randomElement(['amber', 'sky', 'emerald', 'purple', 'pink', 'red', 'orange', 'indigo', 'teal', 'yellow', 'slate']),
            'icon' => '📂',
            'description' => $this->faker->optional()->sentence(),
            'display_order' => $this->faker->numberBetween(1, 100) * 10,
            'is_active' => true,
        ];
    }

    /**
     * 担当班未割当状態
     */
    public function unassigned(): static
    {
        return $this->state(fn (): array => [
            'section_id' => null,
        ]);
    }

    /**
     * 指定の担当班マスターへ割り当てた状態
     */
    public function forSection(Section $section): static
    {
        return $this->state(fn (): array => [
            'section_id' => $section->id,
        ]);
    }

    /**
     * 無効化状態
     */
    public function inactive(): static
    {
        return $this->state(fn (): array => [
            'is_active' => false,
        ]);
    }
}
