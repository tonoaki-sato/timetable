<?php

namespace Tests\Feature;

use App\Enums\SiteMapType;
use App\Models\BoothFacilityMaster;
use App\Models\Equipment;
use App\Models\FestivalEdition;
use App\Models\SiteBaseMap;
use App\Models\SiteMap;
use App\Models\SiteMapCone;
use App\Models\SiteMapLogisticsPoint;
use App\Models\SiteMapLogisticsRoute;
use App\Models\SiteMapPlacement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteMapManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $operator;

    protected User $viewer;

    protected FestivalEdition $editionA;

    protected FestivalEdition $editionB;

    protected SiteBaseMap $activeBaseMap;

    protected SiteBaseMap $inactiveBaseMap;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = User::factory()->create(['role' => 'operator', 'is_active' => true]);
        $this->viewer = User::factory()->create(['role' => 'viewer', 'is_active' => true]);
        $this->editionA = FestivalEdition::factory()->create(['year' => 2026, 'edition_number' => 34, 'name' => '第34回開催']);
        $this->editionB = FestivalEdition::factory()->create(['year' => 2027, 'edition_number' => 35, 'name' => '第35回開催']);
        $this->activeBaseMap = SiteBaseMap::factory()->asDefault()->create(['is_active' => true]);
        $this->inactiveBaseMap = SiteBaseMap::factory()->inactive()->create();
    }

    public function test_index_renders_filters_modals_vite_script_and_strict_csp_with_child_maps(): void
    {
        $boothMap = SiteMap::factory()->boothFacility()->create([
            'festival_edition_id' => $this->editionA->id,
            'site_base_map_id' => $this->activeBaseMap->id,
            'title' => '第34回 ブース配置図',
        ]);
        $coneMap = SiteMap::factory()->cone()->create([
            'festival_edition_id' => $this->editionA->id,
            'site_base_map_id' => $this->activeBaseMap->id,
            'title' => '第34回 カラーコーン図',
        ]);
        SiteMap::factory()->logisticsRoute()->create([
            'festival_edition_id' => $this->editionB->id,
            'site_base_map_id' => $this->activeBaseMap->id,
            'title' => '第35回 搬入搬出経路図',
        ]);

        // ページ内回次セレクトは廃止され、グローバル選択回次（セッション）で自動絞り込みされること
        $res = $this->actingAs($this->viewer)
            ->withSession(['workspace.festival_edition_id' => $this->editionA->id])
            ->get(route('site-maps.index'));
        $res->assertOk()
            ->assertSee('白地図一覧')
            ->assertSee('🗓️ '.$this->editionA->name)
            ->assertSee('第34回 ブース配置図')
            ->assertSee('第34回 カラーコーン図')
            ->assertDontSee('第35回 搬入搬出経路図')
            ->assertDontSee('id="filter-festival-edition"', false)
            ->assertSee('name="festival_edition_id" value="'.$this->editionA->id.'"', false)
            ->assertSee('id="modal-site-map-viewer"', false)
            ->assertDontSee('id="modal-site-map-create"', false)
            ->assertDontSee('id="modal-site-map-edit"', false)
            ->assertDontSee('btn-edit-site-map', false);

        // 別回次へグローバルコンテキスト切替すると該当回次の図面のみ表示されること
        $resB = $this->actingAs($this->viewer)
            ->withSession(['workspace.festival_edition_id' => $this->editionB->id])
            ->get(route('site-maps.index'));
        $resB->assertOk()
            ->assertSee('🗓️ '.$this->editionB->name)
            ->assertSee('第35回 搬入搬出経路図')
            ->assertDontSee('第34回 ブース配置図')
            ->assertDontSee('第34回 カラーコーン図');

        // operator には作成/編集モーダル・ボタン・削除ボタンが表示され、厳格CSP＋Viteアセット検証を通過すること
        $opRes = $this->actingAs($this->operator)
            ->withSession(['workspace.festival_edition_id' => $this->editionA->id])
            ->get(route('site-maps.index'));
        $opRes->assertOk()
            ->assertSee('id="modal-site-map-create"', false)
            ->assertSee('id="modal-site-map-edit"', false)
            ->assertSee('id="btn-open-create-site-map"', false)
            ->assertSee('btn-edit-site-map', false)
            ->assertSee('id="modal-site-map-viewer"', false)
            ->assertSee('id="site-map-filter-form"', false);

        $html = (string) $opRes->getContent();
        $this->assertMatchesRegularExpression('/site-maps-index(?:-[a-zA-Z0-9_-]+)?\.js/', $html);
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*(?:\bsrc=|\bnonce=))[^>]*>/i', $html);
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+=/i', $html);
        $this->assertDoesNotMatchRegularExpression('/\sstyle=/i', $html);

        // 開催年次＋図面種類フィルタ
        $filteredRes = $this->actingAs($this->viewer)->get(route('site-maps.index', [
            'festival_edition_id' => $this->editionA->id,
            'map_type' => SiteMapType::Cone->value,
        ]));
        $filteredRes->assertOk()
            ->assertSee('第34回 カラーコーン図')
            ->assertDontSee('第34回 ブース配置図')
            ->assertDontSee('第35回 搬入搬出経路図')
            ->assertSee(route('site-maps.editor', $coneMap), false)
            ->assertSee(route('site-maps.preview-data', $coneMap), false);
    }

    public function test_operator_can_create_and_update_title_only_across_all_three_map_types(): void
    {
        foreach (SiteMapType::cases() as $type) {
            $res = $this->actingAs($this->operator)->post(route('site-maps.store'), [
                'festival_edition_id' => $this->editionA->id,
                'site_base_map_id' => $this->activeBaseMap->id,
                'title' => "検証用 {$type->label()}",
                'map_type' => $type->value,
            ]);
            $res->assertRedirect(route('site-maps.index', ['festival_edition_id' => $this->editionA->id]));

            $this->assertDatabaseHas('site_maps', [
                'festival_edition_id' => $this->editionA->id,
                'site_base_map_id' => $this->activeBaseMap->id,
                'title' => "検証用 {$type->label()}",
                'map_type' => $type->value,
            ]);
        }

        // タイトルのみ PUT 更新可能（年次・ベース白地図・図面種別は送っても変更されないこと、PATCH は 405）
        $created = SiteMap::firstOrFail();
        $otherBaseMap = SiteBaseMap::factory()->create(['is_active' => true]);
        $originalEditionId = $created->festival_edition_id;
        $originalBaseMapId = $created->site_base_map_id;
        $originalMapType = $created->map_type;
        $otherType = $originalMapType === SiteMapType::Cone->value
            ? SiteMapType::BoothFacility->value
            : SiteMapType::Cone->value;

        $this->actingAs($this->operator)
            ->put(route('site-maps.update', $created), [
                'title' => '  変更後の図面タイトル  ',
                'festival_edition_id' => $this->editionB->id,
                'site_base_map_id' => $otherBaseMap->id,
                'map_type' => $otherType,
            ])
            ->assertRedirect(route('site-maps.index', [
                'festival_edition_id' => $this->editionB->id,
                'map_type' => $otherType,
            ]));

        $this->assertDatabaseHas('site_maps', [
            'id' => $created->id,
            'title' => '変更後の図面タイトル',
            'festival_edition_id' => $originalEditionId,
            'site_base_map_id' => $originalBaseMapId,
            'map_type' => $originalMapType,
        ]);

        // 空タイトル・120文字超はバリデーションエラー、viewer は 403、PATCH は 405
        $this->actingAs($this->operator)
            ->put(route('site-maps.update', $created), ['title' => ''])
            ->assertSessionHasErrors('title');

        $this->actingAs($this->operator)
            ->put(route('site-maps.update', $created), ['title' => str_repeat('あ', 121)])
            ->assertSessionHasErrors('title');

        $this->actingAs($this->viewer)
            ->put(route('site-maps.update', $created), ['title' => '権限なし更新'])
            ->assertForbidden();

        $this->actingAs($this->operator)->patch("/site-maps/{$created->id}", ['title' => '変更不可'])->assertStatus(405);

        // 非アクティブ白地図や不正種別はバリデーションエラー
        $this->actingAs($this->operator)->post(route('site-maps.store'), [
            'festival_edition_id' => $this->editionA->id,
            'site_base_map_id' => $this->inactiveBaseMap->id,
            'title' => '非アクティブ白地図テスト',
            'map_type' => SiteMapType::BoothFacility->value,
        ])->assertSessionHasErrors('site_base_map_id');

        $this->actingAs($this->operator)->post(route('site-maps.store'), [
            'festival_edition_id' => $this->editionA->id,
            'site_base_map_id' => $this->activeBaseMap->id,
            'title' => '不正種別テスト',
            'map_type' => 'unknown_type',
        ])->assertSessionHasErrors('map_type');

        // viewer は作成・削除不可
        $this->actingAs($this->viewer)->post(route('site-maps.store'), [
            'festival_edition_id' => $this->editionA->id,
            'site_base_map_id' => $this->activeBaseMap->id,
            'title' => '権限なし図面',
            'map_type' => SiteMapType::BoothFacility->value,
        ])->assertForbidden();

        $this->actingAs($this->viewer)->delete(route('site-maps.destroy', $created))->assertForbidden();

        // operator による図面削除
        $this->actingAs($this->operator)
            ->delete(route('site-maps.destroy', $created))
            ->assertRedirect(route('site-maps.index', ['festival_edition_id' => $this->editionA->id]));
        $this->assertDatabaseMissing('site_maps', ['id' => $created->id]);
    }

    public function test_preview_data_endpoint_returns_type_specific_json_for_all_types(): void
    {
        $master = BoothFacilityMaster::create([
            'festival_edition_id' => $this->editionA->id,
            'name' => 'プレビュー検証ブース',
            'category' => 'goza_general_goods',
        ]);

        $boothMap = SiteMap::factory()->boothFacility()->create([
            'festival_edition_id' => $this->editionA->id,
            'site_base_map_id' => $this->activeBaseMap->id,
        ]);
        SiteMapPlacement::create([
            'site_map_id' => $boothMap->id,
            'booth_facility_master_id' => $master->id,
            'pos_x' => 120.0,
            'pos_y' => 240.0,
        ]);

        $coneEq = Equipment::factory()->committee()->create();
        $coneMap = SiteMap::factory()->cone()->create([
            'festival_edition_id' => $this->editionA->id,
            'site_base_map_id' => $this->activeBaseMap->id,
        ]);
        SiteMapCone::create([
            'site_map_id' => $coneMap->id,
            'equipment_id' => $coneEq->id,
            'pos_x' => 150.0,
            'pos_y' => 250.0,
        ]);

        $logisticsMap = SiteMap::factory()->logisticsRoute()->create([
            'festival_edition_id' => $this->editionA->id,
            'site_base_map_id' => $this->activeBaseMap->id,
        ]);
        $point = SiteMapLogisticsPoint::create([
            'site_map_id' => $logisticsMap->id,
            'point_type' => 'storage',
            'label' => '東倉庫',
            'pos_x' => 100.0,
            'pos_y' => 100.0,
        ]);
        SiteMapLogisticsRoute::create([
            'site_map_id' => $logisticsMap->id,
            'step_number' => 1,
            'day_phase' => 'day1_morning',
            'direction' => 'carry_in',
            'title' => '倉庫→会場搬入',
            'from_point_id' => $point->id,
            'waypoints' => [['x' => 100, 'y' => 100], ['x' => 250, 'y' => 250]],
        ]);

        $this->actingAs($this->viewer)
            ->getJson(route('site-maps.preview-data', $boothMap))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('site_map.map_type', SiteMapType::BoothFacility->value)
            ->assertJsonPath('data.summary.total_placements', 1);

        $this->actingAs($this->viewer)
            ->getJson(route('site-maps.preview-data', $coneMap))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('site_map.map_type', SiteMapType::Cone->value)
            ->assertJsonPath('data.summary.cones_count', 1);

        $this->actingAs($this->viewer)
            ->getJson(route('site-maps.preview-data', $logisticsMap))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('site_map.map_type', SiteMapType::LogisticsRoute->value)
            ->assertJsonPath('data.summary.routes_count', 1)
            ->assertJsonPath('data.summary.points_count', 1);
    }
}
