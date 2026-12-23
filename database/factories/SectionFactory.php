<?php

namespace Database\Factories;

use App\Enums\SectionType;
use App\Models\Section;
use App\Presenters\SectionPresenter;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Section>
 */
class SectionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->word().'班',
            'section_type' => SectionType::FullDay->value,
            'is_headquarters' => false,
            'color' => fake()->randomElement(array_keys(SectionPresenter::COLOR_OPTIONS)),
            'icon' => fake()->randomElement(['🔺', '🚰', '🚻', '🚨', '🎈', '🏮', '🧺', '🏛️', '🧹', '🪧']),
            'description' => fake()->sentence(),
            'display_order' => fake()->numberBetween(10, 100),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }

    public function fullDay(): static
    {
        return $this->state(fn (array $attributes): array => [
            'section_type' => SectionType::FullDay->value,
        ]);
    }

    public function timeSlot(): static
    {
        return $this->state(fn (array $attributes): array => [
            'section_type' => SectionType::TimeSlot->value,
        ]);
    }

    public function headquarters(): static
    {
        return $this->state(fn (array $attributes): array => [
            'section_type' => SectionType::FullDay->value,
            'is_headquarters' => true,
        ]);
    }
}
