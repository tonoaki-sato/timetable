<?php

namespace Tests\Feature;

use App\Actions\Timetable\DownloadTimetableMatrixPdfAction;
use App\Models\EditionSection;
use App\Models\FestivalEdition;
use App\Models\Section;
use App\Models\Staff;
use App\Models\Task;
use App\Models\TaskGroup;
use App\Models\Timetable;
use App\Models\User;
use App\Services\PdfService;
use Dompdf\Adapter\CPDF;
use Dompdf\Dompdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TimetableMatrixPdfDownloadTest extends TestCase
{
    use RefreshDatabase;

    private User $operator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = User::factory()->create([
            'role' => 'operator',
            'is_active' => true,
        ]);
    }

    /**
     * 未認証ユーザーは進行表PDFダウンロード時にログイン画面へリダイレクトされること
     */
    public function test_unauthenticated_user_cannot_download_matrix_pdf(): void
    {
        $timetable = Timetable::factory()->create();

        $this->get(route('timetables.print-matrix', $timetable))
            ->assertRedirect(route('login'));
    }

    /**
     * オペレーターが選択中運行日の進行表PDFをダウンロードできること
     */
    public function test_operator_can_download_matrix_pdf_for_selected_timetable(): void
    {
        $this->actingAs($this->operator);

        $timetable = Timetable::factory()->create([
            'name' => '宿場まつり 1日目',
            'target_date' => '2026-10-11',
            'start_time' => '07:00:00',
            'end_time' => '19:30:00',
        ]);

        $master = Section::factory()->create(['name' => '衛生']);
        $group = TaskGroup::factory()->create(['section_id' => $master->id]);
        Task::factory()->create([
            'task_group_id' => $group->id,
            'title' => 'ゴミ箱配置',
            'start_at' => '2026-10-11 10:00:00',
            'end_at' => '2026-10-11 11:00:00',
        ]);

        $response = $this->get(route('timetables.print-matrix', $timetable));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('timetable_matrix_', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('.pdf', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    /**
     * 画面で選択された表示班（section_ids）および show_all_sections がPDF内に出力反映されること
     */
    public function test_matrix_pdf_respects_section_ids_filter(): void
    {
        $this->actingAs($this->operator);

        $timetable = Timetable::factory()->create([
            'name' => '宿場まつり 1日目',
            'target_date' => '2026-10-11',
        ]);

        $masterA = Section::factory()->create(['name' => '衛生', 'display_order' => 10]);
        $masterB = Section::factory()->create(['name' => 'カラーコーン', 'display_order' => 20]);
        Section::factory()->create(['name' => '除外班テスト', 'display_order' => 30]);

        $response = $this->get(route('timetables.print-matrix', [
            'timetable' => $timetable,
            'section_ids' => "{$masterA->id},{$masterB->id}",
            'show_all_sections' => '1',
            'preview' => 1,
        ]));

        $response->assertStatus(200);
        $response->assertSee('衛生');
        $response->assertSee('カラーコーン');
        $response->assertDontSee('除外班テスト');
    }

    /**
     * 通行止めおよび開催中ステータスが正しくレンダリングされること
     */
    public function test_matrix_pdf_renders_road_and_festival_status_correctly(): void
    {
        $this->actingAs($this->operator);

        $timetable = Timetable::factory()->create([
            'name' => '宿場まつり 1日目',
            'target_date' => '2026-10-11',
            'start_time' => '07:00:00',
            'end_time' => '12:00:00',
            'road_periods' => [
                [
                    'label' => '通行止め',
                    'status' => 'closed',
                    'start_time' => '10:00',
                    'end_time' => '12:00',
                ],
            ],
            'festival_periods' => [
                [
                    'label' => '開催中',
                    'status' => 'active',
                    'start_time' => '11:00',
                    'end_time' => '12:00',
                ],
            ],
        ]);

        $response = $this->get(route('timetables.print-matrix', [
            'timetable' => $timetable,
            'preview' => 1,
        ]));

        $response->assertStatus(200);
        $response->assertSee('通行止め');
        $response->assertSee('開催中');
        $response->assertSee('cell-road-closed', false);
        $response->assertSee('cell-festival-active', false);
    }

    /**
     * 複数スロットにまたがるタスクが開始スロットと継続スロット（cell-task-continue）で正しく描画されること
     */
    public function test_matrix_pdf_renders_tasks_with_proper_flow_and_continuation(): void
    {
        $this->actingAs($this->operator);

        $edition = FestivalEdition::factory()->create();
        $timetable = Timetable::factory()->create([
            'festival_edition_id' => $edition->id,
            'name' => '宿場まつり 1日目',
            'target_date' => '2026-10-11',
            'start_time' => '07:00:00',
            'end_time' => '10:00:00',
        ]);

        $leadStaff = Staff::factory()->create(['name' => '有江 喜一郎']);
        $master = Section::factory()->create(['name' => '衛生', 'display_order' => 10]);
        $section = EditionSection::factory()->create([
            'festival_edition_id' => $edition->id,
            'section_id' => $master->id,
        ]);
        $section->staffAssignments()->create([
            'staff_id' => $leadStaff->id,
            'role' => 'leader',
        ]);

        $group = TaskGroup::factory()->create(['section_id' => $master->id, 'name' => '衛生']);
        Task::factory()->create([
            'task_group_id' => $group->id,
            'title' => '事前準備',
            'start_at' => '2026-10-11 07:30:00',
            'end_at' => '2026-10-11 09:00:00',
            'content' => "① 名札設置\n② 袋設置",
        ]);

        $response = $this->get(route('timetables.print-matrix', [
            'timetable' => $timetable,
            'preview' => 1,
        ]));

        $response->assertStatus(200);
        $response->assertSee('有江さん');
        $response->assertSee('事前準備');
        $response->assertDontSee('【4名以上】');
        $response->assertSee('① 名札設置');
        $response->assertSee('② 袋設置');
        $response->assertSee('cell-task-continue', false);
        $response->assertDontSee('↓ 事前準備');
        $this->assertSame(1, substr_count($response->getContent(), '事前準備'));
    }

    /**
     * Web画面準拠の新PDFデザイン要素（場所ピン、ヘッダー班長名等）が正しく描画されること
     */
    public function test_matrix_pdf_renders_web_design_elements_correctly(): void
    {
        $this->actingAs($this->operator);

        $edition = FestivalEdition::factory()->create();
        $timetable = Timetable::factory()->create([
            'festival_edition_id' => $edition->id,
            'name' => '宿場まつり 1日目',
            'target_date' => '2026-10-11',
            'start_time' => '07:00:00',
            'end_time' => '08:00:00',
        ]);

        $leadStaff = Staff::factory()->create(['name' => 'Jouko Karvonen']);
        $master = Section::factory()->create([
            'name' => 'カラーコーン',
            'icon' => '▲',
            'display_order' => 10,
        ]);
        $section = EditionSection::factory()->create([
            'festival_edition_id' => $edition->id,
            'section_id' => $master->id,
        ]);
        $section->staffAssignments()->create([
            'staff_id' => $leadStaff->id,
            'role' => 'leader',
        ]);

        $group = TaskGroup::factory()->create(['section_id' => $master->id, 'name' => 'カラーコーン']);
        Task::factory()->create([
            'task_group_id' => $group->id,
            'title' => '全体ミーティング',
            'location' => '本陣',
            'start_at' => '2026-10-11 07:00:00',
            'end_at' => '2026-10-11 07:30:00',
        ]);

        $response = $this->get(route('timetables.print-matrix', [
            'timetable' => $timetable,
            'preview' => 1,
        ]));

        $response->assertStatus(200);
        $response->assertSee('カラーコーン');
        $response->assertSee('Joukoさん');
        $response->assertSee('▲');
        $response->assertSee('全体ミーティング');
        $response->assertDontSee('【1名以上】');
        $response->assertSee('本陣');
        $response->assertDontSee('status-badge-satisfied', false);
        $response->assertDontSee('staff-pill', false);
        $response->assertSee('matrix-wrapper', false);
        $response->assertSee('th-control', false);
        $response->assertSee('th-section', false);
    }

    /**
     * 進行表PDFに適切な余白（@page margin: 18mm 12mm 10mm 12mm）が設定され、
     * 固定ヘッダー（position: fixed）が全ページ表示用として定義され、日付列が削除されていること
     */
    public function test_matrix_pdf_has_proper_margins_fixed_header_and_omits_date_column(): void
    {
        $this->actingAs($this->operator);

        $timetable = Timetable::factory()->create([
            'name' => '保土ケ谷宿場まつり 1日目',
            'target_date' => '2026-10-11',
            'start_time' => '07:00:00',
            'end_time' => '09:00:00',
        ]);

        $response = $this->get(route('timetables.print-matrix', [
            'timetable' => $timetable,
            'preview' => 1,
        ]));

        $response->assertStatus(200);
        $response->assertSee('margin: 18mm 12mm 10mm 12mm;', false);
        $response->assertSee('position: fixed;', false);
        $response->assertSee('top: -13mm;', false);
        $response->assertSee('page-break-inside: avoid;', false);
        $response->assertSee('display: table-header-group;', false);
        $response->assertDontSee('.col-date', false);
        $response->assertDontSee('.cell-date', false);
        $response->assertDontSee('<th class="col-date th-control">日付</th>', false);
        $response->assertDontSee('<td class="cell-date">', false);
    }

    /**
     * 進行表PDFの管理系列列（時間・道路・まつり）の幅が狭小化され、white-space: nowrap が適用されていること
     */
    public function test_matrix_pdf_narrows_control_column_widths(): void
    {
        $this->actingAs($this->operator);

        $timetable = Timetable::factory()->create([
            'name' => '宿場まつり 1日目',
            'target_date' => '2026-10-11',
            'start_time' => '07:00:00',
            'end_time' => '08:00:00',
        ]);

        $response = $this->get(route('timetables.print-matrix', [
            'timetable' => $timetable,
            'preview' => 1,
        ]));

        $response->assertStatus(200);
        $response->assertDontSee('.col-date', false);
        $response->assertSee('.col-time {', false);
        $response->assertSee('width: 5.0%;', false);
        $response->assertSee('.col-road {', false);
        $response->assertSee('width: 5.5%;', false);
        $response->assertSee('.col-festival {', false);
        $response->assertSee('width: 5.0%;', false);
        $response->assertSee('white-space: nowrap;', false);
    }

    /**
     * 進行表画面（/timetable）のヘッダーが共通 x-page-header であること
     */
    public function test_matrix_page_has_unified_page_header_and_breadcrumb(): void
    {
        $this->actingAs($this->operator);

        $timetable = Timetable::factory()->create([
            'name' => '宿場まつり 1日目',
            'target_date' => '2026-10-11',
            'start_time' => '07:00:00',
            'end_time' => '19:30:00',
        ]);

        $response = $this->get(route('timetable.index', ['timetable_id' => $timetable->id]));

        $response->assertStatus(200);
        $response->assertSee('宿場まつり 1日目 進行表');
        $response->assertSee('運行情報一覧');
        $response->assertDontSee('運行情報管理');
        $response->assertSee('2026年10月11日');
        $response->assertSee('「宿場まつり 1日目」の進行表および担当班タスク配置です。');
        $response->assertDontSee('当日タイムテーブル（進行表）のリアルタイム進行状況');
        $response->assertSee('進行表PDF');
        $response->assertSee('btn-download-matrix-pdf', false);
        $response->assertDontSee('border border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5', false);
    }

    /**
     * 実際のDomPDFレンダリングにおいてルートフレームのページ余白が保持されること
     */
    public function test_matrix_pdf_dompdf_renders_with_page_margins_and_narrow_control_columns(): void
    {
        $this->actingAs($this->operator);

        $timetable = Timetable::factory()->create([
            'name' => '宿場まつり 1日目',
            'target_date' => '2026-10-11',
            'start_time' => '07:00:00',
            'end_time' => '08:00:00',
        ]);

        $action = app(DownloadTimetableMatrixPdfAction::class);
        $viewData = $action->buildViewData($timetable);
        $viewData['japaneseFontPath'] = app(PdfService::class)->getJapaneseFontPath();

        $html = view('pdf.timetable_matrix', $viewData)->render();
        $html = preg_replace('/[\x{10000}-\x{10FFFF}\x{FE00}-\x{FE0F}]/u', '', $html) ?? $html;

        $dompdf = new Dompdf([
            'isHtml5ParserEnabled' => true,
            'isRemoteEnabled' => true,
            'defaultFont' => 'JapaneseFont',
        ]);
        $dompdf->setPaper('a4', 'landscape');
        $dompdf->loadHtml($html);
        $dompdf->render();

        $rootMargin = $dompdf->getTree()->get_root()->get_style()->margin;
        $this->assertNotSame('0 0 0 0', $rootMargin);
        $this->assertStringContainsString('34.01', $rootMargin);
        $this->assertStringContainsString('51.02', $rootMargin);
    }

    /**
     * 複数ページに渡る進行表PDF出力において、全ページに同一ヘッダーが表示され、
     * 2ページ目の最右端列の枠線が欠落せず描画されること
     */
    public function test_matrix_pdf_renders_fixed_header_on_all_pages_and_prevents_rightmost_border_disappearance(): void
    {
        $this->actingAs($this->operator);

        $timetable = Timetable::factory()->create([
            'name' => '第35回保土ケ谷宿場まつり（1日目）',
            'target_date' => '2027-10-10',
            'start_time' => '07:00:00',
            'end_time' => '20:00:00',
        ]);

        $sections = [];
        $names = ['カラーコーン', '給水設備', '衛生', '巡回', 'キッズ村'];
        foreach ($names as $idx => $name) {
            $sections[] = Section::factory()->create([
                'name' => $name,
                'display_order' => ($idx + 1) * 10,
            ]);
        }

        $waterGroup = TaskGroup::factory()->create(['section_id' => $sections[1]->id]);
        Task::factory()->create([
            'task_group_id' => $waterGroup->id,
            'title' => '定期巡回',
            'start_at' => '2027-10-10 11:00:00',
            'end_at' => '2027-10-10 17:00:00',
        ]);

        $action = app(DownloadTimetableMatrixPdfAction::class);
        $sectionIds = collect($sections)->pluck('id')->all();
        $viewData = $action->buildViewData($timetable, $sectionIds, 'grouped', true);
        $viewData['japaneseFontPath'] = app(PdfService::class)->getJapaneseFontPath();

        $html = view('pdf.timetable_matrix', $viewData)->render();
        $html = preg_replace('/[\x{10000}-\x{10FFFF}\x{FE00}-\x{FE0F}]/u', '', $html) ?? $html;

        $dompdf = new Dompdf([
            'isHtml5ParserEnabled' => true,
            'isRemoteEnabled' => true,
            'defaultFont' => 'JapaneseFont',
        ]);
        $dompdf->setPaper('a4', 'landscape');
        $dompdf->loadHtml($html);
        $dompdf->render();

        $canvas = $dompdf->getCanvas();
        $this->assertInstanceOf(CPDF::class, $canvas);
        /** @var CPDF $canvas */
        $pageCount = $canvas->get_page_count();
        $this->assertGreaterThanOrEqual(2, $pageCount);

        $cpdf = $canvas->get_cpdf();
        $needle = mb_convert_encoding('進行表', 'UTF-16BE', 'UTF-8');

        $pageIndex = 1;
        foreach ($cpdf->objects as $obj) {
            if (isset($obj['t']) && $obj['t'] === 'contents') {
                $c = $obj['c'];
                $this->assertStringContainsString($needle, $c, "Page {$pageIndex} must contain the header title");

                preg_match_all('/\((\d{2}:\d{2})\)/', $c, $timeMatches);
                preg_match_all('/([0-9\.]+)\s+([0-9\.]+)\s+m\s+([0-9\.]+)\s+([0-9\.]+)\s+l\s+S/', $c, $matches, PREG_SET_ORDER);
                $rightmostLines = 0;
                foreach ($matches as $m) {
                    if (abs(floatval($m[1]) - floatval($m[3])) < 0.1 && floatval($m[1]) > 800) {
                        $rightmostLines++;
                    }
                }

                $timeCount = count($timeMatches[1]);
                $this->assertGreaterThan(0, $timeCount, "Page {$pageIndex} must contain time slots");
                $this->assertGreaterThanOrEqual($timeCount, $rightmostLines, "Page {$pageIndex} rightmost border lines must be fully drawn for all rows");

                $topHlines = 0;
                foreach ($matches as $m) {
                    if (abs(floatval($m[2]) - floatval($m[4])) < 0.1 && floatval($m[2]) > 530) {
                        $topHlines++;
                    }
                }
                $this->assertGreaterThan(0, $topHlines, "Page {$pageIndex} must contain the header top border line");

                $pageIndex++;
            }
        }
    }

    /**
     * 同一班で時間帯の全部または一部が重なる並行タスクがある場合、進行表PDFで内部横並びテーブルとして両方描画されること
     */
    public function test_matrix_pdf_renders_overlapping_parallel_tasks_side_by_side(): void
    {
        $this->actingAs($this->operator);

        $timetable = Timetable::factory()->create([
            'name' => '並行タスクPDFテスト',
            'target_date' => '2026-10-17',
            'start_time' => '08:00:00',
            'end_time' => '11:00:00',
        ]);

        $master = Section::factory()->create(['name' => 'カラーコーン', 'display_order' => 10]);
        $group = TaskGroup::factory()->create(['section_id' => $master->id]);
        Task::factory()->create([
            'task_group_id' => $group->id,
            'title' => '並行作業Alpha',
            'start_at' => '2026-10-17 09:00:00',
            'end_at' => '2026-10-17 10:00:00',
        ]);
        Task::factory()->create([
            'task_group_id' => $group->id,
            'title' => '並行作業Beta',
            'start_at' => '2026-10-17 09:30:00',
            'end_at' => '2026-10-17 10:30:00',
        ]);

        $previewResponse = $this->get(route('timetables.print-matrix', [
            'timetable' => $timetable,
            'preview' => 1,
        ]));
        $previewResponse->assertStatus(200);
        $previewResponse->assertSee('parallel-tasks-table', false);
        $previewResponse->assertSee('parallel-task-col-first', false);
        $previewResponse->assertSee('parallel-task-col', false);
        $previewResponse->assertSee('並行作業Alpha');
        $previewResponse->assertSee('並行作業Beta');
        $previewResponse->assertSee('09:00〜10:00');
        $previewResponse->assertSee('09:30〜10:30');
        $previewResponse->assertSee('cell-task-continue', false);

        $pdfResponse = $this->get(route('timetables.print-matrix', $timetable));
        $pdfResponse->assertStatus(200);
        $pdfResponse->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdfResponse->getContent());
    }

    /**
     * 2階層グループ＋個別時間帯集約（grouped）および展開（expanded）モードでPDFプレビューとDomPDF出力・余白維持が動作すること
     */
    public function test_matrix_pdf_renders_two_tier_headers_and_time_slot_aggregation_with_margins(): void
    {
        $this->actingAs($this->operator);

        $edition = FestivalEdition::factory()->create();
        $timetable = Timetable::factory()->create([
            'festival_edition_id' => $edition->id,
            'name' => '2段ヘッダーPDFテスト',
            'target_date' => '2026-10-17',
            'start_time' => '08:00:00',
            'end_time' => '11:00:00',
        ]);

        $hqMaster = Section::factory()->fullDay()->create(['name' => '本部', 'icon' => '🏛️', 'display_order' => 10]);
        $honjinMaster = Section::factory()->fullDay()->create(['name' => '本陣', 'icon' => '🏛️', 'display_order' => 20, 'parent_section_id' => $hqMaster->id]);
        $chochinMaster = Section::factory()->timeSlot()->create(['name' => 'ちょうちん', 'icon' => '🏮', 'display_order' => 30, 'parent_section_id' => $hqMaster->id]);

        $hqLead = Staff::factory()->create(['name' => '山田 太郎']);
        $hqSection = EditionSection::factory()->create([
            'festival_edition_id' => $edition->id,
            'section_id' => $hqMaster->id,
        ]);
        $hqSection->staffAssignments()->create([
            'staff_id' => $hqLead->id,
            'role' => 'leader',
        ]);

        $honjinGroup = TaskGroup::factory()->create(['section_id' => $honjinMaster->id]);
        $chochinGroup = TaskGroup::factory()->create(['section_id' => $chochinMaster->id]);
        Task::factory()->create([
            'task_group_id' => $honjinGroup->id,
            'title' => '本陣設営',
            'start_at' => '2026-10-17 08:00:00',
            'end_at' => '2026-10-17 09:00:00',
        ]);
        Task::factory()->create([
            'task_group_id' => $chochinGroup->id,
            'title' => '提灯掲揚',
            'start_at' => '2026-10-17 09:00:00',
            'end_at' => '2026-10-17 10:00:00',
            'required_people_count' => 3,
            'is_at_least' => true,
        ]);

        // 1. groupedプレビュー
        $groupedPreview = $this->get(route('timetables.print-matrix', [
            'timetable' => $timetable,
            'time_slot_mode' => 'grouped',
            'preview' => 1,
        ]));
        $groupedPreview->assertStatus(200);
        $groupedPreview->assertSee('colspan="2"', false);
        $groupedPreview->assertSee('本部（個別時間帯）');
        $groupedPreview->assertSee('【ちょうちん】');
        $groupedPreview->assertSee('(3名以上)');

        // 2. expandedプレビュー
        $expandedPreview = $this->get(route('timetables.print-matrix', [
            'timetable' => $timetable,
            'time_slot_mode' => 'expanded',
            'preview' => 1,
        ]));
        $expandedPreview->assertStatus(200);
        $expandedPreview->assertDontSee('本部（個別時間帯）');
        $expandedPreview->assertSee('ちょうちん');

        // 3. DomPDFページ余白維持検証
        $action = app(DownloadTimetableMatrixPdfAction::class);
        $viewData = $action->buildViewData($timetable, null, 'grouped');
        $viewData['japaneseFontPath'] = app(PdfService::class)->getJapaneseFontPath();
        $html = preg_replace('/[\x{10000}-\x{10FFFF}\x{FE00}-\x{FE0F}]/u', '', view('pdf.timetable_matrix', $viewData)->render()) ?? '';

        $dompdf = new Dompdf([
            'isHtml5ParserEnabled' => true,
            'isRemoteEnabled' => true,
            'defaultFont' => 'JapaneseFont',
        ]);
        $dompdf->setPaper('a4', 'landscape');
        $dompdf->loadHtml($html);
        $dompdf->render();
        $this->assertGreaterThan(0, (float) $dompdf->getCss()->get_page_styles()['base']->margin_top);

        // 4. PDFダウンロード成功
        $pdfRes = $this->get(route('timetables.print-matrix', [
            'timetable' => $timetable,
            'time_slot_mode' => 'grouped',
        ]));
        $pdfRes->assertStatus(200);
        $pdfRes->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdfRes->getContent());
    }
}
