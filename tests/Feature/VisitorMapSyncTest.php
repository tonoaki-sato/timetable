<?php

namespace Tests\Feature;

use App\Enums\BoothFacilityCategory;
use App\Enums\SiteMapShape;
use App\Enums\VisitorMap\VisitorFacilityKind;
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
            'name' => 'La Ray Empanada',
            'category' => BoothFacilityCategory::GozaOutdoorCooking->value,
            'notes' => 'エンパナーダ',
        ]);
        $a50 = BoothFacilityMaster::create([
            'festival_edition_id' => $edition->id,
            'area_id' => $areaA->id,
            'name' => 'La Ray Empanada',
            'category' => BoothFacilityCategory::GozaOutdoorCooking->value,
        ]);

        // 飛び地同一店舗 (A35 と A17) は別ピンに分離
        $a35 = BoothFacilityMaster::create([
            'festival_edition_id' => $edition->id,
            'area_id' => $areaA->id,
            'name' => 'スタンドライカ',
            'category' => BoothFacilityCategory::GozaOutdoorCooking->value,
        ]);
        $a17 = BoothFacilityMaster::create([
            'festival_edition_id' => $edition->id,
            'area_id' => $areaA->id,
            'name' => 'スタンドライカ',
            'category' => BoothFacilityCategory::GozaOutdoorCooking->value,
        ]);

        // 空きコマは除外
        BoothFacilityMaster::create([
            'festival_edition_id' => $edition->id,
            'area_id' => $areaA->id,
            'name' => null,
            'category' => BoothFacilityCategory::GozaCookedFood->value,
        ]);

        // 水道・スタッフ控室は除外、本陣・トイレは描画対象
        BoothFacilityMaster::create([
            'festival_edition_id' => $edition->id,
            'area_id' => $areaB->id,
            'name' => '給水設備①',
            'category' => BoothFacilityCategory::WaterSupply->value,
        ]);
        BoothFacilityMaster::create([
            'festival_edition_id' => $edition->id,
            'area_id' => $areaB->id,
            'name' => 'スタッフ控室',
            'category' => BoothFacilityCategory::StaffRoom->value,
        ]);
        $hqItem = BoothFacilityMaster::create([
            'festival_edition_id' => $edition->id,
            'area_id' => $areaB->id,
            'name' => '本陣・運営本部',
            'category' => BoothFacilityCategory::Headquarters->value,
        ]);
        BoothFacilityMaster::create([
            'festival_edition_id' => $edition->id,
            'area_id' => $areaB->id,
            'name' => '仮設トイレ（無料）',
            'category' => BoothFacilityCategory::ToiletFree->value,
        ]);
        BoothFacilityMaster::create([
            'festival_edition_id' => $edition->id,
            'area_id' => $areaB->id,
            'name' => '公衆トイレ（有料）',
            'category' => BoothFacilityCategory::ToiletPaid->value,
        ]);
        BoothFacilityMaster::create([
            'festival_edition_id' => $edition->id,
            'area_id' => $areaB->id,
            'name' => '授乳室テント',
            'category' => BoothFacilityCategory::NursingRoom->value,
        ]);

        SiteMapPlacement::create([
            'site_map_id' => $siteMap->id,
            'booth_facility_master_id' => $a51->id,
            'code' => 'A51',
            'shape' => SiteMapShape::BoothWithTent->value,
            'pos_x' => 353.94,
            'pos_y' => 123.59,
        ]);
        SiteMapPlacement::create([
            'site_map_id' => $siteMap->id,
            'booth_facility_master_id' => $a50->id,
            'code' => 'A50',
            'shape' => SiteMapShape::BoothWithTent->value,
            'pos_x' => 353.94,
            'pos_y' => 140.00,
        ]);
        SiteMapPlacement::create([
            'site_map_id' => $siteMap->id,
            'booth_facility_master_id' => $a35->id,
            'code' => 'A35',
            'shape' => SiteMapShape::BoothWithTent->value,
            'pos_x' => 353.94,
            'pos_y' => 500.00,
        ]);
        SiteMapPlacement::create([
            'site_map_id' => $siteMap->id,
            'booth_facility_master_id' => $a17->id,
            'code' => 'A17',
            'shape' => SiteMapShape::BoothWithTent->value,
            'pos_x' => 720.00,
            'pos_y' => 500.00,
        ]);

        SiteMapPlacement::create([
            'site_map_id' => $siteMap->id,
            'booth_facility_master_id' => $hqItem->id,
            'code' => 'HQ-01',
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
        $this->assertCount(4, $facilities);
        $hq = $facilities->firstWhere('facility_kind', VisitorFacilityKind::Headquarters);
        $this->assertNotNull($hq);
        $this->assertSame(496.0, (float) $hq->pos_x);
        $this->assertSame(188.0, (float) $hq->pos_y);

        $this->assertSame('無料トイレ', $facilities->firstWhere('facility_kind', VisitorFacilityKind::Toilet)?->label);
        $this->assertSame('100円トイレ', $facilities->firstWhere('facility_kind', VisitorFacilityKind::ToiletPaid)?->label);
        $this->assertSame('授乳室', $facilities->firstWhere('facility_kind', VisitorFacilityKind::Nursing)?->label);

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
