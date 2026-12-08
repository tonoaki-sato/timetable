<?php

namespace Database\Factories;

use App\Enums\LaneType;
use App\Models\Lane;
use App\Presenters\LanePresenter;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Lane>
 */
class LaneFactory extends Factory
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
            'lane_type' => LaneType::FullDay->value,
            'is_headquarters' => false,
            'color' => fake()->randomElement(array_keys(LanePresenter::COLOR_OPTIONS)),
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
            'lane_type' => LaneType::FullDay->value,
        ]);
    }

    public function timeSlot(): static
    {
        return $this->state(fn (array $attributes): array => [
            'lane_type' => LaneType::TimeSlot->value,
        ]);
    }

    public function headquarters(): static
    {
        return $this->state(fn (array $attributes): array => [
            'lane_type' => LaneType::FullDay->value,
            'is_headquarters' => true,
        ]);
    }
}
