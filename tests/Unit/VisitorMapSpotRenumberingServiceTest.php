<?php

namespace Tests\Unit;

use App\Enums\VisitorMap\VisitorBaseMapSource;
use App\Enums\VisitorMap\VisitorMapSection;
use App\Models\FestivalEdition;
use App\Models\VisitorMap;
use App\Models\VisitorMapCategory;
use App\Models\VisitorMapSpot;
use App\Services\VisitorMap\VisitorMapSpotRenumberingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VisitorMapSpotRenumberingServiceTest extends TestCase
{
    use RefreshDatabase;

    private VisitorMapSpotRenumberingService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(VisitorMapSpotRenumberingService::class);
    }

    public function test_renumbers_builtin_map_spatially_across_all_zones_and_tolerates_small_y_jitter(): void
    {
        $edition = FestivalEdition::factory()->create(['year' => 2026]);
        $map = VisitorMap::factory()->create([
            'festival_edition_id' => $edition->id,
            'base_map_source' => VisitorBaseMapSource::Builtin,
        ]);
        $cat = VisitorMapCategory::factory()->create(['visitor_map_id' => $map->id]);

        $create = fn (string $name, VisitorMapSection $section, ?float $x, ?float $y, int $pin): VisitorMapSpot => VisitorMapSpot::factory()->create([
            'visitor_map_id' => $map->id,
            'visitor_map_category_id' => $cat->id,
            'map_section' => $section,
            'name' => $name,
            'pin_number' => $pin,
            'display_order' => $pin * 10,
            'pin_x' => $x,
            'pin_y' => $y,
            'show_on_map' => true,
            'show_in_card_list' => true,
        ]);

        // あえて逆順・ランダム番号で投入（A列にわずかなYブレあり）
        $southNull = $create('南・座標なし', VisitorMapSection::South, null, null, 99);
        $southTaxBot = $create('南・税務署下段', VisitorMapSection::South, 450.0, 288.0, 90);
        $southTaxTop = $create('南・税務署上段', VisitorMapSection::South, 500.0, 252.0, 88);
        $southNjcBot = $create('南・NJC下段', VisitorMapSection::South, 240.0, 288.0, 85);
        $southNjcTop = $create('南・NJC上段', VisitorMapSection::South, 260.0, 252.0, 80);
        $southBRight = $create('南・B列右', VisitorMapSection::South, 620.0, 184.0, 75);
        $southBLeft = $create('南・B列左', VisitorMapSection::South, 220.0, 192.0, 70);
        $southARight = $create('南・A列右', VisitorMapSection::South, 500.0, 110.0, 65);
        $southALeft = $create('南・A列左', VisitorMapSection::South, 150.0, 118.0, 60);

        $northNull = $create('北・座標なし', VisitorMapSection::North, null, null, 55);
        $northNagaBot = $create('北・長島下段', VisitorMapSection::North, 600.0, 288.0, 50);
        $northNagaTop = $create('北・長島上段', VisitorMapSection::North, 700.0, 252.0, 45);
        $northSsBot = $create('北・SS下段', VisitorMapSection::North, 250.0, 288.0, 40);
        $northSsTop = $create('北・SS上段', VisitorMapSection::North, 300.0, 252.0, 35);
        $northBRight = $create('北・B列右', VisitorMapSection::North, 700.0, 182.0, 30);
        $northBLeft = $create('北・B列左', VisitorMapSection::North, 200.0, 194.0, 25);
        $northARight = $create('北・A列右', VisitorMapSection::North, 400.0, 112.0, 20);
        $northALeft = $create('北・A列左', VisitorMapSection::North, 120.0, 116.0, 15);

        $result = $this->service->renumberBySpatialPosition($map);

        $ordered = $map->spots()->orderBy('pin_number')->get();
        $expectedNames = [
            '北・A列左',
            '北・A列右',
            '北・B列左',
            '北・B列右',
            '北・SS上段',
            '北・SS下段',
            '北・長島上段',
            '北・長島下段',
            '北・座標なし',
            '南・A列左',
            '南・A列右',
            '南・B列左',
            '南・B列右',
            '南・NJC上段',
            '南・NJC下段',
            '南・税務署上段',
            '南・税務署下段',
            '南・座標なし',
        ];

        $this->assertSame($expectedNames, $ordered->pluck('name')->all());
        $this->assertSame(range(1, 18), $ordered->pluck('pin_number')->all());
        $this->assertSame(range(10, 180, 10), $ordered->pluck('display_order')->all());

        $this->assertSame(18, $result->activeCount);
        $this->assertSame(0, $result->hiddenCount);
        $this->assertSame(18, $result->changedCount);
        $this->assertCount(18, $result->previousNumbers);

        $prevById = collect($result->previousNumbers)->keyBy('id');
        $this->assertSame(15, $prevById->get($northALeft->id)['pin_number']);
        $this->assertSame(150, $prevById->get($northALeft->id)['display_order']);
        $this->assertSame(99, $prevById->get($southNull->id)['pin_number']);
        $this->assertSame('空間位置順に連番整理しました（18件: #1〜#18）', $result->summaryMessage());
    }

    public function test_compacts_numbers_by_moving_only_fully_hidden_spots_to_the_end(): void
    {
        $edition = FestivalEdition::factory()->create(['year' => 2026]);
        $map = VisitorMap::factory()->create([
            'festival_edition_id' => $edition->id,
            'base_map_source' => VisitorBaseMapSource::Builtin,
        ]);
        $cat = VisitorMapCategory::factory()->create(['visitor_map_id' => $map->id]);

        $visibleFirst = VisitorMapSpot::factory()->create([
            'visitor_map_id' => $map->id,
            'visitor_map_category_id' => $cat->id,
            'map_section' => VisitorMapSection::North,
            'name' => '表示A1',
            'pin_number' => 10,
            'display_order' => 10,
            'pin_x' => 100.0,
            'pin_y' => 114.0,
            'show_on_map' => true,
            'show_in_card_list' => true,
            'is_cancelled' => false,
        ]);

        $hiddenNorth = VisitorMapSpot::factory()->create([
            'visitor_map_id' => $map->id,
            'visitor_map_category_id' => $cat->id,
            'map_section' => VisitorMapSection::North,
            'name' => '完全非表示・北',
            'pin_number' => 2,
            'display_order' => 20,
            'pin_x' => 130.0,
            'pin_y' => 114.0,
            'show_on_map' => false,
            'show_in_card_list' => false,
        ]);

        $mapOnly = VisitorMapSpot::factory()->create([
            'visitor_map_id' => $map->id,
            'visitor_map_category_id' => $cat->id,
            'map_section' => VisitorMapSection::North,
            'name' => 'ピンだけ表示',
            'pin_number' => 30,
            'display_order' => 30,
            'pin_x' => 200.0,
            'pin_y' => 114.0,
            'show_on_map' => true,
            'show_in_card_list' => false,
        ]);

        $cardOnly = VisitorMapSpot::factory()->create([
            'visitor_map_id' => $map->id,
            'visitor_map_category_id' => $cat->id,
            'map_section' => VisitorMapSection::North,
            'name' => 'カードだけ表示',
            'pin_number' => 40,
            'display_order' => 40,
            'pin_x' => 260.0,
            'pin_y' => 114.0,
            'show_on_map' => false,
            'show_in_card_list' => true,
        ]);

        $cancelledVisible = VisitorMapSpot::factory()->create([
            'visitor_map_id' => $map->id,
            'visitor_map_category_id' => $cat->id,
            'map_section' => VisitorMapSection::South,
            'name' => '当日休止だが出力対象',
            'pin_number' => 50,
            'display_order' => 50,
            'pin_x' => 180.0,
            'pin_y' => 114.0,
            'show_on_map' => true,
            'show_in_card_list' => true,
            'is_cancelled' => true,
        ]);

        $hiddenSouth = VisitorMapSpot::factory()->create([
            'visitor_map_id' => $map->id,
            'visitor_map_category_id' => $cat->id,
            'map_section' => VisitorMapSection::South,
            'name' => '完全非表示・南',
            'pin_number' => 1,
            'display_order' => 5,
            'pin_x' => 120.0,
            'pin_y' => 114.0,
            'show_on_map' => false,
            'show_in_card_list' => false,
        ]);

        $result = $this->service->renumberBySpatialPosition($map);

        $ordered = $map->spots()->orderBy('pin_number')->get();
        $this->assertSame([
            $visibleFirst->id,
            $mapOnly->id,
            $cardOnly->id,
            $cancelledVisible->id,
            $hiddenNorth->id,
            $hiddenSouth->id,
        ], $ordered->pluck('id')->all());

        $this->assertSame([1, 2, 3, 4, 5, 6], $ordered->pluck('pin_number')->all());
        $this->assertSame([10, 20, 30, 40, 50, 60], $ordered->pluck('display_order')->all());
        $this->assertSame(4, $result->activeCount);
        $this->assertSame(2, $result->hiddenCount);
        $this->assertSame('空間位置順に連番整理しました（表示 4件: #1〜#4 ／ 非表示 2件を末尾退避）', $result->summaryMessage());
    }

    public function test_custom_upload_map_sorts_by_horizontal_row_bands(): void
    {
        $edition = FestivalEdition::factory()->create(['year' => 2026]);
        $map = VisitorMap::factory()->create([
            'festival_edition_id' => $edition->id,
            'base_map_source' => VisitorBaseMapSource::CustomUpload,
            'canvas_viewbox' => '0 0 1000 600',
        ]);
        $cat = VisitorMapCategory::factory()->create(['visitor_map_id' => $map->id]);

        // rowTolerance = max(24, 600 * 0.08) = 48.0
        $spots = [
            ['name' => '座標なし', 'x' => null, 'y' => null, 'pin' => 1],
            ['name' => '下段右', 'x' => 700.0, 'y' => 360.0, 'pin' => 2],
            ['name' => '下段左', 'x' => 200.0, 'y' => 340.0, 'pin' => 3],
            ['name' => '上段右', 'x' => 800.0, 'y' => 120.0, 'pin' => 4],
            ['name' => '上段中', 'x' => 450.0, 'y' => 145.0, 'pin' => 5],
            ['name' => '上段左', 'x' => 100.0, 'y' => 110.0, 'pin' => 6],
        ];

        foreach ($spots as $item) {
            VisitorMapSpot::factory()->create([
                'visitor_map_id' => $map->id,
                'visitor_map_category_id' => $cat->id,
                'map_section' => VisitorMapSection::North,
                'name' => $item['name'],
                'pin_number' => $item['pin'],
                'pin_x' => $item['x'],
                'pin_y' => $item['y'],
                'show_on_map' => true,
                'show_in_card_list' => true,
            ]);
        }

        $this->service->renumberBySpatialPosition($map);

        $this->assertSame(
            ['上段左', '上段中', '上段右', '下段左', '下段右', '座標なし'],
            $map->spots()->orderBy('pin_number')->pluck('name')->all()
        );
    }

    public function test_returns_empty_summary_for_map_without_spots(): void
    {
        $edition = FestivalEdition::factory()->create(['year' => 2026]);
        $map = VisitorMap::factory()->create(['festival_edition_id' => $edition->id]);

        $result = $this->service->renumberBySpatialPosition($map);

        $this->assertSame(0, $result->activeCount);
        $this->assertSame(0, $result->hiddenCount);
        $this->assertSame(0, $result->changedCount);
        $this->assertSame([], $result->previousNumbers);
        $this->assertSame('対象スポットがありません', $result->summaryMessage());
    }
}
