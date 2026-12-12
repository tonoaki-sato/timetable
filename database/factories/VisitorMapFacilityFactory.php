<?php

namespace Database\Factories;

use App\Enums\VisitorMap\VisitorFacilityKind;
use App\Enums\VisitorMap\VisitorMapSection;
use App\Models\VisitorMap;
use App\Models\VisitorMapFacility;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VisitorMapFacility>
 */
class VisitorMapFacilityFactory extends Factory
{
    protected $model = VisitorMapFacility::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'visitor_map_id' => VisitorMap::factory(),
            'map_section' => VisitorMapSection::North,
            'booth_facility_master_id' => null,
            'site_map_placement_id' => null,
            'facility_kind' => VisitorFacilityKind::Toilet,
            'label' => '仮設トイレ（無料）',
            'pos_x' => 422.00,
            'pos_y' => 262.00,
            'scale' => 1.00,
            'rotation' => 0,
            'color_hex' => '#0F766E',
            'show_in_legend' => true,
        ];
    }
}
