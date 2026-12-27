<?php

namespace Tests\Feature;

use App\Enums\SectionStaffRole;
use App\Models\EditionSection;
use App\Models\FestivalEdition;
use App\Models\Section;
use App\Models\Staff;
use App\Models\Task;
use App\Models\TaskGroup;
use App\Models\Timetable;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffPrintAndCsvTest extends TestCase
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
     * オペレーターがスタッフ名札一括PDFダウンロードおよびプレビュー画面を表示できること
     */
    public function test_can_render_staff_cards_print_view(): void
    {
        $this->actingAs($this->operator);

        $edition = FestivalEdition::factory()->create();
        Timetable::factory()->create(['festival_edition_id' => $edition->id, 'name' => '本祭']);

        // 一般スタッフ（所属あり）
        $staffA = Staff::factory()->create([
            'name' => '神輿 太郎',
            'kana' => 'ミコシ タロウ',
            'affiliation' => '神輿保存会',
            'is_active' => true,
        ]);

        // 班長スタッフ（2つの班の班長）
        $leaderStaff = Staff::factory()->create([
            'name' => '警備 隊長',
            'kana' => 'ケイビ タイチョウ',
            'affiliation' => '防犯部',
            'is_active' => true,
        ]);
        $master1 = Section::factory()->create(['name' => '誘導警備班']);
        $master2 = Section::factory()->create(['name' => '巡回班']);
        $es1 = EditionSection::factory()->create([
            'festival_edition_id' => $edition->id,
            'section_id' => $master1->id,
        ]);
        $es1->staffAssignments()->create([
            'staff_id' => $leaderStaff->id,
            'role' => SectionStaffRole::Leader->value,
        ]);
        $es2 = EditionSection::factory()->create([
            'festival_edition_id' => $edition->id,
            'section_id' => $master2->id,
        ]);
        $es2->staffAssignments()->create([
            'staff_id' => $leaderStaff->id,
            'role' => SectionStaffRole::Leader->value,
        ]);

        // 1. デフォルト: PDFダウンロード
        $response = $this->get(route('staff.print-cards'));
        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('staff_cards_', (string) $response->headers->get('Content-Disposition'));

        // 2. プレビュー指定時: HTML表示
        $previewResponse = $this->get(route('staff.print-cards', ['preview' => 1]));
        $previewResponse->assertStatus(200);

        // 新ヘッダーとフッターの検証
        $previewResponse->assertSee('保土ケ谷宿場まつり STAFF');
        $previewResponse->assertSee('発行: 保土ケ谷宿場まつり実行委員会');

        // 所属が削除され表示されないことの検証
        $previewResponse->assertDontSeeText('神輿保存会');
        $previewResponse->assertDontSeeText('防犯部');

        // 氏名・カナの検証
        $previewResponse->assertSee('神輿 太郎');
        $previewResponse->assertSee('ミコシ タロウ');
        $previewResponse->assertSee('警備 隊長');
        $previewResponse->assertSee('ケイビ タイチョウ');

        // QRコード画像 (PNG Data URI) の出力検証
        $previewResponse->assertSee('data:image/png;base64,', false);
        $previewResponse->assertSee('マイシフト確認');

        // 班名バッジ・班長色分けクラスは削除され表示されないことの検証
        $previewResponse->assertDontSee('header-leader');
        $previewResponse->assertDontSeeText('誘導警備班');
        $previewResponse->assertDontSeeText('巡回班');

        // 8名のスタッフ作成時にPDFが1ページ、16名作成時にPDFが2ページで正しく収まること（意図しない改ページがないこと）
        $pdfContent = $response->getContent();
        $this->assertNotEmpty($pdfContent);
    }

    /**
     * 8名で1ページ、16名で2ページに収まること（カードサイズ拡大による意図しない改ページが発生しないこと）
     */
    public function test_staff_cards_pdf_page_count(): void
    {
        $this->actingAs($this->operator);

        Staff::query()->delete();
        Staff::factory()->count(8)->create(['is_active' => true]);

        $response8 = $this->get(route('staff.print-cards'));
        $response8->assertStatus(200);
        $pdf8 = $response8->getContent();
        // PDF内の /Type /Page の数をカウント（ページオブジェクト）
        $pageCount8 = preg_match_all('/\/Type\s*\/Page\b/', $pdf8);
        $this->assertSame(1, $pageCount8, '8名のスタッフカードは1ページに収まる必要があります。');

        Staff::factory()->count(8)->create(['is_active' => true]);
        $response16 = $this->get(route('staff.print-cards'));
        $response16->assertStatus(200);
        $pdf16 = $response16->getContent();
        $pageCount16 = preg_match_all('/\/Type\s*\/Page\b/', $pdf16);
        $this->assertSame(2, $pageCount16, '16名のスタッフカードは2ページに収まる必要があります。');

        // 34名のスタッフ（複数班長・長名を含む）で5ページに綺麗に収まること
        Staff::factory()->count(18)->create(['is_active' => true]);
        $edition = FestivalEdition::first() ?? FestivalEdition::factory()->create();
        $leadStaff = Staff::first();
        $mascotMaster = Section::factory()->create(['name' => '宿場くん/宿場ちゃん']);
        $signMaster = Section::factory()->create(['name' => 'ステカン']);
        $mascotEl = EditionSection::factory()->create(['festival_edition_id' => $edition->id, 'section_id' => $mascotMaster->id]);
        $mascotEl->staffAssignments()->create(['staff_id' => $leadStaff->id, 'role' => SectionStaffRole::Leader->value]);
        $signEl = EditionSection::factory()->create(['festival_edition_id' => $edition->id, 'section_id' => $signMaster->id]);
        $signEl->staffAssignments()->create(['staff_id' => $leadStaff->id, 'role' => SectionStaffRole::Leader->value]);

        $response34 = $this->get(route('staff.print-cards'));
        $response34->assertStatus(200);
        $pdf34 = $response34->getContent();
        $pageCount34 = preg_match_all('/\/Type\s*\/Page\b/', $pdf34);
        $this->assertSame(5, $pageCount34, '34名のスタッフカードは5ページに収まる必要があります。');
    }

    /**
     * 単一スタッフの名札PDFダウンロードおよびプレビュー画面が表示できること
     */
    public function test_can_render_single_staff_card_print_view(): void
    {
        $this->actingAs($this->operator);

        $staff = Staff::factory()->create([
            'name' => '個別 花子',
            'kana' => 'コベツ ハナコ',
            'affiliation' => 'ボランティア連盟',
        ]);

        // 1. デフォルト: PDFダウンロード
        $response = $this->get(route('staff.print-card', $staff));
        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('staff_card_', (string) $response->headers->get('Content-Disposition'));

        // 2. プレビュー指定時: HTML表示
        $previewResponse = $this->get(route('staff.print-card', ['staff' => $staff, 'preview' => 1]));
        $previewResponse->assertStatus(200);
        $previewResponse->assertSee('個別 花子');
        $previewResponse->assertSee('保土ケ谷宿場まつり STAFF');
        $previewResponse->assertSee('発行: 保土ケ谷宿場まつり実行委員会');
        $previewResponse->assertDontSeeText('ボランティア連盟');
        $previewResponse->assertSee('data:image/png;base64,', false);
    }

    /**
     * 運行日別人員配置一覧表のPDFダウンロードおよびプレビュー画面が表示できること
     */
    public function test_can_render_timetable_assignments_print_view(): void
    {
        $this->actingAs($this->operator);

        $edition = FestivalEdition::factory()->create(['name' => '本祭 昼運行回次']);
        $timetable = Timetable::factory()->create(['festival_edition_id' => $edition->id, 'name' => '本祭 昼運行']);
        $masterSection = Section::factory()->create(['name' => '誘導警備班']);
        $section = EditionSection::factory()->create([
            'festival_edition_id' => $edition->id,
            'section_id' => $masterSection->id,
        ]);
        $group = TaskGroup::factory()->create(['section_id' => $masterSection->id]);
        $dateStr = $timetable->target_date->format('Y-m-d');
        Task::factory()->create([
            'task_group_id' => $group->id,
            'title' => '交差点A 交通遮断',
            'start_at' => "{$dateStr} 09:00:00",
            'end_at' => "{$dateStr} 10:00:00",
        ]);
        $staff = Staff::factory()->create(['name' => '警備 隊長']);
        $section->members()->attach($staff->id);

        // 1. デフォルト: PDFダウンロード
        $response = $this->get(route('assignments.assignments-pdf', ['festival_edition_id' => $edition->id, 'date' => $dateStr]));
        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('assignments_', (string) $response->headers->get('Content-Disposition'));

        // 2. プレビュー指定時: HTML表示
        $previewResponse = $this->get(route('assignments.assignments-pdf', ['festival_edition_id' => $edition->id, 'date' => $dateStr, 'preview' => 1]));
        $previewResponse->assertStatus(200);
        $previewResponse->assertSee('本祭 昼運行回次');
        $previewResponse->assertSee('誘導警備班');
        $previewResponse->assertSee('警備 隊長');
        $previewResponse->assertSee('固定配置');
    }

    /**
     * スタッフ名簿CSVをエクスポートできること
     */
    public function test_can_export_staff_csv(): void
    {
        $this->actingAs($this->operator);

        Staff::factory()->executive()->create([
            'name' => '名簿 太郎',
            'kana' => 'メイボ タロウ',
            'affiliation' => '青年部',
        ]);
        Staff::factory()->executiveBoard()->create([
            'name' => '幹事会 次郎',
            'kana' => 'カンジカイ ジロウ',
            'affiliation' => '実行委',
        ]);
        Staff::factory()->external()->create([
            'name' => '外部 花子',
            'kana' => 'ガイブ ハナコ',
            'affiliation' => '協力社',
        ]);

        $response = $this->get(route('staff.export-csv'));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        // ストリーム出力の内容を検証
        ob_start();
        $response->sendContent();
        $content = ob_get_clean();

        $this->assertStringContainsString('属性', $content);
        $this->assertStringContainsString('名簿 太郎', $content);
        $this->assertStringContainsString('メイボ タロウ', $content);
        $this->assertStringContainsString('幹事', $content);
        $this->assertStringContainsString('幹事会', $content);
        $this->assertStringContainsString('外部', $content);
        $this->assertStringContainsString('青年部', $content);
    }

    /**
     * CSVエクスポート時に数式インジェクション文字がシングルクォートでエスケープされること
     */
    public function test_export_staff_csv_escapes_formula_injection(): void
    {
        $this->actingAs($this->operator);

        $staffWithFormula = Staff::factory()->create([
            'name' => '=SUM(1+1)',
            'kana' => '+KANA',
            'affiliation' => '@Admin',
        ]);

        $response = $this->get(route('staff.export-csv'));
        $response->assertStatus(200);

        ob_start();
        $response->sendContent();
        $content = ob_get_clean();

        $this->assertStringContainsString("'=SUM(1+1)", $content);
        $this->assertStringContainsString("'+KANA", $content);
        $this->assertStringContainsString("'@Admin", $content);
        $this->assertStringNotContainsString('現場到着日時', $content);
    }

    /**
     * viewer権限は名札カードPDF/プレビューが403で拒否され、CSV出力からマイシフトURL(access_token)が除外されること
     */
    public function test_viewer_cannot_access_staff_tokens_via_cards_or_csv(): void
    {
        $viewer = User::factory()->create([
            'role' => 'viewer',
            'is_active' => true,
        ]);

        $staff = Staff::factory()->create([
            'name' => '秘密トークン確認 太郎',
            'affiliation' => '本部',
        ]);

        // 名札PDF・プレビューは403
        $this->actingAs($viewer)->get(route('staff.print-cards'))->assertStatus(403);
        $this->actingAs($viewer)->get(route('staff.print-cards', ['preview' => 1]))->assertStatus(403);
        $this->actingAs($viewer)->get(route('staff.print-card', $staff))->assertStatus(403);
        $this->actingAs($viewer)->get(route('staff.print-card', ['staff' => $staff, 'preview' => 1]))->assertStatus(403);

        // CSV出力は名簿情報のみ返り、マイシフトURL列およびaccess_token本体を含まない
        $viewerCsvRes = $this->actingAs($viewer)->get(route('staff.export-csv'));
        $viewerCsvRes->assertOk();
        ob_start();
        $viewerCsvRes->sendContent();
        $viewerCsv = ob_get_clean();
        $this->assertStringContainsString('秘密トークン確認 太郎', $viewerCsv);
        $this->assertStringNotContainsString('マイシフトURL', $viewerCsv);
        $this->assertStringNotContainsString($staff->access_token, $viewerCsv);

        // operatorはマイシフトURL列およびURLを含む
        $operatorCsvRes = $this->actingAs($this->operator)->get(route('staff.export-csv'));
        $operatorCsvRes->assertOk();
        ob_start();
        $operatorCsvRes->sendContent();
        $operatorCsv = ob_get_clean();
        $this->assertStringContainsString('マイシフトURL', $operatorCsv);
        $this->assertStringContainsString($staff->access_token, $operatorCsv);
    }

    /**
     * 未ログインユーザーは印刷・CSVルートにアクセスできないこと
     */
    public function test_guest_cannot_access_print_or_csv_routes(): void
    {
        $staff = Staff::factory()->create();
        $edition = FestivalEdition::factory()->create();

        $this->get(route('staff.print-cards'))->assertRedirect(route('login'));
        $this->get(route('staff.print-card', $staff))->assertRedirect(route('login'));
        $this->get(route('assignments.assignments-pdf', ['festival_edition_id' => $edition->id]))->assertRedirect(route('login'));
        $this->get(route('staff.export-csv'))->assertRedirect(route('login'));
    }
}
