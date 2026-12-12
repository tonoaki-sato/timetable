<?php

namespace Tests\Feature;

use App\Enums\BoothFacilityCategory;
use App\Enums\BoothType;
use App\Enums\SiteMapShape;
use App\Models\Area;
use App\Models\BoothFacilityMaster;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
use App\Models\SiteBaseMap;
use App\Models\SiteMapPlacement;
use App\Models\Timetable;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteMapPlacementTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected FestivalEdition $edition;

    protected Timetable $timetable;

    protected SiteBaseMap $siteBaseMap;

    protected Area $areaA;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->edition = FestivalEdition::factory()->create([
            'year' => 2026,
            'name' => '第2026回宿場まつり',
        ]);

        $this->timetable = Timetable::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'name' => '2026年本祭 1日目',
            'target_date' => '2026-10-18',
            'created_by' => $this->user->id,
        ]);

        $this->siteBaseMap = SiteBaseMap::create([
            'name' => '保土ヶ谷宿場まつり 平面図 1/400 A3',
            'cad_version' => '260927',
            'paper_size' => 'A3',
            'scale_ratio' => 7.0866,
            'width_meters' => 118.8,
            'height_meters' => 168.0,
            'svg_path' => 'maps/shopping_street_base_map_260813.svg',
            'pdf_path' => 'maps/shopping_street_base_map_260813.pdf',
            'viewbox' => '0 0 842 1191',
            'is_default' => true,
            'is_active' => true,
        ]);

        $this->timetable->update(['site_base_map_id' => $this->siteBaseMap->id]);

        $this->areaA = Area::create([
            'name' => 'メイン通りA列（東側歩道）',
            'display_order' => 10,
            'is_active' => true,
        ]);
    }

    /**
     * 3ペイン構成・マスターパレット・インスペクタ・専用Vite JS・厳格CSPが正しく描画されること
     */
    public function test_editor_renders_three_pane_cad_ui(): void
    {
        $master = BoothFacilityMaster::create([
            'timetable_id' => $this->timetable->id,
            'area_id' => $this->areaA->id,
            'code' => 'A01',
            'name' => 'テスト屋台',
            'category' => BoothFacilityCategory::GozaOutdoorCooking->value,
            'booth_type' => BoothType::Tent->value,
        ]);

        SiteMapPlacement::create([
            'site_base_map_id' => $this->siteBaseMap->id,
            'booth_facility_master_id' => $master->id,
            'shape' => SiteMapShape::BoothWithTent->value,
            'pos_x' => 353.94,
            'pos_y' => 123.72,
            'width' => 13.86,
            'height' => 13.86,
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('timetables.site-maps.editor', $this->timetable));

        $response->assertStatus(200);
        $response->assertSee('会場図面エディタ');
        $response->assertSee('ブース・設備マスター');
        $response->assertSee('配置インスペクタ');
        $response->assertSee('PDFダウンロード (A3 1/400)');
        $response->assertSee('id="master-palette-list"', false);
        $response->assertSee('id="inspector-single"', false);
        $response->assertSee('id="inspector-label-override"', false);
        $response->assertSee('id="inspector-shape"', false);
        $response->assertSee('id="btn-export-pdf"', false);
        $response->assertSee('id="btn-pack-vert"', false);
        $response->assertSee('id="btn-clear-all-placements"', false);
        $response->assertSee('id="masters-meta-data"', false);
        $response->assertSee('id="initial-placements-data"', false);
        $response->assertDontSee('btn-open-create-icon-modal', false);
        $response->assertDontSee('btn-reset-preset', false);
        $this->assertMatchesRegularExpression('/site-map-editor(?:-[a-zA-Z0-9_-]+)?\.js/', $response->getContent());

        $content = $response->getContent();
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*src=)[^>]*>/i', $content);
        $this->assertDoesNotMatchRegularExpression('/\sstyle\s*=/i', $content);
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+\s*=/i', $content);
    }

    /**
     * 主テーブルを指定して新規配置を保存でき、形状・色・表示コード・衛生対象フラグが動的導出される
     */
    public function test_can_store_new_placement_via_api(): void
    {
        $boothMaster = BoothFacilityMaster::create([
            'timetable_id' => $this->timetable->id,
            'area_id' => $this->areaA->id,
            'code' => 'A51',
            'name' => 'やきとり屋',
            'category' => BoothFacilityCategory::GozaOutdoorCooking->value,
            'booth_type' => BoothType::Tent->value,
        ]);

        $payload = [
            'booth_facility_master_id' => $boothMaster->id,
            'pos_x' => 353.94,
            'pos_y' => 123.72,
            'rotation' => 0,
            'is_rotation_locked' => true,
        ];

        $response = $this->actingAs($this->user)
            ->postJson(route('timetables.site-maps.placements.store', $this->timetable), $payload);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'placement' => [
                    'site_base_map_id' => $this->siteBaseMap->id,
                    'booth_facility_master_id' => $boothMaster->id,
                    'shape' => SiteMapShape::BoothWithTent->value,
                    'display_text' => 'A51',
                    'is_display_text_locked' => true,
                    'color_theme' => 'red',
                    'is_hygiene_target' => true,
                    'is_rotation_locked' => true,
                ],
            ]);

        $this->assertDatabaseHas('site_map_placements', [
            'site_base_map_id' => $this->siteBaseMap->id,
            'booth_facility_master_id' => $boothMaster->id,
            'shape' => SiteMapShape::BoothWithTent->value,
        ]);
    }

    /**
     * 給水設備を主テーブルから配置した場合、blue・6.24×6.24・20m衛生円ONが自動選択される
     */
    public function test_water_supply_defaults_to_blue_color_and_hygiene_circle(): void
    {
        $waterMaster = BoothFacilityMaster::create([
            'timetable_id' => $this->timetable->id,
            'area_id' => $this->areaA->id,
            'code' => 'W-01',
            'name' => '給水設備①',
            'category' => BoothFacilityCategory::WaterSupply->value,
        ]);

        $response = $this->actingAs($this->user)
            ->postJson(route('timetables.site-maps.placements.store', $this->timetable), [
                'booth_facility_master_id' => $waterMaster->id,
                'pos_x' => 360.36,
                'pos_y' => 274.14,
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'placement' => [
                    'booth_facility_master_id' => $waterMaster->id,
                    'shape' => SiteMapShape::WaterSupply->value,
                    'color_theme' => 'blue',
                    'display_text' => 'W-01',
                    'is_display_text_locked' => true,
                    'has_hygiene_circle' => true,
                    'show_hygiene_circle' => true,
                    'width' => '6.24',
                    'height' => '6.24',
                ],
            ]);
    }

    /**
     * 救護所・本陣は給水設備へフォールバックせず、固有の形状・色で導出される
     */
    public function test_first_aid_and_headquarters_resolve_with_proper_shapes_and_colors(): void
    {
        $firstAidMaster = BoothFacilityMaster::create([
            'timetable_id' => $this->timetable->id,
            'code' => 'FA-01',
            'name' => '救護所',
            'category' => BoothFacilityCategory::FirstAid->value,
        ]);

        $hqMaster = BoothFacilityMaster::create([
            'timetable_id' => $this->timetable->id,
            'code' => 'HQ-01',
            'name' => '本陣・運営本部',
            'category' => BoothFacilityCategory::Headquarters->value,
        ]);

        $faResponse = $this->actingAs($this->user)
            ->postJson(route('timetables.site-maps.placements.store', $this->timetable), [
                'booth_facility_master_id' => $firstAidMaster->id,
                'pos_x' => 280.0,
                'pos_y' => 700.0,
            ]);

        $faResponse->assertStatus(201)
            ->assertJson([
                'success' => true,
                'placement' => [
                    'booth_facility_master_id' => $firstAidMaster->id,
                    'shape' => SiteMapShape::Tent2x15Horiz->value,
                    'color_theme' => 'black',
                    'display_text' => '救護所',
                    'has_hygiene_circle' => false,
                ],
            ]);

        $hqResponse = $this->actingAs($this->user)
            ->postJson(route('timetables.site-maps.placements.store', $this->timetable), [
                'booth_facility_master_id' => $hqMaster->id,
                'pos_x' => 320.0,
                'pos_y' => 700.0,
            ]);

        $hqResponse->assertStatus(201)
            ->assertJson([
                'success' => true,
                'placement' => [
                    'booth_facility_master_id' => $hqMaster->id,
                    'shape' => SiteMapShape::Tent1x15Vert->value,
                    'color_theme' => 'cyan',
                    'display_text' => '本陣・運営本部',
                ],
            ]);
    }

    /**
     * 主テーブルなし配置・他運行日マスター・同一マスター2重配置はすべて422で拒否される
     */
    public function test_isolated_placements_cross_timetable_and_duplicate_master_are_rejected(): void
    {
        // 主テーブルID欠落は422
        $this->actingAs($this->user)
            ->postJson(route('timetables.site-maps.placements.store', $this->timetable), [
                'shape' => SiteMapShape::BoothStandard->value,
                'pos_x' => 100.0,
                'pos_y' => 100.0,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['booth_facility_master_id']);

        // 別運行日のマスター指定は422
        $otherTimetable = Timetable::factory()->create();
        $otherMaster = BoothFacilityMaster::create([
            'timetable_id' => $otherTimetable->id,
            'code' => 'A01',
            'category' => BoothFacilityCategory::GozaGeneralGoods->value,
        ]);
        $this->actingAs($this->user)
            ->postJson(route('timetables.site-maps.placements.store', $this->timetable), [
                'booth_facility_master_id' => $otherMaster->id,
                'pos_x' => 100.0,
                'pos_y' => 100.0,
            ])
            ->assertStatus(422);

        $boothMaster = BoothFacilityMaster::create([
            'timetable_id' => $this->timetable->id,
            'code' => 'A01',
            'category' => BoothFacilityCategory::GozaCookedFood->value,
            'booth_type' => BoothType::Tent->value,
        ]);

        $this->actingAs($this->user)
            ->postJson(route('timetables.site-maps.placements.store', $this->timetable), [
                'booth_facility_master_id' => $boothMaster->id,
                'pos_x' => 725.58,
                'pos_y' => 950.0,
            ])
            ->assertStatus(201);

        // 同一白地図・同一マスターの2重配置は422
        $this->actingAs($this->user)
            ->postJson(route('timetables.site-maps.placements.store', $this->timetable), [
                'booth_facility_master_id' => $boothMaster->id,
                'pos_x' => 725.58,
                'pos_y' => 970.0,
            ])
            ->assertStatus(422);
    }

    /**
     * 通りブース配置更新時は区分色・コード表記が固定保護され、形状変更時のみ寸法が更新される
     */
    public function test_locked_street_booth_preserves_code_and_category_color_on_update(): void
    {
        $boothMaster = BoothFacilityMaster::create([
            'timetable_id' => $this->timetable->id,
            'code' => 'B05',
            'category' => BoothFacilityCategory::GozaCookedFood->value,
            'booth_type' => BoothType::Tent->value,
        ]);

        $placement = SiteMapPlacement::create([
            'site_base_map_id' => $this->siteBaseMap->id,
            'booth_facility_master_id' => $boothMaster->id,
            'shape' => SiteMapShape::BoothWithTent->value,
            'pos_x' => 681.36,
            'pos_y' => 890.0,
            'width' => 13.86,
            'height' => 13.86,
        ]);

        $response = $this->actingAs($this->user)
            ->putJson(route('timetables.site-maps.placements.update', [$this->timetable, $placement]), [
                'shape' => SiteMapShape::BoothStandard->value,
                'label_override' => '勝手な上書き名',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'placement' => [
                    'shape' => SiteMapShape::BoothStandard->value,
                    'display_text' => 'B05',
                    'label_override' => null,
                    'is_display_text_locked' => true,
                    'color_theme' => 'green',
                    'width' => 13.86,
                    'height' => 13.86,
                ],
            ]);
    }

    /**
     * 既存の配置データが一覧APIおよび画面初期データに含まれ、ござ市詳細も連携される
     */
    public function test_placements_are_listed_and_embedded(): void
    {
        $vendor = Vendor::factory()->create(['name' => '商店街テスト店']);
        $gozaApp = GozaApplication::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'vendor_id' => $vendor->id,
            'has_in_store_handwash' => true,
            'is_own_storefront' => true,
            'fire_usage_type' => 'fire',
        ]);

        $master = BoothFacilityMaster::create([
            'timetable_id' => $this->timetable->id,
            'area_id' => $this->areaA->id,
            'code' => 'B08',
            'category' => BoothFacilityCategory::GozaOutdoorCooking->value,
            'vendor_id' => $vendor->id,
        ]);
        $master->gozaBoothAssignment()->create([
            'goza_application_id' => $gozaApp->id,
            'booth_units' => 1.0,
        ]);

        $placement = SiteMapPlacement::create([
            'site_base_map_id' => $this->siteBaseMap->id,
            'booth_facility_master_id' => $master->id,
            'shape' => SiteMapShape::BoothStandard->value,
            'pos_x' => 681.36,
            'pos_y' => 590.58,
            'width' => 13.86,
            'height' => 13.86,
            'rotation' => 0,
        ]);

        $apiResponse = $this->actingAs($this->user)
            ->getJson(route('timetables.site-maps.placements.index', $this->timetable));

        $apiResponse->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonFragment([
                'id' => $placement->id,
                'display_text' => 'B08',
                'color_theme' => 'red',
            ]);

        $viewResponse = $this->actingAs($this->user)
            ->get(route('timetables.site-maps.editor', $this->timetable));

        $viewResponse->assertStatus(200);
        $viewResponse->assertSee('B08');
    }

    /**
     * 非通りブース・設備の配置位置・寸法・回転・label_override を API で更新できる
     */
    public function test_can_update_placement_via_api(): void
    {
        $master = BoothFacilityMaster::create([
            'timetable_id' => $this->timetable->id,
            'code' => 'SP-01',
            'name' => 'ミニバス体験',
            'category' => BoothFacilityCategory::SpecialEvent->value,
        ]);

        $placement = SiteMapPlacement::create([
            'site_base_map_id' => $this->siteBaseMap->id,
            'booth_facility_master_id' => $master->id,
            'shape' => SiteMapShape::FreeArea->value,
            'label_override' => 'ミニバス体験',
            'pos_x' => 98.70,
            'pos_y' => 645.42,
            'width' => 89.88,
            'height' => 55.32,
            'rotation' => 0,
        ]);

        $response = $this->actingAs($this->user)
            ->putJson(route('timetables.site-maps.placements.update', [$this->timetable, $placement]), [
                'pos_x' => 105.00,
                'width' => 100.50,
                'label_override' => 'ミニバス体験スペース',
                'rotation' => 45,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'placement' => [
                    'id' => $placement->id,
                    'pos_x' => '105.00',
                    'width' => '100.50',
                    'label_override' => 'ミニバス体験スペース',
                    'display_text' => 'ミニバス体験スペース',
                    'color_theme' => 'black',
                    'rotation' => 45,
                ],
            ]);
    }

    /**
     * 複数の配置を一括整列更新できる (bulkUpdatePlacements)
     */
    public function test_can_bulk_update_placements_via_api(): void
    {
        $m1 = BoothFacilityMaster::create([
            'timetable_id' => $this->timetable->id,
            'code' => 'A01',
            'category' => BoothFacilityCategory::GozaCookedFood->value,
        ]);
        $m2 = BoothFacilityMaster::create([
            'timetable_id' => $this->timetable->id,
            'code' => 'A02',
            'category' => BoothFacilityCategory::GozaCookedFood->value,
        ]);

        $p1 = SiteMapPlacement::create([
            'site_base_map_id' => $this->siteBaseMap->id,
            'booth_facility_master_id' => $m1->id,
            'shape' => SiteMapShape::BoothStandard->value,
            'pos_x' => 725.00,
            'pos_y' => 1000.00,
            'width' => 13.86,
            'height' => 13.86,
        ]);
        $p2 = SiteMapPlacement::create([
            'site_base_map_id' => $this->siteBaseMap->id,
            'booth_facility_master_id' => $m2->id,
            'shape' => SiteMapShape::BoothStandard->value,
            'pos_x' => 728.00,
            'pos_y' => 1020.00,
            'width' => 13.86,
            'height' => 13.86,
        ]);

        $response = $this->actingAs($this->user)
            ->putJson(route('timetables.site-maps.placements.bulk-update', $this->timetable), [
                'items' => [
                    ['id' => $p1->id, 'pos_x' => 725.58, 'pos_y' => 1000.00, 'rotation' => 45],
                    ['id' => $p2->id, 'pos_x' => 725.58, 'pos_y' => 1013.86, 'rotation' => 45],
                ],
            ]);

        $response->assertStatus(200)->assertJson(['success' => true]);

        $this->assertDatabaseHas('site_map_placements', ['id' => $p1->id, 'pos_x' => 725.58, 'rotation' => 45]);
        $this->assertDatabaseHas('site_map_placements', ['id' => $p2->id, 'pos_x' => 725.58, 'pos_y' => 1013.86]);
    }

    /**
     * 配置をAPIで削除しても主テーブル（BoothFacilityMaster）は残存すること
     */
    public function test_can_delete_placement_via_api_preserving_master(): void
    {
        $master = BoothFacilityMaster::create([
            'timetable_id' => $this->timetable->id,
            'code' => 'A02',
            'category' => BoothFacilityCategory::GozaGeneralGoods->value,
        ]);

        $placement = SiteMapPlacement::create([
            'site_base_map_id' => $this->siteBaseMap->id,
            'booth_facility_master_id' => $master->id,
            'shape' => SiteMapShape::BoothStandard->value,
            'pos_x' => 725.58,
            'pos_y' => 980.00,
            'width' => 13.86,
            'height' => 13.86,
        ]);

        $response = $this->actingAs($this->user)
            ->deleteJson(route('timetables.site-maps.placements.destroy', [$this->timetable, $placement]));

        $response->assertStatus(200)->assertJson(['success' => true]);
        $this->assertDatabaseMissing('site_map_placements', ['id' => $placement->id]);
        $this->assertDatabaseHas('booth_facility_masters', ['id' => $master->id]);
    }

    /**
     * 編集済みの白地図配置を A3 1/400 ベクターPDF としてダウンロードできる
     */
    public function test_can_export_a3_vector_pdf(): void
    {
        $mBooth = BoothFacilityMaster::create([
            'timetable_id' => $this->timetable->id,
            'code' => 'A01',
            'category' => BoothFacilityCategory::GozaOutdoorCooking->value,
        ]);
        $mWater = BoothFacilityMaster::create([
            'timetable_id' => $this->timetable->id,
            'code' => 'W-01',
            'name' => '給水①',
            'category' => BoothFacilityCategory::WaterSupply->value,
        ]);

        SiteMapPlacement::create([
            'site_base_map_id' => $this->siteBaseMap->id,
            'booth_facility_master_id' => $mBooth->id,
            'shape' => SiteMapShape::BoothStandard->value,
            'pos_x' => 725.58,
            'pos_y' => 1017.60,
            'width' => 13.86,
            'height' => 13.86,
        ]);
        SiteMapPlacement::create([
            'site_base_map_id' => $this->siteBaseMap->id,
            'booth_facility_master_id' => $mWater->id,
            'shape' => SiteMapShape::WaterSupply->value,
            'pos_x' => 360.36,
            'pos_y' => 274.14,
            'width' => 6.24,
            'height' => 6.24,
            'show_hygiene_circle' => true,
            'arc_start_angle' => 90,
            'arc_end_angle' => 270,
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('timetables.site-maps.pdf', $this->timetable));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
        $content = $response->getContent();
        $this->assertStringStartsWith('%PDF-', $content);
        $this->assertGreaterThan(20000, strlen($content));
    }

    /**
     * 配置オブジェクトがない状態の PDF エクスポートでも旧ブース矩形枠線が描画されないことを検証
     */
    public function test_export_pdf_has_no_residual_booth_rectangles(): void
    {
        $response = $this->actingAs($this->user)
            ->get(route('timetables.site-maps.pdf', $this->timetable));

        $response->assertStatus(200);
        $content = $response->getContent();
        $this->assertStringStartsWith('%PDF-', $content);

        preg_match_all('/stream[\r\n]+(.*?)[\r\n]+endstream/s', $content, $streamMatches);
        $decompressed = '';
        foreach ($streamMatches[1] as $s) {
            $decomp = @gzuncompress($s);
            if ($decomp !== false) {
                $decompressed .= $decomp;
            }
        }

        $this->assertStringNotContainsString('313.440 961.380', $decompressed);
        $this->assertStringNotContainsString('313.440 975.240', $decompressed);
        $this->assertStringNotContainsString('358.800 1040.340', $decompressed);
        $this->assertStringNotContainsString('358.800 1054.140', $decompressed);
        $this->assertStringNotContainsString('730.440 939.780', $decompressed);
    }

    /**
     * PDFエクスポート時に日本語および英数字・記号（WANDA、ECLAT、A01、1/400等）が正しく描画されることを検証
     */
    public function test_export_pdf_renders_japanese_and_ascii_text_correctly(): void
    {
        $mBooth = BoothFacilityMaster::create([
            'timetable_id' => $this->timetable->id,
            'code' => 'A01',
            'category' => BoothFacilityCategory::GozaOutdoorCooking->value,
        ]);

        SiteMapPlacement::create([
            'site_base_map_id' => $this->siteBaseMap->id,
            'booth_facility_master_id' => $mBooth->id,
            'shape' => SiteMapShape::BoothStandard->value,
            'pos_x' => 725.58,
            'pos_y' => 1017.60,
            'width' => 13.86,
            'height' => 13.86,
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('timetables.site-maps.pdf', $this->timetable));

        $response->assertStatus(200);
        $content = $response->getContent();

        preg_match_all('/stream[\r\n]+(.*?)[\r\n]+endstream/s', $content, $streamMatches);
        $decompressed = '';
        foreach ($streamMatches[1] as $s) {
            $decomp = @gzuncompress($s);
            if ($decomp !== false) {
                $decompressed .= $decomp;
            }
        }

        $this->assertStringContainsString('(WANDA)', $decompressed);
        $this->assertStringContainsString('(ECLAT)', $decompressed);
        $this->assertStringContainsString('(POLA)', $decompressed);
        $this->assertStringContainsString('(1/400)', $decompressed);
        $this->assertStringContainsString('(A3)', $decompressed);
        $this->assertStringContainsString('(A01)', $decompressed);

        $nishimuraHex = "\x89\x7F\x67\x51";
        $this->assertStringContainsString($nishimuraHex, $decompressed);
    }

    /**
     * 日本語フォントと英数字フォント（Helvetica）のベースラインが同期され、上下の文字重なりやガタつきが生じないことを検証
     */
    public function test_export_pdf_aligns_font_baselines_without_overlap(): void
    {
        $response = $this->actingAs($this->user)
            ->get(route('timetables.site-maps.pdf', $this->timetable));

        $response->assertStatus(200);
        $content = $response->getContent();

        preg_match_all('/stream[\r\n]+(.*?)[\r\n]+endstream/s', $content, $streamMatches);
        $decompressed = '';
        foreach ($streamMatches[1] as $s) {
            $decomp = @gzuncompress($s);
            if ($decomp !== false) {
                $decompressed .= $decomp;
            }
        }

        $maruoBinary = "\x30\x7E\x30\x8B\x30\x4A\x91\x52\x58\x34";
        preg_match('/BT 378\.060 ([\d\.]+) Td \/F1 8\.3 Tf\s+\[\('.preg_quote($maruoBinary, '/').'\)\]/s', $decompressed, $mMaruo);
        preg_match('/BT 378\.060 ([\d\.]+) Td \/F2 8\.3 Tf\s+\[\(\x57\x41\x4E\x44\x41\)\]/s', $decompressed, $mWanda);
        preg_match('/BT 378\.060 ([\d\.]+) Td \/F2 8\.3 Tf\s+\[\(\x45\x43\x4C\x41\x54\)\]/s', $decompressed, $mEclat);

        $this->assertNotEmpty($mMaruo);
        $this->assertNotEmpty($mWanda);
        $this->assertNotEmpty($mEclat);

        $yMaruo = (float) $mMaruo[1];
        $yWanda = (float) $mWanda[1];
        $yEclat = (float) $mEclat[1];

        $this->assertEqualsWithDelta(8.28, $yMaruo - $yWanda, 0.05);
        $this->assertEqualsWithDelta(8.28, $yWanda - $yEclat, 0.05);

        preg_match('/BT ([\d\.]+) ([\d\.]+) Td \/F2 10\.5 Tf\s+\[\(1\/400\)\]/', $decompressed, $mScale);
        preg_match('/BT ([\d\.]+) ([\d\.]+) Td \/F2 10\.5 Tf\s+\[\(A3\)\]/', $decompressed, $mPaper);

        $this->assertNotEmpty($mScale);
        $this->assertNotEmpty($mPaper);
        $this->assertEqualsWithDelta(39.746, (float) $mScale[2], 0.05);
        $this->assertEqualsWithDelta(39.746, (float) $mPaper[2], 0.05);
    }

    /**
     * フォントキャッシュが存在しない本番初回環境であっても、日本語フォントが自己登録され「?」に化けないことを検証
     */
    public function test_export_pdf_auto_registers_japanese_font_without_question_mark_fallback(): void
    {
        $response = $this->actingAs($this->user)
            ->get(route('timetables.site-maps.pdf', $this->timetable));

        $response->assertStatus(200);
        $content = $response->getContent();

        preg_match_all('/stream[\r\n]+(.*?)[\r\n]+endstream/s', $content, $streamMatches);
        $decompressed = '';
        foreach ($streamMatches[1] as $s) {
            $decomp = @gzuncompress($s);
            if ($decomp !== false) {
                $decompressed .= $decomp;
            }
        }

        $this->assertDoesNotMatchRegularExpression('/\[\(\?{3,}\)\]/', $decompressed);

        $nishimuraHex = "\x89\x7F\x67\x51";
        $this->assertStringContainsString($nishimuraHex, $decompressed);

        $tegakiHex = "\x62\x4B\x6D\x17";
        $this->assertStringContainsString($tegakiHex, $decompressed);
    }

    /**
     * バリデーションエラー時は422を返す
     */
    public function test_store_placement_validation_error(): void
    {
        $response = $this->actingAs($this->user)
            ->postJson(route('timetables.site-maps.placements.store', $this->timetable), []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['booth_facility_master_id', 'pos_x', 'pos_y']);
    }

    /**
     * 初期状態では配置オブジェクトが存在せず、全解除ボタンが描画されること
     */
    public function test_editor_displays_empty_placements_by_default(): void
    {
        $response = $this->actingAs($this->user)
            ->get(route('timetables.site-maps.editor', $this->timetable));

        $response->assertStatus(200);

        $this->assertSame(0, $this->timetable->placements()->count());
        $response->assertSee('id="btn-clear-all-placements"', false);
        $response->assertSee('全解除');
    }

    /**
     * 全配置オブジェクトを一括削除（クリア）でき、マスターは削除されないこと
     */
    public function test_can_clear_all_placements_via_api(): void
    {
        $m1 = BoothFacilityMaster::create([
            'timetable_id' => $this->timetable->id,
            'code' => 'B01',
            'category' => BoothFacilityCategory::GozaGeneralGoods->value,
        ]);
        $m2 = BoothFacilityMaster::create([
            'timetable_id' => $this->timetable->id,
            'code' => 'A01',
            'category' => BoothFacilityCategory::GozaOutdoorCooking->value,
        ]);

        SiteMapPlacement::create([
            'site_base_map_id' => $this->siteBaseMap->id,
            'booth_facility_master_id' => $m1->id,
            'shape' => SiteMapShape::BoothStandard->value,
            'pos_x' => 100.0,
            'pos_y' => 150.0,
            'width' => 6.24,
            'height' => 12.48,
        ]);
        SiteMapPlacement::create([
            'site_base_map_id' => $this->siteBaseMap->id,
            'booth_facility_master_id' => $m2->id,
            'shape' => SiteMapShape::BoothWithTent->value,
            'pos_x' => 200.0,
            'pos_y' => 250.0,
            'width' => 13.86,
            'height' => 13.86,
        ]);

        $this->assertSame(2, $this->timetable->placements()->count());

        $response = $this->actingAs($this->user)
            ->postJson(route('timetables.site-maps.clear-placements', $this->timetable));

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertSame(0, $this->timetable->placements()->count());
        $this->assertSame(2, BoothFacilityMaster::where('timetable_id', $this->timetable->id)->count());
    }

    /**
     * 複数の運行日が同一白地図マスターを共有しても配置は完全に独立し、他運行日の配置への越境操作は404となる
     */
    public function test_multiple_timetables_share_same_base_map_with_isolated_placements_and_scoped_routes(): void
    {
        $secondTimetable = Timetable::factory()->create([
            'name' => '2026年本祭 2日目',
            'target_date' => '2026-10-19',
            'site_base_map_id' => $this->siteBaseMap->id,
            'created_by' => $this->user->id,
        ]);

        $m1 = BoothFacilityMaster::create([
            'timetable_id' => $this->timetable->id,
            'code' => 'A01',
            'category' => BoothFacilityCategory::GozaGeneralGoods->value,
        ]);
        $m2 = BoothFacilityMaster::create([
            'timetable_id' => $secondTimetable->id,
            'code' => 'SP-01',
            'name' => 'DAY2-B01',
            'category' => BoothFacilityCategory::SpecialEvent->value,
        ]);

        $p1 = SiteMapPlacement::create([
            'site_base_map_id' => $this->siteBaseMap->id,
            'booth_facility_master_id' => $m1->id,
            'shape' => SiteMapShape::BoothStandard->value,
            'pos_x' => 100.0,
            'pos_y' => 100.0,
        ]);

        $p2 = SiteMapPlacement::create([
            'site_base_map_id' => $this->siteBaseMap->id,
            'booth_facility_master_id' => $m2->id,
            'shape' => SiteMapShape::BoothStandard->value,
            'label_override' => 'DAY2-B01',
            'pos_x' => 200.0,
            'pos_y' => 200.0,
        ]);

        $this->actingAs($this->user)
            ->getJson(route('timetables.site-maps.placements.index', $this->timetable))
            ->assertOk()
            ->assertJsonFragment(['display_text' => 'A01'])
            ->assertJsonMissing(['display_text' => 'DAY2-B01']);

        $this->actingAs($this->user)
            ->putJson(route('timetables.site-maps.placements.update', [$this->timetable, $p2]), ['pos_x' => 300.0])
            ->assertNotFound();

        $this->actingAs($this->user)
            ->deleteJson(route('timetables.site-maps.placements.destroy', [$this->timetable, $p2]))
            ->assertNotFound();

        $this->actingAs($this->user)
            ->postJson(route('timetables.site-maps.clear-placements', $secondTimetable))
            ->assertOk();

        $this->assertDatabaseHas('site_map_placements', ['id' => $p1->id]);
        $this->assertDatabaseMissing('site_map_placements', ['id' => $p2->id]);
    }

    /**
     * 100円トイレ・トイレ・授乳室の主テーブル連動API配置（形状強制・初期値・z_index）と画面描画・A3 PDF出力を検証
     */
    public function test_can_store_toilet_and_nursing_room_placements_with_defaults_and_export_pdf(): void
    {
        $targets = [
            ['code' => 'TOILET-01', 'category' => BoothFacilityCategory::ToiletPaid->value, 'shape' => SiteMapShape::ToiletPaid->value, 'color' => 'blue', 'x' => 140.0, 'y' => 300.0],
            ['code' => 'TOILET-02', 'category' => BoothFacilityCategory::ToiletFree->value, 'shape' => SiteMapShape::ToiletFree->value, 'color' => 'blue', 'x' => 170.0, 'y' => 300.0],
            ['code' => 'NURSE-01', 'category' => BoothFacilityCategory::NursingRoom->value, 'shape' => SiteMapShape::NursingRoom->value, 'color' => 'black', 'x' => 200.0, 'y' => 300.0],
        ];

        foreach ($targets as $expected) {
            $master = BoothFacilityMaster::create([
                'timetable_id' => $this->timetable->id,
                'code' => $expected['code'],
                'name' => $expected['code'],
                'category' => $expected['category'],
            ]);

            // 意図的に別形状・別ラベルを送ってもピクトグラム規定へ強制されることも同時検証
            $res = $this->actingAs($this->user)
                ->postJson(route('timetables.site-maps.placements.store', $this->timetable), [
                    'booth_facility_master_id' => $master->id,
                    'shape' => SiteMapShape::FreeArea->value,
                    'label_override' => '上書き禁止',
                    'pos_x' => $expected['x'],
                    'pos_y' => $expected['y'],
                ]);

            $res->assertStatus(201)
                ->assertJson([
                    'success' => true,
                    'placement' => [
                        'booth_facility_master_id' => $master->id,
                        'shape' => $expected['shape'],
                        'display_text' => $expected['code'],
                        'is_display_text_locked' => true,
                        'color_theme' => $expected['color'],
                        'width' => '14.17',
                        'height' => '14.17',
                        'z_index' => 30,
                    ],
                ]);
        }

        $editorRes = $this->actingAs($this->user)
            ->get(route('timetables.site-maps.editor', $this->timetable));
        $editorRes->assertStatus(200);
        $editorRes->assertSee('toilet_paid');
        $editorRes->assertSee('toilet_free');
        $editorRes->assertSee('nursing_room');
        $editorContent = $editorRes->getContent();
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+\s*=/i', $editorContent);
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*src=)[^>]*>/i', $editorContent);

        $pdfRes = $this->actingAs($this->user)
            ->get(route('timetables.site-maps.pdf', $this->timetable));
        $pdfRes->assertStatus(200);
        $pdfRes->assertHeader('Content-Type', 'application/pdf');
        $pdfContent = $pdfRes->getContent();
        $this->assertStringStartsWith('%PDF-', $pdfContent);
        $this->assertGreaterThan(20000, strlen($pdfContent));
    }
}
