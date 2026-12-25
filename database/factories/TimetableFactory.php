<?php

namespace Database\Factories;

use App\Models\FestivalEdition;
use App\Models\Timetable;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Timetable>
 */
class TimetableFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'festival_edition_id' => FestivalEdition::factory(),
            'target_date' => now()->addDays(fake()->unique()->numberBetween(1, 3650))->format('Y-m-d'),
            'name' => fake()->randomElement([
                '前日設営・交通予告看板配置',
                'まつり本番運行 1日目 (パレード・神輿)',
                'まつり本番運行 2日目 (例大祭式典)',
                '撤収・道路原状回復',
            ]),
            'description' => fake()->realText(50),
            'start_time' => '08:00:00',
            'end_time' => '18:00:00',
            'goza_reception_start_time' => '09:00:00',
            'road_periods' => [
                ['start_time' => '10:00', 'end_time' => '18:00', 'label' => '通行止め', 'status' => 'closed'],
            ],
            'festival_periods' => [
                ['start_time' => '09:00', 'end_time' => '11:00', 'label' => 'ござ市受付開始', 'status' => 'active'],
                ['start_time' => '11:00', 'end_time' => '17:00', 'label' => '開催中', 'status' => 'active'],
            ],
            'created_by' => User::factory(),
        ];
    }

    /**
     * 運行中状態（本日開催）
     */
    public function active(): static
    {
        return $this->state(fn (array $attributes) => [
            'target_date' => now()->toDateString(),
        ]);
    }

    /**
     * 準備中状態（未来日開催）
     */
    public function draft(): static
    {
        return $this->state(fn (array $attributes) => [
            'target_date' => now()->addDays(fake()->unique()->numberBetween(1, 3650))->format('Y-m-d'),
        ]);
    }

    /**
     * 運行完了状態（過去日開催）
     */
    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'target_date' => now()->subDays(fake()->unique()->numberBetween(1, 3650))->format('Y-m-d'),
        ]);
    }
}
