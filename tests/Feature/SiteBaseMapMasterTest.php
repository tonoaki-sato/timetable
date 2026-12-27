<?php

namespace Tests\Feature;

use App\Enums\BoothFacilityCategory;
use App\Enums\BoothType;
use App\Enums\SiteMapShape;
use App\Models\Area;
use App\Models\BoothFacilityMaster;
use App\Models\FestivalEdition;
use App\Models\SiteBaseMap;
use App\Models\SiteMap;
use App\Models\SiteMapPlacement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SiteBaseMapMasterTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $operator;

    protected User $viewer;

    /**
     * @var array<int, string>
     */
    protected array $createdCustomFiles = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->operator = User::factory()->create(['role' => 'operator', 'is_active' => true]);
        $this->viewer = User::factory()->create(['role' => 'viewer', 'is_active' => true]);
    }

    protected function tearDown(): void
    {
        $disk = Storage::disk('local');
        foreach ($disk->files('maps/custom') as $file) {
            if (str_starts_with(basename($file), 'base_map_')) {
                $disk->delete($file);
            }
        }

        $customDir = public_path('maps/custom');
        if (File::isDirectory($customDir)) {
            foreach (File::files($customDir) as $file) {
                if (str_starts_with($file->getFilename(), 'base_map_')) {
                    File::delete($file->getPathname());
                }
            }
        }

        parent::tearDown();
    }

    /**
     * 白地図マスター一覧画面が専用Viteアセット・モーダルDOM・厳格CSP準拠で表示される
     */
    public function test_index_renders_cleanly_with_vite_script_modals_and_strict_csp(): void
    {
        $defaultMap = SiteBaseMap::factory()->asDefault()->create([
            'name' => '標準商店街平面図',
            'cad_version' => '260813',
        ]);
        $inactiveMap = SiteBaseMap::factory()->inactive()->create([
            'name' => '旧版平面図',
            'cad_version' => '250101',
        ]);
        $edition = FestivalEdition::factory()->create();
        $siteMap = SiteMap::factory()->boothFacility()->create([
            'festival_edition_id' => $edition->id,
            'site_base_map_id' => $defaultMap->id,
        ]);
        $master = BoothFacilityMaster::create([
            'festival_edition_id' => $edition->id,
            'name' => '一般雑貨テスト',
            'category' => BoothFacilityCategory::GozaGeneralGoods->value,
        ]);
        SiteMapPlacement::create([
            'site_map_id' => $siteMap->id,
            'booth_facility_master_id' => $master->id,
            'code' => 'A01',
            'shape' => SiteMapShape::BoothStandard->value,
            'pos_x' => 100.0,
            'pos_y' => 100.0,
        ]);

        $response = $this->actingAs($this->operator)->get(route('site-base-maps.index'));

        $response->assertOk()
            ->assertSee('白地図マスター')
            ->assertSee('標準商店街平面図')
            ->assertSee('旧版平面図')
            ->assertSee('デフォルト')
            ->assertDontSee('>利用状況</th>', false)
            ->assertDontSee('1日程')
            ->assertDontSee('1配置')
            ->assertDontSee('id="detail-base-map-usage"', false)
            ->assertSee('table-fixed', false)
            ->assertSee('id="modal-site-base-map-detail"', false)
            ->assertSee('id="modal-site-base-map-form"', false)
            ->assertSee('id="btn-open-create-site-base-map"', false);

        $content = $response->getContent();
        $this->assertTrue(
            str_contains($content, 'site-base-maps.js') || str_contains($content, 'site-base-maps-'),
            'site-base-maps Vite script asset must be loaded'
        );
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*(?:\bsrc=|\bnonce=))[^>]*>/i', $content);
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+=/i', $content);
        $this->assertDoesNotMatchRegularExpression('/\sstyle=/i', $content);
    }

    /**
     * SVGファイルのアップロードでサニタイズ・viewBox自動抽出・maps/custom保存が行われる
     */
    public function test_can_create_base_map_by_uploading_and_sanitizing_svg(): void
    {
        $unsafeSvg = <<<'SVG'
<?xml version="1.0" encoding="UTF-8"?>
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 600 900">
    <script>alert("xss")</script>
    <foreignObject><body xmlns="http://www.w3.org/1999/xhtml"><p>bad</p></body></foreignObject>
    <rect x="10" y="10" width="580" height="880" fill="#ffffff" stroke="#1e293b" onclick="alert(1)" />
    <a href="javascript:alert(2)"><line x1="20" y1="20" x2="200" y2="200" stroke="#000000" /></a>
</svg>
SVG;
        $svgFile = UploadedFile::fake()->createWithContent('festival_2027.svg', $unsafeSvg);

        $response = $this->actingAs($this->operator)->post(route('site-base-maps.store'), [
            'name' => '商店街平面図 270801版',
            'cad_version' => '270801',
            'paper_size' => 'A3',
            'scale_ratio' => 7.0866,
            'width_meters' => 118.80,
            'height_meters' => 168.00,
            'svg_file' => $svgFile,
            'is_default' => '1',
            'is_active' => '1',
            'notes' => 'テストアップロード白地図',
        ]);

        $response->assertRedirect(route('site-base-maps.index'));

        $created = SiteBaseMap::where('name', '商店街平面図 270801版')->firstOrFail();
        $this->assertStringStartsWith('maps/custom/base_map_', $created->svg_path);
        $this->assertSame('0 0 600 900', $created->viewbox);
        $this->assertTrue($created->is_default);
        $this->assertTrue($created->is_active);
        $this->assertFileDoesNotExist(public_path($created->svg_path));
        $this->assertTrue(Storage::disk('local')->exists($created->svg_path));

        $savedContent = Storage::disk('local')->get($created->svg_path);
        $this->assertStringNotContainsString('<script', strtolower($savedContent));
        $this->assertStringNotContainsString('foreignobject', strtolower($savedContent));
        $this->assertStringNotContainsString('onclick', strtolower($savedContent));
        $this->assertStringNotContainsString('javascript:', strtolower($savedContent));
        $this->assertStringContainsString('<rect', $savedContent);

        // 未ログインは配信ルートへアクセス不可
        auth()->logout();
        $this->get(route('site-base-maps.svg', $created))->assertRedirect(route('login'));

        // 認証済みユーザーはサンドボックスCSP・nosniff付きで取得可能
        $svgRes = $this->actingAs($this->viewer)->get(route('site-base-maps.svg', $created));
        $svgRes->assertOk();
        $this->assertStringStartsWith('image/svg+xml', (string) $svgRes->headers->get('Content-Type'));
        $this->assertStringContainsString("default-src 'none'", (string) $svgRes->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString('sandbox', (string) $svgRes->headers->get('Content-Security-Policy'));
        $this->assertSame('nosniff', $svgRes->headers->get('X-Content-Type-Options'));
    }

    /**
     * 既存SVGパス指定による登録およびパストラバーサル拒否（422）
     */
    public function test_can_create_with_existing_path_and_rejects_path_traversal(): void
    {
        $validRes = $this->actingAs($this->operator)->postJson(route('site-base-maps.store'), [
            'name' => '既存パス参照平面図',
            'cad_version' => '260813-copy',
            'paper_size' => 'A3',
            'scale_ratio' => 7.0866,
            'width_meters' => 118.80,
            'height_meters' => 168.00,
            'svg_path' => 'maps/shopping_street_base_map_260813.svg',
            'is_active' => '1',
        ]);

        $validRes->assertOk()->assertJson(['success' => true]);
        $this->assertDatabaseHas('site_base_maps', ['name' => '既存パス参照平面図']);

        $badRes = $this->actingAs($this->operator)->postJson(route('site-base-maps.store'), [
            'name' => '不正パス平面図',
            'cad_version' => '999',
            'paper_size' => 'A3',
            'scale_ratio' => 7.0866,
            'width_meters' => 118.80,
            'height_meters' => 168.00,
            'svg_path' => 'maps/../index.php',
        ]);

        $badRes->assertStatus(422)->assertJsonValidationErrors(['svg_path']);
    }

    /**
     * 更新・is_default排他制御・SVG差し替え時の旧カスタム削除とプリセット保護
     */
    public function test_update_handles_default_exclusivity_and_asset_cleanup_safely(): void
    {
        $presetMap = SiteBaseMap::factory()->asDefault()->create([
            'name' => 'プリセット白地図',
            'svg_path' => 'maps/shopping_street_base_map_260813.svg',
        ]);

        // カスタムSVGを持つ白地図を作成
        $customSvg1 = UploadedFile::fake()->createWithContent('v1.svg', '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 500 500"><rect x="0" y="0" width="500" height="500"/></svg>');
        $this->actingAs($this->operator)->post(route('site-base-maps.store'), [
            'name' => 'カスタム白地図',
            'cad_version' => 'v1',
            'paper_size' => 'A3',
            'scale_ratio' => 7.0866,
            'width_meters' => 100.00,
            'height_meters' => 100.00,
            'svg_file' => $customSvg1,
            'is_default' => '0',
            'is_active' => '1',
        ]);
        $customMap = SiteBaseMap::where('name', 'カスタム白地図')->firstOrFail();
        $oldCustomPath = $customMap->svg_path;
        $this->assertFileDoesNotExist(public_path($oldCustomPath));
        $this->assertTrue(Storage::disk('local')->exists($oldCustomPath));

        // カスタム白地図をデフォルトに変更＋SVG差し替え
        $customSvg2 = UploadedFile::fake()->createWithContent('v2.svg', '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 700 800"><line x1="0" y1="0" x2="700" y2="800"/></svg>');
        $updateRes = $this->actingAs($this->operator)->put(route('site-base-maps.update', $customMap), [
            'name' => 'カスタム白地図 v2',
            'cad_version' => 'v2',
            'paper_size' => 'A3',
            'scale_ratio' => 7.0866,
            'width_meters' => 110.00,
            'height_meters' => 120.00,
            'svg_file' => $customSvg2,
            'is_default' => '1',
            'is_active' => '1',
        ]);

        $updateRes->assertRedirect(route('site-base-maps.index'));
        $this->assertFalse($presetMap->fresh()->is_default);
        $this->assertTrue($customMap->fresh()->is_default);
        $this->assertFalse(Storage::disk('local')->exists($oldCustomPath));
        $this->assertTrue(Storage::disk('local')->exists($customMap->fresh()->svg_path));

        // プリセットパスを持っていたレコードを別のパスに更新してもプリセットSVG本体は保護される
        $this->actingAs($this->operator)->putJson(route('site-base-maps.update', $presetMap), [
            'name' => 'プリセット改',
            'cad_version' => '260813',
            'paper_size' => 'A3',
            'scale_ratio' => 7.0866,
            'width_meters' => 118.80,
            'height_meters' => 168.00,
            'svg_path' => $customMap->fresh()->svg_path,
            'is_default' => '0',
            'is_active' => '1',
        ])->assertOk();
        $this->assertFileExists(public_path('maps/shopping_street_base_map_260813.svg'));
    }

    /**
     * 削除保護（デフォルト・図面参照中・配置参照中は拒否、未使用非デフォルトは削除＆カスタムファイル削除）
     */
    public function test_delete_protection_and_cleanup_for_unused_custom_map(): void
    {
        $defaultMap = SiteBaseMap::factory()->asDefault()->create(['name' => '標準白地図']);
        $siteMapUsedMap = SiteBaseMap::factory()->create(['name' => '図面参照中白地図']);
        SiteMap::factory()->boothFacility()->create(['site_base_map_id' => $siteMapUsedMap->id]);

        $unusedSvg = UploadedFile::fake()->createWithContent('unused.svg', '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 400"><rect x="0" y="0" width="400" height="400"/></svg>');
        $this->actingAs($this->operator)->post(route('site-base-maps.store'), [
            'name' => '未使用カスタム白地図',
            'cad_version' => 'tmp',
            'paper_size' => 'A4',
            'scale_ratio' => 7.0,
            'width_meters' => 50.0,
            'height_meters' => 50.0,
            'svg_file' => $unusedSvg,
        ]);
        $unusedMap = SiteBaseMap::where('name', '未使用カスタム白地図')->firstOrFail();
        $unusedSvgPath = $unusedMap->svg_path;
        $this->assertTrue(Storage::disk('local')->exists($unusedSvgPath));

        // 1. デフォルトは削除不可
        $this->actingAs($this->operator)->deleteJson(route('site-base-maps.destroy', $defaultMap))->assertStatus(422);
        // 2. 統合図面参照中は削除不可
        $this->actingAs($this->operator)->deleteJson(route('site-base-maps.destroy', $siteMapUsedMap))->assertStatus(422);

        // 3. 未使用・非デフォルトは削除成功＆カスタムSVGファイルも削除
        $this->actingAs($this->operator)->deleteJson(route('site-base-maps.destroy', $unusedMap))
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertDatabaseMissing('site_base_maps', ['id' => $unusedMap->id]);
        $this->assertFalse(Storage::disk('local')->exists($unusedSvgPath));
    }

    /**
     * 権限検証: viewerは一覧閲覧のみ可で登録・更新・削除・図面作成は403
     */
    public function test_authorization_prevents_viewer_from_mutating_base_maps(): void
    {
        $map = SiteBaseMap::factory()->asDefault()->create();
        $secondMap = SiteBaseMap::factory()->create();
        $edition = FestivalEdition::factory()->create();

        $this->actingAs($this->viewer)->get(route('site-base-maps.index'))->assertOk();
        $this->actingAs($this->viewer)->postJson(route('site-base-maps.store'), ['name' => 'NG'])->assertStatus(403);
        $this->actingAs($this->viewer)->putJson(route('site-base-maps.update', $map), ['name' => 'NG'])->assertStatus(403);
        $this->actingAs($this->viewer)->deleteJson(route('site-base-maps.destroy', $secondMap))->assertStatus(403);
        $this->actingAs($this->viewer)->post(route('site-maps.store'), [
            'festival_edition_id' => $edition->id,
            'site_base_map_id' => $secondMap->id,
            'title' => 'NG図面',
            'map_type' => 'booth_facility',
        ])->assertForbidden();
    }

    /**
     * 別白地図で作成した統合図面の配置分離・カスタムSVGでのPDF出力が正常動作する
     */
    public function test_editor_custom_base_map_isolates_placements_and_exports_custom_pdf(): void
    {
        $defaultMap = SiteBaseMap::factory()->asDefault()->create(['name' => '標準白地図']);
        $inactiveMap = SiteBaseMap::factory()->inactive()->create(['name' => '無効白地図']);

        $customSvg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 600 800"><rect x="10" y="10" width="580" height="780" fill="#ffffff" stroke="#1e293b" stroke-width="1"/><line x1="20" y1="400" x2="580" y2="400" stroke="#334155" stroke-width="1"/></svg>';
        $this->actingAs($this->operator)->post(route('site-base-maps.store'), [
            'name' => '特設別会場白地図',
            'cad_version' => 'custom-1',
            'paper_size' => 'A4',
            'scale_ratio' => 7.0866,
            'width_meters' => 84.0,
            'height_meters' => 112.0,
            'svg_file' => UploadedFile::fake()->createWithContent('venue2.svg', $customSvg),
            'is_active' => '1',
        ]);
        $customMap = SiteBaseMap::where('name', '特設別会場白地図')->firstOrFail();

        $edition = FestivalEdition::factory()->create();
        $area = Area::factory()->create();
        $itemA01 = BoothFacilityMaster::create([
            'festival_edition_id' => $edition->id,
            'area_id' => $area->id,
            'name' => 'テスト出店A01',
            'category' => BoothFacilityCategory::GozaOutdoorCooking->value,
            'booth_type' => BoothType::OpenStall->value,
        ]);
        $itemX01 = BoothFacilityMaster::create([
            'festival_edition_id' => $edition->id,
            'area_id' => $area->id,
            'name' => 'テスト特設X01',
            'category' => BoothFacilityCategory::SpecialEvent->value,
            'booth_type' => BoothType::OpenStall->value,
        ]);

        $defaultSiteMap = SiteMap::factory()->boothFacility()->create([
            'festival_edition_id' => $edition->id,
            'site_base_map_id' => $defaultMap->id,
            'title' => '標準会場配置図',
        ]);

        // 標準白地図上に配置を作成
        $this->actingAs($this->operator)->postJson(route('site-maps.booth-placements.store', $defaultSiteMap), [
            'booth_facility_master_id' => $itemA01->id,
            'pos_x' => 100.0,
            'pos_y' => 100.0,
        ])->assertStatus(201);

        // 無効化された白地図での図面作成は422で拒否
        $this->actingAs($this->operator)->postJson(route('site-maps.store'), [
            'festival_edition_id' => $edition->id,
            'site_base_map_id' => $inactiveMap->id,
            'title' => '無効白地図図面',
            'map_type' => 'booth_facility',
        ])->assertStatus(422);

        // カスタム白地図を使った別図面を作成
        $this->actingAs($this->operator)->post(route('site-maps.store'), [
            'festival_edition_id' => $edition->id,
            'site_base_map_id' => $customMap->id,
            'title' => '特設会場配置図',
            'map_type' => 'booth_facility',
        ])->assertRedirect();

        $customSiteMap = SiteMap::where('title', '特設会場配置図')->firstOrFail();

        // 別図面側には標準図面の配置 (A01) が混在せず 0 件となる
        $this->actingAs($this->operator)->getJson(route('site-maps.booth-placements.index', $customSiteMap))
            ->assertOk()
            ->assertJson(['success' => true, 'placements' => []]);

        // カスタム白地図図面上へ配置して PDF 出力できること
        $this->actingAs($this->operator)->postJson(route('site-maps.booth-placements.store', $customSiteMap), [
            'booth_facility_master_id' => $itemX01->id,
            'pos_x' => 150.0,
            'pos_y' => 200.0,
        ])->assertStatus(201);

        $pdfRes = $this->actingAs($this->operator)->get(route('site-maps.pdf', $customSiteMap));
        $pdfRes->assertOk();
        $pdfRes->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', (string) $pdfRes->getContent());
    }

    /**
     * キッズ村白地図で統合図面を開き、ブース配置およびテキスト・破線・円を含むベクターPDF出力が正常動作する
     */
    public function test_kids_village_base_map_editor_and_vector_pdf_export_work_with_svg_text_and_shapes(): void
    {
        $kidsBaseMap = SiteBaseMap::create([
            'name' => 'キッズ村（イコット広場）平面図 261216版 A3 1/400',
            'cad_version' => '261216',
            'paper_size' => 'A3',
            'scale_ratio' => 7.0866,
            'width_meters' => 118.80,
            'height_meters' => 168.00,
            'svg_path' => 'maps/kids_village_base_map_261216.svg',
            'pdf_path' => 'maps/kids_village_base_map_261216.pdf',
            'viewbox' => '0 0 842 1191',
            'is_default' => false,
            'is_active' => true,
        ]);

        $edition = FestivalEdition::factory()->create(['year' => 2026, 'name' => '第34回テスト']);
        $kidsArea = Area::factory()->create(['name' => 'キッズ村']);
        $kidsBooth = BoothFacilityMaster::create([
            'festival_edition_id' => $edition->id,
            'area_id' => $kidsArea->id,
            'name' => 'ぎんがむら',
            'category' => BoothFacilityCategory::SpecialEvent->value,
            'booth_type' => BoothType::Tent->value,
        ]);

        $kidsSiteMap = SiteMap::factory()->boothFacility()->create([
            'festival_edition_id' => $edition->id,
            'site_base_map_id' => $kidsBaseMap->id,
            'title' => '第34回テスト キッズ村 ブース・設備配置図',
        ]);

        $editorRes = $this->actingAs($this->operator)->get(route('site-maps.editor', $kidsSiteMap));
        $editorRes->assertOk()
            ->assertSee('第34回テスト キッズ村 ブース・設備配置図')
            ->assertSee('キッズ村（イコット広場）平面図 261216版 A3 1/400')
            ->assertSee($kidsBaseMap->presenter()->svgUrl(), false)
            ->assertSee('site-map-editor', false);

        $editorHtml = (string) $editorRes->getContent();
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*(?:\bsrc=|\bnonce=))[^>]*>/i', $editorHtml);
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+\s*=/i', $editorHtml);

        $this->actingAs($this->operator)->postJson(route('site-maps.booth-placements.store', $kidsSiteMap), [
            'booth_facility_master_id' => $kidsBooth->id,
            'pos_x' => 350.0,
            'pos_y' => 550.0,
        ])->assertStatus(201);

        $pdfRes = $this->actingAs($this->operator)->get(route('site-maps.pdf', $kidsSiteMap));
        $pdfRes->assertOk();
        $pdfRes->assertHeader('Content-Type', 'application/pdf');
        $pdfBinary = (string) $pdfRes->getContent();
        $this->assertStringStartsWith('%PDF-', $pdfBinary);
        $this->assertGreaterThan(10000, strlen($pdfBinary));
    }
}
