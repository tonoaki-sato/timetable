<?php

namespace Database\Factories;

use App\Enums\VisitorMap\VisitorBaseMapSource;
use App\Enums\VisitorMap\VisitorMapLayoutTemplate;
use App\Enums\VisitorMap\VisitorMapPaperSize;
use App\Enums\VisitorMap\VisitorMapStatus;
use App\Enums\VisitorMap\VisitorMapThemeStyle;
use App\Models\FestivalEdition;
use App\Models\VisitorMap;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VisitorMap>
 */
class VisitorMapFactory extends Factory
{
    protected $model = VisitorMap::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'festival_edition_id' => FestivalEdition::factory(),
            'source_timetable_id' => null,
            'title' => $this->faker->words(3, true).' ガイドマップ',
            'subtitle' => '2026年10月11日(日)・12日(月・祝) 11:00〜17:00（通行止め 10:00〜18:00）',
            'status' => VisitorMapStatus::Draft,
            'layout_template' => VisitorMapLayoutTemplate::TwoSideSplit,
            'paper_size' => VisitorMapPaperSize::A3,
            'theme_style' => VisitorMapThemeStyle::ShukubaEdo,
            'theme_bg_color' => '#F9F2E2',
            'base_map_source' => VisitorBaseMapSource::Builtin,
            'builtin_map_key' => 'hodogaya_shukuba_v1',
            'canvas_viewbox' => '0 0 960 330',
            'show_legend' => true,
            'footer_note' => '※内容は直前に変更になる場合があります',
            'credit_text' => '主催：保土ケ谷宿場まつり実行委員会・保土ケ谷駅西口商店街',
        ];
    }
}
