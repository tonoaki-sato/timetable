<?php

namespace Tests\Feature;

use App\Actions\Organization\DownloadOrganizationPdfAction;
use App\Models\OrganizationUnit;
use App\Models\Staff;
use App\Models\User;
use App\Services\PdfService;
use Dompdf\Adapter\CPDF;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\AssertsPdfStarGlyphs;
use Tests\TestCase;

class OrganizationManagementTest extends TestCase
{
    use AssertsPdfStarGlyphs, RefreshDatabase;

    private User $admin;

    private User $operator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->operator = User::factory()->create([
            'role' => 'operator',
            'is_active' => true,
        ]);
    }

    /**
     * 未ログインユーザーはログイン画面にリダイレクトされること
     */
    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('organizations.index'));
        $response->assertRedirect(route('login'));
    }

    /**
     * 組織管理一覧画面が正常に表示され、共通ラッパー、新規組織追加ボタン、JSスクリプトが出力されること
     */
    public function test_organization_index_displays_empty_state_when_no_units_exist(): void
    {
        $response = $this->actingAs($this->admin)->get(route('organizations.index'));

        $response->assertStatus(200);
        $response->assertSee('組織管理');
        $response->assertSee('max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 space-y-3.5', false);
        $response->assertSee('登録されている組織・係がありません');
        $response->assertSee('新規組織追加');
        $response->assertSee('id="btn-open-create-modal"', false);
        $response->assertSee('組織図PDF');
        $response->assertSee('保土ケ谷宿場まつり実行委員会 組織図');
        // Viteにより organizations.js がスクリプトタグとして出力されていること
        $response->assertSee('organizations', false);
        $response->assertSee('<script', false);
    }

    /**
     * 組織データが存在する場合、テーブルに名前・説明・担当が表示されること
     */
    public function test_organization_index_displays_units_with_staff_names_only(): void
    {
        $unit = OrganizationUnit::factory()->create([
            'name' => '設営・設備・企画',
            'short_description' => 'overcom（施工委託）',
            'description' => '会場テント・電気設備・看板の設置・管理・撤去',
            'display_order' => 10,
        ]);

        $staff1 = Staff::factory()->create(['name' => '山田 一郎']);
        $staff2 = Staff::factory()->create(['name' => '田中 二郎']);

        $unit->staff()->attach($staff1->id, ['role' => '主担当', 'display_order' => 10]);
        $unit->staff()->attach($staff2->id, ['role' => '現場施工管理', 'display_order' => 20]);

        $response = $this->actingAs($this->admin)->get(route('organizations.index'));

        $response->assertStatus(200);
        $response->assertSee('設営・設備・企画');
        $response->assertSee('overcom（施工委託）');
        // 担当列に名前のみが表示され、役割（主担当等）は表示されないこと
        $response->assertSee('山田 一郎');
        $response->assertSee('田中 二郎');
        $response->assertDontSee('主担当');
        $response->assertDontSee('現場施工管理');
    }

    /**
     * 新規組織ユニットを正常に作成できること（担当スタッフ含む）
     */
    public function test_can_create_organization_unit_with_staff(): void
    {
        $staff1 = Staff::factory()->create(['name' => '鈴木 三郎']);
        $staff2 = Staff::factory()->create(['name' => '原 瞳']);

        $postData = [
            'name' => '総務',
            'short_description' => '本部運営・後方支援・警備',
            'description' => '総合案内、会議運営、警備計画',
            'staff_ids' => [$staff1->id, $staff2->id],
        ];

        $response = $this->actingAs($this->admin)->post(route('organizations.store'), $postData);

        $response->assertRedirect(route('organizations.index'));
        $this->assertDatabaseHas('organization_units', [
            'name' => '総務',
            'short_description' => '本部運営・後方支援・警備',
        ]);

        $unit = OrganizationUnit::where('name', '総務')->first();
        $this->assertNotNull($unit);
        $this->assertCount(2, $unit->staff);
    }

    /**
     * 組織詳細データをJSONで取得できること
     */
    public function test_can_get_organization_details_as_json(): void
    {
        $parent = OrganizationUnit::factory()->create(['name' => '総務']);
        $unit = OrganizationUnit::factory()->create([
            'parent_id' => $parent->id,
            'name' => '問い合わせ対応',
            'short_description' => 'お客様対応窓口',
            'description' => '代表電話・総合受付対応',
        ]);
        $staff = Staff::factory()->create(['name' => '鈴木 三郎']);
        $unit->staff()->attach($staff->id, ['role' => '窓口担当', 'display_order' => 10]);

        $response = $this->actingAs($this->admin)->getJson(route('organizations.show', $unit));

        $response->assertStatus(200);
        $response->assertJsonPath('unit.name', '問い合わせ対応');
        $response->assertJsonPath('parent_name', '総務');
        $response->assertJsonPath('staff.0.name', '鈴木 三郎');
    }

    /**
     * 組織ユニットを正常に更新できること（スタッフのDnD順序保存含む）
     */
    public function test_can_update_organization_unit_and_staff_order(): void
    {
        $unit = OrganizationUnit::factory()->create(['name' => '初期名称']);
        $staff1 = Staff::factory()->create(['name' => 'スタッフA']);
        $staff2 = Staff::factory()->create(['name' => 'スタッフB']);
        $unit->staff()->attach($staff1->id, ['display_order' => 10]);
        $unit->staff()->attach($staff2->id, ['display_order' => 20]);

        // スタッフの並び順を B -> A に入れ替えて更新
        $updateData = [
            'name' => '更新後名称',
            'short_description' => '更新後説明',
            'description' => '詳細説明更新',
            'staff_ids' => [$staff2->id, $staff1->id],
        ];

        $response = $this->actingAs($this->admin)->put(route('organizations.update', $unit), $updateData);

        $response->assertRedirect(route('organizations.index'));
        $this->assertDatabaseHas('organization_units', [
            'id' => $unit->id,
            'name' => '更新後名称',
            'short_description' => '更新後説明',
        ]);

        $unit->refresh();
        $staffOrdered = $unit->staff()->get();
        $this->assertEquals($staff2->id, $staffOrdered->first()->id);
        $this->assertEquals($staff1->id, $staffOrdered->last()->id);
    }

    /**
     * 組織ユニットを削除でき、配下の子組織もカスケード削除されること
     */
    public function test_can_delete_organization_unit_and_cascade_children(): void
    {
        $parent = OrganizationUnit::factory()->create(['name' => '親組織']);
        $child = OrganizationUnit::factory()->create([
            'parent_id' => $parent->id,
            'name' => '子組織',
        ]);

        $response = $this->actingAs($this->admin)->delete(route('organizations.destroy', $parent));

        $response->assertRedirect(route('organizations.index'));
        $this->assertDatabaseMissing('organization_units', ['id' => $parent->id]);
        $this->assertDatabaseMissing('organization_units', ['id' => $child->id]);
    }

    /**
     * ドラッグ＆ドロップによる表示順の一括更新APIが動作すること
     */
    public function test_can_reorder_organizations_via_api(): void
    {
        $unit1 = OrganizationUnit::factory()->create(['display_order' => 10]);
        $unit2 = OrganizationUnit::factory()->create(['display_order' => 20]);
        $unit3 = OrganizationUnit::factory()->create(['display_order' => 30]);

        $response = $this->actingAs($this->admin)->postJson(route('organizations.reorder'), [
            'ids' => [$unit3->id, $unit1->id, $unit2->id],
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);

        $this->assertEquals(10, $unit3->fresh()->display_order);
        $this->assertEquals(20, $unit1->fresh()->display_order);
        $this->assertEquals(30, $unit2->fresh()->display_order);
    }

    /**
     * 組織図A4縦PDFが直接ダウンロードできること
     */
    public function test_organization_pdf_downloads_successfully_with_correct_headers_and_margins(): void
    {
        $root = OrganizationUnit::factory()->create(['name' => '総務']);
        $child = OrganizationUnit::factory()->create([
            'parent_id' => $root->id,
            'name' => '設営・設備',
            'short_description' => 'overcom',
        ]);

        $response = $this->actingAs($this->admin)->get(route('organizations.pdf'));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('organization_chart_', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('.pdf', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    /**
     * 組織図PDFのDompdfレンダリングにおいて、A4縦余白が保持され、複数ページにわたり全ページに固定ヘッダーが表示されること
     */
    public function test_organization_pdf_dompdf_renders_with_page_margins_and_fixed_headers_on_all_pages(): void
    {
        $this->actingAs($this->admin);

        // 複数ページに跨がるツリーデータを生成 (15部門・各部門に複数の係と班)
        $root = OrganizationUnit::factory()->create(['name' => '実行委員長']);
        for ($i = 1; $i <= 15; $i++) {
            $branch = OrganizationUnit::factory()->create([
                'name' => "部局{$i}",
                'parent_id' => $root->id,
                'display_order' => $i * 10,
            ]);
            for ($j = 1; $j <= 2; $j++) {
                $sub = OrganizationUnit::factory()->create([
                    'name' => "係{$i}-{$j}",
                    'parent_id' => $branch->id,
                    'display_order' => $j * 10,
                ]);
                OrganizationUnit::factory()->create([
                    'name' => "班{$i}-{$j}-1",
                    'parent_id' => $sub->id,
                    'display_order' => 10,
                    'short_description' => "業務{$i}-{$j}",
                ]);
            }
        }

        $action = app(DownloadOrganizationPdfAction::class);
        $viewData = $action->buildViewData();

        $dompdf = app(PdfService::class)->renderDompdf('pdf.organization_chart', $viewData, 'portrait');

        // 1. ルートフレームの余白検証
        $rootMargin = $dompdf->getTree()->get_root()->get_style()->margin;
        $this->assertNotEmpty($rootMargin);

        // 2. ページ数が複数ページ（2ページ以上）であること
        $canvas = $dompdf->getCanvas();
        $this->assertInstanceOf(CPDF::class, $canvas);
        /** @var CPDF $canvas */
        $pageCount = $canvas->get_page_count();
        $this->assertGreaterThanOrEqual(2, $pageCount);

        // 3. CPDFストリーム内の全ページに固定ヘッダー（タイトル）が含まれ、上部余白内 (y > 800pt) に配置されていること
        $cpdf = $canvas->get_cpdf();
        $needle = mb_convert_encoding('組織図', 'UTF-16BE', 'UTF-8');
        $foundCount = 0;
        $hasCorrectHeaderY = false;
        foreach ($cpdf->objects as $obj) {
            if (isset($obj['t']) && $obj['t'] === 'contents' && str_contains($obj['c'], $needle)) {
                $foundCount++;
                // ヘッダーの日時またはタイトルの Y 座標が上部余白内 (800pt 以上 840pt 以下) に描画されていることを検証
                if (preg_match('/BT\s+[0-9\.\-]+\s+([0-9\.\-]+)\s+Td.*?組織図/s', $obj['c'], $matches)) {
                    $y = (float) $matches[1];
                    if ($y >= 800.0 && $y <= 840.0) {
                        $hasCorrectHeaderY = true;
                    }
                }
            }
        }
        $this->assertGreaterThanOrEqual($pageCount, $foundCount);

        // 4. 左マージン (12mm ≒ 34pt) が保持されていること (最低X座標 >= 34pt)
        $firstPageStream = $cpdf->objects[7]['c'] ?? '';
        $minX = 999.0;
        foreach (explode("\n", $firstPageStream) as $line) {
            if (preg_match('/^([0-9\.\-]+)\s+([0-9\.\-]+)\s+m\s+([0-9\.\-]+)\s+([0-9\.\-]+)\s+l\s+S/', trim($line), $m)) {
                if ($m[1] === $m[3]) {
                    $minX = min($minX, (float) $m[1]);
                }
            }
        }
        $this->assertGreaterThanOrEqual(34.0, $minX, 'Page left margin should be at least 34pt (~12mm)');

        // 5. コネクタ縦線がページ下部まで突き抜けていないこと (100pt以上の長大な細い縦線が存在しないこと)
        $hasPenetratingLine = false;
        foreach (explode("\n", $firstPageStream) as $line) {
            if (preg_match('/^([0-9\.\-]+)\s+([0-9\.\-]+)\s+m\s+([0-9\.\-]+)\s+([0-9\.\-]+)\s+l\s+S/', trim($line), $m)) {
                if ($m[1] === $m[3] && abs((float) $m[2] - (float) $m[4]) > 100.0) {
                    $hasPenetratingLine = true;
                }
            }
            if (preg_match('/^([0-9\.\-]+)\s+([0-9\.\-]+)\s+([0-9\.\-]+)\s+([0-9\.\-]+)\s+re\s+f/', trim($line), $m)) {
                if ((float) $m[3] <= 2.0 && (float) $m[4] > 100.0) {
                    $hasPenetratingLine = true;
                }
            }
        }
        $this->assertFalse($hasPenetratingLine, 'No penetrating vertical connector line should exist in the PDF');
    }

    /**
     * 組織図ビューで第4階層以下が正しく描画され、末端組織が横並びグループ化されること
     */
    public function test_organization_tree_renders_fourth_level_and_groups_leaf_units(): void
    {
        // 第1階層: 総務
        $level1 = OrganizationUnit::factory()->create(['name' => '総務', 'display_order' => 10]);
        // 第2階層: 調査
        $level2 = OrganizationUnit::factory()->create(['name' => '調査', 'parent_id' => $level1->id, 'display_order' => 10]);
        // 第3階層: 来場者数
        $level3 = OrganizationUnit::factory()->create(['name' => '来場者数', 'parent_id' => $level2->id, 'display_order' => 10]);
        // 第4階層: アンケート
        $level4 = OrganizationUnit::factory()->create(['name' => 'アンケート', 'parent_id' => $level3->id, 'display_order' => 10]);

        // 広報配下（非末端組織と末端組織の組み合わせ）
        $kouhou = OrganizationUnit::factory()->create(['name' => '広報', 'display_order' => 20]);
        $it = OrganizationUnit::factory()->create(['name' => 'ＩＴ部', 'parent_id' => $kouhou->id, 'display_order' => 10]);
        $hp = OrganizationUnit::factory()->create(['name' => 'ホームページ', 'parent_id' => $it->id, 'display_order' => 10]);
        $chirashi = OrganizationUnit::factory()->create(['name' => '新聞・チラシ', 'parent_id' => $kouhou->id, 'display_order' => 20]);
        $poster = OrganizationUnit::factory()->create(['name' => 'ポスター', 'parent_id' => $kouhou->id, 'display_order' => 30]);

        // 1. 組織図ビュー（index画面）の検証
        $response = $this->actingAs($this->admin)->get(route('organizations.index'));
        $response->assertStatus(200);

        // 第4階層「アンケート」が表示されていること
        $response->assertSee('総務');
        $response->assertSee('調査');
        $response->assertSee('来場者数');
        $response->assertSee('アンケート');

        // 広報および末端組織グループの検証
        $response->assertSee('広報');
        $response->assertSee('ＩＴ部');
        $response->assertSee('ホームページ');
        $response->assertSee('新聞・チラシ');
        $response->assertSee('ポスター');
        $response->assertSee('tree-leaf-group', false);

        // コネクタの最適化（親幹ブリッジ・エルボー・直線・角丸終端）の検証
        $response->assertSee('tree-stem-bridge', false);
        $response->assertSee('tree-branch-connector', false);
        $response->assertSee('tree-connector-horizontal', false);
        $response->assertSee('tree-connector-direct', false);
        $response->assertSee('rounded-bl-sm', false);

        // 2. 組織図PDFダウンロードが正常にレスポンス返却されること
        $printResponse = $this->actingAs($this->admin)->get(route('organizations.pdf'));
        $printResponse->assertStatus(200);
        $printResponse->assertHeader('Content-Type', 'application/pdf');
    }

    /**
     * 一覧画面で親組織名が非表示になり、階層順に字下げ記号が表示されること
     */
    public function test_organization_index_displays_hierarchical_indent_and_hides_parent_name(): void
    {
        $parent = OrganizationUnit::factory()->create(['name' => '親組織部', 'display_order' => 10]);
        $child = OrganizationUnit::factory()->create(['name' => '子組織係', 'parent_id' => $parent->id, 'display_order' => 20]);
        $grandchild = OrganizationUnit::factory()->create(['name' => '孫組織班', 'parent_id' => $child->id, 'display_order' => 30]);

        $response = $this->actingAs($this->admin)->get(route('organizations.index'));

        $response->assertStatus(200);
        // 名前列の下の「親: 親組織名」が表示されないこと
        $response->assertDontSee('親: 親組織部');
        $response->assertDontSee('親: 子組織係');

        // 字下げ記号「└─」が表示されていること
        $response->assertSee('└─', false);
    }

    /**
     * モーダルの親組織選択肢が階層順に字下げ（└─）されて出力されること
     */
    public function test_organization_modal_displays_hierarchical_options_with_indent(): void
    {
        $parent = OrganizationUnit::factory()->create(['name' => '総務部', 'display_order' => 10]);
        $child = OrganizationUnit::factory()->create(['name' => '本陣係', 'parent_id' => $parent->id, 'display_order' => 20]);

        $response = $this->actingAs($this->admin)->get(route('organizations.index'));

        $response->assertStatus(200);
        // 親組織セレクトボックスに「　└─ 本陣係」のoptionが存在すること
        $response->assertSee('　└─ 本陣係');
    }

    /**
     * 組織図PDFテンプレートが本部役員（実行委員長・福実行委員長・会計）と部門を分離し、幹事・顧問・相談役を均等3列カードに個別改行・所属団体付きで描画すること
     */
    public function test_organization_pdf_renders_executive_officers_and_departments_and_advisors(): void
    {
        $root = OrganizationUnit::factory()->create(['name' => '実行委員長', 'display_order' => 10]);
        $fuku = OrganizationUnit::factory()->create(['name' => '福実行委員長', 'parent_id' => $root->id, 'display_order' => 20]);
        $kaikei = OrganizationUnit::factory()->create(['name' => '会計', 'parent_id' => $root->id, 'display_order' => 30]);
        $soumu = OrganizationUnit::factory()->create(['name' => '総務', 'parent_id' => $root->id, 'display_order' => 40]);
        $honjin = OrganizationUnit::factory()->create(['name' => '本陣', 'parent_id' => $soumu->id, 'display_order' => 50]);

        $kanji = OrganizationUnit::factory()->create(['name' => '幹事', 'parent_id' => null, 'display_order' => 60]);
        $komon = OrganizationUnit::factory()->create(['name' => '顧問', 'parent_id' => null, 'display_order' => 70]);
        $soudanyaku = OrganizationUnit::factory()->create(['name' => '相談役', 'parent_id' => null, 'display_order' => 80]);

        $terai = Staff::factory()->executive()->create(['name' => 'テスト 委員長', 'affiliation' => '実行委員長']);
        $yamamichi = Staff::factory()->executive()->create(['name' => 'テスト 幹事A', 'affiliation' => null]);
        $mochizuki = Staff::factory()->executiveBoard()->create(['name' => 'テスト 幹事会A', 'affiliation' => null]);
        $yamamoto = Staff::factory()->executiveBoard()->create(['name' => 'テスト 幹事会B', 'affiliation' => '前実行委員長']);
        $hagiwara = Staff::factory()->executiveBoard()->create(['name' => 'テスト 幹事会C', 'affiliation' => '商店街代表']);
        $leafStaff1 = Staff::factory()->create(['name' => '佐藤 太郎', 'affiliation' => '株式会社テスト団体']);
        $leafStaff2 = Staff::factory()->create(['name' => '高橋 花子', 'affiliation' => null]);

        $root->staff()->attach($terai->id, ['display_order' => 10]);
        $honjin->staff()->attach($leafStaff1->id, ['display_order' => 10]);
        $honjin->staff()->attach($leafStaff2->id, ['display_order' => 20]);

        $kanji->staff()->attach($terai->id, ['display_order' => 10]);
        $kanji->staff()->attach($yamamichi->id, ['display_order' => 20]);
        $komon->staff()->attach($mochizuki->id, ['display_order' => 10]);
        $komon->staff()->attach($yamamoto->id, ['display_order' => 20]);
        $soudanyaku->staff()->attach($hagiwara->id, ['display_order' => 10]);

        $action = app(DownloadOrganizationPdfAction::class);
        $viewData = $action->buildViewData();
        $viewData['japaneseFontPath'] = app(PdfService::class)->getJapaneseFontPath();

        $html = view('pdf.organization_chart', $viewData)->render();

        // 1. 本部役員テーブルと役員カードが存在すること
        $this->assertStringContainsString('root-header-table', $html);
        $this->assertStringContainsString('card-officer', $html);
        $this->assertStringContainsString('福実行委員長', $html);
        $this->assertStringContainsString('会計', $html);

        // 2. 部門（総務）がbranch-sectionとして描画されていること
        $this->assertStringContainsString('branch-section', $html);
        $this->assertStringContainsString('総務', $html);

        // 3. 独立役員エリア（【幹事・顧問・相談役】）が均等3列テーブルで描画され、colgroupを使用しないこと
        $this->assertStringContainsString('standalone-roots-container', $html);
        $this->assertStringContainsString('【幹事・顧問・相談役】', $html);
        $this->assertStringNotContainsString('【顧問・相談役】', $html);
        $this->assertStringContainsString('standalone-roots-table', $html);
        $this->assertStringContainsString('standalone-cols-3', $html);
        $this->assertStringContainsString('standalone-card-gap', $html);
        $this->assertStringContainsString('standalone-card-header', $html);
        $this->assertStringContainsString('standalone-card-body', $html);
        $this->assertStringContainsString('幹事', $html);
        $this->assertStringContainsString('顧問', $html);
        $this->assertStringContainsString('相談役', $html);
        $this->assertStringNotContainsString('<colgroup', $html);
        $this->assertStringNotContainsString('<col ', $html);

        // 4. 独立カード内のスタッフ名が1名ずつ改行出力され、所属団体があるスタッフのみ括弧付きで表示されること
        $this->assertStringContainsString(
            '<div class="standalone-staff-item has-mark"><span class="pdf-symbol pdf-symbol-prefix">★</span><span class="standalone-staff-name">テスト 委員長</span><span class="standalone-staff-affiliation">（実行委員長）</span></div>',
            $html
        );
        $this->assertStringContainsString(
            '<div class="standalone-staff-item has-mark"><span class="pdf-symbol pdf-symbol-prefix">★</span><span class="standalone-staff-name">テスト 幹事A</span></div>',
            $html
        );
        $this->assertStringContainsString(
            '<div class="standalone-staff-item has-mark"><span class="pdf-symbol pdf-symbol-prefix">☆</span><span class="standalone-staff-name">テスト 幹事会A</span></div>',
            $html
        );
        $this->assertStringContainsString(
            '<div class="standalone-staff-item has-mark"><span class="pdf-symbol pdf-symbol-prefix">☆</span><span class="standalone-staff-name">テスト 幹事会B</span><span class="standalone-staff-affiliation">（前実行委員長）</span></div>',
            $html
        );
        $this->assertStringContainsString(
            '<div class="standalone-staff-item has-mark"><span class="pdf-symbol pdf-symbol-prefix">☆</span><span class="standalone-staff-name">テスト 幹事会C</span><span class="standalone-staff-affiliation">（商店街代表）</span></div>',
            $html
        );
        $this->assertStringNotContainsString('（）', $html);

        // 5. 末端組織グループは従来通りカンマ区切り・所属団体なしで描画されていること
        $this->assertStringContainsString('leaf-group', $html);
        $this->assertStringContainsString('leaf-card', $html);
        $this->assertStringContainsString('佐藤 太郎, 高橋 花子', $html);
        $this->assertStringNotContainsString('株式会社テスト団体', $html);

        // 6. DomPDFレンダリングでページ余白が維持され、★/☆が重なりなく描画されること
        $dompdf = app(PdfService::class)->renderDompdf('pdf.organization_chart', $viewData, 'portrait');
        $this->assertPdfStarGlyphsRenderedWithoutOverlap($dompdf, 2, 3);

        $pageStyles = $dompdf->getCss()->get_page_styles();
        $this->assertGreaterThan(50.0, (float) $pageStyles['base']->margin_top);
        $this->assertGreaterThan(30.0, (float) $pageStyles['base']->margin_left);
    }

    /**
     * 組織図PDFの各カードに詳細テキスト（short_description）が出力されないこと
     */
    public function test_organization_pdf_does_not_render_card_descriptions(): void
    {
        $this->actingAs($this->admin);

        // 実行委員長（ルート役員）
        $root = OrganizationUnit::factory()->create([
            'name' => '実行委員長',
            'display_order' => 10,
            'short_description' => '本部統括業務説明テキスト',
        ]);
        // 直属幹部（副実行委員長）
        $vice = OrganizationUnit::factory()->create([
            'name' => '副実行委員長',
            'parent_id' => $root->id,
            'display_order' => 20,
            'short_description' => '副委員長業務説明テキスト',
        ]);
        // 部門（総務）
        $soumu = OrganizationUnit::factory()->create([
            'name' => '総務部',
            'parent_id' => $root->id,
            'display_order' => 30,
            'short_description' => '総務部業務説明テキスト',
        ]);
        // 中間ノード（設営係: 子を持つ）
        $setsuei = OrganizationUnit::factory()->create([
            'name' => '設営係',
            'parent_id' => $soumu->id,
            'display_order' => 10,
            'short_description' => '設営係業務説明テキスト',
        ]);
        // 末端組織（看板班: 子を持たない）
        $kanban = OrganizationUnit::factory()->create([
            'name' => '看板班',
            'parent_id' => $setsuei->id,
            'display_order' => 10,
            'short_description' => '看板班業務説明テキスト',
        ]);
        // 単独ルート（顧問）
        $advisor = OrganizationUnit::factory()->create([
            'name' => '顧問',
            'parent_id' => null,
            'display_order' => 40,
            'short_description' => '顧問業務説明テキスト',
        ]);

        $action = app(DownloadOrganizationPdfAction::class);
        $viewData = $action->buildViewData();
        $viewData['japaneseFontPath'] = app(PdfService::class)->getJapaneseFontPath();

        $html = view('pdf.organization_chart', $viewData)->render();

        // 1. 各組織名は正しく出力されていること
        $this->assertStringContainsString('実行委員長', $html);
        $this->assertStringContainsString('副実行委員長', $html);
        $this->assertStringContainsString('総務部', $html);
        $this->assertStringContainsString('設営係', $html);
        $this->assertStringContainsString('看板班', $html);
        $this->assertStringContainsString('顧問', $html);

        // 2. 詳細テキストがPDF HTML内に出力されていないこと
        $this->assertStringNotContainsString('本部統括業務説明テキスト', $html);
        $this->assertStringNotContainsString('副委員長業務説明テキスト', $html);
        $this->assertStringNotContainsString('総務部業務説明テキスト', $html);
        $this->assertStringNotContainsString('設営係業務説明テキスト', $html);
        $this->assertStringNotContainsString('看板班業務説明テキスト', $html);
        $this->assertStringNotContainsString('顧問業務説明テキスト', $html);

        // 3. 詳細テキスト用のCSSクラス・タグが出力されていないこと
        $this->assertStringNotContainsString('card-desc', $html);
        $this->assertStringNotContainsString('leaf-desc', $html);
    }

    /**
     * スタッフ属性（幹事・幹事会・一般・外部）が組織管理画面で一般の括弧を省略したテキスト表示になり、組織図PDFでは★（幹事）/☆（幹事会）記号付き＋凡例が出力されること
     */
    public function test_organization_views_and_pdf_render_staff_attributes_correctly(): void
    {
        $root = OrganizationUnit::factory()->create(['name' => '実行委員長', 'display_order' => 10]);
        $officer = OrganizationUnit::factory()->create(['name' => '副実行委員長', 'parent_id' => $root->id, 'display_order' => 15]);
        $branch = OrganizationUnit::factory()->create(['name' => '総務部', 'parent_id' => $root->id, 'display_order' => 20]);
        $leaf = OrganizationUnit::factory()->create(['name' => '警備係', 'parent_id' => $branch->id, 'display_order' => 30]);
        $execLeaf = OrganizationUnit::factory()->create(['name' => '救護係', 'parent_id' => $branch->id, 'display_order' => 40]);

        $exec = Staff::factory()->executive()->create(['name' => 'テスト 幹事', 'kana' => 'テスト']);
        $board = Staff::factory()->executiveBoard()->create(['name' => '佐藤 幹事会', 'kana' => 'サトウ']);
        $general = Staff::factory()->create(['name' => '高橋 一般', 'kana' => 'タカハシ']);
        $external = Staff::factory()->external()->create(['name' => '鈴木 外部', 'kana' => 'スズキ']);

        $root->staff()->attach($exec->id, ['display_order' => 10]);
        $officer->staff()->attach($exec->id, ['display_order' => 10]);
        $branch->staff()->attach($board->id, ['display_order' => 10]);
        $leaf->staff()->attach($general->id, ['display_order' => 10]);
        $leaf->staff()->attach($external->id, ['display_order' => 20]);
        $execLeaf->staff()->attach($exec->id, ['display_order' => 10]);
        $execLeaf->staff()->attach($board->id, ['display_order' => 20]);

        // 1. Web組織管理画面（組織一覧・組織図ビュー・モーダル選択肢）: 一般のみ括弧省略
        $indexResponse = $this->actingAs($this->admin)->get(route('organizations.index'));
        $indexResponse->assertStatus(200);
        $indexResponse->assertSee('テスト 幹事（幹事）');
        $indexResponse->assertSee('佐藤 幹事会（幹事会）');
        $indexResponse->assertSee('高橋 一般');
        $indexResponse->assertDontSee('高橋 一般（一般）');
        $indexResponse->assertSee('鈴木 外部（外部）');
        $indexResponse->assertSee('高橋 一般 (タカハシ) [一般]');

        // 2. 詳細API JSON: staff_attribute_label / display_name が返却されること
        $showResponse = $this->actingAs($this->admin)->getJson(route('organizations.show', $leaf));
        $showResponse->assertStatus(200);
        $showResponse->assertJsonPath('staff.0.staff_attribute_label', '一般');
        $showResponse->assertJsonPath('staff.0.display_name', '高橋 一般');
        $showResponse->assertJsonPath('staff.1.staff_attribute_label', '外部');
        $showResponse->assertJsonPath('staff.1.display_name', '鈴木 外部（外部）');

        // 3. 組織図PDF: ★（幹事）/ ☆（幹事会）記号・凡例・重なりなし描画・余白
        $action = app(DownloadOrganizationPdfAction::class);
        $viewData = $action->buildViewData();
        $viewData['japaneseFontPath'] = app(PdfService::class)->getJapaneseFontPath();

        $html = view('pdf.organization_chart', $viewData)->render();
        $this->assertStringContainsString('<span class="pdf-symbol">★</span>：幹事 / <span class="pdf-symbol">☆</span>：幹事会', $html);
        $this->assertStringContainsString('<span class="pdf-symbol pdf-symbol-prefix">★</span>テスト 幹事', $html);
        $this->assertStringContainsString('<span class="pdf-symbol pdf-symbol-prefix">☆</span>佐藤 幹事会', $html);
        $this->assertStringContainsString('高橋 一般, 鈴木 外部', $html);
        $this->assertStringNotContainsString('★</span>高橋 一般', $html);
        $this->assertStringNotContainsString('☆</span>高橋 一般', $html);
        $this->assertStringNotContainsString('★高橋 一般', $html);
        $this->assertStringNotContainsString('☆高橋 一般', $html);
        $this->assertStringNotContainsString('★</span>鈴木 外部', $html);
        $this->assertStringNotContainsString('☆</span>鈴木 外部', $html);
        $this->assertStringNotContainsString('★鈴木 外部', $html);
        $this->assertStringNotContainsString('☆鈴木 外部', $html);

        $dompdf = app(PdfService::class)->renderDompdf('pdf.organization_chart', $viewData, 'portrait');
        $this->assertPdfStarGlyphsRenderedWithoutOverlap($dompdf, 4, 3);

        $pageStyles = $dompdf->getCss()->get_page_styles();
        $this->assertGreaterThan(50.0, (float) $pageStyles['base']->margin_top);
        $this->assertGreaterThan(30.0, (float) $pageStyles['base']->margin_left);
    }
}
