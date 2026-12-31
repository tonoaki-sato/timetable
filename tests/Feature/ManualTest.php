<?php

namespace Tests\Feature;

use App\Enums\PdfReportKey;
use App\Enums\SiteMapType;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManualTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @var list<string>
     */
    private const EXPECTED_SCREENSHOTS = [
        '01_login.png',
        '02_dashboard.png',
        '03_calendar.png',
        '04_annual_schedules.png',
        '05_timetable_matrix.png',
        '06_timetables_plan.png',
        '07_sections.png',
        '08_staff_index.png',
        '09_staff_print_cards.png',
        '10_users.png',
        '11_myshift_mobile.png',
        '12_pdf_reports.png',
        '13_goza_applications.png',
        '14_goza_checkin.png',
        '15_site_map_editor.png',
        '16_visitor_map_editor.png',
        '17_equipment_requirements.png',
    ];

    /**
     * 未ログインユーザーはログイン画面へリダイレクトされること
     */
    public function test_guest_is_redirected_to_login_when_accessing_manual(): void
    {
        $response = $this->get(route('manual.index'));

        $response->assertRedirect(route('login'));
    }

    /**
     * 全3ロール（admin / operator / viewer）のログイン済みユーザーがマニュアルを閲覧できること
     */
    public function test_all_authenticated_roles_can_view_manual_page(): void
    {
        foreach (UserRole::cases() as $role) {
            $user = User::factory()->create([
                'role' => $role->value,
                'is_active' => true,
            ]);

            $response = $this->actingAs($user)->get(route('manual.index'));

            $response->assertStatus(200);
            $response->assertSee('システム操作マニュアル');
            $response->assertSee('全機能一覧・画面カタログ');
        }
    }

    /**
     * 刷新されたマニュアルに全11セクション・全10シナリオ・最新機能が含まれること
     */
    public function test_refreshed_manual_displays_all_sections_scenarios_and_latest_features(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::Operator->value,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->get(route('manual.index'));
        $response->assertStatus(200);

        // 全11セクションアンカー
        $sectionIds = [
            'sec-feature-catalog',
            'sec-scenarios',
            'sec-overview',
            'sec-home-command',
            'sec-operations',
            'sec-goza',
            'sec-maps',
            'sec-masters',
            'sec-myshift',
            'sec-reports',
            'sec-faq',
            'sec-deploy',
            'sec-backup',
        ];
        foreach ($sectionIds as $sectionId) {
            $response->assertSee('id="'.$sectionId.'"', false);
        }

        // 左サイドバー4ワークスペース・最新機能群
        $response->assertSee('ホーム・司令塔');
        $response->assertSee('運行・人員');
        $response->assertSee('ござ市・会場');
        $response->assertSee('マスター・設定');
        $response->assertSee('準備');
        $response->assertSee('当日');
        $response->assertSee('閲覧者');
        $response->assertSee('帳票センター');
        $response->assertSee('確定スナップショット履歴');
        $response->assertSee('28項目Web申込CSV取込');
        $response->assertSee('出店・機材・料金一覧');
        $response->assertSee('当日受付・集金');
        $response->assertSee('インシデント記録');
        $response->assertSee('事後精算・評価確定');
        $response->assertSee('来場者向けマップ');
        $response->assertSee('年次 資機材必要数・在庫管理');
        $response->assertSee('編成・計画配置');
        $response->assertSee('当日受付・飛び込み');
        $response->assertSee('空き時間・応援派遣');
        $response->assertSee('班長コンソール');
        $response->assertSee('点呼表PDF');
        $response->assertSee('Webセルフ登録（/join）');
        $response->assertSee('トークン再発行');
        $response->assertSee('20m衛生圏チェック');
        $response->assertSee('Ctrl+K');

        // 統合白地図3種がすべて記載されていること
        foreach (SiteMapType::cases() as $mapType) {
            $response->assertSee($mapType->label());
        }

        // シナリオ全10選とフィルタUI
        for ($i = 1; $i <= 10; $i++) {
            $response->assertSee(sprintf('Scenario %02d', $i));
        }
        $response->assertSee('data-scenario-filter="all"', false);
        $response->assertSee('data-scenario-filter="planning"', false);
        $response->assertSee('data-scenario-filter="goza"', false);
        $response->assertSee('data-scenario-filter="operation"', false);
        $response->assertSee('data-scenario-filter="trouble"', false);
    }

    /**
     * 本番デプロイ・サーバー運用手順は admin / operator のみに表示され、viewer には一切出力されないこと
     */
    public function test_deployment_guide_is_visible_only_to_admin_and_operator_roles(): void
    {
        foreach ([UserRole::Admin, UserRole::Operator] as $allowedRole) {
            $user = User::factory()->create([
                'role' => $allowedRole->value,
                'is_active' => true,
            ]);

            $response = $this->actingAs($user)->get(route('manual.index'));

            $response->assertStatus(200);
            $response->assertSee('id="sec-deploy"', false);
            $response->assertSee('href="#sec-deploy"', false);
            $response->assertSee('本番環境デプロイ・サーバー運用手順');
            $response->assertSee('git pull origin main');
            $response->assertSee('public/build/');
            $response->assertSee('chmod 600 .env');
            $response->assertSee('mysqldump');
            $response->assertSee('php artisan migrate --force');
            $response->assertSee('ロールバック');
            $response->assertSee('id="sec-backup"', false);
            $response->assertSee('href="#sec-backup"', false);
            $response->assertSee('本番DB自動バックアップ・リストア運用手順');
            $response->assertSee('php artisan db:backup');
            $response->assertSee('php artisan db:backup-decrypt');
            $response->assertSee('sakura-db-backup.sh');
            $response->assertSee('DB_BACKUP_ENCRYPTION_KEY');
            $response->assertSee('openssl enc -d -aes-256-cbc');
            $response->assertDontSee('aramashi');
        }

        $viewer = User::factory()->create([
            'role' => UserRole::Viewer->value,
            'is_active' => true,
        ]);

        $viewerResponse = $this->actingAs($viewer)->get(route('manual.index'));

        $viewerResponse->assertStatus(200);
        $viewerResponse->assertDontSee('id="sec-deploy"', false);
        $viewerResponse->assertDontSee('href="#sec-deploy"', false);
        $viewerResponse->assertDontSee('本番環境デプロイ・サーバー運用手順');
        $viewerResponse->assertDontSee('chmod 600 .env');
        $viewerResponse->assertDontSee('mysqldump');
        $viewerResponse->assertDontSee('id="sec-backup"', false);
        $viewerResponse->assertDontSee('href="#sec-backup"', false);
        $viewerResponse->assertDontSee('本番DB自動バックアップ・リストア運用手順');
        $viewerResponse->assertDontSee('db:backup');
        $viewerResponse->assertDontSee('db:backup-decrypt');
        $viewerResponse->assertDontSee('sakura-db-backup.sh');
        $viewerResponse->assertDontSee('DB_BACKUP_ENCRYPTION_KEY');
    }

    /**
     * 第8章にPdfReportKey全21種の日本語ラベルが網羅されていること
     */
    public function test_manual_lists_all_pdf_report_keys(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::Admin->value,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->get(route('manual.index'));
        $response->assertStatus(200);

        foreach (PdfReportKey::cases() as $reportKey) {
            $response->assertSee($reportKey->label());
        }
    }

    /**
     * 廃止済み表現・旧URL・旧JS・内部コードが一切含まれないこと
     */
    public function test_manual_excludes_deprecated_terms_routes_and_internal_codes(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::Operator->value,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->get(route('manual.index'));
        $response->assertStatus(200);

        $forbiddenStrings = [
            '6大フェーズ',
            '搬入出計画ボード',
            'トラック指示書',
            'コンフリクト警告ダイアログ',
            '運行準備ナビ',
            'スタッフタイムライン',
            '/timetables/{id}/assignments',
            '/timetables/{id}/site-maps/',
            '/timetables/{id}/locations',
            'js/manual-helper.js',
            'ZONE_A',
            'AREA_KITAGAWA',
            'KIDS_VILLAGE',
            '（レーン）',
        ];

        foreach ($forbiddenStrings as $forbidden) {
            $response->assertDontSee($forbidden);
        }
    }

    /**
     * 17枚のスクリーンショットすべてがHTML内で参照され、public/images/manual/ に実在すること
     */
    public function test_manual_references_all_screenshots_and_files_exist(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::Operator->value,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->get(route('manual.index'));
        $response->assertStatus(200);

        foreach (self::EXPECTED_SCREENSHOTS as $filename) {
            $response->assertSee('images/manual/'.$filename, false);
            $this->assertFileExists(public_path('images/manual/'.$filename));
        }
    }

    /**
     * マニュアル画面はCSP完全準拠であり、Vite manualモジュール・モーダル・FAQトグルDOMを持つこと
     */
    public function test_manual_page_strictly_complies_with_csp_and_loads_vite_manual_module(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::Operator->value,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->get(route('manual.index'));
        $response->assertStatus(200);

        $csp = $response->headers->get('Content-Security-Policy');
        $this->assertNotNull($csp);
        $this->assertStringContainsString("script-src 'self'", $csp);

        $content = $response->getContent();
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*(?:\bsrc=|\bnonce=))[^>]*>/i', $content);
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+=/i', $content);
        $this->assertDoesNotMatchRegularExpression('/\sstyle=/i', $content);
        $this->assertDoesNotMatchRegularExpression('/href=["\']javascript:/i', $content);

        // Vite 解決された manual スクリプト（dev/build両対応）
        $this->assertMatchesRegularExpression('/manual(-[A-Za-z0-9_-]+)?\.js/', $content);

        // インタラクション用DOM
        $this->assertStringContainsString('id="manualSearchClear"', $content);
        $this->assertStringContainsString('id="manualSearchCount"', $content);
        $this->assertStringContainsString('id="manualSearchEmpty"', $content);
        $this->assertStringContainsString('id="imageModal"', $content);
        $this->assertStringContainsString('data-action="print"', $content);
        $this->assertStringContainsString('data-action="toggle-accordions"', $content);
        $this->assertStringContainsString('data-modal-image', $content);
        $this->assertStringContainsString('data-action="close-modal"', $content);
        $this->assertStringContainsString('data-action="copy-command"', $content);
        $this->assertStringContainsString('data-searchable-accordions', $content);
    }

    /**
     * ログイン後のヘッダーヘルプメニューにマニュアルリンクが存在すること
     */
    public function test_manual_link_is_present_in_navigation_menu(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::Admin->value,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertSee(route('manual.index'));
        $response->assertSee('操作マニュアル');
    }

    /**
     * 付録2に本番セキュリティ運用コマンド（診断・トークンローテーション・ログマスク・期限切れ自動停止）が記載されていること
     */
    public function test_appendix_deploy_includes_production_security_hardening_commands(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::Admin->value,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->get(route('manual.index'));

        $response->assertStatus(200);
        $response->assertSee('scripts/sakura-harden-permissions.sh --confirm-production');
        $response->assertSee('security:check-production');
        $response->assertSee('staff:rotate-tokens');
        $response->assertSee('security:sanitize-log');
        $response->assertSee('feature:close-expired');
        $response->assertSee('git filter-repo');
    }
}
