<?php

namespace Database\Factories;

use App\Enums\SiteMapType;
use App\Models\FestivalEdition;
use App\Models\SiteBaseMap;
use App\Models\SiteMap;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SiteMap>
 */
class SiteMapFactory extends Factory
{
    protected $model = SiteMap::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'festival_edition_id' => FestivalEdition::factory(),
            'site_base_map_id' => SiteBaseMap::factory(),
            'title' => fake()->words(3, true).' 図面',
            'map_type' => SiteMapType::BoothFacility->value,
            'created_by' => User::factory(),
            'updated_by' => null,
        ];
    }

    public function boothFacility(): static
    {
        return $this->state(fn (array $attributes): array => [
            'map_type' => SiteMapType::BoothFacility->value,
        ]);
    }

    public function cone(): static
    {
        return $this->state(fn (array $attributes): array => [
            'map_type' => SiteMapType::Cone->value,
        ]);
    }

    public function logisticsRoute(): static
    {
        return $this->state(fn (array $attributes): array => [
            'map_type' => SiteMapType::LogisticsRoute->value,
        ]);
    }
}
