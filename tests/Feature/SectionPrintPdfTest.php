<?php

namespace Tests\Feature;

use App\Actions\Section\DownloadSectionsPdfAction;
use App\Enums\SectionStaffRole;
use App\Enums\SectionType;
use App\Models\EditionSection;
use App\Models\FestivalEdition;
use App\Models\Section;
use App\Models\Staff;
use App\Models\User;
use App\Services\PdfService;
use Dompdf\Frame;
use Dompdf\Frame\FrameTreeIterator;
use Dompdf\FrameDecorator\Table as TableFrameDecorator;
use Dompdf\FrameDecorator\TableRow as TableRowFrameDecorator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SectionPrintPdfTest extends TestCase
{
    use RefreshDatabase;

    private User $operator;

    private User $viewer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = User::factory()->create([
            'role' => 'operator',
            'is_active' => true,
        ]);

        $this->viewer = User::factory()->create([
            'role' => 'viewer',
            'is_active' => true,
        ]);
    }

    public function test_operator_and_viewer_can_download_sections_pdf(): void
    {
        $edition = FestivalEdition::factory()->create([
            'name' => '2027年本祭',
            'year' => 2027,
        ]);

        $leadStaff = Staff::factory()->create([
            'name' => '佐藤 班長',
            'affiliation' => '祭礼本部',
        ]);
        $fixedStaff = Staff::factory()->create([
            'name' => '鈴木 固定',
            'affiliation' => '青年会',
        ]);

        $masterSection = Section::factory()->create([
            'name' => 'カラーコーン',
            'color' => 'amber',
            'description' => '路上規制バーおよびコーンの搬入・設置・撤去を担当',
        ]);
        $section = EditionSection::factory()->create([
            'festival_edition_id' => $edition->id,
            'section_id' => $masterSection->id,
        ]);
        $section->staffAssignments()->create([
            'staff_id' => $leadStaff->id,
            'role' => SectionStaffRole::Leader->value,
        ]);
        $section->staffAssignments()->create([
            'staff_id' => $fixedStaff->id,
            'role' => SectionStaffRole::Member->value,
        ]);

        foreach ([$this->operator, $this->viewer] as $user) {
            $response = $this->actingAs($user)
                ->get(route('assignments.sections-pdf', ['festival_edition_id' => $edition->id]));

            $response->assertStatus(200);
            $response->assertHeader('Content-Type', 'application/pdf');
            $contentDisposition = (string) $response->headers->get('Content-Disposition');
            $this->assertStringContainsString('sections_', $contentDisposition);
            $this->assertStringContainsString('.pdf', $contentDisposition);
            $this->assertStringStartsWith('%PDF-', $response->getContent());
        }
    }

    public function test_print_data_and_pdf_template_render_margins_with_assigned_staff_and_uniform_row_height(): void
    {
        $edition = FestivalEdition::factory()->create([
            'name' => '2027年宵宮本祭',
            'year' => 2027,
        ]);

        $leadStaff = Staff::factory()->create([
            'name' => '高橋 リーダー',
            'affiliation' => '町内会A',
        ]);
        $fixedStaff = Staff::factory()->create([
            'name' => '田中 固定スタッフ',
            'affiliation' => 'ボランティアB',
        ]);

        $master1 = Section::factory()->fullDay()->create([
            'name' => '本陣',
            'color' => 'indigo',
            'display_order' => 10,
            'description' => "本部運営および総合案内\n緊急連絡・アナウンス対応\n来賓応接を含む全体統括",
        ]);
        $section1 = EditionSection::factory()->create([
            'festival_edition_id' => $edition->id,
            'section_id' => $master1->id,
        ]);
        $section1->staffAssignments()->create([
            'staff_id' => $leadStaff->id,
            'role' => SectionStaffRole::Leader->value,
        ]);
        $section1->staffAssignments()->create([
            'staff_id' => $fixedStaff->id,
            'role' => SectionStaffRole::Member->value,
        ]);

        $master2 = Section::factory()->timeSlot()->create([
            'name' => 'ステカン',
            'color' => 'emerald',
            'parent_section_id' => $master1->id,
            'display_order' => 20,
            'description' => '清掃',
        ]);
        EditionSection::factory()->create([
            'festival_edition_id' => $edition->id,
            'section_id' => $master2->id,
        ]);

        /** @var DownloadSectionsPdfAction $action */
        $action = app(DownloadSectionsPdfAction::class);
        $printData = $action->buildPrintData($edition);

        $this->assertSame(2, $printData->totalSections);
        $this->assertSame(1, $printData->parentCount);
        $this->assertSame(1, $printData->childCount);
        $this->assertSame(1, $printData->fullDayCount);
        $this->assertSame(1, $printData->timeSlotCount);
        $this->assertNotNull($printData->uniformRowHeightPt);
        $this->assertGreaterThan(25.0, $printData->uniformRowHeightPt);
        $this->assertCount(2, $printData->rows);

        $firstRow = $printData->rows[0];
        $this->assertSame(1, $firstRow->orderNumber);
        $this->assertSame('1', $firstRow->orderLabel);
        $this->assertFalse($firstRow->isChild);
        $this->assertSame(SectionType::FullDay, $firstRow->sectionType);
        $this->assertSame('班長', $firstRow->leadRoleLabel);
        $this->assertSame('本陣', $firstRow->name);
        $this->assertTrue($firstRow->hasLead);
        $this->assertSame('高橋 リーダー', $firstRow->leadName);
        $this->assertSame('町内会A', $firstRow->leadAffiliation);
        $this->assertContains('田中 固定スタッフ', $firstRow->assignedStaffNames);
        $this->assertNotContains('高橋 リーダー', $firstRow->assignedStaffNames);

        $secondRow = $printData->rows[1];
        $this->assertSame(2, $secondRow->orderNumber);
        $this->assertSame('1-1', $secondRow->orderLabel);
        $this->assertTrue($secondRow->isChild);
        $this->assertSame(SectionType::TimeSlot, $secondRow->sectionType);
        $this->assertSame('主担当', $secondRow->leadRoleLabel);
        $this->assertFalse($secondRow->hasLead);
        $this->assertSame('未設定（任意）', $secondRow->leadName);
        $this->assertSame([], $secondRow->assignedStaffNames);

        /** @var PdfService $pdfService */
        $pdfService = app(PdfService::class);
        $renderedHtml = view('pdf.sections', [
            'printData' => $printData,
            'title' => $printData->title,
            'japaneseFontPath' => $pdfService->getJapaneseFontPath(),
        ])->render();

        $this->assertStringContainsString('size: A4 landscape;', $renderedHtml);
        $this->assertStringContainsString('margin: 10mm 12mm;', $renderedHtml);
        $this->assertStringNotContainsString('*, body,', $renderedHtml);
        $this->assertStringContainsString('2027年宵宮本祭', $renderedHtml);
        $this->assertStringContainsString('本陣', $renderedHtml);
        $this->assertStringContainsString('高橋 リーダー', $renderedHtml);
        $this->assertStringContainsString('田中 固定スタッフ', $renderedHtml);
        $this->assertStringContainsString('ステカン', $renderedHtml);
        $this->assertStringContainsString('1-1', $renderedHtml);
        $this->assertDoesNotMatchRegularExpression('/\sstyle\s*=/i', $renderedHtml);

        $rowHeights = [];
        $firstTableX = null;
        $firstTableY = null;
        $headerMetaY = null;
        $headerStatsY = null;

        $pdfService->renderDompdf(
            'pdf.sections',
            [
                'printData' => $printData,
                'title' => $printData->title,
            ],
            'landscape',
            [
                [
                    'event' => 'begin_page_render',
                    'f' => function (Frame $pageFrame) use (&$rowHeights, &$firstTableX, &$firstTableY, &$headerMetaY, &$headerStatsY): void {
                        foreach (new FrameTreeIterator($pageFrame) as $frame) {
                            $nodeClass = method_exists($frame->get_node(), 'getAttribute')
                                ? (string) $frame->get_node()->getAttribute('class')
                                : '';

                            if (str_contains($nodeClass, 'header-meta') && $headerMetaY === null) {
                                $metaPos = $frame->get_position();
                                $headerMetaY = (float) $metaPos[1];
                            }

                            if (str_contains($nodeClass, 'header-stats') && $headerStatsY === null) {
                                $statsPos = $frame->get_position();
                                $headerStatsY = (float) $statsPos[1];
                            }

                            if ($frame instanceof TableFrameDecorator && $firstTableX === null) {
                                $position = $frame->get_position();
                                $firstTableX = (float) $position[0];
                                $firstTableY = (float) $position[1];
                            }

                            if (! $frame instanceof TableRowFrameDecorator) {
                                continue;
                            }

                            $rowClass = (string) $frame->get_node()->getAttribute('class');
                            if (! str_contains($rowClass, 'section-row')) {
                                continue;
                            }

                            $table = TableFrameDecorator::find_parent_table($frame);
                            $this->assertNotNull($table);
                            $rowHeights[] = $table->get_cellmap()->get_frame_height($frame);
                        }
                    },
                ],
            ]
        );

        $this->assertNotNull($firstTableX);
        $this->assertNotNull($firstTableY);
        $this->assertGreaterThan(33.0, $firstTableX);
        $this->assertGreaterThan(27.0, $firstTableY);
        $this->assertNotNull($headerMetaY);
        $this->assertNotNull($headerStatsY);
        $this->assertGreaterThan($headerMetaY, $headerStatsY);
        $this->assertCount(2, $rowHeights);
        $this->assertEqualsWithDelta($rowHeights[0], $rowHeights[1], 0.05);
    }

    public function test_can_download_sections_pdf_when_no_sections_exist(): void
    {
        $edition = FestivalEdition::factory()->create(['name' => '空の開催回次']);

        $response = $this->actingAs($this->operator)
            ->get(route('assignments.sections-pdf', ['festival_edition_id' => $edition->id]));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_guest_and_inactive_user_cannot_download_sections_pdf(): void
    {
        $edition = FestivalEdition::factory()->create();

        $this->get(route('assignments.sections-pdf', ['festival_edition_id' => $edition->id]))
            ->assertRedirect(route('login'));

        $inactiveUser = User::factory()->create([
            'role' => 'operator',
            'is_active' => false,
        ]);

        $this->actingAs($inactiveUser)
            ->get(route('assignments.sections-pdf', ['festival_edition_id' => $edition->id]))
            ->assertStatus(403);
    }

    public function test_assignments_index_displays_pdf_download_button_and_complies_with_strict_csp(): void
    {
        $edition = FestivalEdition::factory()->create(['name' => 'CSP検証用回次']);
        $leadStaff = Staff::factory()->create(['name' => '伊藤 班長']);
        $fixedStaff = Staff::factory()->create(['name' => '渡辺 固定']);

        $master = Section::factory()->create([
            'name' => '巡回',
            'description' => '会場警備・動線監視',
        ]);
        $section = EditionSection::factory()->create([
            'festival_edition_id' => $edition->id,
            'section_id' => $master->id,
        ]);
        $section->staffAssignments()->create([
            'staff_id' => $leadStaff->id,
            'role' => SectionStaffRole::Leader->value,
        ]);
        $section->staffAssignments()->create([
            'staff_id' => $fixedStaff->id,
            'role' => SectionStaffRole::Member->value,
        ]);

        $response = $this->actingAs($this->operator)
            ->get(route('assignments.index', ['festival_edition_id' => $edition->id]));

        $response->assertStatus(200);
        $response->assertSee(route('assignments.sections-pdf', ['festival_edition_id' => $edition->id]));
        $response->assertSee('体制PDF');
        $response->assertSee('巡回');
        $response->assertSee('伊藤 班長');

        $csp = $response->headers->get('Content-Security-Policy');
        $this->assertNotNull($csp);
        $this->assertStringNotContainsString('unsafe-inline', $csp);
        $this->assertStringNotContainsString('unsafe-eval', $csp);

        $content = $response->getContent();
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+\s*=/i', $content);
        $this->assertDoesNotMatchRegularExpression('/\sstyle\s*=/i', $content);
    }
}
