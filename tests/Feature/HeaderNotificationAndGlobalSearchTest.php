<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\FestivalEdition;
use App\Models\Schedule;
use App\Models\Section;
use App\Models\SectionRequest;
use App\Models\Staff;
use App\Models\Task;
use App\Models\TaskGroup;
use App\Models\Timetable;
use App\Models\User;
use App\Models\Vendor;
use App\Services\GlobalSearchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HeaderNotificationAndGlobalSearchTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $regularUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->regularUser = User::factory()->create([
            'role' => 'user',
            'is_active' => true,
        ]);
    }

    /**
     * ヘッダー通知ベルに未完了の班長現場要請件数バッジと一覧が表示され、完了済みは除外されること
     */
    public function test_header_notification_bell_displays_pending_and_approved_section_requests_only(): void
    {
        $staff = Staff::factory()->create(['name' => '申請班長テスト']);
        $edition = FestivalEdition::factory()->create();
        Timetable::factory()->create(['festival_edition_id' => $edition->id, 'created_by' => $this->admin->id]);
        $masterSection = Section::factory()->create(['name' => '交通誘導A班']);

        SectionRequest::create([
            'festival_edition_id' => $edition->id,
            'section_id' => $masterSection->id,
            'target_date' => now()->toDateString(),
            'requested_by_staff_id' => $staff->id,
            'request_type' => 'equipment',
            'requested_count' => 3,
            'equipment_name' => '未対応メガホン',
            'reason' => '故障のため追加希望',
            'status' => 'pending',
        ]);

        SectionRequest::create([
            'festival_edition_id' => $edition->id,
            'section_id' => $masterSection->id,
            'target_date' => now()->toDateString(),
            'requested_by_staff_id' => $staff->id,
            'request_type' => 'staffing',
            'requested_count' => 2,
            'reason' => '手配中テスト',
            'status' => 'approved',
        ]);

        SectionRequest::create([
            'festival_edition_id' => $edition->id,
            'section_id' => $masterSection->id,
            'target_date' => now()->toDateString(),
            'requested_by_staff_id' => $staff->id,
            'request_type' => 'equipment',
            'requested_count' => 1,
            'equipment_name' => '完了済みカラーコーン',
            'status' => 'resolved',
        ]);

        $response = $this->actingAs($this->admin)->get(route('dashboard'));
        $response->assertStatus(200);

        $response->assertSee('id="header-notification-bell"', false);
        $response->assertSee('未対応の現場要請 (<span data-section-request-count="global">2</span>件)', false);
        $response->assertSee('data-section-request-action="approved"', false);
        $response->assertSee('未対応メガホン');
        $response->assertSee('手配中テスト');
        $response->assertDontSee('完了済みカラーコーン');

        // 検索・確認モーダルDOMも含まれ、CSP違反・rose-*クラスが含まれないこと
        $html = (string) $response->getContent();
        $response->assertSee('id="quickSearchModal"', false);
        $response->assertSee('id="appConfirmModal"', false);
        $response->assertDontSee('rose-', false);
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+\s*=/i', $html);
        $this->assertDoesNotMatchRegularExpression('/\sstyle\s*=/i', $html);
    }

    /**
     * グローバルヘッダーの検索トリガーが1280px未満(Edgeサイドバー表示等)でも「検索」ラベルを表示し、余白ズレしない構成になっていること
     */
    public function test_header_quick_search_button_displays_label_from_sm_breakpoint_with_gap_spacing(): void
    {
        $response = $this->actingAs($this->admin)->get(route('dashboard'));
        $response->assertStatus(200);

        $html = (string) $response->getContent();

        $response->assertSee('id="btn-open-quick-search"', false);
        $response->assertSee('inline-flex items-center gap-1.5', false);
        $response->assertSee('<span class="hidden sm:inline whitespace-nowrap">検索</span>', false);
        $response->assertSee('<kbd class="hidden xl:inline-block whitespace-nowrap', false);
        $response->assertSee('Ctrl K</kbd>', false);
        $response->assertDontSee('<span class="hidden xl:inline">検索</span>', false);
        $response->assertDontSee('space-x-1.5 px-2.5 py-1.5', false);

        // モーダルDOMおよび共通Viteアセット(app.css / app.js)が出力されていること
        $response->assertSee('id="quickSearchModal"', false);
        $this->assertMatchesRegularExpression('/assets\/app-[^"\']+\.css/', $html);
        $this->assertMatchesRegularExpression('/assets\/app-[^"\']+\.js/', $html);
    }

    /**
     * グローバル横断検索APIが5エンティティを横断検索してグループ返却し、空検索時は空配列を返すこと
     */
    public function test_global_search_api_returns_grouped_matches_and_respects_auth(): void
    {
        // 未認証時はログイン画面へリダイレクト
        $this->get(route('search.quick', ['q' => '横断ターゲット']))->assertRedirect(route('login'));

        $group = TaskGroup::factory()->create(['name' => '横断グループ']);

        Staff::factory()->create(['name' => '横断ターゲットスタッフ', 'kana' => 'オウダン']);
        Vendor::create(['name' => '横断ターゲット屋台']);
        Equipment::factory()->create(['name' => '横断ターゲット発電機', 'created_by' => $this->admin->id]);
        Schedule::factory()->create(['title' => '横断ターゲット協議会', 'created_by' => $this->admin->id]);
        Task::factory()->create([
            'task_group_id' => $group->id,
            'title' => '横断ターゲット巡回タスク',
            'start_at' => '2026-10-11 09:00:00',
            'end_at' => '2026-10-11 10:00:00',
        ]);

        // 空検索時はコマンドパレットの推奨画面ショートカット（screens）を返すこと
        $emptyRes = $this->actingAs($this->admin)->getJson(route('search.quick', ['q' => '   ']));
        $emptyRes->assertStatus(200);
        $this->assertSame('', $emptyRes->json('query'));
        $this->assertGreaterThan(0, $emptyRes->json('total'));
        $this->assertSame(['screens'], collect($emptyRes->json('groups'))->pluck('key')->all());

        // キーワード一致検索
        $searchRes = $this->actingAs($this->admin)->getJson(route('search.quick', ['q' => '横断ターゲット']));
        $searchRes->assertStatus(200);
        $searchRes->assertJson([
            'query' => '横断ターゲット',
            'total' => 5,
        ]);

        $groups = collect($searchRes->json('groups'))->pluck('key')->all();
        $this->assertEqualsCanonicalizing(['staff', 'vendors', 'equipments', 'schedules', 'tasks'], $groups);
    }

    public function test_global_search_hides_logistics_screen_when_user_cannot_view_site_maps(): void
    {
        $inactiveUser = User::factory()->create(['role' => 'viewer', 'is_active' => false]);
        $result = app(GlobalSearchService::class)->search('搬出入', $inactiveUser);
        $screenKeys = collect($result['groups'])
            ->firstWhere('key', 'screens')['items'] ?? [];
        $this->assertNotContains('搬入・搬出経路図（白地図）', collect($screenKeys)->pluck('title')->all());
    }

    public function test_global_search_masks_and_excludes_sensitive_vendor_fields_for_viewer(): void
    {
        Vendor::create([
            'name' => '秘密テスト商店',
            'contact_person' => '機密担当者',
            'contact' => '090-7777-6666',
        ]);

        $viewer = User::factory()->create(['role' => 'viewer', 'is_active' => true]);
        $operator = User::factory()->create(['role' => 'operator', 'is_active' => true]);

        // viewer が屋号で検索した際、subtitle に担当者・連絡先が含まれないこと
        $viewerNameRes = $this->actingAs($viewer)->getJson(route('search.quick', ['q' => '秘密テスト商店']));
        $viewerNameRes->assertOk();
        $viewerVendorItem = collect($viewerNameRes->json('groups'))->firstWhere('key', 'vendors')['items'][0] ?? null;
        $this->assertNotNull($viewerVendorItem);
        $this->assertSame('秘密テスト商店', $viewerVendorItem['title']);
        $this->assertSame('出展・出店者マスター', $viewerVendorItem['subtitle']);

        // viewer が電話番号で検索してもヒットしないこと
        $viewerPhoneRes = $this->actingAs($viewer)->getJson(route('search.quick', ['q' => '090-7777-6666']));
        $viewerPhoneRes->assertOk();
        $this->assertSame(0, $viewerPhoneRes->json('total'));

        // operator が電話番号で検索するとヒットし、連絡先も表示されること
        $operatorPhoneRes = $this->actingAs($operator)->getJson(route('search.quick', ['q' => '090-7777-6666']));
        $operatorPhoneRes->assertOk();
        $operatorVendorItem = collect($operatorPhoneRes->json('groups'))->firstWhere('key', 'vendors')['items'][0] ?? null;
        $this->assertNotNull($operatorVendorItem);
        $this->assertSame('秘密テスト商店', $operatorVendorItem['title']);
        $this->assertStringContainsString('機密担当者', $operatorVendorItem['subtitle']);
        $this->assertStringContainsString('090-7777-6666', $operatorVendorItem['subtitle']);
    }
}
