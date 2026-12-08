<?php

namespace Tests\Feature;

use App\Actions\Timetable\DownloadTimetableAssignmentsPdfAction;
use App\Enums\LaneDispatchStatus;
use App\Models\Lane;
use App\Models\Staff;
use App\Models\Timetable;
use App\Models\TimetableLane;
use App\Models\TimetableLaneDispatch;
use App\Models\User;
use App\Services\PdfService;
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
     * オペレーターが運行日別 班別人員配置・応援一覧表をPDFダウンロードでき、余白が保持されること
     */
    public function test_can_download_timetable_assignments_pdf_preserving_page_margins(): void
    {
        $this->actingAs($this->operator);

        $timetable = Timetable::factory()->create(['name' => '本祭 運行']);
        $hqMaster = Lane::factory()->headquarters()->create(['name' => '本部']);
        $hqLane = TimetableLane::factory()->create([
            'timetable_id' => $timetable->id,
            'lane_id' => $hqMaster->id,
            'display_order' => 1,
        ]);
        $guardMaster = Lane::factory()->create(['name' => '神輿誘導班']);
        $guardLane = TimetableLane::factory()->create([
            'timetable_id' => $timetable->id,
            'lane_id' => $guardMaster->id,
            'display_order' => 2,
        ]);

        $hqStaff = Staff::factory()->create(['name' => '本部 応援者']);
        $guardStaff = Staff::factory()->create(['name' => '警備 太郎']);

        $hqLane->fixedStaff()->attach($hqStaff->id);
        $guardLane->fixedStaff()->attach($guardStaff->id);

        TimetableLaneDispatch::create([
            'timetable_id' => $timetable->id,
            'source_timetable_lane_id' => $hqLane->id,
            'target_timetable_lane_id' => $guardLane->id,
            'staff_id' => $hqStaff->id,
            'status' => LaneDispatchStatus::Dispatched->value,
            'dispatched_at' => now(),
        ]);

        $response = $this->get(route('timetables.print-assignments', $timetable));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('assignments_', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('.pdf', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF-', $response->getContent());

        // DomPDF の @page 余白がゼロ化されていないことを検証
        /** @var DownloadTimetableAssignmentsPdfAction $action */
        $action = app(DownloadTimetableAssignmentsPdfAction::class);
        $data = $action->buildViewData($timetable);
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
     * プレビュー指定時はHTML画面が表示され、2階層の固定配置・本部応援が含まれること
     */
    public function test_can_view_html_preview(): void
    {
        $this->actingAs($this->operator);

        $timetable = Timetable::factory()->create(['name' => 'プレビュー対象運行']);
        $hqMaster = Lane::factory()->headquarters()->create(['name' => '本部']);
        $hqLane = TimetableLane::factory()->create(['timetable_id' => $timetable->id, 'lane_id' => $hqMaster->id]);
        $staff = Staff::factory()->create(['name' => '待機 メンバー']);
        $hqLane->fixedStaff()->attach($staff->id);

        $response = $this->get(route('timetables.print-assignments', ['timetable' => $timetable, 'preview' => 1]));

        $response->assertStatus(200);
        $response->assertSee('プレビュー対象運行');
        $response->assertSee('まつり運行 班別人員配置・応援一覧表');
        $response->assertSee('待機 メンバー');
    }

    /**
     * ゲストユーザーはPDFダウンロード時にログイン画面へリダイレクトされること
     */
    public function test_guest_is_redirected_to_login_on_download_pdf(): void
    {
        $timetable = Timetable::factory()->create();

        $this->get(route('timetables.print-assignments', $timetable))
            ->assertRedirect(route('login'));
    }
}
