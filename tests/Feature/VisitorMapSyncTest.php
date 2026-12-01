<?php

namespace Tests\Feature;

use App\Enums\BoothCategory;
use App\Enums\FacilityType;
use App\Enums\LayoutItemType;
use App\Models\FestivalEdition;
use App\Models\LayoutArea;
use App\Models\LayoutItem;
use App\Models\LayoutMap;
use App\Models\SiteBaseMap;
use App\Models\SiteMapPlacement;
use App\Models\Timetable;
use App\Models\User;
use App\Models\VisitorMap;
use App\Models\VisitorMapSpot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VisitorMapSyncTest extends TestCase
{
    use RefreshDatabase;

    protected User $operator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = User::factory()->create(['role' => 'operator', 'is_active' => true]);
    }

    public function test_initial_sync_groups_adjacent_booths_splits_distant_ones_and_excludes_water_and_staff_room(): void
    {
        $edition = FestivalEdition::factory()->create(['year' => 2026]);
        $baseMap = SiteBaseMap::factory()->asDefault()->create();
        $timetable = Timetable::factory()->create([
            'festival_edition_id' => $edition->id,
            'site_base_map_id' => $baseMap->id,
        ]);

        $layoutMap = LayoutMap::create([
            'timetable_id' => $timetable->id,
            'name' => 'テスト配置',
        ]);
        $areaA = LayoutArea::create(['name' => 'メイン通りA列（東側歩道）', 'display_order' => 10, 'is_active' => true]);
        $areaB = LayoutArea::create(['name' => 'メイン通りB列（西側歩道）', 'display_order' => 20, 'is_active' => true]);

        // 隣接コマ (A50 + A51) は 1ピンに統合
        $a51 = LayoutItem::create([
            'layout_map_id' => $layoutMap->id,
            'layout_area_id' => $areaA->id,
            'item_type' => LayoutItemType::Booth,
            'code' => 'A51',
            'name' => 'La Ray Empanada',
            'category' => BoothCategory::GozaOutdoorCooking->value,
            'notes' => 'エンパナーダ',
            'display_order' => 10,
        ]);
        LayoutItem::create([
            'layout_map_id' => $layoutMap->id,
            'layout_area_id' => $areaA->id,
            'item_type' => LayoutItemType::Booth,
            'code' => 'A50',
            'name' => 'La Ray Empanada',
            'category' => BoothCategory::GozaOutdoorCooking->value,
            'display_order' => 11,
        ]);

        // 飛び地同一店舗 (A35 と A17) は別ピンに分離
        LayoutItem::create([
            'layout_map_id' => $layoutMap->id,
            'layout_area_id' => $areaA->id,
            'item_type' => LayoutItemType::Booth,
            'code' => 'A35',
            'name' => 'スタンドライカ',
            'category' => BoothCategory::GozaOutdoorCooking->value,
            'display_order' => 20,
        ]);
        LayoutItem::create([
            'layout_map_id' => $layoutMap->id,
            'layout_area_id' => $areaA->id,
            'item_type' => LayoutItemType::Booth,
            'code' => 'A17',
            'name' => 'スタンドライカ',
            'category' => BoothCategory::GozaOutdoorCooking->value,
            'display_order' => 30,
        ]);

        // 空きコマは除外
        LayoutItem::create([
            'layout_map_id' => $layoutMap->id,
            'layout_area_id' => $areaA->id,
            'item_type' => LayoutItemType::Booth,
            'code' => 'A44',
            'name' => null,
            'category' => BoothCategory::GozaCookedFood->value,
            'display_order' => 40,
        ]);

        // 水道・スタッフ控室は除外、本陣・トイレは描画対象
        LayoutItem::create([
            'layout_map_id' => $layoutMap->id,
            'layout_area_id' => $areaB->id,
            'item_type' => LayoutItemType::Facility,
            'code' => 'W-01',
            'name' => '給水設備①',
            'category' => FacilityType::WaterSupply->value,
            'display_order' => 50,
        ]);
        LayoutItem::create([
            'layout_map_id' => $layoutMap->id,
            'layout_area_id' => $areaB->id,
            'item_type' => LayoutItemType::Facility,
            'code' => 'STBY-01',
            'name' => 'スタッフ控室',
            'category' => FacilityType::StaffRoom->value,
            'display_order' => 60,
        ]);
        $hqItem = LayoutItem::create([
            'layout_map_id' => $layoutMap->id,
            'layout_area_id' => $areaB->id,
            'item_type' => LayoutItemType::Facility,
            'code' => 'HQ-01',
            'name' => '本陣・運営本部',
            'category' => FacilityType::Headquarters->value,
            'display_order' => 70,
        ]);

        SiteMapPlacement::create([
            'timetable_id' => $timetable->id,
            'site_base_map_id' => $baseMap->id,
            'layout_item_id' => $hqItem->id,
            'shape_type' => 'tent_2x15_horiz',
            'display_text' => '本陣詰所',
            'pos_x' => 284.70,
            'pos_y' => 723.67,
        ]);

        $this->actingAs($this->operator)->post(route('visitor-maps.store'), [
            'festival_edition_id' => $edition->id,
            'source_timetable_id' => $timetable->id,
            'title' => '同期テストマップ',
        ])->assertRedirect();

        $map = VisitorMap::query()->where('title', '同期テストマップ')->firstOrFail();

        $spots = $map->spots()->orderBy('pin_number')->get();
        $this->assertCount(3, $spots);
        $this->assertSame('A50-51', $spots[0]->booth_code);
        $this->assertSame('A35', $spots[1]->booth_code);
        $this->assertSame('A17', $spots[2]->booth_code);

        $facilities = $map->facilities()->get();
        $this->assertCount(1, $facilities);
        $this->assertSame('headquarters', $facilities[0]->facility_kind->value);
        $this->assertSame(496.0, (float) $facilities[0]->pos_x);
        $this->assertSame(188.0, (float) $facilities[0]->pos_y);

        // 手動編集保護付き差分同期テスト
        $laRaySpot = $spots->first();
        $laRaySpot->update(['description' => '事務局が手動で書いた説明文']);
        $a51->update(['notes' => '上書きされるべき元メモ', 'name' => 'La Ray 更新店名']);

        $preview = $this->actingAs($this->operator)
            ->getJson(route('visitor-maps.sync-preview', $map))
            ->assertOk()
            ->json('diff');

        $this->assertGreaterThanOrEqual(1, $preview['summary']['updated']);

        $this->actingAs($this->operator)
            ->postJson(route('visitor-maps.sync-apply', $map), [
                'protect_manual_edits' => true,
            ])
            ->assertOk();

        $freshSpot = VisitorMapSpot::findOrFail($laRaySpot->id);
        $this->assertSame('La Ray 更新店名', $freshSpot->name);
        $this->assertSame('事務局が手動で書いた説明文', $freshSpot->description);
    }
}
