<?php

namespace Tests\Feature;

use App\Models\FeatureSetting;
use App\Services\Security\ProductionSecurityAuditService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ProductionSecurityAuditTest extends TestCase
{
    use RefreshDatabase;

    private string $tempDir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tempDir = sys_get_temp_dir().'/sec_audit_test_'.bin2hex(random_bytes(6));
        mkdir($this->tempDir.'/storage/logs', 0700, true);
        mkdir($this->tempDir.'/bootstrap/cache', 0700, true);
        mkdir($this->tempDir.'/public/build', 0755, true);
        file_put_contents($this->tempDir.'/.env', "APP_ENV=production\n");
        chmod($this->tempDir.'/.env', 0600);
        file_put_contents($this->tempDir.'/public/index.php', "<?php\n");
        chmod($this->tempDir.'/public/index.php', 0644);
    }

    protected function tearDown(): void
    {
        if (is_dir($this->tempDir)) {
            File::deleteDirectory($this->tempDir);
        }
        parent::tearDown();
    }

    public function test_force_https_allows_http_when_disabled(): void
    {
        config()->set('security.force_https', false);
        config()->set('security.trust_sakura_ssl_proxy', false);

        $response = $this->get('http://localhost/login');

        $response->assertOk();
    }

    public function test_force_https_redirects_http_to_https_when_enabled(): void
    {
        config()->set('security.force_https', true);
        config()->set('security.trust_sakura_ssl_proxy', false);

        $response = $this->get('http://example.test/login?next=dashboard');

        $response->assertStatus(301);
        $response->assertRedirect('https://example.test/login?next=dashboard');
    }

    public function test_force_https_trusts_sakura_ssl_proxy_and_sets_hsts_header(): void
    {
        config()->set('security.force_https', true);
        config()->set('security.trust_sakura_ssl_proxy', true);

        $response = $this->withHeaders([
            'X-Sakura-Forwarded-For' => '203.0.113.10',
        ])->get('http://example.test/login');

        $response->assertOk();
        $response->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }

    public function test_audit_passes_when_all_production_settings_and_permissions_are_hardened(): void
    {
        $this->configureHardenedProduction();

        FeatureSetting::updateOrCreate(
            ['feature_key' => FeatureSetting::FEATURE_STAFF_SELF_REGISTRATION],
            ['name' => 'スタッフセルフ登録', 'is_enabled' => false, 'closed_at' => null]
        );

        $items = app(ProductionSecurityAuditService::class)->audit($this->tempDir);
        $nonPass = array_filter($items, static fn ($item): bool => $item->status !== 'pass');

        $this->assertSame([], array_values($nonPass));
    }

    public function test_audit_flags_insecure_config_permissions_and_unbounded_self_registration(): void
    {
        config()->set('app.env', 'production');
        config()->set('app.debug', true);
        config()->set('app.url', 'http://example.test');
        config()->set('security.force_https', false);
        config()->set('session.secure', false);
        chmod($this->tempDir.'/.env', 0644);
        chmod($this->tempDir.'/storage/logs', 0777);

        FeatureSetting::updateOrCreate(
            ['feature_key' => FeatureSetting::FEATURE_STAFF_SELF_REGISTRATION],
            ['name' => 'スタッフセルフ登録', 'is_enabled' => true, 'closed_at' => null]
        );

        $items = collect(app(ProductionSecurityAuditService::class)->audit($this->tempDir))
            ->keyBy(static fn ($item): string => $item->code);

        $this->assertSame('fail', $items->get('app_debug')?->status);
        $this->assertSame('fail', $items->get('app_url_https')?->status);
        $this->assertSame('fail', $items->get('force_https')?->status);
        $this->assertSame('fail', $items->get('session_secure_cookie')?->status);
        $this->assertSame('fail', $items->get('env_permissions')?->status);
        $this->assertSame('fail', $items->get('storage_permissions')?->status);
        $this->assertSame('fail', $items->get('self_registration_status')?->status);
    }

    public function test_check_production_command_outputs_valid_json_and_returns_failure_in_local_env(): void
    {
        config()->set('app.env', 'local');
        config()->set('app.debug', true);

        $this->artisan('security:check-production', ['--json' => true])
            ->assertExitCode(1)
            ->expectsOutputToContain('"summary"');
    }

    private function configureHardenedProduction(): void
    {
        config()->set('app.env', 'production');
        config()->set('app.debug', false);
        config()->set('app.url', 'https://festival.example.test');
        config()->set('security.force_https', true);
        config()->set('logging.channels.single.level', 'warning');
        config()->set('session.encrypt', true);
        config()->set('session.secure', true);
        config()->set('session.http_only', true);
        config()->set('session.same_site', 'lax');
        config()->set('dompdf.options.enable_javascript', false);
        config()->set('festival.seed_admin.email', 'ops-admin@festival.example.test');
        config()->set('festival.seed_admin.password', 'StrongProdPass!2027');
    }
}
