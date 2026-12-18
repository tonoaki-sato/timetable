<?php

namespace Tests\Feature;

use App\Enums\LogisticsDayPhase;
use App\Enums\LogisticsPointType;
use App\Enums\LogisticsRouteDirection;
use App\Models\Equipment;
use App\Models\FestivalEdition;
use App\Models\FestivalEditionEquipment;
use App\Models\Location;
use App\Models\SiteBaseMap;
use App\Models\SiteMap;
use App\Models\SiteMapLogisticsCallout;
use App\Models\SiteMapLogisticsPoint;
use App\Models\SiteMapLogisticsRoute;
use App\Models\SiteMapLogisticsRouteEquipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteMapLogisticsRouteEditorTest extends TestCase
{
    use RefreshDatabase;

    protected User $operator;

    protected FestivalEdition $edition;

    protected SiteBaseMap $baseMap;

    protected SiteMap $siteMap;

    protected Location $location;

    protected Equipment $chairEq;

    protected Equipment $tableEq;

    protected Equipment $unregisteredEq;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = User::factory()->create(['role' => 'operator', 'is_active' => true]);
        $this->edition = FestivalEdition::factory()->create(['year' => 2026, 'edition_number' => 34]);
        $this->baseMap = SiteBaseMap::factory()->asDefault()->create();
        $this->siteMap = SiteMap::factory()->logisticsRoute()->create([
            'festival_edition_id' => $this->edition->id,
            'site_base_map_id' => $this->baseMap->id,
            'title' => '第34回 搬入・搬出経路図テスト',
        ]);
        $this->location = Location::factory()->create(['name' => '東商店街倉庫']);

        $this->chairEq = Equipment::factory()->committee()->create(['name' => 'パイプ椅子', 'unit' => '脚']);
        $this->tableEq = Equipment::factory()->committee()->create(['name' => '長机', 'unit' => '台']);
        $this->unregisteredEq = Equipment::factory()->committee()->create(['name' => '年次未設定機材', 'unit' => '個']);
    }

    public function test_logistics_editor_handles_unregistered_and_registered_edition_equipments_with_strict_csp(): void
    {
        // 年次必要数が未登録時は誘導警告が表示されること
        $emptyRes = $this->actingAs($this->operator)->get(route('site-maps.editor', $this->siteMap));
        $emptyRes->assertOk()
            ->assertSee('年次資機材必要数が未登録です')
            ->assertSee(route('equipments.requirements.index', ['festival_edition_id' => $this->edition->id]), false);

        // 必要数 > 0 の年次機材を登録し、子レコード（拠点・経路・機材・吹き出し）を作成した状態で描画・CSP検証
        FestivalEditionEquipment::create([
            'festival_edition_id' => $this->edition->id,
            'equipment_id' => $this->chairEq->id,
            'required_quantity' => 30,
        ]);

        $point = SiteMapLogisticsPoint::create([
            'site_map_id' => $this->siteMap->id,
            'location_id' => $this->location->id,
            'point_type' => LogisticsPointType::Storage->value,
            'label' => '東商店街倉庫',
            'pos_x' => 300.0,
            'pos_y' => 120.0,
            'color_hex' => '#d97706',
        ]);
        $route = SiteMapLogisticsRoute::create([
            'site_map_id' => $this->siteMap->id,
            'step_number' => 1,
            'day_phase' => LogisticsDayPhase::Day1Morning->value,
            'start_time' => '08:00',
            'end_time' => '08:45',
            'direction' => LogisticsRouteDirection::CarryIn->value,
            'title' => 'パイプ椅子一次搬入',
            'from_point_id' => $point->id,
            'waypoints' => [['x' => 300, 'y' => 120], ['x' => 360, 'y' => 260]],
        ]);
        SiteMapLogisticsRouteEquipment::create([
            'site_map_logistics_route_id' => $route->id,
            'equipment_id' => $this->chairEq->id,
            'quantity' => 20,
            'notes' => '台車2台分',
        ]);
        SiteMapLogisticsCallout::create([
            'site_map_id' => $this->siteMap->id,
            'target_route_id' => $route->id,
            'anchor_x' => 330.0,
            'anchor_y' => 190.0,
            'box_x' => 350.0,
            'box_y' => 160.0,
            'body' => '歩行者注意',
        ]);

        $res = $this->actingAs($this->operator)->get(route('site-maps.editor', $this->siteMap));
        $res->assertOk()
            ->assertSee('パイプ椅子 (必要: 30脚)')
            ->assertDontSee('年次資機材必要数が未登録です')
            ->assertDontSee('年次未設定機材')
            ->assertSee('id="btn-logistics-mode-select"', false)
            ->assertDontSee('id="btn-logistics-mode-pan"', false)
            ->assertDontSee('右クリック', false)
            ->assertSee('id="logistics-routes-list"', false)
            ->assertSee('id="insp-route-equipments-section"', false);

        $html = (string) $res->getContent();
        $this->assertMatchesRegularExpression('/site-map-editor(?:-[a-zA-Z0-9_-]+)?\.js/', $html);
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*(?:\bsrc=|\bnonce=))[^>]*>/i', $html);
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+=/i', $html);
        $this->assertDoesNotMatchRegularExpression('/\sstyle=/i', $html);
    }

    public function test_logistics_route_point_callout_crud_reorder_equipment_sync_and_pdf(): void
    {
        FestivalEditionEquipment::create([
            'festival_edition_id' => $this->edition->id,
            'equipment_id' => $this->chairEq->id,
            'required_quantity' => 25,
        ]);
        FestivalEditionEquipment::create([
            'festival_edition_id' => $this->edition->id,
            'equipment_id' => $this->tableEq->id,
            'required_quantity' => 10,
        ]);

        // 1. ポイント作成・更新
        $p1Res = $this->actingAs($this->operator)
            ->postJson(route('site-maps.logistics-points.store', $this->siteMap), [
                'location_id' => $this->location->id,
                'point_type' => LogisticsPointType::Storage->value,
                'label' => '積出倉庫',
                'pos_x' => 300.0,
                'pos_y' => 100.0,
            ])
            ->assertCreated();
        $point1Id = (int) $p1Res->json('point.id');

        $p2Res = $this->actingAs($this->operator)
            ->postJson(route('site-maps.logistics-points.store', $this->siteMap), [
                'point_type' => LogisticsPointType::Destination->value,
                'label' => 'メイン会場',
                'pos_x' => 380.0,
                'pos_y' => 450.0,
            ])
            ->assertCreated();
        $point2Id = (int) $p2Res->json('point.id');

        // 2. 経路を2本作成（移動順 1, 2）
        $r1Res = $this->actingAs($this->operator)
            ->postJson(route('site-maps.logistics-routes.store', $this->siteMap), [
                'day_phase' => LogisticsDayPhase::Day1Morning->value,
                'start_time' => '08:00',
                'end_time' => '08:40',
                'direction' => LogisticsRouteDirection::CarryIn->value,
                'title' => '第1便 机搬入',
                'from_point_id' => $point1Id,
                'to_point_id' => $point2Id,
                'color_hex' => '#2563eb',
                'stroke_style' => 'solid',
                'waypoints' => [['x' => 300, 'y' => 100], ['x' => 380, 'y' => 450]],
            ])
            ->assertCreated()
            ->assertJsonPath('route.step_number', 1);
        $route1Id = (int) $r1Res->json('route.id');

        $r2Res = $this->actingAs($this->operator)
            ->postJson(route('site-maps.logistics-routes.store', $this->siteMap), [
                'day_phase' => LogisticsDayPhase::Day2Evening->value,
                'start_time' => '17:30',
                'end_time' => '18:30',
                'direction' => LogisticsRouteDirection::CarryOut->value,
                'title' => '撤収便 全回収',
                'from_point_id' => $point2Id,
                'to_point_id' => $point1Id,
                'color_hex' => '#dc2626',
                'stroke_style' => 'dashed',
                'waypoints' => [['x' => 380, 'y' => 450], ['x' => 300, 'y' => 100]],
            ])
            ->assertCreated()
            ->assertJsonPath('route.step_number', 2);
        $route2Id = (int) $r2Res->json('route.id');

        // 3. 移動順並べ替え（route2 -> 1番, route1 -> 2番）
        $this->actingAs($this->operator)
            ->postJson(route('site-maps.logistics-routes.reorder', $this->siteMap), [
                'ordered_ids' => [$route2Id, $route1Id],
            ])
            ->assertOk();

        $this->assertSame(1, SiteMapLogisticsRoute::findOrFail($route2Id)->step_number);
        $this->assertSame(2, SiteMapLogisticsRoute::findOrFail($route1Id)->step_number);

        // 4. 経路従属機材の同期（年次必要数登録済みのみ許可、未登録は422拒否）
        $this->actingAs($this->operator)
            ->putJson(route('site-maps.logistics-routes.equipments.sync', [$this->siteMap, $route1Id]), [
                'equipments' => [
                    ['equipment_id' => $this->unregisteredEq->id, 'quantity' => 5],
                ],
            ])
            ->assertStatus(422);

        $this->actingAs($this->operator)
            ->putJson(route('site-maps.logistics-routes.equipments.sync', [$this->siteMap, $route1Id]), [
                'equipments' => [
                    ['equipment_id' => $this->tableEq->id, 'quantity' => 8, 'notes' => '軽トラ積載'],
                    ['equipment_id' => $this->chairEq->id, 'quantity' => 15, 'notes' => '台車積載'],
                ],
            ])
            ->assertOk()
            ->assertJsonCount(2, 'route.equipments');

        $this->assertDatabaseHas('site_map_logistics_route_equipments', [
            'site_map_logistics_route_id' => $route1Id,
            'equipment_id' => $this->tableEq->id,
            'quantity' => 8,
        ]);

        // 5. 吹き出し追加＆図面種別不一致拒否（ブース図面に対して経路追加は422）
        $this->actingAs($this->operator)
            ->postJson(route('site-maps.logistics-callouts.store', $this->siteMap), [
                'target_route_id' => $route1Id,
                'anchor_x' => 340.0,
                'anchor_y' => 275.0,
                'box_x' => 360.0,
                'box_y' => 245.0,
                'body' => '段差注意',
            ])
            ->assertCreated();

        $boothMap = SiteMap::factory()->boothFacility()->create([
            'festival_edition_id' => $this->edition->id,
            'site_base_map_id' => $this->baseMap->id,
        ]);
        $this->actingAs($this->operator)
            ->postJson(route('site-maps.logistics-points.store', $boothMap), [
                'point_type' => LogisticsPointType::Storage->value,
                'label' => '種別不一致',
                'pos_x' => 100.0,
                'pos_y' => 100.0,
            ])
            ->assertStatus(422);

        // 6. 動的 A3 ベクターPDFダウンロード
        $pdfRes = $this->actingAs($this->operator)->get(route('site-maps.pdf', $this->siteMap));
        $pdfRes->assertOk();
        $pdfRes->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', (string) $pdfRes->getContent());
    }
}
