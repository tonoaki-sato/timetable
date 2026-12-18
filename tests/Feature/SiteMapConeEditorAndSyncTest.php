<?php

namespace Tests\Feature;

use App\Enums\BarricadeType;
use App\Enums\BoothFacilityCategory;
use App\Enums\ConeBarStyle;
use App\Enums\ConeColor;
use App\Enums\ParticipationDay;
use App\Models\Area;
use App\Models\BoothFacilityMaster;
use App\Models\BoothFacilityMasterEquipment;
use App\Models\ConeMapBar;
use App\Models\ConeMapBarricade;
use App\Models\ConeMapCallout;
use App\Models\ConeMapCone;
use App\Models\Equipment;
use App\Models\FestivalEdition;
use App\Models\FestivalEditionEquipment;
use App\Models\SiteBaseMap;
use App\Models\SiteMap;
use App\Models\Timetable;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteMapConeEditorAndSyncTest extends TestCase
{
    use RefreshDatabase;

    protected User $operator;

    protected FestivalEdition $edition;

    protected SiteBaseMap $baseMap;

    protected Equipment $coneEq;

    protected Equipment $weightEq;

    protected Equipment $barEq;

    protected Equipment $barricadeAEq;

    protected Equipment $barricadeResinEq;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = User::factory()->create(['role' => 'operator', 'is_active' => true]);
        $this->edition = FestivalEdition::factory()->create(['year' => 2026, 'edition_number' => 34]);
        $this->baseMap = SiteBaseMap::factory()->asDefault()->create();

        $this->coneEq = Equipment::factory()->committee()->create([
            'code' => Equipment::CODE_SAFETY_CONE,
            'name' => 'カラーコーン',
        ]);
        $this->weightEq = Equipment::factory()->committee()->create([
            'code' => Equipment::CODE_SAFETY_CONE_WEIGHT,
            'name' => 'カラーコーン用ウエイト',
        ]);
        $this->barEq = Equipment::factory()->committee()->create([
            'code' => Equipment::CODE_SAFETY_CONE_BAR,
            'name' => 'コーンバー',
        ]);
        $this->barricadeAEq = Equipment::factory()->committee()->create([
            'code' => Equipment::CODE_SAFETY_BARRICADE_A,
            'name' => 'A型バリケード',
        ]);
        $this->barricadeResinEq = Equipment::factory()->committee()->create([
            'code' => Equipment::CODE_SAFETY_BARRICADE_RESIN,
            'name' => '樹脂製単管バリケード',
        ]);
    }

    public function test_cone_editor_renders_with_child_objects_and_strict_csp(): void
    {
        $siteMap = SiteMap::factory()->cone()->create([
            'festival_edition_id' => $this->edition->id,
            'site_base_map_id' => $this->baseMap->id,
            'title' => 'カラーコーン配置図 CSP検証',
        ]);

        $c1 = ConeMapCone::create([
            'site_map_id' => $siteMap->id,
            'equipment_id' => $this->coneEq->id,
            'weight_equipment_id' => $this->weightEq->id,
            'pos_x' => 300.0,
            'pos_y' => 200.0,
            'color' => ConeColor::Red->value,
        ]);
        $c2 = ConeMapCone::create([
            'site_map_id' => $siteMap->id,
            'equipment_id' => $this->coneEq->id,
            'weight_equipment_id' => $this->weightEq->id,
            'pos_x' => 314.17,
            'pos_y' => 200.0,
            'color' => ConeColor::Red->value,
        ]);
        ConeMapBar::create([
            'site_map_id' => $siteMap->id,
            'equipment_id' => $this->barEq->id,
            'start_cone_id' => $c1->id,
            'end_cone_id' => $c2->id,
            'bar_style' => ConeBarStyle::YellowBlack->value,
        ]);
        ConeMapBarricade::create([
            'site_map_id' => $siteMap->id,
            'equipment_id' => $this->barricadeAEq->id,
            'barricade_type' => BarricadeType::TypeA->value,
            'pos_x' => 400.0,
            'pos_y' => 300.0,
        ]);
        ConeMapCallout::create([
            'site_map_id' => $siteMap->id,
            'target_cone_id' => $c1->id,
            'anchor_x' => 300.0,
            'anchor_y' => 200.0,
            'box_x' => 320.0,
            'box_y' => 170.0,
            'body' => 'コーン注記テスト',
        ]);

        $res = $this->actingAs($this->operator)->get(route('site-maps.editor', $siteMap));
        $res->assertOk()
            ->assertSee('カラーコーン配置図 CSP検証')
            ->assertSee('id="btn-cone-mode-select"', false)
            ->assertDontSee('id="btn-cone-mode-pan"', false)
            ->assertDontSee('右クリック', false)
            ->assertSee('id="btn-clear-cone-map"', false)
            ->assertSee('年次必要数一覧を確認');

        $html = (string) $res->getContent();
        $this->assertMatchesRegularExpression('/site-map-editor(?:-[a-zA-Z0-9_-]+)?\.js/', $html);
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*(?:\bsrc=|\bnonce=))[^>]*>/i', $html);
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+=/i', $html);
        $this->assertDoesNotMatchRegularExpression('/\sstyle=/i', $html);
    }

    public function test_cone_crud_syncs_edition_total_required_quantities_while_preserving_stock_and_notes(): void
    {
        $mapDay1 = SiteMap::factory()->cone()->create([
            'festival_edition_id' => $this->edition->id,
            'site_base_map_id' => $this->baseMap->id,
            'title' => '1日目規制図',
        ]);
        $mapDay2 = SiteMap::factory()->cone()->create([
            'festival_edition_id' => $this->edition->id,
            'site_base_map_id' => $this->baseMap->id,
            'title' => '2日目規制図',
        ]);

        // 既存の在庫・持込・メモレコードを用意
        FestivalEditionEquipment::create([
            'festival_edition_id' => $this->edition->id,
            'equipment_id' => $this->coneEq->id,
            'required_quantity' => 99,
            'stock_quantity' => 15,
            'bring_in_quantity' => 2,
            'notes' => '既存在庫メモを保持',
        ]);

        // 1枚目図面へ単独コーン1個＋2mライン(約4m => コーン3個・バー2本)配置 => 計コーン4・ウエイト4・バー2
        $coneRes = $this->actingAs($this->operator)
            ->postJson(route('site-maps.cones.store', $mapDay1), [
                'pos_x' => 100.0,
                'pos_y' => 100.0,
                'color' => ConeColor::Red->value,
                'equipment_id' => $this->coneEq->id,
                'weight_equipment_id' => $this->weightEq->id,
            ])
            ->assertCreated();
        $coneId = (int) $coneRes->json('cone.id');

        $this->actingAs($this->operator)
            ->postJson(route('site-maps.cone-lines.store', $mapDay1), [
                'start_x' => 200.0,
                'start_y' => 200.0,
                'end_x' => 228.34,
                'end_y' => 200.0,
                'color' => ConeColor::Yellow->value,
                'bar_style' => ConeBarStyle::YellowBlack->value,
                'pitch_mode' => 'even_max_2m',
            ])
            ->assertCreated();

        $this->actingAs($this->operator)
            ->postJson(route('site-maps.cone-barricades.store', $mapDay1), [
                'barricade_type' => BarricadeType::TypeA->value,
                'pos_x' => 300.0,
                'pos_y' => 300.0,
                'equipment_id' => $this->barricadeAEq->id,
            ])
            ->assertCreated();

        // 合計同期: コーン=4（既存在庫15/持込2/メモ保持）, ウエイト=4, バー=2, A型バリケード=1
        $this->assertDatabaseHas('festival_edition_equipments', [
            'festival_edition_id' => $this->edition->id,
            'equipment_id' => $this->coneEq->id,
            'required_quantity' => 4,
            'stock_quantity' => 15,
            'bring_in_quantity' => 2,
            'notes' => '既存在庫メモを保持',
        ]);
        $this->assertDatabaseHas('festival_edition_equipments', [
            'festival_edition_id' => $this->edition->id,
            'equipment_id' => $this->weightEq->id,
            'required_quantity' => 4,
        ]);
        $this->assertDatabaseHas('festival_edition_equipments', [
            'festival_edition_id' => $this->edition->id,
            'equipment_id' => $this->barEq->id,
            'required_quantity' => 2,
        ]);
        $this->assertDatabaseHas('festival_edition_equipments', [
            'festival_edition_id' => $this->edition->id,
            'equipment_id' => $this->barricadeAEq->id,
            'required_quantity' => 1,
        ]);

        // 2枚目図面へコーンを6個配置 => コーン・ウエイトの合計は 4 + 6 = 10 へ加算、バー(1枚目=2)・バリケード(1枚目=1)は維持
        for ($i = 0; $i < 6; $i++) {
            $this->actingAs($this->operator)
                ->postJson(route('site-maps.cones.store', $mapDay2), [
                    'pos_x' => 120.0 + $i * 15.0,
                    'pos_y' => 150.0,
                    'color' => ConeColor::Red->value,
                ])
                ->assertCreated();
        }

        $this->assertDatabaseHas('festival_edition_equipments', [
            'festival_edition_id' => $this->edition->id,
            'equipment_id' => $this->coneEq->id,
            'required_quantity' => 10,
            'stock_quantity' => 15,
        ]);
        $this->assertDatabaseHas('festival_edition_equipments', [
            'festival_edition_id' => $this->edition->id,
            'equipment_id' => $this->weightEq->id,
            'required_quantity' => 10,
        ]);
        $this->assertDatabaseHas('festival_edition_equipments', [
            'festival_edition_id' => $this->edition->id,
            'equipment_id' => $this->barEq->id,
            'required_quantity' => 2,
        ]);

        // PDFダウンロードが正常に返却されること
        $pdfRes = $this->actingAs($this->operator)->get(route('site-maps.pdf', $mapDay1));
        $pdfRes->assertOk();
        $pdfRes->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', (string) $pdfRes->getContent());

        // ブース・設備マスター側に同資機材（カラーコーン2個）を登録した状態で図面変更しても、ブース側ピークが保持・合算されること
        Timetable::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'name' => '本祭1日目',
            'target_date' => '2026-10-17',
        ]);
        $area = Area::create(['name' => '本部エリア', 'display_order' => 1, 'is_active' => true]);
        $master = BoothFacilityMaster::create([
            'festival_edition_id' => $this->edition->id,
            'area_id' => $area->id,
            'name' => '本部安全予備',
            'category' => BoothFacilityCategory::Headquarters->value,
            'participation_days' => ParticipationDay::Day1->value,
        ]);
        BoothFacilityMasterEquipment::create([
            'booth_facility_master_id' => $master->id,
            'equipment_id' => $this->coneEq->id,
            'quantity' => 2,
        ]);

        // 2枚目図面を削除すると、ブースピーク(2) + 1枚目図面(4) = 6 へ自動再計算されること
        $this->actingAs($this->operator)
            ->delete(route('site-maps.destroy', $mapDay2))
            ->assertRedirect();

        $this->assertDatabaseHas('festival_edition_equipments', [
            'festival_edition_id' => $this->edition->id,
            'equipment_id' => $this->coneEq->id,
            'required_quantity' => 6,
            'stock_quantity' => 15,
            'notes' => '既存在庫メモを保持',
        ]);

        // 1枚目図面の単独コーンを1個削除 => ブースピーク(2) + 1枚目図面(3) = 5 へ即時再計算
        $this->actingAs($this->operator)
            ->deleteJson(route('site-maps.cones.destroy', [$mapDay1, $coneId]))
            ->assertOk();
        $this->assertDatabaseHas('festival_edition_equipments', [
            'festival_edition_id' => $this->edition->id,
            'equipment_id' => $this->coneEq->id,
            'required_quantity' => 5,
        ]);
    }
}
