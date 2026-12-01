<?php

namespace Tests\Feature;

use App\Enums\VisitorMap\VisitorBaseMapSource;
use App\Enums\VisitorMap\VisitorFacilityKind;
use App\Enums\VisitorMap\VisitorMapLayoutTemplate;
use App\Enums\VisitorMap\VisitorMapPaperSize;
use App\Enums\VisitorMap\VisitorMapSection;
use App\Models\FestivalEdition;
use App\Models\User;
use App\Models\VisitorMap;
use App\Models\VisitorMapCategory;
use App\Models\VisitorMapFacility;
use App\Models\VisitorMapSpot;
use App\Services\VisitorMapPdf\VisitorMapPdfExporterService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class VisitorMapPdfExportTest extends TestCase
{
    use RefreshDatabase;

    protected User $viewer;

    protected User $operator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->viewer = User::factory()->create(['role' => 'viewer', 'is_active' => true]);
        $this->operator = User::factory()->create(['role' => 'operator', 'is_active' => true]);
    }

    protected function tearDown(): void
    {
        $customDir = public_path('maps/visitor/custom');
        if (File::isDirectory($customDir)) {
            File::cleanDirectory($customDir);
        }

        parent::tearDown();
    }

    public function test_pdf_export_succeeds_across_layouts_paper_sizes_and_preserves_page_margins(): void
    {
        $edition = FestivalEdition::factory()->create(['year' => 2026]);
        $map = VisitorMap::factory()->create([
            'festival_edition_id' => $edition->id,
            'title' => '第34回 宿場まつりPDF出力テスト',
            'layout_template' => VisitorMapLayoutTemplate::TwoSideSplit,
            'paper_size' => VisitorMapPaperSize::A3,
        ]);

        $cat = VisitorMapCategory::factory()->create(['visitor_map_id' => $map->id, 'color_hex' => '#D9532F']);
        VisitorMapSpot::factory()->create([
            'visitor_map_id' => $map->id,
            'visitor_map_category_id' => $cat->id,
            'map_section' => VisitorMapSection::North,
            'pin_number' => 1,
            'name' => '北側テスト出店',
            'pin_x' => 240,
            'pin_y' => 114,
            'show_leader_line' => true,
            'label_x' => 240,
            'label_y' => 84,
        ]);
        VisitorMapSpot::factory()->create([
            'visitor_map_id' => $map->id,
            'visitor_map_category_id' => $cat->id,
            'map_section' => VisitorMapSection::South,
            'pin_number' => 35,
            'name' => '南側テスト出店',
            'pin_x' => 320,
            'pin_y' => 188,
        ]);
        VisitorMapFacility::factory()->create([
            'visitor_map_id' => $map->id,
            'map_section' => VisitorMapSection::North,
            'label' => '本陣・運営本部',
            'pos_x' => 496,
            'pos_y' => 188,
        ]);

        // DomPDF ページ余白 > 0 維持検証
        $exporter = app(VisitorMapPdfExporterService::class);
        $dompdf = $exporter->buildDompdf($map->fresh(['categories', 'spots.category', 'facilities']));
        $pageStyles = $dompdf->getCss()->get_page_styles();
        $this->assertGreaterThan(0, $pageStyles['base']->margin_top);

        // 全レイアウト・全用紙サイズで有効PDFが生成されること
        foreach ([
            [VisitorMapLayoutTemplate::TwoSideSplit, VisitorMapPaperSize::A3],
            [VisitorMapLayoutTemplate::Surround6Col, VisitorMapPaperSize::B4],
            [VisitorMapLayoutTemplate::BottomGrid4Col, VisitorMapPaperSize::A4],
        ] as [$layout, $paper]) {
            $map->update(['layout_template' => $layout, 'paper_size' => $paper]);

            $res = $this->actingAs($this->viewer)->get(route('visitor-maps.pdf', $map));
            $res->assertOk();
            $this->assertStringContainsString('application/pdf', (string) $res->headers->get('Content-Type'));
            $this->assertStringStartsWith('%PDF-', $res->getContent());
        }
    }

    public function test_pdf_export_supports_custom_uploaded_png_base_map(): void
    {
        $edition = FestivalEdition::factory()->create(['year' => 2026]);
        $map = VisitorMap::factory()->create([
            'festival_edition_id' => $edition->id,
            'base_map_source' => VisitorBaseMapSource::CustomUpload,
        ]);

        $pngFile = UploadedFile::fake()->image('custom_bg.png', 480, 165);
        $this->actingAs($this->operator)->patch(route('visitor-maps.base-map.update', $map), [
            'base_map_source' => 'custom_upload',
            'north_base_map_file' => $pngFile,
        ])->assertRedirect();

        $res = $this->actingAs($this->viewer)->get(route('visitor-maps.pdf', $map->fresh()));
        $res->assertOk();
        $this->assertStringStartsWith('%PDF-', $res->getContent());
    }

    public function test_pdf_export_handles_special_symbols_long_labels_and_paid_toilet_badges(): void
    {
        $edition = FestivalEdition::factory()->create(['year' => 2026]);
        $map = VisitorMap::factory()->create([
            'festival_edition_id' => $edition->id,
            'title' => '第34回 保土ケ谷宿場まつり 来場者ガイドマップ',
            'subtitle' => '2026年10月11日(日)・12日(月・祝) 11:00〜17:00（通行止め 10:00〜18:00）',
            'credit_text' => '主催：保土ケ谷宿場まつり実行委員会・保土ケ谷駅西口商店街',
            'footer_note' => '※2026/12/02 02:21更新',
            'layout_template' => VisitorMapLayoutTemplate::TwoSideSplit,
            'paper_size' => VisitorMapPaperSize::A3,
        ]);

        $cat = VisitorMapCategory::factory()->create([
            'visitor_map_id' => $map->id,
            'name' => 'キッチンカー・企業・特設体験',
            'color_hex' => '#EA580C',
            'is_visible_in_legend' => true,
        ]);

        VisitorMapSpot::factory()->create([
            'visitor_map_id' => $map->id,
            'visitor_map_category_id' => $cat->id,
            'map_section' => VisitorMapSection::North,
            'pin_number' => 1,
            'name' => 'Café DolceVita & Oky’s Kitchen',
            'description' => 'ソーセージ・自家製コーヒー♪…限定メニューあり',
            'pin_x' => 200,
            'pin_y' => 114,
            'show_leader_line' => true,
            'label_x' => 200,
            'label_y' => 84,
        ]);
        VisitorMapSpot::factory()->create([
            'visitor_map_id' => $map->id,
            'visitor_map_category_id' => $cat->id,
            'map_section' => VisitorMapSection::South,
            'pin_number' => 50,
            'name' => '【配置調整メモ】長い名称の店舗テスト♪',
            'description' => '牛タン串・クリームブリュレ・焼きそばなど豊富な品揃えです',
            'pin_x' => 450,
            'pin_y' => 188,
        ]);

        VisitorMapFacility::factory()->create([
            'visitor_map_id' => $map->id,
            'map_section' => VisitorMapSection::North,
            'facility_kind' => VisitorFacilityKind::Nursing,
            'label' => '授乳室テント',
            'pos_x' => 240,
            'pos_y' => 282,
            'show_in_legend' => true,
        ]);
        VisitorMapFacility::factory()->create([
            'visitor_map_id' => $map->id,
            'map_section' => VisitorMapSection::South,
            'facility_kind' => VisitorFacilityKind::ToiletPaid,
            'label' => '公衆トイレ（有料）',
            'pos_x' => 600,
            'pos_y' => 282,
            'show_in_legend' => true,
        ]);
        VisitorMapFacility::factory()->create([
            'visitor_map_id' => $map->id,
            'map_section' => VisitorMapSection::South,
            'facility_kind' => VisitorFacilityKind::FirstAid,
            'label' => '救護所',
            'pos_x' => 540,
            'pos_y' => 282,
            'show_in_legend' => true,
        ]);

        foreach ([
            [VisitorMapLayoutTemplate::TwoSideSplit, VisitorMapPaperSize::A3],
            [VisitorMapLayoutTemplate::TwoSideSplit, VisitorMapPaperSize::A4],
            [VisitorMapLayoutTemplate::Surround6Col, VisitorMapPaperSize::B4],
            [VisitorMapLayoutTemplate::BottomGrid4Col, VisitorMapPaperSize::A3],
        ] as [$layout, $paper]) {
            $map->update(['layout_template' => $layout, 'paper_size' => $paper]);
            $exporter = app(VisitorMapPdfExporterService::class);
            $dompdf = $exporter->buildDompdf($map->fresh(['categories', 'spots.category', 'facilities']));
            $pageStyles = $dompdf->getCss()->get_page_styles();
            $this->assertGreaterThan(0, $pageStyles['base']->margin_top);

            $res = $this->actingAs($this->viewer)->get(route('visitor-maps.pdf', $map));
            $res->assertOk();
            $this->assertStringContainsString('application/pdf', (string) $res->headers->get('Content-Type'));
            $this->assertStringStartsWith('%PDF-', $res->getContent());
        }
    }
}
