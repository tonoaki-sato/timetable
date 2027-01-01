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
use App\Models\SiteMapCallout;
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
        SiteMapCallout::create([
            'site_map_id' => $this->siteMap->id,
            'show_leader' => true,
            'target_route_id' => $route->id,
            'anchor_x' => 330.0,
            'anchor_y' => 190.0,
            'box_x' => 350.0,
            'box_y' => 160.0,
            'body' => '歩行者注意',
        ]);
        SiteMapCallout::create([
            'site_map_id' => $this->siteMap->id,
            'show_leader' => false,
            'anchor_x' => 420.0,
            'anchor_y' => 240.0,
            'box_x' => 390.0,
            'box_y' => 220.0,
            'title' => '搬入共通メモ',
            'body' => '台車音配慮',
            'color_theme' => 'slate',
        ]);

        $res = $this->actingAs($this->operator)->get(route('site-maps.editor', $this->siteMap));
        $res->assertOk()
            ->assertSee('パイプ椅子 (必要: 30脚)')
            ->assertDontSee('年次資機材必要数が未登録です')
            ->assertSee('id="btn-logistics-mode-select"', false)
            ->assertSee('id="btn-logistics-mode-place-callout"', false)
            ->assertSee('id="btn-logistics-mode-place-note"', false)
            ->assertSee('id="btn-logistics-undo"', false)
            ->assertSee('id="btn-logistics-redo"', false)
            ->assertSee('id="btn-logistics-toggle-snap"', false)
            ->assertSee('id="select-logistics-pdf-scope"', false)
            ->assertSee('id="btn-logistics-route-reverse-clone"', false)
            ->assertSee('id="insp-route-eq-show-all"', false)
            ->assertSee('logistics-callout-template-btn', false)
            ->assertSee('id="btn-callout-type-leader"', false)
            ->assertSee('id="btn-callout-type-note"', false)
            ->assertSee('id="btn-callout-delete"', false)
            ->assertSee('id="editor-mode-banner"', false)
            ->assertDontSee('id="btn-logistics-mode-pan"', false)
            ->assertDontSee('右クリック', false)
            ->assertSee('id="logistics-routes-list"', false)
            ->assertSee('id="insp-route-equipments-section"', false)
            ->assertSee('ドラッグで工程順変更');

        $html = (string) $res->getContent();
        $this->assertMatchesRegularExpression('/site-map-editor(?:-[a-zA-Z0-9_-]+)?\.js/', $html);
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*(?:\bsrc=|\bnonce=))[^>]*>/i', $html);
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+=/i', $html);
        $this->assertDoesNotMatchRegularExpression('/\sstyle=/i', $html);

        // viewer には工程順ドラッグ案内が表示されないこと
        $viewer = User::factory()->create(['role' => 'viewer', 'is_active' => true]);
        $this->actingAs($viewer)->get(route('site-maps.editor', $this->siteMap))
            ->assertOk()
            ->assertDontSee('ドラッグで工程順変更');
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

        // 2. 経路を2本作成（移動順 1, 2・作業主体・ラベル座標指定）
        $r1Res = $this->actingAs($this->operator)
            ->postJson(route('site-maps.logistics-routes.store', $this->siteMap), [
                'day_phase' => LogisticsDayPhase::Day1Morning->value,
                'start_time' => '08:00',
                'end_time' => '08:40',
                'operator_label' => '実行委員会',
                'direction' => LogisticsRouteDirection::CarryIn->value,
                'title' => '第1便 机搬入',
                'from_point_id' => $point1Id,
                'to_point_id' => $point2Id,
                'color_hex' => '#2563eb',
                'stroke_style' => 'solid',
                'waypoints' => [['x' => 300, 'y' => 100], ['x' => 380, 'y' => 450]],
                'label_pos_x' => 355.0,
                'label_pos_y' => 260.0,
            ])
            ->assertCreated()
            ->assertJsonPath('route.step_number', 1)
            ->assertJsonPath('route.operator_label', '実行委員会')
            ->assertJsonPath('route.label_pos_x', 355);
        $route1Id = (int) $r1Res->json('route.id');

        // ラベル位置のリセット（null送信）および拠点移動時の端点自動追従
        $this->actingAs($this->operator)
            ->putJson(route('site-maps.logistics-routes.update', [$this->siteMap, $route1Id]), [
                'label_pos_x' => null,
                'label_pos_y' => null,
            ])
            ->assertOk()
            ->assertJsonPath('route.label_pos_x', null)
            ->assertJsonPath('route.label_pos_y', null);

        $movePtRes = $this->actingAs($this->operator)
            ->putJson(route('site-maps.logistics-points.update', [$this->siteMap, $point1Id]), [
                'pos_x' => 312.5,
                'pos_y' => 115.0,
            ])
            ->assertOk();
        $movePtRes->assertJsonCount(1, 'affected_routes');
        $movedWaypoints = SiteMapLogisticsRoute::findOrFail($route1Id)->waypoints;
        $this->assertEquals(312.5, $movedWaypoints[0]['x']);
        $this->assertEquals(115.0, $movedWaypoints[0]['y']);

        $r2Res = $this->actingAs($this->operator)
            ->postJson(route('site-maps.logistics-routes.store', $this->siteMap), [
                'day_phase' => LogisticsDayPhase::Day2Evening->value,
                'start_time' => '17:30',
                'end_time' => '18:30',
                'operator_label' => 'イベント会社（スタッフ立会）',
                'direction' => LogisticsRouteDirection::CarryOut->value,
                'title' => '撤収便 全回収',
                'from_point_id' => $point2Id,
                'to_point_id' => $point1Id,
                'color_hex' => '#dc2626',
                'stroke_style' => 'dashed',
                'waypoints' => [['x' => 380, 'y' => 450], ['x' => 312.5, 'y' => 115.0]],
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

        // 4. 経路従属機材の同期（年次必要数登録済み・全機材マスター双方を許可）
        $this->actingAs($this->operator)
            ->putJson(route('site-maps.logistics-routes.equipments.sync', [$this->siteMap, $route1Id]), [
                'equipments' => [
                    ['equipment_id' => $this->tableEq->id, 'quantity' => 8, 'notes' => '軽トラ積載'],
                    ['equipment_id' => $this->chairEq->id, 'quantity' => 15, 'notes' => '台車積載'],
                    ['equipment_id' => $this->unregisteredEq->id, 'quantity' => 2, 'notes' => '予備小物'],
                ],
            ])
            ->assertOk()
            ->assertJsonCount(3, 'route.equipments');

        $this->assertDatabaseHas('site_map_logistics_route_equipments', [
            'site_map_logistics_route_id' => $route1Id,
            'equipment_id' => $this->tableEq->id,
            'quantity' => 8,
        ]);
        $this->assertDatabaseHas('site_map_logistics_route_equipments', [
            'site_map_logistics_route_id' => $route1Id,
            'equipment_id' => $this->unregisteredEq->id,
            'quantity' => 2,
        ]);

        // 5. 吹き出し・独立メモ追加、show_leader切替、図面種別不一致拒否
        $calloutRes = $this->actingAs($this->operator)
            ->postJson(route('site-maps.callouts.store', $this->siteMap), [
                'show_leader' => true,
                'target_route_id' => $route1Id,
                'anchor_x' => 340.0,
                'anchor_y' => 275.0,
                'box_x' => 360.0,
                'box_y' => 245.0,
                'body' => '段差注意',
            ])
            ->assertCreated()
            ->assertJsonPath('callout.show_leader', true)
            ->assertJsonPath('callout.target_route_id', $route1Id);
        $calloutId = (int) $calloutRes->json('callout.id');

        $noteRes = $this->actingAs($this->operator)
            ->postJson(route('site-maps.callouts.store', $this->siteMap), [
                'show_leader' => false,
                'anchor_x' => 220.0,
                'anchor_y' => 140.0,
                'box_x' => 190.0,
                'box_y' => 120.0,
                'title' => '時間メモ',
                'body' => '08:45完全撤収',
                'color_theme' => 'slate',
            ])
            ->assertCreated()
            ->assertJsonPath('callout.show_leader', false);
        $noteId = (int) $noteRes->json('callout.id');

        // 独立メモへ切替えると target_route_id がクリアされる
        $this->actingAs($this->operator)
            ->putJson(route('site-maps.callouts.update', [$this->siteMap, $calloutId]), [
                'show_leader' => false,
            ])
            ->assertOk()
            ->assertJsonPath('callout.show_leader', false)
            ->assertJsonPath('callout.target_route_id', null);

        // 吹き出しへ戻すとアンカーがボックス外へ調整され、削除も動作する
        $this->actingAs($this->operator)
            ->putJson(route('site-maps.callouts.update', [$this->siteMap, $noteId]), [
                'show_leader' => true,
            ])
            ->assertOk()
            ->assertJsonPath('callout.show_leader', true);

        $this->actingAs($this->operator)
            ->deleteJson(route('site-maps.callouts.destroy', [$this->siteMap, $noteId]))
            ->assertOk();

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

        // 6. 動的 A3 ベクターPDFダウンロード（通常 & フェーズ絞り込み・機材バッジOFF）
        $pdfRes = $this->actingAs($this->operator)->get(route('site-maps.pdf', $this->siteMap));
        $pdfRes->assertOk();
        $pdfRes->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', (string) $pdfRes->getContent());

        $filteredPdfRes = $this->actingAs($this->operator)->get(route('site-maps.pdf', [
            'siteMap' => $this->siteMap,
            'phase' => LogisticsDayPhase::Day1Morning->value,
            'show_eq_badges' => '0',
            'show_booths' => '1',
        ]));
        $filteredPdfRes->assertOk();
        $filteredPdfRes->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', (string) $filteredPdfRes->getContent());
    }
}
