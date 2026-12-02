<?php

namespace Tests\Feature;

use App\Enums\BoothCategory;
use App\Enums\BoothType;
use App\Enums\FacilityType;
use App\Enums\LayoutItemStatus;
use App\Enums\LayoutItemType;
use App\Models\LayoutArea;
use App\Models\LayoutItem;
use App\Models\LayoutMap;
use App\Models\SiteBaseMap;
use App\Models\SiteMapPlacement;
use App\Models\Timetable;
use App\Models\User;
use Database\Seeders\SiteMapIconDefinitionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteMapPlacementTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Timetable $timetable;

    protected SiteBaseMap $siteBaseMap;

    protected LayoutMap $layoutMap;

    protected LayoutArea $areaA;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->timetable = Timetable::factory()->create([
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

        $this->layoutMap = LayoutMap::create([
            'timetable_id' => $this->timetable->id,
            'name' => 'メイン通り商店街配置図',
        ]);

        $this->areaA = LayoutArea::create([
            'name' => 'メイン通りA列（東側歩道）',
            'display_order' => 10,
            'is_active' => true,
        ]);

        $this->seed(SiteMapIconDefinitionSeeder::class);
    }

    /**
     * エディタ画面に台帳主導3ペインUI・連続クリック配置・補助パレット・インスペクタ・PDFボタンが描画される
     */
    public function test_editor_renders_three_pane_cad_ui(): void
    {
        $response = $this->actingAs($this->user)
            ->get(route('timetables.site-maps.editor', $this->timetable));

        $response->assertStatus(200);
        $response->assertSee('配置台帳');
        $response->assertSee('注記・補助');
        $response->assertSee('連続クリック配置');
        $response->assertSee('フリーエリア');
        $response->assertSee('テキスト注記');
        $response->assertSee('プロパティ・インスペクタ');
        $response->assertSee('PDFダウンロード (A3 1/400)');
        $response->assertSee('data-shape-type="free_area"', false);
        $response->assertSee('data-shape-type="area_note"', false);
        $response->assertDontSee('data-shape-type="booth_standard"', false);
        $response->assertDontSee('data-shape-type="water_supply"', false);
        $response->assertDontSee('id="insp-layout-item-id"', false);
        $response->assertSee('site-layout-editor', false);

        $content = $response->getContent();
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*src=)[^>]*>/i', $content);
        $this->assertDoesNotMatchRegularExpression('/\sstyle\s*=/i', $content);
        $response->assertSee('btn-export-pdf', false);
        $response->assertSee('btn-pack-vert', false);
        $response->assertSee('insp-display-text', false);
        $response->assertSee('insp-ledger-card', false);
        $response->assertSee('insp-shape-type', false);
        $response->assertSee('btn-insp-remove', false);
        $response->assertSee('layout-items-meta-data', false);
        $response->assertSee('sidebar-area-filter', false);
        $response->assertSee('btn-open-create-icon-modal', false);
        $response->assertSee('modal-create-icon', false);
        $response->assertSee('modal-edit-icon', false);
        $response->assertSee('modal-delete-icon', false);
        $response->assertSee('右クリック: 選択/手のひら切替');
        $response->assertSee('選択・移動モード (Vキー / 右クリック)');
        $response->assertSee('手のひら移動モード (Hキー / Space押下 / 右クリック)');
    }

    /**
     * 台帳アイテムを指定して新規配置を保存でき、形状・色・表示コードが自動解決される
     */
    public function test_can_store_new_placement_via_api(): void
    {
        $boothItem = LayoutItem::create([
            'layout_map_id' => $this->layoutMap->id,
            'layout_area_id' => $this->areaA->id,
            'item_type' => LayoutItemType::Booth,
            'code' => 'A51',
            'name' => 'やきとり屋',
            'category' => BoothCategory::GozaOutdoorCooking->value,
            'booth_type' => BoothType::Tent->value,
            'status' => LayoutItemStatus::Confirmed,
        ]);

        $payload = [
            'layout_item_id' => $boothItem->id,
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
                    'layout_item_id' => $boothItem->id,
                    'shape_type' => 'booth_with_tent',
                    'display_text' => 'A51',
                    'color_theme' => 'red',
                    'is_rotation_locked' => true,
                ],
            ]);

        $this->assertDatabaseHas('site_map_placements', [
            'site_base_map_id' => $this->siteBaseMap->id,
            'layout_item_id' => $boothItem->id,
            'shape_type' => 'booth_with_tent',
            'display_text' => 'A51',
        ]);
    }

    /**
     * 給水設備を台帳から配置した場合、青(blue)・6.24×6.24・20m衛生円ONが自動選択される
     */
    public function test_water_supply_defaults_to_blue_color(): void
    {
        $waterItem = LayoutItem::create([
            'layout_map_id' => $this->layoutMap->id,
            'item_type' => LayoutItemType::Facility,
            'code' => 'W-01',
            'name' => '給水設備①',
            'category' => FacilityType::WaterSupply->value,
            'status' => LayoutItemStatus::Confirmed,
        ]);

        $response = $this->actingAs($this->user)
            ->postJson(route('timetables.site-maps.placements.store', $this->timetable), [
                'layout_item_id' => $waterItem->id,
                'pos_x' => 360.36,
                'pos_y' => 274.14,
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'placement' => [
                    'layout_item_id' => $waterItem->id,
                    'shape_type' => 'water_supply',
                    'color_theme' => 'blue',
                    'width' => '6.24',
                    'height' => '6.24',
                    'show_hygiene_circle' => true,
                ],
            ]);
    }

    /**
     * 救護所・本陣は給水設備(water_supply)へ化けず、適切なテントシンボル・色・20m円OFFで配置される
     */
    public function test_first_aid_and_headquarters_resolve_without_water_supply_fallback(): void
    {
        $firstAid = LayoutItem::create([
            'layout_map_id' => $this->layoutMap->id,
            'item_type' => LayoutItemType::Facility,
            'code' => 'FA-01',
            'name' => '救護所',
            'category' => FacilityType::FirstAid->value,
            'status' => LayoutItemStatus::Confirmed,
        ]);
        $hq = LayoutItem::create([
            'layout_map_id' => $this->layoutMap->id,
            'item_type' => LayoutItemType::Facility,
            'code' => 'HQ-01',
            'name' => '本陣',
            'category' => FacilityType::Headquarters->value,
            'status' => LayoutItemStatus::Confirmed,
        ]);

        $this->actingAs($this->user)
            ->postJson(route('timetables.site-maps.placements.store', $this->timetable), [
                'layout_item_id' => $firstAid->id,
                'pos_x' => 200.0,
                'pos_y' => 300.0,
            ])
            ->assertStatus(201)
            ->assertJson([
                'success' => true,
                'placement' => [
                    'shape_type' => 'tent_2x15_horiz',
                    'color_theme' => 'black',
                    'display_text' => '救護所',
                    'show_hygiene_circle' => false,
                ],
            ]);

        $this->actingAs($this->user)
            ->postJson(route('timetables.site-maps.placements.store', $this->timetable), [
                'layout_item_id' => $hq->id,
                'pos_x' => 240.0,
                'pos_y' => 300.0,
            ])
            ->assertStatus(201)
            ->assertJson([
                'success' => true,
                'placement' => [
                    'shape_type' => 'tent_1x15_vert',
                    'color_theme' => 'cyan',
                    'display_text' => '本陣',
                    'show_hygiene_circle' => false,
                ],
            ]);
    }

    /**
     * 台帳未紐づけの孤立ブース・設備配置および同一台帳アイテムの重複配置は422で拒否される
     */
    public function test_isolated_booths_and_duplicate_ledger_placements_are_rejected(): void
    {
        $this->actingAs($this->user)
            ->postJson(route('timetables.site-maps.placements.store', $this->timetable), [
                'shape_type' => 'booth_standard',
                'pos_x' => 100.0,
                'pos_y' => 100.0,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['shape_type']);

        $this->actingAs($this->user)
            ->postJson(route('timetables.site-maps.placements.store', $this->timetable), [
                'shape_type' => 'water_supply',
                'pos_x' => 120.0,
                'pos_y' => 120.0,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['shape_type']);

        $boothItem = LayoutItem::create([
            'layout_map_id' => $this->layoutMap->id,
            'item_type' => LayoutItemType::Booth,
            'code' => 'A01',
            'category' => BoothCategory::GozaCookedFood->value,
            'booth_type' => BoothType::Tent->value,
            'status' => LayoutItemStatus::Confirmed,
        ]);

        $this->actingAs($this->user)
            ->postJson(route('timetables.site-maps.placements.store', $this->timetable), [
                'layout_item_id' => $boothItem->id,
                'pos_x' => 725.58,
                'pos_y' => 950.0,
            ])
            ->assertStatus(201);

        // 同一台帳アイテムの2重配置は422
        $this->actingAs($this->user)
            ->postJson(route('timetables.site-maps.placements.store', $this->timetable), [
                'layout_item_id' => $boothItem->id,
                'pos_x' => 725.58,
                'pos_y' => 970.0,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['layout_item_id']);
    }

    /**
     * 通りブース配置更新時は区分色・コードが保護され、形状変更時のみ寸法が更新される
     */
    public function test_locked_street_booth_preserves_code_and_category_color_on_update(): void
    {
        $boothItem = LayoutItem::create([
            'layout_map_id' => $this->layoutMap->id,
            'item_type' => LayoutItemType::Booth,
            'code' => 'B05',
            'category' => BoothCategory::GozaCookedFood->value,
            'booth_type' => BoothType::Tent->value,
            'status' => LayoutItemStatus::Confirmed,
        ]);

        $placement = SiteMapPlacement::create([
            'timetable_id' => $this->timetable->id,
            'site_base_map_id' => $this->siteBaseMap->id,
            'layout_item_id' => $boothItem->id,
            'shape_type' => 'booth_with_tent',
            'display_text' => 'B05',
            'color_theme' => 'green',
            'pos_x' => 681.36,
            'pos_y' => 890.0,
            'width' => 13.86,
            'height' => 13.86,
        ]);

        $response = $this->actingAs($this->user)
            ->putJson(route('timetables.site-maps.placements.update', [$this->timetable, $placement]), [
                'shape_type' => 'booth_standard',
                'display_text' => 'X99',
                'color_theme' => 'red',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'placement' => [
                    'shape_type' => 'booth_standard',
                    'display_text' => 'B05',
                    'color_theme' => 'green',
                    'width' => '6.24',
                    'height' => '12.48',
                ],
            ]);
    }

    /**
     * 既存の配置データが一覧APIおよび画面初期データに含まれる
     */
    public function test_placements_are_listed_and_embedded(): void
    {
        $placement = SiteMapPlacement::create([
            'timetable_id' => $this->timetable->id,
            'site_base_map_id' => $this->siteBaseMap->id,
            'shape_type' => 'booth_standard',
            'display_text' => 'B08',
            'color_theme' => 'green',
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
            ->assertJsonFragment(['id' => $placement->id, 'display_text' => 'B08']);

        $viewResponse = $this->actingAs($this->user)
            ->get(route('timetables.site-maps.editor', $this->timetable));

        $viewResponse->assertStatus(200);
        $viewResponse->assertSee('B08');
    }

    /**
     * 配置の位置・寸法・回転・属性をAPIで更新できる
     */
    public function test_can_update_placement_via_api(): void
    {
        $placement = SiteMapPlacement::create([
            'timetable_id' => $this->timetable->id,
            'site_base_map_id' => $this->siteBaseMap->id,
            'shape_type' => 'free_area',
            'display_text' => 'ミニバス体験',
            'color_theme' => 'black',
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
                'display_text' => 'ミニバス体験スペース',
                'color_theme' => 'cyan',
                'rotation' => 45,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'placement' => [
                    'id' => $placement->id,
                    'pos_x' => '105.00',
                    'width' => '100.50',
                    'display_text' => 'ミニバス体験スペース',
                    'color_theme' => 'cyan',
                    'rotation' => 45,
                ],
            ]);
    }

    /**
     * 複数の配置を一括整列更新できる (bulkUpdatePlacements)
     */
    public function test_can_bulk_update_placements_via_api(): void
    {
        $p1 = SiteMapPlacement::create([
            'timetable_id' => $this->timetable->id,
            'site_base_map_id' => $this->siteBaseMap->id,
            'shape_type' => 'booth_standard',
            'display_text' => 'A01',
            'pos_x' => 725.00,
            'pos_y' => 1000.00,
            'width' => 13.86,
            'height' => 13.86,
        ]);
        $p2 = SiteMapPlacement::create([
            'timetable_id' => $this->timetable->id,
            'site_base_map_id' => $this->siteBaseMap->id,
            'shape_type' => 'booth_standard',
            'display_text' => 'A02',
            'pos_x' => 728.00,
            'pos_y' => 1020.00,
            'width' => 13.86,
            'height' => 13.86,
        ]);

        $response = $this->actingAs($this->user)
            ->putJson(route('timetables.site-maps.placements.bulk-update', $this->timetable), [
                'items' => [
                    ['id' => $p1->id, 'pos_x' => 725.58, 'pos_y' => 1000.00, 'color_theme' => 'green'],
                    ['id' => $p2->id, 'pos_x' => 725.58, 'pos_y' => 1013.86, 'color_theme' => 'green'],
                ],
            ]);

        $response->assertStatus(200)->assertJson(['success' => true]);

        $this->assertDatabaseHas('site_map_placements', ['id' => $p1->id, 'pos_x' => 725.58, 'color_theme' => 'green']);
        $this->assertDatabaseHas('site_map_placements', ['id' => $p2->id, 'pos_x' => 725.58, 'pos_y' => 1013.86]);
    }

    /**
     * 配置をAPIで削除できる
     */
    public function test_can_delete_placement_via_api(): void
    {
        $placement = SiteMapPlacement::create([
            'timetable_id' => $this->timetable->id,
            'site_base_map_id' => $this->siteBaseMap->id,
            'shape_type' => 'booth_standard',
            'display_text' => 'A02',
            'pos_x' => 725.58,
            'pos_y' => 980.00,
            'width' => 13.86,
            'height' => 13.86,
        ]);

        $response = $this->actingAs($this->user)
            ->deleteJson(route('timetables.site-maps.placements.destroy', [$this->timetable, $placement]));

        $response->assertStatus(200)->assertJson(['success' => true]);
        $this->assertDatabaseMissing('site_map_placements', ['id' => $placement->id]);
    }

    /**
     * 標準見本配置プリセット（111件）へ復元できる
     */
    public function test_can_reset_to_standard_preset_via_api(): void
    {
        $response = $this->actingAs($this->user)
            ->postJson(route('timetables.site-maps.reset-preset', $this->timetable));

        $response->assertStatus(200)->assertJson(['success' => true]);
        $this->assertGreaterThan(100, $this->timetable->placements()->count());
        $this->assertDatabaseHas('site_map_placements', [
            'timetable_id' => $this->timetable->id,
            'site_base_map_id' => $this->siteBaseMap->id,
            'display_text' => 'A51',
        ]);
    }

    /**
     * 編集済みの白地図配置を A3 1/400 ベクターPDF としてダウンロードできる
     */
    public function test_can_export_a3_vector_pdf(): void
    {
        SiteMapPlacement::create([
            'timetable_id' => $this->timetable->id,
            'site_base_map_id' => $this->siteBaseMap->id,
            'shape_type' => 'booth_standard',
            'display_text' => 'A01',
            'color_theme' => 'red',
            'pos_x' => 725.58,
            'pos_y' => 1017.60,
            'width' => 13.86,
            'height' => 13.86,
        ]);
        SiteMapPlacement::create([
            'timetable_id' => $this->timetable->id,
            'site_base_map_id' => $this->siteBaseMap->id,
            'shape_type' => 'water_supply',
            'display_text' => '水1',
            'color_theme' => 'blue',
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

        // PDFの描画ストリームを解凍して検証
        preg_match_all('/stream[\r\n]+(.*?)[\r\n]+endstream/s', $content, $streamMatches);
        $decompressed = '';
        foreach ($streamMatches[1] as $s) {
            $decomp = @gzuncompress($s);
            if ($decomp !== false) {
                $decompressed .= $decomp;
            }
        }

        // 旧ブース矩形（更地前・国際会館前等の線分）がストリームに含まれていないことを検証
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
        SiteMapPlacement::create([
            'timetable_id' => $this->timetable->id,
            'site_base_map_id' => $this->siteBaseMap->id,
            'shape_type' => 'booth_standard',
            'display_text' => 'A01',
            'color_theme' => 'red',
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

        // 半角英数字・記号が Helvetica で正しく出力され、未定義グリフ（豆腐化）していないことを検証
        $this->assertStringContainsString('(WANDA)', $decompressed);
        $this->assertStringContainsString('(ECLAT)', $decompressed);
        $this->assertStringContainsString('(POLA)', $decompressed);
        $this->assertStringContainsString('(1/400)', $decompressed);
        $this->assertStringContainsString('(A3)', $decompressed);
        $this->assertStringContainsString('(A01)', $decompressed);

        // 日本語（西村アパート等のUTF-16BEエンコード）も正常に含まれていることを検証
        $nishimuraHex = "\x89\x7F\x67\x51"; // 「西村」の UTF-16BE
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

        // まるお酒場 (UTF-16BE: 307e308b304a91525834), WANDA, ECLAT の y 座標を抽出
        // 例: BT 378.060 778.171 Td /F1 8.3 Tf  [(0~0...)] TJ ET
        // バイナリ列を含むため /u フラグは付けず /s のみでマッチさせる
        $maruoBinary = "\x30\x7E\x30\x8B\x30\x4A\x91\x52\x58\x34";
        preg_match('/BT 378\.060 ([\d\.]+) Td \/F1 8\.3 Tf\s+\[\('.preg_quote($maruoBinary, '/').'\)\]/s', $decompressed, $mMaruo);
        preg_match('/BT 378\.060 ([\d\.]+) Td \/F2 8\.3 Tf\s+\[\(\x57\x41\x4E\x44\x41\)\]/s', $decompressed, $mWanda);
        preg_match('/BT 378\.060 ([\d\.]+) Td \/F2 8\.3 Tf\s+\[\(\x45\x43\x4C\x41\x54\)\]/s', $decompressed, $mEclat);

        $this->assertNotEmpty($mMaruo, 'まるお酒場の描画コマンドが見つかりません');
        $this->assertNotEmpty($mWanda, 'WANDAの描画コマンドが見つかりません');
        $this->assertNotEmpty($mEclat, 'ECLATの描画コマンドが見つかりません');

        $yMaruo = (float) $mMaruo[1];
        $yWanda = (float) $mWanda[1];
        $yEclat = (float) $mEclat[1];

        // まるお酒場とWANDAの間隔、WANDAとECLATの間隔がどちらも 8.28pt（等間隔）で重なっていないことを検証
        $this->assertEqualsWithDelta(8.28, $yMaruo - $yWanda, 0.05, 'まるお酒場とWANDAの行間隔が8.28pt等間隔になっていません');
        $this->assertEqualsWithDelta(8.28, $yWanda - $yEclat, 0.05, 'WANDAとECLATの行間隔が8.28pt等間隔になっていません');

        // タイトル行「保土ヶ谷宿場まつり ... 1/400 A3」のベースラインy座標が日本語と英数字で完全に一致していることを検証
        preg_match('/BT ([\d\.]+) ([\d\.]+) Td \/F2 10\.5 Tf\s+\[\(1\/400\)\]/', $decompressed, $mScale);
        preg_match('/BT ([\d\.]+) ([\d\.]+) Td \/F2 10\.5 Tf\s+\[\(A3\)\]/', $decompressed, $mPaper);

        $this->assertNotEmpty($mScale, '1/400の描画コマンドが見つかりません');
        $this->assertNotEmpty($mPaper, 'A3の描画コマンドが見つかりません');
        $this->assertEqualsWithDelta(39.746, (float) $mScale[2], 0.05, '1/400のベースラインが日本語と揃っていません');
        $this->assertEqualsWithDelta(39.746, (float) $mPaper[2], 0.05, 'A3のベースラインが日本語と揃っていません');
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

        // 1. Helveticaにフォールバックした際に発生する「????」の連続置換が存在しないことを検証
        $this->assertDoesNotMatchRegularExpression('/\[\(\?{3,}\)\]/', $decompressed);

        // 2. 西村アパート等の日本語文字が正常にUTF-16BEバイナリで出力されていることを検証
        $nishimuraHex = "\x89\x7F\x67\x51"; // 「西村」の UTF-16BE
        $this->assertStringContainsString($nishimuraHex, $decompressed);

        // 3. 凡例の日本語テキストも正常に出力されていることを検証
        $tegakiHex = "\x62\x4B\x6D\x17"; // 「手洗」の UTF-16BE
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
            ->assertJsonValidationErrors(['shape_type', 'pos_x', 'pos_y']);
    }

    /**
     * 補助図形（free_area / area_note）は台帳未紐づけで配置でき、規定デフォルト値が適用される
     */
    public function test_auxiliary_shapes_can_be_stored_with_defaults(): void
    {
        $resArea = $this->actingAs($this->user)
            ->postJson(route('timetables.site-maps.placements.store', $this->timetable), [
                'shape_type' => 'free_area',
                'pos_x' => 100.0,
                'pos_y' => 200.0,
            ]);
        $resArea->assertStatus(201);
        $this->assertSame('フリー', $resArea->json('placement.display_text'));
        $this->assertSame('black', $resArea->json('placement.color_theme'));

        $resNote = $this->actingAs($this->user)
            ->postJson(route('timetables.site-maps.placements.store', $this->timetable), [
                'shape_type' => 'area_note',
                'pos_x' => 120.0,
                'pos_y' => 220.0,
            ]);
        $resNote->assertStatus(201);
        $this->assertSame('注記テキスト', $resNote->json('placement.display_text'));
        $this->assertSame('black', $resNote->json('placement.color_theme'));
    }

    /**
     * デフォルト表示では配置オブジェクトが存在せず、0件の白地図のみが表示される
     */
    public function test_editor_displays_empty_placements_by_default(): void
    {
        $response = $this->actingAs($this->user)
            ->get(route('timetables.site-maps.editor', $this->timetable));

        $response->assertStatus(200);

        // 配置オブジェクトのカウントが 0件であることを検証
        $this->assertSame(0, $this->timetable->placements()->count());

        // 「標準見本配置に復元」および「全配置をクリア」ボタンが存在することを検証
        $response->assertSee('id="btn-reset-preset"', false);
        $response->assertSee('id="btn-clear-placements"', false);
        $response->assertSee('全配置をクリア');
    }

    /**
     * 全配置オブジェクトを一括削除（クリア）できる
     */
    public function test_can_clear_all_placements_via_api(): void
    {
        // 事前に2件の配置を作成
        SiteMapPlacement::create([
            'timetable_id' => $this->timetable->id,
            'site_base_map_id' => $this->siteBaseMap->id,
            'shape_type' => 'booth_standard',
            'display_text' => 'B01',
            'color_theme' => 'black',
            'pos_x' => 100.0,
            'pos_y' => 150.0,
            'width' => 6.24,
            'height' => 12.48,
        ]);
        SiteMapPlacement::create([
            'timetable_id' => $this->timetable->id,
            'site_base_map_id' => $this->siteBaseMap->id,
            'shape_type' => 'booth_with_tent',
            'display_text' => 'A01',
            'color_theme' => 'red',
            'pos_x' => 200.0,
            'pos_y' => 250.0,
            'width' => 13.86,
            'height' => 13.86,
        ]);

        $this->assertSame(2, $this->timetable->placements()->count());

        // クリアAPIを実行
        $response = $this->actingAs($this->user)
            ->postJson(route('timetables.site-maps.clear-placements', $this->timetable));

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'placements' => [],
            ]);

        $this->assertSame(0, $this->timetable->placements()->count());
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

        $p1 = SiteMapPlacement::create([
            'timetable_id' => $this->timetable->id,
            'site_base_map_id' => $this->siteBaseMap->id,
            'shape_type' => 'booth_standard',
            'display_text' => 'DAY1-A01',
            'pos_x' => 100.0,
            'pos_y' => 100.0,
        ]);

        $p2 = SiteMapPlacement::create([
            'timetable_id' => $secondTimetable->id,
            'site_base_map_id' => $this->siteBaseMap->id,
            'shape_type' => 'booth_standard',
            'display_text' => 'DAY2-B01',
            'pos_x' => 200.0,
            'pos_y' => 200.0,
        ]);

        // 各運行日の配置一覧が独立していること
        $this->actingAs($this->user)
            ->getJson(route('timetables.site-maps.placements.index', $this->timetable))
            ->assertOk()
            ->assertJsonFragment(['display_text' => 'DAY1-A01'])
            ->assertJsonMissing(['display_text' => 'DAY2-B01']);

        // 他運行日の配置を別運行日のURL経由で更新・削除しようとすると404になること（scopeBindings保護）
        $this->actingAs($this->user)
            ->putJson(route('timetables.site-maps.placements.update', [$this->timetable, $p2]), ['pos_x' => 300.0])
            ->assertNotFound();

        $this->actingAs($this->user)
            ->deleteJson(route('timetables.site-maps.placements.destroy', [$this->timetable, $p2]))
            ->assertNotFound();

        // 2日目の全配置クリアを実行しても1日目の配置は消えないこと
        $this->actingAs($this->user)
            ->postJson(route('timetables.site-maps.clear-placements', $secondTimetable))
            ->assertOk();

        $this->assertDatabaseHas('site_map_placements', ['id' => $p1->id]);
        $this->assertDatabaseMissing('site_map_placements', ['id' => $p2->id]);
    }

    /**
     * 100円トイレ・トイレ・授乳室の台帳連動API配置（初期値・z_index）と画面描画・A3ベクターPDF出力を検証
     */
    public function test_can_store_toilet_and_nursing_room_placements_with_defaults_and_export_pdf(): void
    {
        $targets = [
            ['code' => 'TOILET-01', 'category' => FacilityType::ToiletPaid->value, 'shape' => 'toilet_paid', 'color' => 'blue', 'x' => 140.0, 'y' => 300.0],
            ['code' => 'TOILET-02', 'category' => FacilityType::ToiletFree->value, 'shape' => 'toilet_free', 'color' => 'blue', 'x' => 170.0, 'y' => 300.0],
            ['code' => 'NURSE-01', 'category' => FacilityType::NursingRoom->value, 'shape' => 'nursing_room', 'color' => 'black', 'x' => 200.0, 'y' => 300.0],
        ];

        foreach ($targets as $expected) {
            $item = LayoutItem::create([
                'layout_map_id' => $this->layoutMap->id,
                'item_type' => LayoutItemType::Facility,
                'code' => $expected['code'],
                'name' => $expected['code'],
                'category' => $expected['category'],
                'status' => LayoutItemStatus::Confirmed,
            ]);

            $res = $this->actingAs($this->user)
                ->postJson(route('timetables.site-maps.placements.store', $this->timetable), [
                    'layout_item_id' => $item->id,
                    'pos_x' => $expected['x'],
                    'pos_y' => $expected['y'],
                ]);

            $res->assertStatus(201)
                ->assertJson([
                    'success' => true,
                    'placement' => [
                        'layout_item_id' => $item->id,
                        'shape_type' => $expected['shape'],
                        'display_text' => $expected['code'],
                        'color_theme' => $expected['color'],
                        'width' => '14.17',
                        'height' => '14.17',
                        'z_index' => 30,
                    ],
                ]);
        }

        // 配置済み状態でのエディタ画面描画＆厳格CSP検証
        $editorRes = $this->actingAs($this->user)
            ->get(route('timetables.site-maps.editor', $this->timetable));
        $editorRes->assertStatus(200);
        $editorRes->assertSee('toilet_paid');
        $editorRes->assertSee('toilet_free');
        $editorRes->assertSee('nursing_room');
        $editorContent = $editorRes->getContent();
        $this->assertDoesNotMatchRegularExpression('/onclick\s*=/i', $editorContent);
        $this->assertDoesNotMatchRegularExpression('/onload\s*=/i', $editorContent);
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*src=)[^>]*>/i', $editorContent);

        // 配置済み状態での A3 1/400 ベクターPDF出力検証
        $pdfRes = $this->actingAs($this->user)
            ->get(route('timetables.site-maps.pdf', $this->timetable));
        $pdfRes->assertStatus(200);
        $pdfRes->assertHeader('Content-Type', 'application/pdf');
        $pdfContent = $pdfRes->getContent();
        $this->assertStringStartsWith('%PDF-', $pdfContent);
        $this->assertGreaterThan(20000, strlen($pdfContent));
    }
}
