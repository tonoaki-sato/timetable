<?php

namespace Tests\Feature;

use App\Enums\BoothFacilityCategory;
use App\Enums\BoothType;
use App\Enums\ParticipationDay;
use App\Enums\SiteMapShape;
use App\Models\Area;
use App\Models\BoothFacilityMaster;
use App\Models\FestivalEdition;
use App\Models\SiteBaseMap;
use App\Models\SiteMap;
use App\Models\SiteMapPlacement;
use App\Models\Timetable;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteMapBoothFacilityEditorTest extends TestCase
{
    use RefreshDatabase;

    protected User $operator;

    protected FestivalEdition $edition;

    protected FestivalEdition $otherEdition;

    protected SiteBaseMap $baseMap;

    protected SiteMap $siteMap;

    protected Timetable $day1;

    protected Timetable $day2;

    protected Area $area;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = User::factory()->create(['role' => 'operator', 'is_active' => true]);
        $this->edition = FestivalEdition::factory()->create(['year' => 2026, 'edition_number' => 34]);
        $this->otherEdition = FestivalEdition::factory()->create(['year' => 2027, 'edition_number' => 35]);
        $this->baseMap = SiteBaseMap::factory()->asDefault()->create();
        $this->siteMap = SiteMap::factory()->boothFacility()->create([
            'festival_edition_id' => $this->edition->id,
            'site_base_map_id' => $this->baseMap->id,
            'title' => '統合ブース・設備配置図テスト',
        ]);

        $this->day1 = Timetable::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'name' => '本祭1日目',
            'target_date' => '2026-10-17',
        ]);
        $this->day2 = Timetable::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'name' => '本祭2日目',
            'target_date' => '2026-10-18',
        ]);
        $this->area = Area::factory()->create(['name' => 'A列エリア']);
    }

    public function test_editor_loads_masters_for_edition_with_participation_days_and_passes_strict_csp(): void
    {
        $mDay1 = BoothFacilityMaster::create([
            'festival_edition_id' => $this->edition->id,
            'area_id' => $this->area->id,
            'name' => '1日目出店',
            'category' => BoothFacilityCategory::GozaGeneralGoods->value,
            'participation_days' => ParticipationDay::Day1->value,
            'booth_type' => BoothType::Tent->value,
        ]);
        BoothFacilityMaster::create([
            'festival_edition_id' => $this->edition->id,
            'area_id' => $this->area->id,
            'name' => '2日目出店',
            'category' => BoothFacilityCategory::GozaCookedFood->value,
            'participation_days' => ParticipationDay::Day2->value,
            'booth_type' => BoothType::OpenStall->value,
        ]);
        SiteMapPlacement::create([
            'site_map_id' => $this->siteMap->id,
            'booth_facility_master_id' => $mDay1->id,
            'code' => 'A01',
            'shape' => SiteMapShape::BoothWithTent->value,
            'pos_x' => 353.94,
            'pos_y' => 200.0,
            'width' => 13.86,
            'height' => 13.86,
        ]);

        $res = $this->actingAs($this->operator)->get(route('site-maps.editor', $this->siteMap));
        $res->assertOk()
            ->assertSee('統合ブース・設備配置図テスト')
            ->assertSee('id="master-palette-participation-filter"', false)
            ->assertSee('id="inspector-placement-code"', false)
            ->assertSee('id="inspector-color-picker"', false)
            ->assertSee('id="btn-inspector-color-reset"', false)
            ->assertSee('id="bulk-color-picker"', false)
            ->assertSee('id="btn-bulk-color-reset"', false)
            ->assertDontSee('id="inspector-master-code"', false)
            ->assertSee('1日目')
            ->assertSee('2日目')
            ->assertSee('1日目出店')
            ->assertSee('2日目出店')
            ->assertSee('data-participation-days="day1"', false)
            ->assertSee('data-participation-days="day2"', false)
            ->assertSee('id="site-map-canvas-container" class="relative w-full h-full overflow-hidden select-none cursor-grab"', false)
            ->assertDontSee('id="btn-mode-select"', false)
            ->assertDontSee('id="btn-mode-pan"', false)
            ->assertDontSee('右クリック', false);

        $html = (string) $res->getContent();
        $this->assertMatchesRegularExpression('/site-map-editor(?:-[a-zA-Z0-9_-]+)?\.js/', $html);
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*(?:\bsrc=|\bnonce=))[^>]*>/i', $html);
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+=/i', $html);
        $this->assertDoesNotMatchRegularExpression('/\sstyle=/i', $html);
    }

    public function test_booth_placement_crud_bulk_clear_rejects_other_edition_master_and_wrong_map_type(): void
    {
        $master1 = BoothFacilityMaster::create([
            'festival_edition_id' => $this->edition->id,
            'area_id' => $this->area->id,
            'name' => '配置対象A',
            'category' => BoothFacilityCategory::GozaGeneralGoods->value,
            'booth_type' => BoothType::Tent->value,
        ]);
        $master2 = BoothFacilityMaster::create([
            'festival_edition_id' => $this->edition->id,
            'area_id' => $this->area->id,
            'name' => '配置対象B',
            'category' => BoothFacilityCategory::GozaGeneralGoods->value,
            'booth_type' => BoothType::Tent->value,
        ]);
        $otherMaster = BoothFacilityMaster::create([
            'festival_edition_id' => $this->otherEdition->id,
            'area_id' => $this->area->id,
            'name' => '他年次マスター',
            'category' => BoothFacilityCategory::GozaGeneralGoods->value,
        ]);
        $coneMap = SiteMap::factory()->cone()->create([
            'festival_edition_id' => $this->edition->id,
            'site_base_map_id' => $this->baseMap->id,
        ]);

        // 他年次のマスターは拒否 (422)
        $this->actingAs($this->operator)
            ->postJson(route('site-maps.booth-placements.store', $this->siteMap), [
                'booth_facility_master_id' => $otherMaster->id,
                'pos_x' => 100.0,
                'pos_y' => 100.0,
            ])
            ->assertStatus(422);

        // 図面種別不一致（cone 図面に booth-placements API）は拒否 (422)
        $this->actingAs($this->operator)
            ->postJson(route('site-maps.booth-placements.store', $coneMap), [
                'booth_facility_master_id' => $master1->id,
                'pos_x' => 100.0,
                'pos_y' => 100.0,
            ])
            ->assertStatus(422);

        // 正常作成（小文字コードを大文字へ正規化）
        $createRes = $this->actingAs($this->operator)
            ->postJson(route('site-maps.booth-placements.store', $this->siteMap), [
                'booth_facility_master_id' => $master1->id,
                'code' => 'a01',
                'shape' => SiteMapShape::BoothWithTent->value,
                'pos_x' => 300.0,
                'pos_y' => 400.0,
                'width' => 15.0,
                'height' => 15.0,
            ])
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('placement.code', 'A01')
            ->assertJsonPath('placement.display_text', 'A01')
            ->assertJsonPath('placement.is_display_text_locked', true);

        $placementId = (int) $createRes->json('placement.id');

        // 同一図面内で重複コードは 422 拒否
        $this->actingAs($this->operator)
            ->postJson(route('site-maps.booth-placements.store', $this->siteMap), [
                'booth_facility_master_id' => $master2->id,
                'code' => 'a01',
                'pos_x' => 320.0,
                'pos_y' => 400.0,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('code');

        // 別図面では同一コードを登録可能
        $secondBoothMap = SiteMap::factory()->boothFacility()->create([
            'festival_edition_id' => $this->edition->id,
            'site_base_map_id' => $this->baseMap->id,
            'title' => '別図面',
        ]);
        $this->actingAs($this->operator)
            ->postJson(route('site-maps.booth-placements.store', $secondBoothMap), [
                'booth_facility_master_id' => $master2->id,
                'code' => 'A01',
                'pos_x' => 200.0,
                'pos_y' => 200.0,
            ])
            ->assertCreated()
            ->assertJsonPath('placement.code', 'A01');

        // 更新（コード変更も可）
        $this->actingAs($this->operator)
            ->putJson(route('site-maps.booth-placements.update', [$this->siteMap, $placementId]), [
                'code' => 'b02',
                'pos_x' => 320.0,
                'rotation' => 45,
            ])
            ->assertOk()
            ->assertJsonPath('placement.code', 'B02')
            ->assertJsonPath('placement.display_text', 'B02')
            ->assertJsonPath('placement.rotation', 45);

        // 一括更新
        $this->actingAs($this->operator)
            ->putJson(route('site-maps.booth-placements.bulk-update', $this->siteMap), [
                'items' => [
                    ['id' => $placementId, 'pos_x' => 340.0, 'pos_y' => 420.0],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('updated_count', 1);

        $this->assertDatabaseHas('site_map_placements', [
            'id' => $placementId,
            'site_map_id' => $this->siteMap->id,
            'pos_x' => 340.0,
            'pos_y' => 420.0,
        ]);

        // オンデマンド A3 ベクターPDFダウンロード
        $pdfRes = $this->actingAs($this->operator)->get(route('site-maps.pdf', $this->siteMap));
        $pdfRes->assertOk();
        $pdfRes->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', (string) $pdfRes->getContent());

        // 削除 & クリア
        $this->actingAs($this->operator)
            ->deleteJson(route('site-maps.booth-placements.destroy', [$this->siteMap, $placementId]))
            ->assertOk();
        $this->assertDatabaseMissing('site_map_placements', ['id' => $placementId]);

        $this->actingAs($this->operator)
            ->postJson(route('site-maps.booth-placements.clear', $this->siteMap))
            ->assertOk();
    }

    public function test_booth_placement_color_override_supports_single_bulk_reset_validation_and_pictogram_lock(): void
    {
        $boothA = BoothFacilityMaster::create([
            'festival_edition_id' => $this->edition->id,
            'area_id' => $this->area->id,
            'name' => '色変更ブースA',
            'category' => BoothFacilityCategory::GozaGeneralGoods->value,
            'booth_type' => BoothType::Tent->value,
        ]);
        $boothB = BoothFacilityMaster::create([
            'festival_edition_id' => $this->edition->id,
            'area_id' => $this->area->id,
            'name' => '色変更ブースB',
            'category' => BoothFacilityCategory::GozaCookedFood->value,
            'booth_type' => BoothType::Tent->value,
        ]);
        $waterMaster = BoothFacilityMaster::create([
            'festival_edition_id' => $this->edition->id,
            'area_id' => $this->area->id,
            'name' => '給水設備W1',
            'category' => BoothFacilityCategory::WaterSupply->value,
        ]);

        $pA = SiteMapPlacement::create([
            'site_map_id' => $this->siteMap->id,
            'booth_facility_master_id' => $boothA->id,
            'shape' => SiteMapShape::BoothWithTent->value,
            'pos_x' => 200.0,
            'pos_y' => 200.0,
        ]);
        $pB = SiteMapPlacement::create([
            'site_map_id' => $this->siteMap->id,
            'booth_facility_master_id' => $boothB->id,
            'shape' => SiteMapShape::BoothWithTent->value,
            'pos_x' => 220.0,
            'pos_y' => 200.0,
        ]);
        $pWater = SiteMapPlacement::create([
            'site_map_id' => $this->siteMap->id,
            'booth_facility_master_id' => $waterMaster->id,
            'shape' => SiteMapShape::WaterSupply->value,
            'pos_x' => 240.0,
            'pos_y' => 200.0,
        ]);

        // 単体でプリセット色へ変更
        $this->actingAs($this->operator)
            ->putJson(route('site-maps.booth-placements.update', [$this->siteMap, $pA]), [
                'color_override' => 'cyan',
            ])
            ->assertOk()
            ->assertJsonPath('placement.color_override', 'cyan')
            ->assertJsonPath('placement.color_theme', 'cyan')
            ->assertJsonPath('placement.default_color_theme', 'black');

        // 単体で自由色（#RRGGBB）へ変更（大文字は小文字正規化）
        $this->actingAs($this->operator)
            ->putJson(route('site-maps.booth-placements.update', [$this->siteMap, $pA]), [
                'color_override' => '#7C3AED',
            ])
            ->assertOk()
            ->assertJsonPath('placement.color_override', '#7c3aed')
            ->assertJsonPath('placement.color_theme', '#7c3aed');

        // 不正な色値は 422 拒否
        $this->actingAs($this->operator)
            ->putJson(route('site-maps.booth-placements.update', [$this->siteMap, $pA]), [
                'color_override' => 'invalid-color',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('color_override');

        // ピクトグラム設備は color_override を送っても null に強制される
        $this->actingAs($this->operator)
            ->putJson(route('site-maps.booth-placements.update', [$this->siteMap, $pWater]), [
                'color_override' => 'red',
            ])
            ->assertOk()
            ->assertJsonPath('placement.color_override', null)
            ->assertJsonPath('placement.color_theme', 'blue');

        // 複数一括色変更と自動リセット
        $this->actingAs($this->operator)
            ->putJson(route('site-maps.booth-placements.bulk-update', $this->siteMap), [
                'items' => [
                    ['id' => $pA->id, 'color_override' => 'orange'],
                    ['id' => $pB->id, 'color_override' => '#ec4899'],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('updated_count', 2);

        $this->assertDatabaseHas('site_map_placements', ['id' => $pA->id, 'color_override' => 'orange']);
        $this->assertDatabaseHas('site_map_placements', ['id' => $pB->id, 'color_override' => '#ec4899']);

        // 自由色を含む図面で PDF が正常生成されること
        $pdfRes = $this->actingAs($this->operator)->get(route('site-maps.pdf', $this->siteMap));
        $pdfRes->assertOk();
        $this->assertStringStartsWith('%PDF-', (string) $pdfRes->getContent());

        // 自動（区分既定）へリセット
        $this->actingAs($this->operator)
            ->putJson(route('site-maps.booth-placements.update', [$this->siteMap, $pA]), [
                'color_override' => null,
            ])
            ->assertOk()
            ->assertJsonPath('placement.color_override', null)
            ->assertJsonPath('placement.color_theme', 'black');
    }
}
