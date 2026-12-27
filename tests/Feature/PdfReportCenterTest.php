<?php

namespace Tests\Feature;

use App\Enums\PdfReportKey;
use App\Enums\UserRole;
use App\Models\EditionPdfSnapshot;
use App\Models\EditionSection;
use App\Models\FestivalEdition;
use App\Models\Schedule;
use App\Models\Section;
use App\Models\SiteBaseMap;
use App\Models\SiteMap;
use App\Models\Staff;
use App\Models\Timetable;
use App\Models\User;
use App\Models\VisitorMap;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PdfReportCenterTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $operator;

    private User $viewer;

    private FestivalEdition $edition2026;

    private FestivalEdition $edition2027;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');

        $this->admin = User::factory()->create(['role' => UserRole::Admin->value, 'is_active' => true]);
        $this->operator = User::factory()->create(['role' => UserRole::Operator->value, 'is_active' => true]);
        $this->viewer = User::factory()->create(['role' => UserRole::Viewer->value, 'is_active' => true]);

        $this->edition2026 = FestivalEdition::factory()->create([
            'year' => 2026,
            'edition_number' => 35,
            'name' => '第35回 保土ケ谷宿場まつり',
            'status' => 'active',
        ]);
        $this->edition2027 = FestivalEdition::factory()->create([
            'year' => 2027,
            'edition_number' => 36,
            'name' => '第36回 保土ケ谷宿場まつり',
            'status' => 'planning',
        ]);
    }

    public function test_guests_cannot_access_pdf_report_center_or_download_snapshots(): void
    {
        $snapshot = $this->createSnapshotWithFile($this->edition2026, containsSensitive: false);

        $this->get(route('pdf-reports.index'))->assertRedirect(route('login'));

        $dlResponse = $this->get(route('pdf-reports.snapshots.download', $snapshot));
        $dlResponse->assertRedirect(route('login'));
        $this->assertNotSame('application/pdf', $dlResponse->headers->get('Content-Type'));

        $inlineResponse = $this->get(route('pdf-reports.snapshots.download', ['snapshot' => $snapshot->id, 'inline' => 1]));
        $inlineResponse->assertRedirect(route('login'));
        $this->assertNotSame('application/pdf', $inlineResponse->headers->get('Content-Type'));

        $this->post(route('pdf-reports.snapshots.store'), [
            'festival_edition_id' => $this->edition2026->id,
            'report_key' => PdfReportKey::GozaExtraBagSales->value,
            'version_label' => '未認証テスト',
        ])->assertRedirect(route('login'));

        $this->post(route('pdf-reports.snapshots.bulk-store'), [
            'festival_edition_id' => $this->edition2026->id,
            'version_label' => '未認証一括テスト',
            'items' => [['report_key' => PdfReportKey::GozaExtraBagSales->value]],
        ])->assertRedirect(route('login'));

        $this->patch(route('pdf-reports.snapshots.update', $snapshot), [
            'version_label' => '改ざん',
        ])->assertRedirect(route('login'));

        $this->delete(route('pdf-reports.snapshots.destroy', $snapshot))
            ->assertRedirect(route('login'));

        $this->assertDatabaseHas('edition_pdf_snapshots', ['id' => $snapshot->id]);
    }

    public function test_inactive_user_cannot_view_or_download_snapshots(): void
    {
        $inactive = User::factory()->create(['role' => UserRole::Admin->value, 'is_active' => false]);
        $snapshot = $this->createSnapshotWithFile($this->edition2026, containsSensitive: false);

        $this->actingAs($inactive)->get(route('pdf-reports.index'))->assertForbidden();
        $this->actingAs($inactive)->get(route('pdf-reports.snapshots.download', $snapshot))->assertForbidden();
    }

    public function test_index_renders_all_21_report_types_child_rows_modals_vite_script_and_sidebar_link(): void
    {
        $timetable = Timetable::factory()->create([
            'festival_edition_id' => $this->edition2026->id,
            'name' => '2026 1日目運行',
            'target_date' => '2026-10-17',
        ]);
        $baseMap = SiteBaseMap::factory()->create();
        $siteMap = SiteMap::factory()->boothFacility()->create([
            'festival_edition_id' => $this->edition2026->id,
            'site_base_map_id' => $baseMap->id,
            'title' => '2026 ブース配置図',
        ]);
        $visitorMap = VisitorMap::factory()->create([
            'festival_edition_id' => $this->edition2026->id,
            'title' => '2026 来場者案内マップ',
        ]);

        // 別回次のレコードは表示されないことを確認
        Timetable::factory()->create([
            'festival_edition_id' => $this->edition2027->id,
            'name' => '2027 専用運行',
            'target_date' => '2027-10-16',
        ]);

        $response = $this->actingAs($this->admin)->get(route('pdf-reports.index', [
            'festival_edition_id' => $this->edition2026->id,
        ]));

        $response->assertOk();
        foreach (PdfReportKey::cases() as $key) {
            $response->assertSee($key->label(), false);
        }

        $response->assertSee($timetable->name, false);
        $response->assertSee($siteMap->title, false);
        $response->assertSee($visitorMap->title, false);
        $response->assertDontSee('2027 専用運行', false);

        // モーダルDOMとスクリプトアセット検証
        $response->assertSee('modal-report-detail', false);
        $response->assertSee('modal-create-snapshot', false);
        $response->assertSee('modal-bulk-snapshot', false);
        $response->assertSee('modal-edit-snapshot', false);
        $response->assertSee('pdf-reports', false);
        $response->assertSee('帳票センター', false);
        $response->assertSee(route('schedules.pdf', ['year' => 2026, 'tab' => 'all']), true);

        // ページ内回次セレクト廃止・hidden 回次維持・ヘッダーバッジ・厳格CSP検証
        $response->assertDontSee('id="pdf-edition-select"', false);
        $response->assertSee('name="festival_edition_id" value="'.$this->edition2026->id.'"', false);
        $response->assertSee('🗓️ '.$this->edition2026->name);
        $html = (string) $response->getContent();
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*(?:\bsrc=|\bnonce=))[^>]*>/i', $html);
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+=/i', $html);
        $this->assertDoesNotMatchRegularExpression('/\sstyle=/i', $html);
    }

    public function test_workspace_context_switches_edition_on_pdf_reports_page(): void
    {
        $response = $this->actingAs($this->admin)->post(route('workspace-context.update'), [
            'changed_field' => 'edition',
            'festival_edition_id' => $this->edition2027->id,
            'current_url' => '/pdf-reports?festival_edition_id='.$this->edition2026->id,
        ]);

        $response->assertRedirect('/pdf-reports?festival_edition_id='.$this->edition2027->id);
    }

    public function test_schedule_and_staff_pdfs_support_year_and_edition_filtering(): void
    {
        Schedule::factory()->create([
            'title' => '2026年実行委員会',
            'start_date' => '2026-05-10',
            'end_date' => null,
        ]);
        Schedule::factory()->create([
            'title' => '2027年実行委員会',
            'start_date' => '2027-05-10',
            'end_date' => null,
        ]);

        $staffInEdition = Staff::factory()->create(['name' => '配置済太郎', 'is_active' => true]);
        Staff::factory()->create(['name' => '未配置花子', 'is_active' => true]);

        $section = Section::factory()->create(['name' => 'テスト班']);
        $editionSection = EditionSection::factory()->create([
            'festival_edition_id' => $this->edition2026->id,
            'section_id' => $section->id,
        ]);
        $editionSection->staffAssignments()->create([
            'staff_id' => $staffInEdition->id,
            'role' => 'member',
        ]);

        $schedulePdf = $this->actingAs($this->admin)->get(route('schedules.pdf', [
            'year' => 2026,
            'tab' => 'all',
        ]));
        $schedulePdf->assertOk();
        $this->assertStringStartsWith('%PDF-', (string) $schedulePdf->getContent());
        $this->assertStringContainsString('schedules_2026_', (string) $schedulePdf->headers->get('Content-Disposition'));

        $staffListPdf = $this->actingAs($this->admin)->get(route('staff.pdf', [
            'festival_edition_id' => $this->edition2026->id,
        ]));
        $staffListPdf->assertOk();
        $this->assertStringStartsWith('%PDF-', (string) $staffListPdf->getContent());
        $this->assertStringContainsString('edition'.$this->edition2026->id.'_', (string) $staffListPdf->headers->get('Content-Disposition'));

        $staffCardsPreview = $this->actingAs($this->admin)->get(route('staff.print-cards', [
            'festival_edition_id' => $this->edition2026->id,
            'preview' => 1,
        ]));
        $staffCardsPreview->assertOk();
        $staffCardsPreview->assertSee('配置済太郎', false);
        $staffCardsPreview->assertDontSee('未配置花子', false);
    }

    public function test_admin_can_create_download_and_delete_snapshot_in_private_storage(): void
    {
        $response = $this->actingAs($this->admin)->post(route('pdf-reports.snapshots.store'), [
            'festival_edition_id' => $this->edition2026->id,
            'report_key' => PdfReportKey::GozaExtraBagSales->value,
            'version_label' => '2026年 実行委最終確定版',
            'notes' => 'テスト保存メモ',
            'include_sensitive' => '0',
        ]);

        $response->assertRedirect(route('pdf-reports.index', [
            'festival_edition_id' => $this->edition2026->id,
            'tab' => 'snapshots',
        ]));

        $snapshot = EditionPdfSnapshot::firstOrFail();
        $this->assertSame('local', $snapshot->storage_disk);
        $this->assertFalse($snapshot->contains_sensitive);
        $this->assertFalse($snapshot->is_locked);
        $this->assertTrue(Storage::disk('local')->exists($snapshot->storage_path));
        $this->assertEmpty(Storage::disk('public')->allFiles());

        $savedBinary = Storage::disk('local')->get($snapshot->storage_path);
        $this->assertStringStartsWith('%PDF-', $savedBinary);
        $this->assertSame(hash('sha256', $savedBinary), $snapshot->sha256_hash);
        $this->assertSame(strlen($savedBinary), $snapshot->file_size_bytes);

        $download = $this->actingAs($this->admin)->get(route('pdf-reports.snapshots.download', $snapshot));
        $download->assertOk();
        $download->assertHeader('Content-Type', 'application/pdf');
        $download->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertSame($savedBinary, $download->streamedContent());

        // 未ロックなのでAdminは削除可能（物理ファイルも削除）
        $storagePath = $snapshot->storage_path;
        $this->actingAs($this->admin)
            ->delete(route('pdf-reports.snapshots.destroy', $snapshot))
            ->assertRedirect();

        $this->assertDatabaseMissing('edition_pdf_snapshots', ['id' => $snapshot->id]);
        $this->assertFalse(Storage::disk('local')->exists($storagePath));
    }

    public function test_bulk_create_assigns_shared_batch_key_and_rejects_cross_edition_target(): void
    {
        $foreignTimetable = Timetable::factory()->create([
            'festival_edition_id' => $this->edition2027->id,
            'name' => '別回次運行',
            'target_date' => '2027-10-16',
        ]);

        // 他回次target_idは422/セッションエラーで拒否
        $this->actingAs($this->admin)
            ->from(route('pdf-reports.index', ['festival_edition_id' => $this->edition2026->id]))
            ->post(route('pdf-reports.snapshots.store'), [
                'festival_edition_id' => $this->edition2026->id,
                'report_key' => PdfReportKey::TimetableMatrix->value,
                'target_id' => $foreignTimetable->id,
                'version_label' => '不正対象',
            ])
            ->assertSessionHasErrors(['target_id']);

        // 一括保存
        $bulkResponse = $this->actingAs($this->operator)->post(route('pdf-reports.snapshots.bulk-store'), [
            'festival_edition_id' => $this->edition2026->id,
            'version_label' => '2026年 一括確定パック',
            'include_sensitive' => '1',
            'items' => [
                ['report_key' => PdfReportKey::GozaExtraBagSales->value],
                ['report_key' => PdfReportKey::GozaHealthCenter->value],
            ],
        ]);

        $bulkResponse->assertRedirect();
        $snapshots = EditionPdfSnapshot::orderBy('id')->get();
        $this->assertCount(2, $snapshots);
        $this->assertNotNull($snapshots[0]->batch_key);
        $this->assertSame($snapshots[0]->batch_key, $snapshots[1]->batch_key);

        // 機微情報非対応帳票はfalse、対応帳票はtrueに正規化されること
        $byKey = $snapshots->keyBy('report_key');
        $this->assertFalse($byKey[PdfReportKey::GozaExtraBagSales->value]->contains_sensitive);
        $this->assertTrue($byKey[PdfReportKey::GozaHealthCenter->value]->contains_sensitive);
    }

    public function test_role_and_lock_and_sensitive_permissions_are_enforced(): void
    {
        $publicSnapshot = $this->createSnapshotWithFile($this->edition2026, containsSensitive: false);
        $sensitiveSnapshot = $this->createSnapshotWithFile($this->edition2026, containsSensitive: true);

        // Viewer: 通常DL可、機微情報DL不可、作成/編集/削除不可
        $this->actingAs($this->viewer)->get(route('pdf-reports.snapshots.download', $publicSnapshot))->assertOk();
        $this->actingAs($this->viewer)->get(route('pdf-reports.snapshots.download', $sensitiveSnapshot))->assertForbidden();
        $this->actingAs($this->viewer)->post(route('pdf-reports.snapshots.store'), [
            'festival_edition_id' => $this->edition2026->id,
            'report_key' => PdfReportKey::GozaExtraBagSales->value,
            'version_label' => '不可',
        ])->assertForbidden();
        $this->actingAs($this->viewer)->patch(route('pdf-reports.snapshots.update', $publicSnapshot), [
            'version_label' => '不可',
        ])->assertForbidden();
        $this->actingAs($this->viewer)->delete(route('pdf-reports.snapshots.destroy', $publicSnapshot))->assertForbidden();

        // Operator: 版名編集可、ロック変更不可、削除不可
        $this->actingAs($this->operator)->patch(route('pdf-reports.snapshots.update', $publicSnapshot), [
            'version_label' => 'オペレーター更新版',
            'notes' => '更新メモ',
        ])->assertRedirect();
        $this->assertSame('オペレーター更新版', $publicSnapshot->fresh()->version_label);

        $this->actingAs($this->operator)->patch(route('pdf-reports.snapshots.update', $publicSnapshot), [
            'version_label' => 'ロック試行',
            'is_locked' => '1',
        ])->assertForbidden();
        $this->actingAs($this->operator)->delete(route('pdf-reports.snapshots.destroy', $publicSnapshot))->assertForbidden();

        // Admin: ロック設定 -> ロック中はAdminでも削除不可 -> 解除後に削除可
        $this->actingAs($this->admin)->patch(route('pdf-reports.snapshots.update', $publicSnapshot), [
            'version_label' => '最終確定ロック版',
            'is_locked' => '1',
        ])->assertRedirect();
        $this->assertTrue($publicSnapshot->fresh()->is_locked);

        $this->actingAs($this->admin)->delete(route('pdf-reports.snapshots.destroy', $publicSnapshot))->assertForbidden();
        $this->assertDatabaseHas('edition_pdf_snapshots', ['id' => $publicSnapshot->id]);

        $this->actingAs($this->admin)->patch(route('pdf-reports.snapshots.update', $publicSnapshot), [
            'version_label' => 'ロック解除版',
            'is_locked' => '0',
        ])->assertRedirect();
        $this->assertFalse($publicSnapshot->fresh()->is_locked);

        $this->actingAs($this->admin)->delete(route('pdf-reports.snapshots.destroy', $publicSnapshot))->assertRedirect();
        $this->assertDatabaseMissing('edition_pdf_snapshots', ['id' => $publicSnapshot->id]);
    }

    public function test_staff_cards_snapshot_is_always_sensitive_and_hidden_from_viewer(): void
    {
        Staff::factory()->create(['is_active' => true]);

        $this->actingAs($this->operator)->post(route('pdf-reports.snapshots.store'), [
            'festival_edition_id' => $this->edition2026->id,
            'report_key' => PdfReportKey::StaffCards->value,
            'version_label' => '名札確定版テスト',
            'staff_scope' => 'all',
            'include_sensitive' => '0',
        ])->assertRedirect();

        $snapshot = EditionPdfSnapshot::where('report_key', PdfReportKey::StaffCards->value)->firstOrFail();
        $this->assertTrue($snapshot->contains_sensitive);

        // viewer はダウンロード不可（403）、カタログにも名札印刷URLを表示しない
        $this->actingAs($this->viewer)->get(route('pdf-reports.snapshots.download', $snapshot))->assertForbidden();
        $this->actingAs($this->viewer)->get(route('pdf-reports.index', ['festival_edition_id' => $this->edition2026->id]))
            ->assertOk()
            ->assertDontSee(route('staff.print-cards'), false);

        // operator はダウンロード可能
        $this->actingAs($this->operator)->get(route('pdf-reports.snapshots.download', $snapshot))->assertOk();
    }

    public function test_dompdf_javascript_is_disabled_by_config(): void
    {
        $this->assertFalse((bool) config('dompdf.options.enable_javascript'));
    }

    private function createSnapshotWithFile(FestivalEdition $edition, bool $containsSensitive): EditionPdfSnapshot
    {
        $binary = '%PDF-1.4 test snapshot binary '.uniqid('', true);
        $path = 'pdf-snapshots/edition-'.$edition->id.'/'.$edition->year.'/'.uniqid('test_', true).'.pdf';
        Storage::disk('local')->put($path, $binary);

        return EditionPdfSnapshot::factory()->create([
            'festival_edition_id' => $edition->id,
            'storage_disk' => 'local',
            'storage_path' => $path,
            'file_size_bytes' => strlen($binary),
            'sha256_hash' => hash('sha256', $binary),
            'contains_sensitive' => $containsSensitive,
            'created_by' => $this->admin->id,
        ]);
    }
}
