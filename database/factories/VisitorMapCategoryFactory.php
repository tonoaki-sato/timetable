<?php

namespace Database\Factories;

use App\Enums\VisitorMap\VisitorCategoryIcon;
use App\Models\VisitorMap;
use App\Models\VisitorMapCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VisitorMapCategory>
 */
class VisitorMapCategoryFactory extends Factory
{
    protected $model = VisitorMapCategory::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'visitor_map_id' => VisitorMap::factory(),
            'code' => 'cat_'.$this->faker->unique()->lexify('????'),
            'name' => $this->faker->randomElement(['屋外調理', '食品・飲料', '雑貨・体験', 'キッチンカー・企業', '特設展示']),
            'color_hex' => $this->faker->randomElement(['#D9532F', '#15803D', '#0369A1', '#EA580C', '#7C3AED']),
            'icon_key' => VisitorCategoryIcon::Store,
            'display_order' => 10,
            'is_visible_in_legend' => true,
        ];
    }
}
