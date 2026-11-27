<?php

namespace Database\Factories;

use App\Enums\Goza\FestivalEditionStatus;
use App\Models\FestivalEdition;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FestivalEdition>
 */
class FestivalEditionFactory extends Factory
{
    protected $model = FestivalEdition::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $year = fake()->unique()->numberBetween(2020, 2099);

        return [
            'year' => $year,
            'edition_number' => $year - 1992,
            'name' => '第'.($year - 1992)."回 保土ケ谷宿場まつり（{$year}）",
            'status' => FestivalEditionStatus::Planning->value,
            'notes' => null,
        ];
    }
}
