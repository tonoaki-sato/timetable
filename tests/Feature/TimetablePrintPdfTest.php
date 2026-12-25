<?php

namespace Tests\Feature;

use App\Actions\Section\DownloadSectionRollCallPdfAction;
use App\Actions\Timetable\DownloadTimetableAssignmentsPdfAction;
use App\Enums\SectionDispatchStatus;
use App\Models\EditionSection;
use App\Models\FestivalEdition;
use App\Models\Section;
use App\Models\SectionDispatch;
use App\Models\Staff;
use App\Models\Timetable;
use App\Models\User;
use App\Services\PdfService;
use Carbon\Carbon;
use Dompdf\Dompdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TimetablePrintPdfTest extends TestCase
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
     * オペレーターが開催回次別 班別人員配置・応援一覧表をPDFダウンロードでき、余白が保持されること
     */
    public function test_can_download_assignments_pdf_preserving_page_margins(): void
    {
        $this->actingAs($this->operator);

        $edition = FestivalEdition::factory()->create(['name' => '2026年本祭']);
        $targetDate = Carbon::parse('2026-10-18');
        Timetable::factory()->create([
            'festival_edition_id' => $edition->id,
            'target_date' => $targetDate->toDateString(),
        ]);

        $hqMaster = Section::factory()->headquarters()->create(['name' => '本部', 'display_order' => 1]);
        $hqSection = EditionSection::factory()->create([
            'festival_edition_id' => $edition->id,
            'section_id' => $hqMaster->id,
        ]);
        $guardMaster = Section::factory()->create(['name' => '神輿誘導班', 'display_order' => 2]);
        $guardSection = EditionSection::factory()->create([
            'festival_edition_id' => $edition->id,
            'section_id' => $guardMaster->id,
        ]);

        $hqStaff = Staff::factory()->create(['name' => '本部 応援者']);
        $guardStaff = Staff::factory()->create(['name' => '警備 太郎']);

        $hqSection->members()->attach($hqStaff->id);
        $guardSection->members()->attach($guardStaff->id);

        SectionDispatch::create([
            'festival_edition_id' => $edition->id,
            'target_date' => $targetDate->toDateString(),
            'source_section_id' => $hqMaster->id,
            'target_section_id' => $guardMaster->id,
            'staff_id' => $hqStaff->id,
            'status' => SectionDispatchStatus::Dispatched->value,
            'dispatched_at' => now(),
        ]);

        $response = $this->get(route('assignments.assignments-pdf', [
            'festival_edition_id' => $edition->id,
            'date' => $targetDate->toDateString(),
        ]));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('assignments_', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('.pdf', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF-', $response->getContent());

        /** @var DownloadTimetableAssignmentsPdfAction $action */
        $action = app(DownloadTimetableAssignmentsPdfAction::class);
        $data = $action->buildViewData($edition, $targetDate);
        $data['japaneseFontPath'] = app(PdfService::class)->getJapaneseFontPath();
        $html = view('pdf.timetable_assignments', $data)->render();

        $dompdf = new Dompdf;
        $dompdf->loadHtml($html);
        $dompdf->setPaper('a4', 'landscape');
        $dompdf->render();

        $basePageStyle = $dompdf->getCss()->get_page_styles()['base'] ?? null;
        $this->assertNotNull($basePageStyle);
        $this->assertGreaterThan(0, $basePageStyle->margin_top);
        $this->assertGreaterThan(0, $basePageStyle->margin_left);
    }

    /**
     * プレビュー指定時はHTML画面が表示され、固定配置・本部応援が含まれること
     */
    public function test_can_view_html_preview(): void
    {
        $this->actingAs($this->operator);

        $edition = FestivalEdition::factory()->create(['name' => 'プレビュー対象回次']);
        $hqMaster = Section::factory()->headquarters()->create(['name' => '本部']);
        $hqSection = EditionSection::factory()->create(['festival_edition_id' => $edition->id, 'section_id' => $hqMaster->id]);
        $staff = Staff::factory()->create(['name' => '待機 メンバー']);
        $hqSection->members()->attach($staff->id);

        $response = $this->get(route('assignments.assignments-pdf', [
            'festival_edition_id' => $edition->id,
            'preview' => 1,
        ]));

        $response->assertStatus(200);
        $response->assertSee('プレビュー対象回次');
        $response->assertSee('まつり運行 班別人員配置・応援一覧表');
        $response->assertSee('待機 メンバー');
    }

    /**
     * ゲストユーザーはPDFダウンロード時にログイン画面へリダイレクトされること
     */
    public function test_guest_is_redirected_to_login_on_download_pdf(): void
    {
        $edition = FestivalEdition::factory()->create();

        $this->get(route('assignments.assignments-pdf', ['festival_edition_id' => $edition->id]))
            ->assertRedirect(route('login'));
        $this->get(route('assignments.roll-call-pdf', ['festival_edition_id' => $edition->id]))
            ->assertRedirect(route('login'));
    }

    /**
     * 管理者が全班一括および単班の固定メンバー点呼表PDFをダウンロードでき、余白が保持されること
     */
    public function test_can_download_section_roll_call_pdfs_preserving_page_margins(): void
    {
        $this->actingAs($this->operator);

        $edition = FestivalEdition::factory()->create(['name' => '点呼PDFテスト回次']);
        $sectionMaster = Section::factory()->create(['name' => '警備巡回班', 'display_order' => 1]);
        $lead = Staff::factory()->create(['name' => '班長 太郎', 'kana' => 'ハンチョウ タロウ']);
        $fixed = Staff::factory()->create(['name' => '固定 次郎', 'kana' => 'コテイ ジロウ']);

        $el = EditionSection::factory()->create([
            'festival_edition_id' => $edition->id,
            'section_id' => $sectionMaster->id,
        ]);
        $el->staffAssignments()->create([
            'staff_id' => $lead->id,
            'role' => 'leader',
        ]);
        $el->staffAssignments()->create([
            'staff_id' => $fixed->id,
            'role' => 'member',
        ]);

        // 全班一括ダウンロード
        $allRes = $this->get(route('assignments.roll-call-pdf', ['festival_edition_id' => $edition->id]));
        $allRes->assertOk();
        $allRes->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('roll_call_', (string) $allRes->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF-', (string) $allRes->getContent());

        // 単班ダウンロード
        $singleRes = $this->get(route('assignments.section-roll-call-pdf', $el));
        $singleRes->assertOk();
        $singleRes->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', (string) $singleRes->getContent());

        // DomPDF @page 余白がゼロ化されず維持されることを検証
        /** @var DownloadSectionRollCallPdfAction $action */
        $action = app(DownloadSectionRollCallPdfAction::class);
        $dompdf = $action->renderDompdfForEdition($edition);

        $basePageStyle = $dompdf->getCss()->get_page_styles()['base'] ?? null;
        $this->assertNotNull($basePageStyle);
        $this->assertGreaterThan(0, $basePageStyle->margin_top);
        $this->assertGreaterThan(0, $basePageStyle->margin_left);
    }
}
