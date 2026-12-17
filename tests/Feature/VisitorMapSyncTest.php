<?php

namespace Tests\Feature;

use App\Enums\BoothFacilityCategory;
use App\Enums\SiteMapShape;
use App\Models\Area;
use App\Models\BoothFacilityMaster;
use App\Models\FestivalEdition;
use App\Models\SiteBaseMap;
use App\Models\SiteMap;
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
        $siteMap = SiteMap::factory()->boothFacility()->create([
            'festival_edition_id' => $edition->id,
            'site_base_map_id' => $baseMap->id,
        ]);
        $timetable = Timetable::factory()->create([
            'festival_edition_id' => $edition->id,
        ]);

        $areaA = Area::create(['name' => 'メイン通りA列（東側歩道）', 'display_order' => 10, 'is_active' => true]);
        $areaB = Area::create(['name' => 'メイン通りB列（西側歩道）', 'display_order' => 20, 'is_active' => true]);

        // 隣接コマ (A50 + A51) は 1ピンに統合
        $a51 = BoothFacilityMaster::create([
            'festival_edition_id' => $edition->id,
            'area_id' => $areaA->id,
            'code' => 'A51',
            'name' => 'La Ray Empanada',
            'category' => BoothFacilityCategory::GozaOutdoorCooking->value,
            'notes' => 'エンパナーダ',
        ]);
        BoothFacilityMaster::create([
            'festival_edition_id' => $edition->id,
            'area_id' => $areaA->id,
            'code' => 'A50',
            'name' => 'La Ray Empanada',
            'category' => BoothFacilityCategory::GozaOutdoorCooking->value,
        ]);

        // 飛び地同一店舗 (A35 と A17) は別ピンに分離
        BoothFacilityMaster::create([
            'festival_edition_id' => $edition->id,
            'area_id' => $areaA->id,
            'code' => 'A35',
            'name' => 'スタンドライカ',
            'category' => BoothFacilityCategory::GozaOutdoorCooking->value,
        ]);
        BoothFacilityMaster::create([
            'festival_edition_id' => $edition->id,
            'area_id' => $areaA->id,
            'code' => 'A17',
            'name' => 'スタンドライカ',
            'category' => BoothFacilityCategory::GozaOutdoorCooking->value,
        ]);

        // 空きコマは除外
        BoothFacilityMaster::create([
            'festival_edition_id' => $edition->id,
            'area_id' => $areaA->id,
            'code' => 'A44',
            'name' => null,
            'category' => BoothFacilityCategory::GozaCookedFood->value,
        ]);

        // 水道・スタッフ控室は除外、本陣・トイレは描画対象
        BoothFacilityMaster::create([
            'festival_edition_id' => $edition->id,
            'area_id' => $areaB->id,
            'code' => 'W-01',
            'name' => '給水設備①',
            'category' => BoothFacilityCategory::WaterSupply->value,
        ]);
        BoothFacilityMaster::create([
            'festival_edition_id' => $edition->id,
            'area_id' => $areaB->id,
            'code' => 'STBY-01',
            'name' => 'スタッフ控室',
            'category' => BoothFacilityCategory::StaffRoom->value,
        ]);
        $hqItem = BoothFacilityMaster::create([
            'festival_edition_id' => $edition->id,
            'area_id' => $areaB->id,
            'code' => 'HQ-01',
            'name' => '本陣・運営本部',
            'category' => BoothFacilityCategory::Headquarters->value,
        ]);

        SiteMapPlacement::create([
            'site_map_id' => $siteMap->id,
            'booth_facility_master_id' => $hqItem->id,
            'shape' => SiteMapShape::Tent2x15Horiz->value,
            'label_override' => '本陣詰所',
            'pos_x' => 284.70,
            'pos_y' => 723.67,
        ]);

        $this->actingAs($this->operator)->post(route('visitor-maps.store'), [
            'festival_edition_id' => $edition->id,
            'populate_from_masters' => true,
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
