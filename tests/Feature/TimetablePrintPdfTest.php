<?php

namespace Tests\Feature;

use App\Actions\Lane\DownloadLaneRollCallPdfAction;
use App\Actions\Timetable\DownloadTimetableAssignmentsPdfAction;
use App\Enums\LaneDispatchStatus;
use App\Models\EditionLane;
use App\Models\FestivalEdition;
use App\Models\Lane;
use App\Models\LaneDispatch;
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

        $hqMaster = Lane::factory()->headquarters()->create(['name' => '本部', 'display_order' => 1]);
        $hqLane = EditionLane::factory()->create([
            'festival_edition_id' => $edition->id,
            'lane_id' => $hqMaster->id,
        ]);
        $guardMaster = Lane::factory()->create(['name' => '神輿誘導班', 'display_order' => 2]);
        $guardLane = EditionLane::factory()->create([
            'festival_edition_id' => $edition->id,
            'lane_id' => $guardMaster->id,
        ]);

        $hqStaff = Staff::factory()->create(['name' => '本部 応援者']);
        $guardStaff = Staff::factory()->create(['name' => '警備 太郎']);

        $hqLane->fixedStaff()->attach($hqStaff->id);
        $guardLane->fixedStaff()->attach($guardStaff->id);

        LaneDispatch::create([
            'festival_edition_id' => $edition->id,
            'target_date' => $targetDate->toDateString(),
            'source_lane_id' => $hqMaster->id,
            'target_lane_id' => $guardMaster->id,
            'staff_id' => $hqStaff->id,
            'status' => LaneDispatchStatus::Dispatched->value,
            'dispatched_at' => now(),
        ]);

        $response = $this->get(route('assignments.print', [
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
        $hqMaster = Lane::factory()->headquarters()->create(['name' => '本部']);
        $hqLane = EditionLane::factory()->create(['festival_edition_id' => $edition->id, 'lane_id' => $hqMaster->id]);
        $staff = Staff::factory()->create(['name' => '待機 メンバー']);
        $hqLane->fixedStaff()->attach($staff->id);

        $response = $this->get(route('assignments.print', [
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

        $this->get(route('assignments.print', ['festival_edition_id' => $edition->id]))
            ->assertRedirect(route('login'));
        $this->get(route('assignments.roll-call-pdf', ['festival_edition_id' => $edition->id]))
            ->assertRedirect(route('login'));
    }

    /**
     * 管理者が全班一括および単班の固定メンバー点呼表PDFをダウンロードでき、余白が保持されること
     */
    public function test_can_download_lane_roll_call_pdfs_preserving_page_margins(): void
    {
        $this->actingAs($this->operator);

        $edition = FestivalEdition::factory()->create(['name' => '点呼PDFテスト回次']);
        $laneMaster = Lane::factory()->create(['name' => '警備巡回班', 'display_order' => 1]);
        $lead = Staff::factory()->create(['name' => '班長 太郎', 'kana' => 'ハンチョウ タロウ']);
        $fixed = Staff::factory()->create(['name' => '固定 次郎', 'kana' => 'コテイ ジロウ']);

        $el = EditionLane::factory()->create([
            'festival_edition_id' => $edition->id,
            'lane_id' => $laneMaster->id,
            'lead_staff_id' => $lead->id,
        ]);
        $el->fixedStaff()->attach([$lead->id, $fixed->id]);

        // 全班一括ダウンロード
        $allRes = $this->get(route('assignments.roll-call-pdf', ['festival_edition_id' => $edition->id]));
        $allRes->assertOk();
        $allRes->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('roll_call_', (string) $allRes->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF-', (string) $allRes->getContent());

        // 単班ダウンロード
        $singleRes = $this->get(route('assignments.lane-roll-call-pdf', $el));
        $singleRes->assertOk();
        $singleRes->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', (string) $singleRes->getContent());

        // DomPDF @page 余白がゼロ化されず維持されることを検証
        /** @var DownloadLaneRollCallPdfAction $action */
        $action = app(DownloadLaneRollCallPdfAction::class);
        $dompdf = $action->renderDompdfForEdition($edition);

        $basePageStyle = $dompdf->getCss()->get_page_styles()['base'] ?? null;
        $this->assertNotNull($basePageStyle);
        $this->assertGreaterThan(0, $basePageStyle->margin_top);
        $this->assertGreaterThan(0, $basePageStyle->margin_left);
    }
}
